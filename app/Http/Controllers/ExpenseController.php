<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\FinancialTransaction;
use App\Models\Project;
use App\Models\TreasuryAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function index()
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بالدخول لسجل المصروفات.');
        }

        $expenses = Expense::with(['project', 'creator'])
            ->latest('spent_at')
            ->paginate(15);

        $totalExpenses = Expense::sum('amount');
        $byCategory = [
            'ad_spend' => Expense::where('category', 'ad_spend')->sum('amount'),
            'software_tools' => Expense::where('category', 'software_tools')->sum('amount'),
            'freelancers' => Expense::where('category', 'freelancers')->sum('amount'),
            'equipment' => Expense::where('category', 'equipment')->sum('amount'),
            'office_rent' => Expense::where('category', 'office_rent')->sum('amount'),
            'other' => Expense::where('category', 'other')->sum('amount'),
        ];

        $projects = Project::where('status', 'in_progress')->get();

        return view('expenses.index', compact('expenses', 'totalExpenses', 'byCategory', 'projects'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتسجيل مصروفات.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string',
            'amount' => 'required|numeric|min:0.1',
            'payment_method' => 'required|string',
            'project_id' => 'nullable|exists:projects,id',
            'spent_at' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['expense_date'] = $validated['spent_at'];

        \App\Support\DatabaseSchemaAligner::alignExpenses();
        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('expenses');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        $expense = Expense::create($validated);

        // Sync to FinancialTransaction so /accounting and /dashboard reflect recorded expenses immediately
        try {
            $mainTreasury = TreasuryAccount::where('is_active', true)->first();
            if ($mainTreasury) {
                $mainTreasury->decrement('balance', $expense->amount);
            }
            FinancialTransaction::create([
                'transaction_number' => FinancialTransaction::generateNextNumber(),
                'treasury_account_id' => $mainTreasury?->id,
                'type' => 'expense',
                'amount' => $expense->amount,
                'payment_method' => $expense->payment_method,
                'project_id' => $expense->project_id,
                'created_by' => Auth::id(),
                'transaction_date' => $expense->spent_at?->format('Y-m-d') ?? now()->toDateString(),
                'description' => $expense->title.(! empty($expense->notes) ? ' - '.$expense->notes : ''),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Expense FinancialTransaction sync failed: '.$e->getMessage());
        }

        return back()->with('success', 'تم تسجيل المصروف بنجاح.');
    }

    public function destroy(Expense $expense)
    {
        if (Auth::user()->isEmployee()) {
            abort(403);
        }

        $expense->delete();

        return back()->with('success', 'تم حذف بند المصروف بنجاح.');
    }
}
