<?php

namespace App\Http\Controllers;

use App\Models\AccountingCategory;
use App\Models\Client;
use App\Models\EmployeePayroll;
use App\Models\FinancialTransaction;
use App\Models\PlatformNotification;
use App\Models\Project;
use App\Models\Task;
use App\Models\TreasuryAccount;
use App\Models\User;
use App\Support\DatabaseSchemaAligner;
use App\Support\DynamicOptions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بالدخول للنظام المحاسبي.');
        }

        DatabaseSchemaAligner::alignPayrolls();
        DatabaseSchemaAligner::alignSiteSettings();

        // 12-Month Bar State
        $selectedYear = (int) $request->get('year', Carbon::now()->year);
        $rawMonth = $request->get('month', (string) Carbon::now()->month);
        $selectedMonth = ($rawMonth === 'all') ? 'all' : max(1, min(12, (int) $rawMonth));
        $payrollMonth = ($selectedMonth === 'all') ? Carbon::now()->month : (int) $selectedMonth;
        $availableYears = range(Carbon::now()->year - 1, Carbon::now()->year + 2);
        $arabicMonths = Task::getArabicMonths();

        // Treasuries
        $treasuries = TreasuryAccount::where('is_active', true)->get();
        $totalTreasuryBalance = $treasuries->sum('balance');

        // Categories & Payment Methods
        $categories = AccountingCategory::orderBy('type')->orderBy('name')->get();
        $paymentMethods = DynamicOptions::get('payment_methods');

        // Projects, Clients & Employees
        $projects = Project::orderBy('title')->get();
        $clients = Client::orderBy('name')->get();
        $employees = User::where('is_active', true)->orderBy('name')->get();

        // Monthly Transaction Counts for the 12-Month Bar
        $monthCounts = array_fill(1, 12, 0);
        $yearTxnsForCount = FinancialTransaction::whereYear('transaction_date', $selectedYear)->get(['id', 'transaction_date']);
        foreach ($yearTxnsForCount as $yt) {
            if ($yt->transaction_date) {
                $mn = (int) Carbon::parse($yt->transaction_date)->month;
                if (isset($monthCounts[$mn])) {
                    $monthCounts[$mn]++;
                }
            }
        }
        $yearTotalCount = $yearTxnsForCount->count();

        // Transactions Query with Month & Filters
        $query = FinancialTransaction::with(['treasuryAccount', 'category', 'client', 'project', 'user', 'creator'])
            ->whereYear('transaction_date', $selectedYear);

        if ($selectedMonth !== 'all') {
            $query->whereMonth('transaction_date', (int) $selectedMonth);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('treasury_id')) {
            $query->where('treasury_account_id', $request->treasury_id);
        }

        if ($request->filled('category_id')) {
            $query->where('accounting_category_id', $request->category_id);
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->to_date);
        }

        $transactions = $query->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->paginate(20)->withQueryString();

        // Overall Totals (Year / Selected Period)
        $totalRevenues = FinancialTransaction::where('type', 'revenue')->sum('amount');
        $totalExpenses = FinancialTransaction::where('type', 'expense')->sum('amount');
        $netIncome = $totalRevenues - $totalExpenses;

        // Selected Month (or Selected Year) Stats
        $periodRevQuery = FinancialTransaction::where('type', 'revenue')->whereYear('transaction_date', $selectedYear);
        $periodExpQuery = FinancialTransaction::where('type', 'expense')->whereYear('transaction_date', $selectedYear);
        if ($selectedMonth !== 'all') {
            $periodRevQuery->whereMonth('transaction_date', (int) $selectedMonth);
            $periodExpQuery->whereMonth('transaction_date', (int) $selectedMonth);
        }
        $monthRevenues = (float) $periodRevQuery->sum('amount');
        $monthExpenses = (float) $periodExpQuery->sum('amount');
        $monthNet = $monthRevenues - $monthExpenses;

        // =====================================================================
        // MONTHLY & ANNUAL PAYROLLS (الرواتب الشهرية للموظفين والمونتيرين + إجمالي السنة)
        // =====================================================================
        $monthlyPayrolls = EmployeePayroll::where('year', $selectedYear)
            ->where('month', $payrollMonth)
            ->get()
            ->keyBy('user_id');

        $monthPayrollSummary = [
            'base' => (float) $monthlyPayrolls->sum('base_salary'),
            'bonuses' => (float) $monthlyPayrolls->sum('bonuses'),
            'deductions' => (float) $monthlyPayrolls->sum('deductions'),
            'net' => (float) $monthlyPayrolls->sum('net_salary'),
        ];

        $yearPayrolls = EmployeePayroll::where('year', $selectedYear)->get();
        $annualPayrollsByUser = [];
        foreach ($employees as $emp) {
            $empRows = $yearPayrolls->where('user_id', $emp->id);
            $annualPayrollsByUser[$emp->id] = [
                'months_count' => $empRows->count(),
                'worked_days' => (int) $empRows->sum('worked_days'),
                'base' => (float) $empRows->sum('base_salary'),
                'bonuses' => (float) $empRows->sum('bonuses'),
                'deductions' => (float) $empRows->sum('deductions'),
                'net' => (float) $empRows->sum('net_salary'),
            ];
        }
        $annualGrandTotals = [
            'base' => (float) $yearPayrolls->sum('base_salary'),
            'bonuses' => (float) $yearPayrolls->sum('bonuses'),
            'deductions' => (float) $yearPayrolls->sum('deductions'),
            'net' => (float) $yearPayrolls->sum('net_salary'),
        ];

        // Project Profitability Breakdown
        $projectProfitability = Project::with(['payments', 'expenses'])
            ->latest()
            ->take(10)
            ->get();

        return view('accounting.index', compact(
            'treasuries',
            'totalTreasuryBalance',
            'categories',
            'paymentMethods',
            'projects',
            'clients',
            'employees',
            'transactions',
            'totalRevenues',
            'totalExpenses',
            'netIncome',
            'monthRevenues',
            'monthExpenses',
            'monthNet',
            'projectProfitability',
            'selectedYear',
            'selectedMonth',
            'payrollMonth',
            'availableYears',
            'arabicMonths',
            'monthCounts',
            'yearTotalCount',
            'monthlyPayrolls',
            'monthPayrollSummary',
            'annualPayrollsByUser',
            'annualGrandTotals'
        ));
    }

    public function storeTransaction(Request $request)
    {
        $user = Auth::user();
        if ($user->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'type' => 'required|in:revenue,expense,transfer',
            'amount' => 'required|numeric|min:0.5',
            'treasury_account_id' => 'required|exists:treasury_accounts,id',
            'accounting_category_id' => 'nullable|exists:accounting_categories,id',
            'payment_method' => 'required|string',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:500',
            'client_id' => 'nullable|exists:clients,id',
            'project_id' => 'nullable|exists:projects,id',
            'user_id' => 'nullable|exists:users,id',
            'reference_number' => 'nullable|string|max:100',
            'target_treasury_id' => 'nullable|required_if:type,transfer|exists:treasury_accounts,id',
        ]);

        DB::transaction(function () use ($validated, $user) {
            $transactionNumber = FinancialTransaction::generateNextNumber();

            $treasury = TreasuryAccount::findOrFail($validated['treasury_account_id']);

            if ($validated['type'] === 'revenue') {
                $treasury->increment('balance', $validated['amount']);
            } elseif ($validated['type'] === 'expense') {
                $treasury->decrement('balance', $validated['amount']);
            } elseif ($validated['type'] === 'transfer') {
                $treasury->decrement('balance', $validated['amount']);
                $targetTreasury = TreasuryAccount::findOrFail($validated['target_treasury_id']);
                $targetTreasury->increment('balance', $validated['amount']);
            }

            FinancialTransaction::create([
                'transaction_number' => $transactionNumber,
                'treasury_account_id' => $validated['treasury_account_id'],
                'accounting_category_id' => $validated['accounting_category_id'] ?? null,
                'type' => $validated['type'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'client_id' => $validated['client_id'] ?? null,
                'project_id' => $validated['project_id'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
                'created_by' => $user->id,
                'reference_number' => $validated['reference_number'] ?? null,
                'transaction_date' => $validated['transaction_date'],
                'description' => $validated['description'],
            ]);

            // Notify General Manager
            $typeLabel = match ($validated['type']) {
                'revenue' => 'إيراد جديد (+)',
                'expense' => 'مصروف جديد (-)',
                'transfer' => 'تحويل بين الخزائن (⇄)',
            };

            PlatformNotification::notifyGM(
                'accounting_entry',
                "قيد محاسبي جديد ({$typeLabel}) بواسطة {$user->name}",
                "قام {$user->role_name_arabic} {$user->name} بتسجيل قيد بقيمة ".number_format((float) $validated['amount'], 2)." ج.م عبر ({$treasury->name}) - {$validated['description']}",
                'receipt',
                '/accounting'
            );
        });

        return back()->with('success', 'تم تسجيل القيد المحاسبي وتحديث رصيد الحساب المالي بنجاح.');
    }

    public function storeTreasury(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:instapay,vodafone_cash,bank,cash',
            'account_number' => 'nullable|string|max:100',
            'balance' => 'required|numeric',
            'notes' => 'nullable|string',
        ]);

        TreasuryAccount::create($validated);

        return back()->with('success', 'تمت إضافة الحساب المالي / الخزينة بنجاح.');
    }

    public function storeCategory(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:revenue,expense',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        AccountingCategory::create($validated);

        return back()->with('success', 'تمت إضافة البند المحاسبي بنجاح.');
    }

    public function updateTransaction(Request $request, FinancialTransaction $transaction)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'type' => 'required|in:revenue,expense,transfer',
            'amount' => 'required|numeric|min:0.5',
            'treasury_account_id' => 'required|exists:treasury_accounts,id',
            'accounting_category_id' => 'nullable|exists:accounting_categories,id',
            'payment_method' => 'required|string|max:100',
            'transaction_date' => 'required|date',
            'description' => 'required|string|max:500',
            'reference_number' => 'nullable|string|max:100',
        ]);

        // Transfers move money between two treasuries; editing them in place would corrupt both balances.
        if ($transaction->type === 'transfer' || $validated['type'] === 'transfer') {
            return back()->withErrors(['transfer' => 'لا يمكن تعديل قيود التحويل بين الخزائن حفاظاً على دقة الأرصدة. سجّل تحويلاً عكسياً ثم أضف تحويلاً جديداً بالقيمة الصحيحة.']);
        }

        DB::transaction(function () use ($transaction, $validated) {
            // Reverse old balance effect
            $oldTreasury = TreasuryAccount::find($transaction->treasury_account_id);
            if ($oldTreasury) {
                if ($transaction->type === 'revenue') {
                    $oldTreasury->decrement('balance', $transaction->amount);
                } elseif ($transaction->type === 'expense') {
                    $oldTreasury->increment('balance', $transaction->amount);
                }
            }

            // Apply new balance effect
            $newTreasury = TreasuryAccount::findOrFail($validated['treasury_account_id']);
            if ($validated['type'] === 'revenue') {
                $newTreasury->increment('balance', $validated['amount']);
            } elseif ($validated['type'] === 'expense') {
                $newTreasury->decrement('balance', $validated['amount']);
            }

            $transaction->update($validated);
        });

        $actor = Auth::user();
        if (! $actor->isAdmin()) {
            PlatformNotification::notifyGM(
                'accounting_entry',
                "تعديل قيد محاسبي بواسطة {$actor->name}",
                "قام {$actor->role_name_arabic} {$actor->name} بتعديل القيد رقم {$transaction->transaction_number} بمبلغ ".number_format((float) $validated['amount'], 2)." ج.م - {$validated['description']}.",
                'pen-to-square',
                '/accounting'
            );
        }

        return back()->with('success', 'تم تعديل القيد المحاسبي وتحديث رصيد الخزينة بدقة.');
    }

    public function destroyTransaction(FinancialTransaction $transaction)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        if ($transaction->type === 'transfer') {
            return back()->withErrors(['transfer' => 'لا يمكن حذف قيد تحويل بين الخزائن تلقائياً حفاظاً على دقة الأرصدة. سجّل تحويلاً عكسياً بنفس القيمة.']);
        }

        $actor = Auth::user();
        $txnNum = $transaction->transaction_number;
        $txnAmt = (float) $transaction->amount;
        $txnDesc = $transaction->description;

        DB::transaction(function () use ($transaction) {
            $treasury = TreasuryAccount::find($transaction->treasury_account_id);
            if ($treasury) {
                if ($transaction->type === 'revenue') {
                    $treasury->decrement('balance', $transaction->amount);
                } elseif ($transaction->type === 'expense') {
                    $treasury->increment('balance', $transaction->amount);
                }
            }
            $transaction->delete();
        });

        if (! $actor->isAdmin()) {
            PlatformNotification::notifyGM(
                'accounting_entry',
                "حذف قيد محاسبي بواسطة {$actor->name}",
                "قام {$actor->role_name_arabic} {$actor->name} بحذف القيد رقم {$txnNum} بمبلغ ".number_format($txnAmt, 2)." ج.م ({$txnDesc}).",
                'trash',
                '/accounting'
            );
        }

        return back()->with('success', 'تم حذف القيد المحاسبي وعكس أثره على رصيد الخزينة بنجاح.');
    }

    public function updateTreasury(Request $request, TreasuryAccount $treasury)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'balance' => 'required|numeric',
            'account_number' => 'nullable|string|max:100',
        ]);

        $treasury->update($validated);

        return back()->with('success', 'تم تعديل بيانات الخزينة بنجاح.');
    }

    public function destroyTreasury(TreasuryAccount $treasury)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $treasury->delete();

        return back()->with('success', 'تم حذف الخزينة بنجاح.');
    }

    public function updateCategory(Request $request, AccountingCategory $category)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $category->update($validated);

        return back()->with('success', 'تم تعديل اسم البند المحاسبي بنجاح.');
    }

    public function destroyCategory(AccountingCategory $category)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $category->delete();

        return back()->with('success', 'تم حذف البند المحاسبي بنجاح.');
    }

    public function storePayroll(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        DatabaseSchemaAligner::alignPayrolls();

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'year' => 'required|integer|min:2020|max:2035',
            'month' => 'required|integer|min:1|max:12',
            'base_salary' => 'required|numeric|min:0',
            'worked_days' => 'required|integer|min:0|max:31',
            'bonuses' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,paid',
            'notes' => 'nullable|string|max:500',
        ]);

        $base = (float) $validated['base_salary'];
        $workedDays = (int) $validated['worked_days'];
        $bonuses = (float) ($validated['bonuses'] ?? 0);
        $deductions = (float) ($validated['deductions'] ?? 0);
        $earnedBase = $workedDays === 30 ? $base : round(($base / 30) * $workedDays, 2);
        $net = max(0, round($earnedBase + $bonuses - $deductions, 2));

        EmployeePayroll::updateOrCreate(
            [
                'user_id' => $validated['user_id'],
                'year' => $validated['year'],
                'month' => $validated['month'],
            ],
            [
                'base_salary' => $base,
                'worked_days' => (int) $validated['worked_days'],
                'bonuses' => $bonuses,
                'deductions' => $deductions,
                'net_salary' => $net,
                'status' => $validated['status'],
                'paid_at' => $validated['status'] === 'paid' ? Carbon::now() : null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]
        );

        $actor = Auth::user();
        if (! $actor->isAdmin()) {
            $empName = User::find($validated['user_id'])?->name ?? 'موظف';
            $statusAr = $validated['status'] === 'paid' ? 'تم الصرف' : 'قيد الانتظار';
            PlatformNotification::notifyGM(
                'payroll_updated',
                "تحديث راتب ({$empName}) بواسطة {$actor->name}",
                "قام {$actor->role_name_arabic} {$actor->name} بحفظ راتب [{$empName}] لشهر {$validated['month']}/{$validated['year']} بصافي ".number_format($net, 2)." ج.م ({$statusAr}).",
                'money-check-dollar',
                '/accounting'
            );
        }

        return back()->with('success', 'تم حفظ وتحديث راتب الموظف وحساب صافي المرتب الشهري والسنوي بنجاح.');
    }

    public function destroyPayroll(EmployeePayroll $payroll)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $payroll->delete();

        return back()->with('success', 'تم حذف سجل الراتب الشهري بنجاح.');
    }

    public function reports(Request $request)
    {
        $user = Auth::user();
        if ($user->isEmployee()) {
            abort(403);
        }

        $year = (int) $request->get('year', Carbon::now()->year);
        $month = $request->get('month', null);

        // Group revenues by category
        $revenueQuery = FinancialTransaction::with('category')
            ->where('type', 'revenue')
            ->whereYear('transaction_date', $year);

        $expenseQuery = FinancialTransaction::with('category')
            ->where('type', 'expense')
            ->whereYear('transaction_date', $year);

        if ($month) {
            $revenueQuery->whereMonth('transaction_date', $month);
            $expenseQuery->whereMonth('transaction_date', $month);
        }

        $revenuesByCategory = $revenueQuery->get()->groupBy('accounting_category_id');
        $expensesByCategory = $expenseQuery->get()->groupBy('accounting_category_id');

        $totalRev = (float) $revenueQuery->sum('amount');
        $totalExp = (float) $expenseQuery->sum('amount');
        $net = $totalRev - $totalExp;

        $categories = AccountingCategory::all()->keyBy('id');

        // Cash flow by payment method
        $byMethod = FinancialTransaction::whereYear('transaction_date', $year)
            ->select('payment_method', DB::raw('SUM(CASE WHEN type="revenue" THEN amount ELSE -amount END) as net_amount'))
            ->groupBy('payment_method')
            ->get();

        // 12-Month Annual Breakdown matching the Excel Sheet
        $monthNames = [
            1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
            5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
            9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
        ];

        $annualMatrix = [];
        $annualTotalRevenue = 0;
        $annualTotalExpense = 0;

        for ($m = 1; $m <= 12; $m++) {
            $mRev = (float) FinancialTransaction::where('type', 'revenue')
                ->whereYear('transaction_date', $year)
                ->whereMonth('transaction_date', $m)
                ->sum('amount');

            $mExp = (float) FinancialTransaction::where('type', 'expense')
                ->whereYear('transaction_date', $year)
                ->whereMonth('transaction_date', $m)
                ->sum('amount');

            $mNet = $mRev - $mExp;

            $annualTotalRevenue += $mRev;
            $annualTotalExpense += $mExp;

            $annualMatrix[$m] = [
                'month_num' => $m,
                'name' => $monthNames[$m],
                'revenue' => $mRev,
                'expense' => $mExp,
                'net' => $mNet,
            ];
        }

        $annualTotalNet = $annualTotalRevenue - $annualTotalExpense;

        return view('accounting.reports', compact(
            'year',
            'month',
            'revenuesByCategory',
            'expensesByCategory',
            'totalRev',
            'totalExp',
            'net',
            'categories',
            'byMethod',
            'annualMatrix',
            'annualTotalRevenue',
            'annualTotalExpense',
            'annualTotalNet'
        ));
    }

    /**
     * Export Transactions in exact Excel CSV Format matching the client's sheet
     */
    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        if ($user->isEmployee()) {
            abort(403);
        }

        $year = (int) $request->get('year', Carbon::now()->year);

        $revCols = ['بلان شهرية', 'تصوير ومونتاج', 'مونتاج', 'تصميمات', 'تصوير إعلانات ممولة', 'خدمات أخرى'];
        $expCols = ['راتب شهري', 'شحن إعلانات ممولة', 'نت', 'اشتراكات مواقع', 'مشتريات', 'صيانة وإصلاحات', 'انتقالات', 'نثريات', 'أخرى', 'تبرعات لله', 'مصاريف تحويل'];

        $filename = "Pariq_Accounting_Sheet_{$year}.csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($year, $revCols, $expCols) {
            $out = fopen('php://output', 'w');
            // Write UTF-8 BOM so Excel opens Arabic correctly
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

            $monthNames = [
                1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
                5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
                9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
            ];

            // 1. Sheet Header row 1
            fputcsv($out, array_merge(['التاريخ', 'اسم الموظف', 'البيان', 'الوارد'], array_fill(0, count($revCols) - 1, ''), ['اجمالي الوارد', 'اجمالي المنصرف', 'المنصرف'], array_fill(0, count($expCols) - 1, ''), ['الخزنة']));

            // 2. Sheet Sub-header row 2 with categories
            fputcsv($out, array_merge(['', '', ''], $revCols, ['', ''], $expCols, ['']));

            // Loop 12 months
            $yearMonthlyTotals = [];

            for ($m = 1; $m <= 12; $m++) {
                $txns = FinancialTransaction::with(['category', 'treasuryAccount', 'user'])
                    ->whereYear('transaction_date', $year)
                    ->whereMonth('transaction_date', $m)
                    ->orderBy('transaction_date', 'asc')
                    ->get();

                $mRevTotal = 0;
                $mExpTotal = 0;
                $mCategoryRevs = array_fill_keys($revCols, 0);
                $mCategoryExps = array_fill_keys($expCols, 0);

                foreach ($txns as $tx) {
                    $cName = $tx->category ? $tx->category->name : 'أخرى';
                    $rowRev = array_fill_keys($revCols, '');
                    $rowExp = array_fill_keys($expCols, '');
                    $totalRevRow = 0;
                    $totalExpRow = 0;

                    if ($tx->type === 'revenue') {
                        $colKey = in_array($cName, $revCols) ? $cName : 'خدمات أخرى';
                        $rowRev[$colKey] = $tx->amount;
                        $totalRevRow = $tx->amount;
                        $mRevTotal += $tx->amount;
                        $mCategoryRevs[$colKey] += $tx->amount;
                    } elseif ($tx->type === 'expense') {
                        $colKey = in_array($cName, $expCols) ? $cName : 'أخرى';
                        $rowExp[$colKey] = $tx->amount;
                        $totalExpRow = $tx->amount;
                        $mExpTotal += $tx->amount;
                        $mCategoryExps[$colKey] += $tx->amount;
                    }

                    $employeeName = $tx->user ? $tx->user->name : '';
                    $treasuryName = $tx->treasuryAccount ? $tx->treasuryAccount->name : '';

                    fputcsv($out, array_merge(
                        [$tx->transaction_date ? $tx->transaction_date->format('Y-m-d') : '', $employeeName, $tx->description],
                        array_values($rowRev),
                        [$totalRevRow, $totalExpRow],
                        array_values($rowExp),
                        [$treasuryName]
                    ));
                }

                // Month Total Row
                fputcsv($out, array_merge(
                    ["اجمالي شهر {$monthNames[$m]}", '', ''],
                    array_values($mCategoryRevs),
                    [$mRevTotal, $mExpTotal],
                    array_values($mCategoryExps),
                    ['']
                ));

                $yearMonthlyTotals[$m] = [
                    'name' => $monthNames[$m],
                    'revenue' => $mRevTotal,
                    'expense' => $mExpTotal,
                    'net' => $mRevTotal - $mExpTotal,
                ];
            }

            // Summary Annual Section at bottom
            fputcsv($out, []);
            fputcsv($out, ['', 'الشهر', 'الوارد', 'المنصرف', 'الباقي']);

            $grandRev = 0;
            $grandExp = 0;

            foreach ($yearMonthlyTotals as $ym) {
                fputcsv($out, ['', $ym['name'], $ym['revenue'], $ym['expense'], $ym['net']]);
                $grandRev += $ym['revenue'];
                $grandExp += $ym['expense'];
            }

            fputcsv($out, ['', 'الاجمالي', $grandRev, $grandExp, $grandRev - $grandExp]);

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
