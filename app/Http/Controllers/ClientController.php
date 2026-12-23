<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientInstallment;
use App\Models\FinancialTransaction;
use App\Models\Payment;
use App\Models\PlatformNotification;
use App\Models\Task;
use App\Models\TreasuryAccount;
use App\Support\DatabaseSchemaAligner;
use App\Support\DynamicOptions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isEmployee() || $user->isAccountant()) {
            abort(403, 'غير مصرح لك بالدخول لسجل العملاء.');
        }

        // 1. Month / Year Filter (supports 12-Month Bar: year + month=1..12|'all' OR legacy Y-m)
        $rawMonth = $request->get('month');
        if ($rawMonth && preg_match('/^(\d{4})-(\d{2})$/', (string) $rawMonth, $m)) {
            $selectedYear = (int) $m[1];
            $selectedMonth = (int) $m[2];
        } else {
            $selectedYear = (int) $request->get('year', Carbon::now()->year);
            $selectedMonth = ($rawMonth === 'all') ? 'all' : max(1, min(12, (int) ($rawMonth ?: Carbon::now()->month)));
        }
        $selectedDate = Carbon::createFromDate($selectedYear, $selectedMonth === 'all' ? Carbon::now()->month : (int) $selectedMonth, 1)->startOfMonth();

        $currentMonthStr = Carbon::now()->format('Y-m');
        $prevMonthStr = $selectedDate->copy()->subMonth()->format('Y-m');
        $nextMonthStr = $selectedDate->copy()->addMonth()->format('Y-m');

        // Monthly client task counts across the 12 months of selectedYear
        $monthCounts = array_fill(1, 12, 0);
        $yearTasks = Task::whereNotNull('client_id')
            ->where(function ($q) use ($selectedYear) {
                $q->whereYear('delivery_deadline', $selectedYear)
                    ->orWhere(function ($q2) use ($selectedYear) {
                        $q2->whereNull('delivery_deadline')->whereYear('created_at', $selectedYear);
                    });
            })
            ->get(['id', 'delivery_deadline', 'created_at']);
        foreach ($yearTasks as $yt) {
            $ref = $yt->delivery_deadline ?? $yt->created_at;
            if ($ref) {
                $mn = (int) Carbon::parse($ref)->month;
                if (isset($monthCounts[$mn])) {
                    $monthCounts[$mn]++;
                }
            }
        }
        $yearTotalCount = $yearTasks->count();
        $availableYears = range(Carbon::now()->year - 1, Carbon::now()->year + 2);
        $clientStatuses = DynamicOptions::get('client_statuses');

        // Eager load tasks for the selected month and installments
        $clientsQuery = Client::with([
            'tasks' => function ($q) use ($selectedYear, $selectedMonth) {
                $q->where(function ($sub) use ($selectedYear, $selectedMonth) {
                    $sub->where(function ($q1) use ($selectedYear, $selectedMonth) {
                        $q1->whereYear('delivery_deadline', $selectedYear);
                        if ($selectedMonth !== 'all') {
                            $q1->whereMonth('delivery_deadline', (int) $selectedMonth);
                        }
                    })->orWhere(function ($q2) use ($selectedYear, $selectedMonth) {
                        $q2->whereNull('delivery_deadline')->whereYear('created_at', $selectedYear);
                        if ($selectedMonth !== 'all') {
                            $q2->whereMonth('created_at', (int) $selectedMonth);
                        }
                    });
                });
                $q->with('assignee');
            },
            'installments' => function ($q) {
                $q->orderBy('due_date', 'asc');
            },
            'projects',
        ])
            ->withCount(['projects', 'tasks', 'payments']);

        // Privacy Isolation: Content Creators only see clients they actually work with (via their projects or tasks)
        if ($user->isContentCreator()) {
            $clientsQuery->where(function ($q) use ($user) {
                $q->whereHas('projects', fn ($pq) => $pq->where('content_creator_id', $user->id))
                    ->orWhereHas('tasks', fn ($tq) => $tq->where('created_by', $user->id)->orWhere('assigned_to', $user->id));
            });
        }

        if ($request->filled('status')) {
            $clientsQuery->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $clientsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients = $clientsQuery->latest()->paginate(12);

        // Overall monthly summary across all clients for selected month
        $totalMonthlyRetainers = Client::where('status', 'active')->sum('monthly_retainer');

        // Approaching & Overdue Installments alert count
        $approachingInstallments = ClientInstallment::with('client')
            ->where('status', 'pending')
            ->where('due_date', '<=', Carbon::now()->addDays(3))
            ->orderBy('due_date', 'asc')
            ->get();

        return view('clients.index', compact(
            'clients',
            'selectedDate',
            'selectedYear',
            'selectedMonth',
            'currentMonthStr',
            'prevMonthStr',
            'nextMonthStr',
            'monthCounts',
            'yearTotalCount',
            'availableYears',
            'clientStatuses',
            'totalMonthlyRetainers',
            'approachingInstallments',
            'user'
        ));
    }

    public function show(Request $request, Client $client)
    {
        if (Auth::user()->isEmployee() || Auth::user()->isAccountant()) {
            abort(403, 'غير مصرح لك بالدخول لملفات العملاء.');
        }
        $monthInput = $request->get('month', Carbon::now()->format('Y-m'));
        try {
            $selectedDate = Carbon::createFromFormat('Y-m', $monthInput)->startOfMonth();
        } catch (\Exception $e) {
            $selectedDate = Carbon::now()->startOfMonth();
        }

        $selectedYear = $selectedDate->year;
        $selectedMonth = $selectedDate->month;

        $client->load([
            'projects.tasks',
            'tasks.assignee',
            'invoices.items',
            'payments.cashier',
            'installments' => function ($q) {
                $q->orderBy('due_date', 'asc');
            },
        ]);

        // Monthly filtered tasks for this client
        $monthTasks = $client->tasks->filter(function ($t) use ($selectedYear, $selectedMonth) {
            if ($t->delivery_deadline) {
                return $t->delivery_deadline->year == $selectedYear && $t->delivery_deadline->month == $selectedMonth;
            }

            return $t->created_at->year == $selectedYear && $t->created_at->month == $selectedMonth;
        });

        $projects = $client->projects;
        $treasuries = TreasuryAccount::where('is_active', true)->get();
        $monthContentPlans = $client->contentPlans()->forMonth($selectedYear, $selectedMonth)->orderBy('publish_date', 'asc')->get();

        return view('clients.show', compact('client', 'selectedDate', 'monthTasks', 'monthContentPlans', 'projects', 'treasuries'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email',
            'country' => 'required|string',
            'service_package' => 'nullable|string',
            'monthly_retainer' => 'nullable|numeric|min:0',
            'status' => ['required', 'string', Rule::in(array_keys(DynamicOptions::get('client_statuses')))],
            'notes' => 'nullable|string',
        ]);

        $client = Client::create($validated);

        PlatformNotification::notifyGM(
            'client_added',
            "إضافة عميل جديد: {$client->name}",
            'تم تسجيل العميل بنجاح. قيمة التعاقد الشهري: '.number_format($client->monthly_retainer ?? 0, 2).' ج.م',
            'user-plus',
            "/clients/{$client->id}"
        );

        return back()->with('success', 'تمت إضافة العميل وسجل التعاقد بنجاح.');
    }

    public function update(Request $request, Client $client)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email',
            'country' => 'required|string',
            'service_package' => 'nullable|string',
            'monthly_retainer' => 'nullable|numeric|min:0',
            'status' => ['required', 'string', Rule::in(array_keys(DynamicOptions::get('client_statuses')))],
            'notes' => 'nullable|string',
        ]);

        $client->update($validated);

        return back()->with('success', 'تم تحديث بيانات العميل والتعاقد بنجاح.');
    }

    public function destroy(Client $client)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $client->delete();

        return back()->with('success', 'تم حذف العميل بنجاح.');
    }

    /**
     * Privacy-preserving client autocomplete search (requires at least 2 characters, never dumps full client list).
     */
    public function searchApi(Request $request)
    {
        $user = Auth::user();
        if ($user->isEmployee()) {
            abort(403);
        }

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $results = Client::where(function ($query) use ($q) {
            $query->where('name', 'like', "%{$q}%")
                ->orWhere('brand_name', 'like', "%{$q}%");
        })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'brand_name']);

        return response()->json($results);
    }

    // =========================================================================
    // CLIENT PAYMENT INSTALLMENTS (أقساط ودفعات العملاء ومواعيد الاستحقاق)
    // =========================================================================

    public function storeInstallment(Request $request, Client $client)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'due_date' => 'required|date',
            'project_id' => 'nullable|exists:projects,id',
            'notes' => 'nullable|string',
        ]);

        $installment = $client->installments()->create($validated);

        // Check if approaching
        $today = Carbon::today();
        $dueDate = Carbon::parse($validated['due_date'])->startOfDay();
        $diff = $today->diffInDays($dueDate, false);

        if ($diff <= 3) {
            PlatformNotification::notifyGM(
                'installment_approaching',
                "تنبيه استحقاق دفعة مالية: {$client->name}",
                "الدفعة [{$installment->title}] بقيمة ".number_format($installment->amount, 2)." ج.م موعد سدادها خلال {$diff} يوم ({$dueDate->format('Y-m-d')})",
                'bell-ring',
                "/clients/{$client->id}"
            );
        }

        return back()->with('success', 'تمت إضافة الدفعة وموعد استحقاقها بنجاح.');
    }

    public function payInstallment(Request $request, ClientInstallment $installment)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:1',
            'payment_method' => 'required|in:instapay,vodafone_cash,cash,bank_transfer,credit_card',
            'transaction_reference' => 'nullable|string|max:100',
            'treasury_account_id' => 'nullable|exists:treasury_accounts,id',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $installment) {
            $clientName = $installment->client?->name ?? 'عميل';

            $installment->update([
                'status' => 'paid',
                'paid_amount' => $validated['paid_amount'],
                'paid_at' => Carbon::now(),
                'payment_method' => $validated['payment_method'],
                'notes' => ($installment->notes ?? '')."\n[سداد دفعة بتاريخ ".Carbon::now()->format('Y-m-d H:i').']: مرجع: '.($validated['transaction_reference'] ?? 'لا يوجد'),
            ]);

            // Create collision-proof Payment receipt
            $receiptNumber = Payment::generateNextReceiptNumber();

            DatabaseSchemaAligner::alignPayments();

            $paymentData = [
                'receipt_number' => $receiptNumber,
                'client_id' => $installment->client_id,
                'project_id' => $installment->project_id,
                'cashier_user_id' => Auth::id(),
                'cashier_id' => Auth::id(),
                'amount' => $validated['paid_amount'],
                'payment_type' => 'milestone',
                'payment_method' => $validated['payment_method'],
                'payment_date' => now()->toDateString(),
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'notes' => "سداد قسط: {$installment->title}",
            ];

            try {
                $availableCols = Schema::getColumnListing('payments');
                if (!empty($availableCols)) {
                    $paymentData = array_intersect_key($paymentData, array_flip($availableCols));
                }
            } catch (\Throwable $e) {}

            Payment::create($paymentData);

            // Always sync to FinancialTransaction (and update Treasury Account if specified or default active)
            $treasury = ! empty($validated['treasury_account_id'])
                ? TreasuryAccount::find($validated['treasury_account_id'])
                : TreasuryAccount::where('is_active', true)->first();

            if ($treasury) {
                $treasury->increment('balance', $validated['paid_amount']);
            }

            FinancialTransaction::create([
                'transaction_number' => FinancialTransaction::generateNextNumber(),
                'treasury_account_id' => $treasury?->id,
                'type' => 'revenue',
                'amount' => $validated['paid_amount'],
                'payment_method' => $validated['payment_method'],
                'client_id' => $installment->client_id,
                'project_id' => $installment->project_id,
                'created_by' => Auth::id(),
                'reference_number' => $validated['transaction_reference'] ?? $receiptNumber,
                'transaction_date' => Carbon::today(),
                'description' => "تحصيل دفعة مالية: {$installment->title} - عميل: {$clientName}",
            ]);

            // Notify General Manager
            PlatformNotification::notifyGM(
                'installment_paid',
                "تم تحصيل دفعة من العميل: {$clientName}",
                "تم سداد الدفعة [{$installment->title}] بقيمة ".number_format($validated['paid_amount'], 2)." ج.م بنجاح عبر {$validated['payment_method']}",
                'circle-check',
                "/clients/{$installment->client_id}"
            );
        });

        return back()->with('success', 'تم تسجيل سداد الدفعة وإصدار إيصال القبض وتحديث الحساب المالي بنجاح.');
    }

    public function deleteInstallment(ClientInstallment $installment)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $installment->delete();

        return back()->with('success', 'تم حذف بند الدفعة بنجاح.');
    }
}
