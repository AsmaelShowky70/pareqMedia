<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientInstallment;
use App\Models\ContentPlan;
use App\Models\FinancialTransaction;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Task;
use App\Models\TreasuryAccount;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $completedKeys = Task::getCompletedStatusKeys();
        $inProgressKeys = Task::getInProgressStatusKeys();
        $cancelledKeys = Task::getCancelledStatusKeys();
        $pendingKeys = Task::getPendingStatusKeys();

        // =====================================================================
        // 1. Employee Dashboard (Privacy Mode)
        // =====================================================================
        if ($user->isEmployee()) {
            $myTasksQuery = Task::with(['project', 'client'])
                ->where('assigned_to', $user->id);
            if (! empty($user->department)) {
                $myTasksQuery->where('department', $user->department);
            }
            $myTasks = $myTasksQuery
                ->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'not_started' THEN 2 WHEN 'on_leave' THEN 3 WHEN 'completed' THEN 4 ELSE 5 END")
                ->orderBy('delivery_deadline', 'asc')
                ->get();

            $todayTasks = $myTasks->filter(function ($t) use ($completedKeys, $cancelledKeys) {
                return ! empty($t->daily_delivery_deadline)
                    && ! in_array($t->status, $completedKeys, true)
                    && ! in_array($t->status, $cancelledKeys, true);
            });

            // Photography field tasks for this user
            $photographyTasks = $myTasks->filter(function ($t) {
                return ! empty($t->location_address) || $t->department === 'video';
            });

            $completedCount = $myTasks->whereIn('status', $completedKeys)->count();
            $inProgressCount = $myTasks->whereIn('status', $inProgressKeys)->count();
            $notStartedCount = $myTasks->whereIn('status', $pendingKeys)->count();

            return view('dashboard.employee', compact(
                'user',
                'myTasks',
                'todayTasks',
                'photographyTasks',
                'completedCount',
                'inProgressCount',
                'notStartedCount'
            ));
        }

        // =====================================================================
        // 2. Content Creator Dashboard (Strict Team & Projects Isolation)
        // =====================================================================
        if ($user->isContentCreator()) {
            $myProjects = Project::where('content_creator_id', $user->id)
                ->with(['client', 'tasks.assignee'])
                ->latest()
                ->get();

            $activeProjectsCount = $myProjects->where('status', 'in_progress')->count();
            $deliveredProjectsCount = $myProjects->where('status', 'delivered')->count();
            $completedProjectsCount = $myProjects->where('status', 'completed')->count();

            // Tasks strictly assigned to this Content Creator OR created by them
            $creatorTasks = Task::with(['assignee', 'client', 'project'])
                ->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                })
                ->orderBy('delivery_deadline', 'asc')
                ->get();

            $taskCounts = [
                'not_started' => $creatorTasks->whereIn('status', $pendingKeys)->count(),
                'in_progress' => $creatorTasks->whereIn('status', $inProgressKeys)->count(),
                'completed' => $creatorTasks->whereIn('status', $completedKeys)->count(),
                'total' => $creatorTasks->count(),
            ];

            // Photographer tasks under this creator's supervision
            $photographerTasks = $creatorTasks->filter(function ($t) {
                return ! empty($t->location_address) || $t->department === 'video';
            });

            // Projects waiting for GM decision
            $pendingGMAprovalProjects = $myProjects->where('status', 'delivered')->where('gm_approval_status', 'pending');

            // Today's scheduled posts for this creator
            $todayContentPlans = ContentPlan::with('client')
                ->accessibleBy($user)
                ->whereDate('publish_date', Carbon::today())
                ->get();

            return view('dashboard.creator', compact(
                'user',
                'myProjects',
                'activeProjectsCount',
                'deliveredProjectsCount',
                'completedProjectsCount',
                'creatorTasks',
                'taskCounts',
                'photographerTasks',
                'pendingGMAprovalProjects',
                'todayContentPlans'
            ));
        }

        // =====================================================================
        // 2.5 Accountant Dashboard (Dedicated Financial & Cashier Control Panel)
        // =====================================================================
        if ($user->isAccountant()) {
            $totalRevenue = (float) FinancialTransaction::where('type', 'revenue')->sum('amount');
            $totalExpenses = (float) FinancialTransaction::where('type', 'expense')->sum('amount');
            $netProfit = $totalRevenue - $totalExpenses;

            $treasuries = TreasuryAccount::where('is_active', true)->orderBy('id')->get();
            $treasuryBalance = (float) $treasuries->sum('balance');

            $todayRevenue = (float) FinancialTransaction::where('type', 'revenue')
                ->where(function ($q) {
                    $q->whereDate('transaction_date', Carbon::today())
                        ->orWhere(function ($q2) {
                            $q2->whereNull('transaction_date')->whereDate('created_at', Carbon::today());
                        });
                })
                ->sum('amount');

            $todayExpenses = (float) FinancialTransaction::where('type', 'expense')
                ->where(function ($q) {
                    $q->whereDate('transaction_date', Carbon::today())
                        ->orWhere(function ($q2) {
                            $q2->whereNull('transaction_date')->whereDate('created_at', Carbon::today());
                        });
                })
                ->sum('amount');

            $monthRevenue = (float) FinancialTransaction::where('type', 'revenue')
                ->whereYear('transaction_date', Carbon::now()->year)
                ->whereMonth('transaction_date', Carbon::now()->month)
                ->sum('amount');

            $monthExpenses = (float) FinancialTransaction::where('type', 'expense')
                ->whereYear('transaction_date', Carbon::now()->year)
                ->whereMonth('transaction_date', Carbon::now()->month)
                ->sum('amount');

            $monthNet = $monthRevenue - $monthExpenses;

            $recentTransactions = FinancialTransaction::with(['treasuryAccount', 'category', 'client'])
                ->latest('transaction_date')
                ->latest('id')
                ->take(10)
                ->get();

            $approachingInstallments = ClientInstallment::with(['client', 'project'])
                ->where('status', 'pending')
                ->where('due_date', '<=', Carbon::now()->addDays(7))
                ->orderBy('due_date', 'asc')
                ->take(8)
                ->get();

            $todayCashierCount = \App\Models\Payment::whereDate('created_at', Carbon::today())->count();
            $todayCashierTotal = (float) \App\Models\Payment::whereDate('created_at', Carbon::today())->sum('amount');

            return view('dashboard.accountant', compact(
                'user',
                'totalRevenue',
                'totalExpenses',
                'netProfit',
                'treasuries',
                'treasuryBalance',
                'todayRevenue',
                'todayExpenses',
                'monthRevenue',
                'monthExpenses',
                'monthNet',
                'recentTransactions',
                'approachingInstallments',
                'todayCashierCount',
                'todayCashierTotal'
            ));
        }

        // =====================================================================
        // 3. Admin / General Manager (صاحب الشركة / المدير العام) Full ERP Dashboard
        // =====================================================================
        $totalRevenue = (float) FinancialTransaction::where('type', 'revenue')->sum('amount');
        $totalExpenses = (float) FinancialTransaction::where('type', 'expense')->sum('amount');
        $netProfit = $totalRevenue - $totalExpenses;

        $treasuryBalance = (float) TreasuryAccount::where('is_active', true)->sum('balance');

        $activeProjectsCount = Project::where('status', 'in_progress')->count();
        $totalClientsCount = Client::count();

        // Projects submitted by Content Creators waiting for GM approval!
        $projectsPendingGMApproval = Project::with(['contentCreator', 'client', 'tasks'])
            ->where('status', 'delivered')
            ->where('gm_approval_status', 'pending')
            ->latest('submitted_to_gm_at')
            ->get();

        // Approaching / Overdue Client Installments
        $approachingInstallments = ClientInstallment::with(['client', 'project'])
            ->where('status', 'pending')
            ->where('due_date', '<=', Carbon::now()->addDays(3))
            ->orderBy('due_date', 'asc')
            ->take(6)
            ->get();

        // Field Photographers live activity
        $hasAttendanceStatus = Schema::hasColumn('tasks', 'attendance_status');
        if ($hasAttendanceStatus) {
            $activePhotographerTasks = Task::with(['assignee', 'project', 'client'])
                ->whereIn('attendance_status', ['on_the_way', 'checked_in'])
                ->latest('photographer_accepted_at')
                ->get();
        } else {
            $activePhotographerTasks = collect();
        }

        // Task statistics across all company (supports custom statuses)
        $completedTasksCount = Task::whereIn('status', $completedKeys)->count();
        $inProgressTasksCount = Task::whereIn('status', $inProgressKeys)->count();
        $remainingTasksCount = Task::whereIn('status', $pendingKeys)->count();

        $hasDeliveryDeadline = Schema::hasColumn('tasks', 'delivery_deadline');
        $overdueTasksCount = 0;
        if ($hasDeliveryDeadline) {
            $overdueTasksCount = Task::whereNotIn('status', array_merge($completedKeys, $cancelledKeys))
                ->whereNotNull('delivery_deadline')
                ->whereDate('delivery_deadline', '<', Carbon::today())
                ->count();
        }

        $taskCounts = [
            'not_started' => $remainingTasksCount,
            'in_progress' => $inProgressTasksCount,
            'completed' => $completedTasksCount,
            'remaining' => $remainingTasksCount,
            'overdue' => $overdueTasksCount,
            'cancelled' => Task::whereIn('status', $cancelledKeys)->count(),
            'on_leave' => Task::where('status', 'on_leave')->count(),
            'total' => Task::count(),
        ];

        // Daily Income & Collections (تحصيلات اليوم الفعلية من سجل الحسابات)
        $todayRevenue = (float) FinancialTransaction::where('type', 'revenue')
            ->where(function ($q) {
                $q->whereDate('transaction_date', Carbon::today())
                    ->orWhere(function ($q2) {
                        $q2->whereNull('transaction_date')->whereDate('created_at', Carbon::today());
                    });
            })
            ->sum('amount');

        // Daily Target: 5,000 ج.م or scaled to monthly revenue
        $dailyTarget = 5000;
        if ($totalRevenue > 30000) {
            $dailyTarget = max(5000, round(($totalRevenue / 25)));
        }

        $dailyIncomeRate = $dailyTarget > 0 ? min(100, round(($todayRevenue / $dailyTarget) * 100)) : 0;

        // Weekly Income & Revenue (تحصيلات الأسبوع الفعلية من سجل الحسابات)
        $startOfWeek = Carbon::now()->startOfWeek(Carbon::SATURDAY);
        $weeklyRevenue = (float) FinancialTransaction::where('type', 'revenue')
            ->where(function ($q) use ($startOfWeek) {
                $q->whereDate('transaction_date', '>=', $startOfWeek->toDateString())
                    ->orWhere(function ($q2) use ($startOfWeek) {
                        $q2->whereNull('transaction_date')->where('created_at', '>=', $startOfWeek);
                    });
            })
            ->sum('amount');

        // Weekly Target: 25,000 ج.م or scaled
        $weeklyTarget = 25000;
        if ($totalRevenue > 30000) {
            $weeklyTarget = max(25000, round(($totalRevenue / 2)));
        }

        $weeklyIncomeRate = $weeklyTarget > 0 ? min(100, round(($weeklyRevenue / $weeklyTarget) * 100)) : 0;

        // Daily Progress Completion Rate (نسبة الإنجاز الحقيقية تتغير ديناميكياً بكل مهمة يتم إنجازها)
        $hasDailyDeadline = Schema::hasColumn('tasks', 'daily_delivery_deadline');
        if ($hasDailyDeadline) {
            $totalDailyTasks = Task::whereNotNull('daily_delivery_deadline')->count();
            $completedDailyTasks = Task::whereNotNull('daily_delivery_deadline')->whereIn('status', $completedKeys)->count();
            if ($totalDailyTasks > 0) {
                $dailyCompletionRate = round(($completedDailyTasks / $totalDailyTasks) * 100);
            } else {
                $dailyCompletionRate = $taskCounts['total'] > 0 ? round(($completedTasksCount / $taskCounts['total']) * 100) : 0;
            }
        } else {
            $dailyCompletionRate = $taskCounts['total'] > 0 ? round(($completedTasksCount / $taskCounts['total']) * 100) : 0;
        }

        // Department Task Distribution (باند توزيع المهام حسب القسم)
        $departmentDistribution = [
            'video' => Task::whereIn('department', ['video', 'editing'])->count(),
            'design' => Task::where('department', 'design')->count(),
            'marketing' => Task::where('department', 'marketing')->count(),
            'content' => Task::where('department', 'content')->count(),
            'dev' => Task::where('department', 'management')->count(),
            'other' => Task::whereNotIn('department', ['video', 'editing', 'design', 'marketing', 'content', 'management'])->orWhereNull('department')->count(),
        ];
        $totalDeptTasks = array_sum($departmentDistribution) ?: 1;

        // Employee Task Distribution (باند توزيع المهام حسب الموظف)
        $activeStatusKeys = array_merge($inProgressKeys, $pendingKeys);
        $employeesWorkload = User::where('is_active', true)
            ->withCount([
                'tasks',
                'tasks as completed_count' => fn ($q) => $q->whereIn('status', $completedKeys),
                'tasks as active_count' => fn ($q) => $q->whereIn('status', $activeStatusKeys),
            ])
            ->take(8)
            ->get();

        // Recent System Activities Timeline (باند أحدث النشاطات)
        $recentActivities = Task::with(['assignee', 'project'])
            ->latest('updated_at')
            ->take(6)
            ->get();

        // Today's urgent/active tasks
        $urgentQuery = Task::with(['assignee', 'client', 'project'])
            ->whereIn('status', $activeStatusKeys);
        if ($hasDeliveryDeadline) {
            $urgentQuery->orderBy('delivery_deadline', 'asc');
        } else {
            $urgentQuery->latest();
        }
        $urgentTasks = $urgentQuery->take(6)->get();

        // Recent revenue transactions (synced with /accounting)
        $recentPayments = FinancialTransaction::with(['client', 'treasuryAccount'])
            ->where('type', 'revenue')
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        // Recent inquiries
        $recentInquiries = Inquiry::latest()->take(4)->get();

        // Today's scheduled content across all agency
        $todayContentPlans = ContentPlan::with(['client', 'contentCreator'])
            ->whereDate('publish_date', Carbon::today())
            ->get();

        return view('dashboard.index', compact(
            'user',
            'totalRevenue',
            'totalExpenses',
            'netProfit',
            'treasuryBalance',
            'activeProjectsCount',
            'totalClientsCount',
            'projectsPendingGMApproval',
            'approachingInstallments',
            'activePhotographerTasks',
            'todayContentPlans',
            'taskCounts',
            'dailyCompletionRate',
            'todayRevenue',
            'dailyTarget',
            'dailyIncomeRate',
            'weeklyRevenue',
            'weeklyTarget',
            'weeklyIncomeRate',
            'departmentDistribution',
            'totalDeptTasks',
            'employeesWorkload',
            'recentActivities',
            'urgentTasks',
            'recentPayments',
            'recentInquiries'
        ));
    }
}
