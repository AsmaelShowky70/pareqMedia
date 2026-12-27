<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\PlatformNotification;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        \App\Support\DatabaseSchemaAligner::alignTasks();
        \App\Support\DatabaseSchemaAligner::alignSiteSettings();

        $user = Auth::user();
        if ($user->isAccountant()) {
            abort(403, 'صلاحية المحاسب المالي مقتصرة على لوحة الحسابات والكاشير والمصروفات.');
        }

        $selectedYear = (int) $request->get('year', Carbon::now()->year);
        $selectedMonthParam = $request->get('month', (string) Carbon::now()->month);
        $selectedMonth = $selectedMonthParam === 'all' ? 'all' : max(1, min(12, (int) $selectedMonthParam));

        $baseQuery = Task::with(['assignee', 'client', 'project', 'creator']);

        // 1. Employee Isolation: Employees ONLY see their own assigned tasks in their specialty
        if ($user->isEmployee()) {
            $baseQuery->where('assigned_to', $user->id);
            if (! empty($user->department)) {
                $baseQuery->where('department', $user->department);
            }
        }
        // 2. Content Creator Isolation: ONLY tasks assigned to them OR tasks they themselves created for team members
        elseif ($user->isContentCreator()) {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)
                    ->orWhere('created_by', $user->id);
            });
            if ($request->filled('assigned_to')) {
                $baseQuery->where('assigned_to', $request->assigned_to);
            }
        }
        // 3. Department Manager Isolation: ONLY their own department
        elseif (! $user->isAdmin() && $user->role === User::ROLE_MANAGER) {
            $baseQuery->where(function ($q) use ($user) {
                if (! empty($user->department)) {
                    $q->where('department', $user->department)
                        ->orWhere('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                } else {
                    $q->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                }
            });
            if ($request->filled('assigned_to')) {
                $baseQuery->where('assigned_to', $request->assigned_to);
            }
        }
        // 4. Admin / General Manager: Sees all, can filter by assignee
        elseif ($request->filled('assigned_to')) {
            $baseQuery->where('assigned_to', $request->assigned_to);
        }

        if ($request->filled('status')) {
            $selectedStatus = (string) $request->status;
            $matchedKeys = [$selectedStatus];

            // Semantically match legacy + custom status keys (e.g. 'in_progress' + custom 'جاري العمل')
            $inProgressKeys = Task::getInProgressStatusKeys();
            $completedKeys = Task::getCompletedStatusKeys();
            $cancelledKeys = Task::getCancelledStatusKeys();

            if (in_array($selectedStatus, $inProgressKeys, true)) {
                $matchedKeys = array_merge($matchedKeys, $inProgressKeys);
            } elseif (in_array($selectedStatus, $completedKeys, true)) {
                $matchedKeys = array_merge($matchedKeys, $completedKeys);
            } elseif (in_array($selectedStatus, $cancelledKeys, true)) {
                $matchedKeys = array_merge($matchedKeys, $cancelledKeys);
            } else {
                // Also match any default/custom status sharing the same Arabic label (e.g. 'لم يبدأ' / 'لم تبدأ')
                $allStatuses = array_merge(Task::getDefaultStatuses(), Task::getStatuses());
                $targetLabel = mb_strtolower(trim((string) ($allStatuses[$selectedStatus]['name'] ?? '')));
                if ($targetLabel !== '') {
                    foreach ($allStatuses as $sKey => $sMeta) {
                        $lbl = mb_strtolower(trim((string) ($sMeta['name'] ?? '')));
                        if ($lbl === $targetLabel
                            || (str_contains($targetLabel, 'لم يبد') && str_contains($lbl, 'لم تبد'))
                            || (str_contains($targetLabel, 'لم تبد') && str_contains($lbl, 'لم يبد'))
                        ) {
                            $matchedKeys[] = $sKey;
                        }
                    }
                }
            }

            $baseQuery->whereIn('status', array_values(array_unique($matchedKeys)));
        }

        if ($request->filled('department') && ! $user->isEmployee()) {
            $baseQuery->where('department', $request->department);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhere('location_address', 'like', "%{$search}%");
            });
        }

        // Compute per-month task counts for the selected year (using delivery_deadline or created_at)
        $yearTasksForCounts = (clone $baseQuery)
            ->where(function ($q) use ($selectedYear) {
                $q->whereYear('delivery_deadline', $selectedYear)
                    ->orWhere(function ($q2) use ($selectedYear) {
                        $q2->whereNull('delivery_deadline')->whereYear('created_at', $selectedYear);
                    });
            })
            ->get(['id', 'delivery_deadline', 'created_at']);

        $monthCounts = array_fill(1, 12, 0);
        foreach ($yearTasksForCounts as $yt) {
            $dateRef = $yt->delivery_deadline ?? $yt->created_at;
            if ($dateRef) {
                $m = (int) Carbon::parse($dateRef)->month;
                if (isset($monthCounts[$m])) {
                    $monthCounts[$m]++;
                }
            }
        }
        $yearTotalCount = $yearTasksForCounts->count();

        // Filter tasks by selected year & month
        $query = clone $baseQuery;
        $query->where(function ($q) use ($selectedYear, $selectedMonth) {
            $q->where(function ($q1) use ($selectedYear, $selectedMonth) {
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

        $tasks = $query->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'not_started' THEN 2 WHEN 'not_worked' THEN 3 WHEN 'on_leave' THEN 4 WHEN 'completed' THEN 5 ELSE 6 END")
            ->orderBy('delivery_deadline', 'asc')
            ->get();

        // Calculate exact monthly internet data consumption (download & upload in MB & GB)
        $totalDownloadMb = (float) $tasks->sum(fn ($t) => (float) ($t->download_size_mb ?? 0));
        $totalUploadMb = (float) $tasks->sum(fn ($t) => (float) ($t->upload_size_mb ?? 0));
        $downloadSummary = Task::formatDataSizeSummary($totalDownloadMb);
        $uploadSummary = Task::formatDataSizeSummary($totalUploadMb);
        $combinedSummary = Task::formatDataSizeSummary($totalDownloadMb + $totalUploadMb);

        // Assignable team members (employees, content creators, and department managers)
        $employees = User::where('is_active', true)
            ->whereIn('role', [User::ROLE_EMPLOYEE, User::ROLE_CONTENT_CREATOR, User::ROLE_MANAGER])
            ->orderBy('name')
            ->get();
        $clients = Client::orderBy('name')->get();

        // Filter projects by Content Creator isolation
        $projectsQuery = Project::where('status', 'in_progress');
        if ($user->isContentCreator()) {
            $projectsQuery->where('content_creator_id', $user->id);
        }
        $projects = $projectsQuery->orderBy('title')->get();

        $statuses = Task::getStatuses();
        $departments = Task::getDepartments();
        $colorPresets = Task::getColorPresets();
        $arabicMonths = Task::getArabicMonths();
        $availableYears = range(Carbon::now()->year - 1, Carbon::now()->year + 2);
        $viewMode = $request->get('view', 'list'); // default to 'list' or 'kanban'

        return view('tasks.index', compact(
            'tasks',
            'employees',
            'clients',
            'projects',
            'statuses',
            'departments',
            'colorPresets',
            'arabicMonths',
            'selectedYear',
            'selectedMonth',
            'availableYears',
            'monthCounts',
            'yearTotalCount',
            'totalDownloadMb',
            'totalUploadMb',
            'downloadSummary',
            'uploadSummary',
            'combinedSummary',
            'viewMode',
            'user'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validStatuses = array_keys(Task::getStatuses());

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'assigned_to' => 'required|exists:users,id',
            'department' => 'required|string|max:100',
            'status' => ['required', Rule::in($validStatuses)],
            'delivery_deadline' => 'nullable|date',
            'daily_delivery_deadline' => 'nullable|string|max:255',
            'material_link' => 'nullable|string',
            'delivery_link' => 'nullable|string',
            'notes' => 'nullable|string',
            'priority' => 'required|in:low,medium,high,urgent',
            'client_id' => 'nullable|exists:clients,id',
            'project_id' => 'nullable|exists:projects,id',
            // Video Editing Data Usage (MB / GB)
            'download_size_value' => 'nullable|numeric|min:0',
            'download_size_unit' => 'nullable|in:mb,gb',
            'upload_size_value' => 'nullable|numeric|min:0',
            'upload_size_unit' => 'nullable|in:mb,gb',
            // Photographer Location fields
            'location_address' => 'nullable|string|max:500',
            'location_map_url' => 'nullable|string|max:1000',
            'location_lat' => 'nullable|numeric|between:-90,90',
            'location_lng' => 'nullable|numeric|between:-180,180',
            'geofence_radius_meters' => 'nullable|integer|min:20|max:1000',
        ]);

        // Convert download / upload size into exact MB
        $validated['download_size_mb'] = $this->convertToMb($request->input('download_size_value'), $request->input('download_size_unit', 'mb'));
        $validated['upload_size_mb'] = $this->convertToMb($request->input('upload_size_value'), $request->input('upload_size_unit', 'mb'));
        unset($validated['download_size_value'], $validated['download_size_unit'], $validated['upload_size_value'], $validated['upload_size_unit']);

        // Content creator verification: if project specified, must belong to them
        if ($user->isContentCreator() && ! empty($validated['project_id'])) {
            $proj = Project::findOrFail($validated['project_id']);
            if ($proj->content_creator_id !== $user->id) {
                abort(403, 'غير مصرح لك بإضافة مهام لمشروع غير مسند إليك.');
            }
        }

        $validated['created_by'] = $user->id;

        if (in_array($validated['status'], Task::getCompletedStatusKeys(), true)) {
            $validated['completed_at'] = Carbon::now();
        }

        \App\Support\DatabaseSchemaAligner::alignTasks();
        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('tasks');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        $task = Task::create($validated);

        // Notify Assigned Employee
        PlatformNotification::send(
            $task->assigned_to,
            'task_assigned',
            "مهمة جديدة: {$task->title}",
            "قام {$user->name} بتكليفك بمهمة جديدة في قسم {$task->department_arabic}",
            'list-check',
            '/dashboard'
        );

        // Always Notify General Manager
        PlatformNotification::notifyGM(
            'task_created',
            "إنشاء مهمة جديدة: {$task->title}",
            "قام {$user->name} بتكليف الموظف ".($task->assignee->name ?? '').' بمهمة جديدة. موعد التسليم: '.($task->delivery_deadline ? $task->delivery_deadline->format('Y-m-d') : 'مفتوح'),
            'list-check',
            '/tasks'
        );

        return back()->with('success', 'تم إنشاء المهمة بنجاح وتعيين الموظف ومواعيد التسليم وإرسال الإشعارات.');
    }

    public function update(Request $request, Task $task)
    {
        $user = Auth::user();

        // Check permission if employee
        if ($user->isEmployee() && $task->assigned_to !== $user->id) {
            abort(403, 'غير مسموح لك بتعديل مهمة غير مسندة إليك.');
        }

        // Check permission if Content Creator
        if ($user->isContentCreator()) {
            $isOwn = $task->assigned_to === $user->id || $task->created_by === $user->id;
            if (! $isOwn) {
                abort(403, 'غير مسموح لك بتعديل مهام لم تقم بإنشائها وليست مسندة إليك.');
            }
        }

        $validStatuses = array_keys(Task::getStatuses());

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'assigned_to' => 'sometimes|required|exists:users,id',
            'department' => 'sometimes|required|string|max:100',
            'status' => ['sometimes', 'required', Rule::in($validStatuses)],
            'delivery_deadline' => 'nullable|date',
            'daily_delivery_deadline' => 'nullable|string|max:255',
            'material_link' => 'nullable|string',
            'delivery_link' => 'nullable|string',
            'notes' => 'nullable|string',
            'priority' => 'sometimes|required|in:low,medium,high,urgent',
            'client_id' => 'nullable|exists:clients,id',
            'project_id' => 'nullable|exists:projects,id',
            // Video Editing Data Usage (MB / GB)
            'download_size_value' => 'nullable|numeric|min:0',
            'download_size_unit' => 'nullable|in:mb,gb',
            'upload_size_value' => 'nullable|numeric|min:0',
            'upload_size_unit' => 'nullable|in:mb,gb',
            'location_address' => 'nullable|string|max:500',
            'location_map_url' => 'nullable|string|max:1000',
            'location_lat' => 'nullable|numeric|between:-90,90',
            'location_lng' => 'nullable|numeric|between:-180,180',
            'geofence_radius_meters' => 'nullable|integer|min:20|max:1000',
        ]);

        if ($request->has('download_size_value')) {
            $validated['download_size_mb'] = $this->convertToMb($request->input('download_size_value'), $request->input('download_size_unit', 'mb'));
        }
        if ($request->has('upload_size_value')) {
            $validated['upload_size_mb'] = $this->convertToMb($request->input('upload_size_value'), $request->input('upload_size_unit', 'mb'));
        }
        unset($validated['download_size_value'], $validated['download_size_unit'], $validated['upload_size_value'], $validated['upload_size_unit']);

        $previousStatus = $task->status;
        $completedKeys = Task::getCompletedStatusKeys();
        $wasCompleted = in_array($previousStatus, $completedKeys, true);
        $isNowCompleted = $wasCompleted;
        if (isset($validated['status'])) {
            $isNowCompleted = in_array($validated['status'], $completedKeys, true);
            if ($isNowCompleted && ! $wasCompleted) {
                $validated['completed_at'] = Carbon::now();
            } elseif (! $isNowCompleted) {
                $validated['completed_at'] = null;
            }
        }

        $previousDeliveryLink = trim((string) ($task->delivery_link ?? ''));
        $newDeliveryLink = array_key_exists('delivery_link', $validated)
            ? trim((string) ($validated['delivery_link'] ?? ''))
            : $previousDeliveryLink;
        $deliveryLinkAddedOrUpdated = $newDeliveryLink !== '' && $newDeliveryLink !== $previousDeliveryLink;

        \App\Support\DatabaseSchemaAligner::alignTasks();
        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('tasks');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        $task->update($validated);

        $this->notifyTaskStatusOrDelivery($task->fresh(['project']), $user, $previousStatus, $deliveryLinkAddedOrUpdated);

        return back()->with('success', 'تم تحديث بيانات المهمة بنجاح.');
    }

    public function updateStatus(Request $request, Task $task)
    {
        $user = Auth::user();
        $validStatuses = array_keys(Task::getStatuses());

        $validated = $request->validate([
            'status' => ['required', Rule::in($validStatuses)],
        ]);

        $previousStatus = $task->status;
        $completedKeys = Task::getCompletedStatusKeys();
        $isNowCompleted = in_array($validated['status'], $completedKeys, true);
        $completedAt = $isNowCompleted ? Carbon::now() : null;

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $completedAt,
        ]);

        $this->notifyTaskStatusOrDelivery($task->fresh(['project']), $user, $previousStatus, false);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $task->status,
                'status_label' => $task->status_label,
            ]);
        }

        return back()->with('success', "تم تغيير حالة المهمة إلى: {$task->status_label}");
    }

    /**
     * Send GM & supervisor notifications whenever a non-admin team member
     * starts working on a task (جاري العمل), changes its status, completes it, or attaches a delivery link.
     */
    private function notifyTaskStatusOrDelivery(Task $task, User $actor, ?string $previousStatus, bool $deliveryLinkChanged): void
    {
        $statusChanged = $previousStatus !== null && $previousStatus !== $task->status;
        if (! $statusChanged && ! $deliveryLinkChanged) {
            return;
        }

        $completedKeys = Task::getCompletedStatusKeys();
        $inProgressKeys = Task::getInProgressStatusKeys();
        $becameCompleted = $statusChanged && in_array($task->status, $completedKeys, true) && ! in_array($previousStatus, $completedKeys, true);
        $becameInProgress = $statusChanged && in_array($task->status, $inProgressKeys, true) && ! in_array($previousStatus, $inProgressKeys, true);

        $roleLabel = $actor->role_name_arabic;
        $hasLink = ! empty($task->delivery_link);

        if ($becameCompleted && $hasLink) {
            $type = 'task_delivered';
            $icon = 'circle-check';
            $title = "تسليم وإنجاز مهمة من {$actor->name}";
            $body = "قام {$roleLabel} {$actor->name} بتسليم المهمة [{$task->title}] وتحديث حالتها إلى ({$task->status_label}) مع إرفاق رابط التسليم.";
        } elseif ($becameCompleted) {
            $type = 'task_delivered';
            $icon = 'circle-check';
            $title = "إنجاز مهمة من {$actor->name}";
            $body = "قام {$roleLabel} {$actor->name} بتحديث حالة المهمة [{$task->title}] إلى ({$task->status_label}).";
        } elseif ($becameInProgress) {
            $type = 'task_started';
            $icon = 'play';
            $title = "بدء العمل على مهمة بواسطة {$actor->name}";
            $body = "قام {$roleLabel} {$actor->name} ببدء العمل وتغيير حالة المهمة [{$task->title}] إلى ({$task->status_label}).";
        } elseif ($deliveryLinkChanged) {
            $type = 'task_delivered';
            $icon = 'link';
            $title = "إرفاق رابط تسليم من {$actor->name}";
            $body = "قام {$roleLabel} {$actor->name} بإرفاق رابط تسليم للمهمة [{$task->title}].";
        } else {
            $type = 'task_status_changed';
            $icon = 'arrows-rotate';
            $title = "تغيير حالة مهمة بواسطة {$actor->name}";
            $body = "قام {$roleLabel} {$actor->name} بتغيير حالة المهمة [{$task->title}] إلى ({$task->status_label}).";
        }

        // Notify project Content Creator / task creator if different from actor and not an admin
        $supervisorId = null;
        if ($task->project && $task->project->content_creator_id && (int) $task->project->content_creator_id !== (int) $actor->id) {
            $supervisorId = (int) $task->project->content_creator_id;
        } elseif ($task->created_by && (int) $task->created_by !== (int) $actor->id) {
            $creatorUser = User::find($task->created_by);
            if ($creatorUser && ! $creatorUser->isAdmin()) {
                $supervisorId = (int) $task->created_by;
            }
        }

        if ($supervisorId) {
            PlatformNotification::send(
                $supervisorId,
                $type,
                $title,
                $body,
                $icon,
                '/tasks'
            );
        }

        // Always notify General Manager(s) when a non-admin updates/starts/delivers a task
        if (! $actor->isAdmin()) {
            PlatformNotification::notifyGM(
                $type,
                $title,
                $body,
                $icon,
                '/tasks'
            );
        }
    }

    public function deliver(Request $request, Task $task)
    {
        $user = Auth::user();
        if ($user->isEmployee() && $task->assigned_to !== $user->id) {
            abort(403);
        }

        $rawLink = trim((string) $request->input('delivery_link', ''));
        if ($rawLink !== '' && ! preg_match('/^https?:\/\//i', $rawLink)) {
            $request->merge(['delivery_link' => 'https://'.$rawLink]);
        }

        $validated = $request->validate([
            'delivery_link' => 'required|url',
            'notes' => 'nullable|string',
            'download_size_value' => 'nullable|numeric|min:0',
            'download_size_unit' => 'nullable|in:mb,gb',
            'upload_size_value' => 'nullable|numeric|min:0',
            'upload_size_unit' => 'nullable|in:mb,gb',
        ]);

        \App\Support\DatabaseSchemaAligner::alignTasks();

        $activeStatuses = array_keys(Task::getStatuses());
        $completedStatusKey = Task::STATUS_COMPLETED;
        if (! in_array($completedStatusKey, $activeStatuses, true)) {
            foreach (Task::getCompletedStatusKeys() as $candidateKey) {
                if (in_array($candidateKey, $activeStatuses, true)) {
                    $completedStatusKey = $candidateKey;
                    break;
                }
            }
        }

        $updatePayload = [
            'delivery_link' => $validated['delivery_link'],
            'notes' => ($task->notes ?? '')."\n[تسليم بواسطة {$user->name} - ".Carbon::now()->format('Y-m-d H:i').']: '.($validated['notes'] ?? 'تم إرفاق رابط التسليم'),
            'status' => $completedStatusKey,
            'completed_at' => Carbon::now(),
        ];

        if ($request->filled('download_size_value')) {
            $updatePayload['download_size_mb'] = $this->convertToMb($request->input('download_size_value'), $request->input('download_size_unit', 'mb'));
        }
        if ($request->filled('upload_size_value')) {
            $updatePayload['upload_size_mb'] = $this->convertToMb($request->input('upload_size_value'), $request->input('upload_size_unit', 'mb'));
        }

        $task->update($updatePayload);

        // 1. Notify Assigning Content Creator (if exists)
        if ($task->project && $task->project->content_creator_id) {
            PlatformNotification::send(
                $task->project->content_creator_id,
                'task_delivered',
                "تم تسليم المهمة: {$task->title}",
                "قام الموظف {$user->name} بتسليم وإنجاز المهمة وإرفاق الرابط.",
                'cloud-arrow-up',
                '/tasks'
            );
        } elseif ($task->created_by && $task->created_by !== $user->id) {
            PlatformNotification::send(
                $task->created_by,
                'task_delivered',
                "تم تسليم المهمة: {$task->title}",
                "قام الموظف {$user->name} بتسليم المهمة وإرفاق رابط التسليم.",
                'cloud-arrow-up',
                '/tasks'
            );
        }

        // 2. Always Notify General Manager
        PlatformNotification::notifyGM(
            'task_delivered',
            "تسليم مهمة من الموظف {$user->name}",
            "تم تسليم المهمة [{$task->title}] بنجاح، رابط العمل متاح للاعتماد.",
            'circle-check',
            '/tasks'
        );

        return back()->with('success', 'رائع! تم تسليم العمل وإرفاق الرابط واعتماد إنجاز المهمة وإرسال الإشعارات للمدير وصانع المحتوى.');
    }

    // =========================================================================
    // PHOTOGRAPHER FIELD TRACKING & GEOFENCING ATTENDANCE (بصمة حضور المصور)
    // =========================================================================

    /**
     * 1. Photographer accepts task and starts moving to shoot site
     */
    public function photographerAccept(Request $request, Task $task)
    {
        $user = Auth::user();
        if ($task->assigned_to !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $task->update([
            'photographer_accepted_at' => Carbon::now(),
            'photographer_start_lat' => $validated['lat'] ?? null,
            'photographer_start_lng' => $validated['lng'] ?? null,
            'attendance_status' => 'on_the_way',
            'status' => Task::STATUS_IN_PROGRESS,
        ]);

        $locationName = $task->location_address ?? 'الموقع المحدد';

        // Notify Content Creator (if assigned)
        if ($task->project && $task->project->content_creator_id) {
            PlatformNotification::send(
                $task->project->content_creator_id,
                'photographer_started',
                'المصور استلم المهمة وبدأ التحرك',
                "المصور {$user->name} استلم مهمة التصوير [{$task->title}] وبدأ التحرك إلى [{$locationName}].",
                'person-walking',
                '/tasks'
            );
        }

        // Notify General Manager
        PlatformNotification::notifyGM(
            'photographer_started',
            "تحرك المصور: {$user->name}",
            "استلم مهمة التصوير [{$task->title}] وبدأ التحرك إلى [{$locationName}].",
            'person-walking',
            '/tasks'
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم استلام المهمة وبدء التحرك بنجاح، وتم إرسال الإشعار لصانع المحتوى والمدير العام.',
                'status' => 'on_the_way',
            ]);
        }

        return back()->with('success', 'تم استلام المهمة وبدء التحرك بنجاح وتم إشعار الإدارة.');
    }

    /**
     * 2. Geofence Attendance Check-in (بصمة الحضور بالموقع)
     */
    public function photographerCheckin(Request $request, Task $task)
    {
        $user = Auth::user();
        if ($task->assigned_to !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'override_reason' => 'nullable|string|max:255',
        ]);

        $currentLat = (float) $validated['lat'];
        $currentLng = (float) $validated['lng'];

        $targetLat = (float) ($task->location_lat ?? 0);
        $targetLng = (float) ($task->location_lng ?? 0);
        $allowedRadius = (int) ($task->geofence_radius_meters ?? 100);

        $distanceMeters = 0;
        $withinGeofence = false;

        if ($targetLat != 0 && $targetLng != 0) {
            $distanceMeters = (int) round($this->calculateHaversineDistance($currentLat, $currentLng, $targetLat, $targetLng));
            $withinGeofence = ($distanceMeters <= $allowedRadius);
        } else {
            // Target coordinates not pre-configured, attendance accepted with current coords
            $withinGeofence = true;
            $distanceMeters = 0;
        }

        // Allow manager override or valid override reason
        if (! $withinGeofence && empty($validated['override_reason']) && ! $user->isAdmin()) {
            $msg = "أنت حالياً على بعد {$distanceMeters} متر من موقع التصوير. يجب أن تكون على مسافة {$allowedRadius} متر أو أقل لتسجيل بصمة الحضور.";
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'distance' => $distanceMeters,
                    'allowed_radius' => $allowedRadius,
                    'message' => $msg,
                ], 422);
            }

            return back()->with('error', $msg);
        }

        $task->update([
            'photographer_arrived_at' => Carbon::now(),
            'photographer_arrival_lat' => $currentLat,
            'photographer_arrival_lng' => $currentLng,
            'photographer_arrival_distance_meters' => $distanceMeters,
            'attendance_status' => 'checked_in',
        ]);

        $locationName = $task->location_address ?? 'الموقع';

        // Notify Content Creator
        if ($task->project && $task->project->content_creator_id) {
            PlatformNotification::send(
                $task->project->content_creator_id,
                'photographer_arrived',
                'بصمة حضور: وصل المصور لموقع التصوير',
                "المصور {$user->name} وصل إلى موقع التصوير [{$locationName}] وسجل بصمة الحضور بنجاح (المسافة: {$distanceMeters} متر).",
                'location-dot',
                '/tasks'
            );
        }

        // Notify General Manager
        PlatformNotification::notifyGM(
            'photographer_arrived',
            "بصمة حضور مصور: {$user->name}",
            "وصل المصور إلى موقع التصوير [{$locationName}] وسجل بصمة الحضور بنجاح (المسافة: {$distanceMeters} متر).",
            'location-dot',
            '/tasks'
        );

        $successMsg = "ممتاز! تم تسجيل بصمة الحضور بنجاح في موقع التصوير (المسافة: {$distanceMeters} متر). ابدأ جلستك الآن بالتوفيق!";

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'distance' => $distanceMeters,
                'message' => $successMsg,
                'status' => 'checked_in',
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * 3. Photographer delivers shoot footage / photos
     */
    public function photographerDeliver(Request $request, Task $task)
    {
        $user = Auth::user();
        if ($task->assigned_to !== $user->id && ! $user->isAdmin()) {
            abort(403);
        }

        $rawLink = trim((string) $request->input('delivery_link', ''));
        if ($rawLink !== '' && ! preg_match('/^https?:\/\//i', $rawLink)) {
            $request->merge(['delivery_link' => 'https://'.$rawLink]);
        }

        $validated = $request->validate([
            'delivery_link' => 'required|url',
            'notes' => 'nullable|string',
        ]);

        $activeStatuses = array_keys(Task::getStatuses());
        $completedStatusKey = Task::STATUS_COMPLETED;
        if (! in_array($completedStatusKey, $activeStatuses, true)) {
            foreach (Task::getCompletedStatusKeys() as $candidateKey) {
                if (in_array($candidateKey, $activeStatuses, true)) {
                    $completedStatusKey = $candidateKey;
                    break;
                }
            }
        }

        $task->update([
            'delivery_link' => $validated['delivery_link'],
            'notes' => ($task->notes ?? '')."\n[تسليم مصور - ".Carbon::now()->format('Y-m-d H:i').']: '.($validated['notes'] ?? 'تم رفع وتسليم ملفات وماتريال جلسة التصوير'),
            'attendance_status' => 'shoot_completed',
            'status' => $completedStatusKey,
            'completed_at' => Carbon::now(),
        ]);

        // Notify Content Creator
        if ($task->project && $task->project->content_creator_id) {
            PlatformNotification::send(
                $task->project->content_creator_id,
                'shoot_completed',
                'تم إنهاء التصوير وتسليم الماتريال',
                "المصور {$user->name} أنهى جلسة التصوير وسلم الماتريال لمهمة [{$task->title}].",
                'camera',
                '/tasks'
            );
        }

        // Notify General Manager
        PlatformNotification::notifyGM(
            'shoot_completed',
            "إنهاء جلسة تصوير: {$user->name}",
            "تم تسليم صور وماتريال المهمة [{$task->title}].",
            'camera',
            '/tasks'
        );

        return back()->with('success', 'رائع جداً! تم تسجيل تسليم جلسة التصوير وإنهاء المهمة وإشعار صانع المحتوى والمدير العام.');
    }

    public function destroy(Task $task)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بحذف المهام.');
        }

        if (Auth::user()->isContentCreator()) {
            $isOwn = $task->project && $task->project->content_creator_id === Auth::id();
            if (! $isOwn && $task->created_by !== Auth::id()) {
                abort(403, 'غير مصرح لك بحذف مهام خاصة بصانع محتوى آخر.');
            }
        }

        $task->delete();

        return back()->with('success', 'تم حذف المهمة بنجاح.');
    }

    // =========================================================================
    // DYNAMIC TASK OPTIONS MANAGEMENT (STATUSES & DEPARTMENTS)
    // =========================================================================

    public function storeStatusOption(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتعديل قوائم الحالات.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:80',
            'color_preset' => 'nullable|string',
        ]);

        \App\Support\DatabaseSchemaAligner::alignSiteSettings();
        $statuses = Task::getStatuses();
        $presets = Task::getColorPresets();
        $preset = $presets[$validated['color_preset'] ?? 'blue'] ?? $presets['blue'];

        $baseKey = Str::slug($validated['name'], '_');
        if (empty($baseKey)) {
            $baseKey = 'status_'.substr(md5($validated['name'].microtime()), 0, 8);
        }
        $key = $baseKey;
        $i = 1;
        while (isset($statuses[$key])) {
            $key = $baseKey.'_'.$i++;
        }

        $statuses[$key] = [
            'name' => trim($validated['name']),
            'color' => $preset['color'],
            'badge' => $preset['badge'],
        ];

        SiteSetting::set('task_statuses_config', json_encode($statuses, JSON_UNESCAPED_UNICODE));
        Task::clearOptionCaches();

        return back()->with('success', "تمت إضافة الحالة الجديدة ({$validated['name']}) بنجاح.");
    }

    public function updateStatusOption(Request $request, string $key)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتعديل الحالات.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:80',
        ]);

        $statuses = Task::getStatuses();
        if (isset($statuses[$key])) {
            $statuses[$key]['name'] = trim($validated['name']);
            SiteSetting::set('task_statuses_config', json_encode($statuses, JSON_UNESCAPED_UNICODE));
            Task::clearOptionCaches();

            return back()->with('success', "تم تعديل اسم الحالة إلى ({$validated['name']}) بنجاح.");
        }

        return back()->with('error', 'الحالة غير موجودة.');
    }

    public function destroyStatusOption(string $key)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بحذف الحالات.');
        }

        $statuses = Task::getStatuses();
        if (count($statuses) <= 1) {
            return back()->with('error', 'لا يمكن حذف آخر حالة متبقية في النظام.');
        }

        if (isset($statuses[$key])) {
            $removedName = $statuses[$key]['name'] ?? $key;
            unset($statuses[$key]);
            SiteSetting::set('task_statuses_config', json_encode($statuses, JSON_UNESCAPED_UNICODE));
            Task::clearOptionCaches();

            return back()->with('success', "تم حذف الحالة ({$removedName}) بنجاح.");
        }

        return back()->with('error', 'الحالة غير موجودة.');
    }

    public function storeDepartmentOption(Request $request)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتعديل قوائم الأقسام.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        \App\Support\DatabaseSchemaAligner::alignSiteSettings();
        $departments = Task::getDepartments();

        $baseKey = Str::slug($validated['name'], '_');
        if (empty($baseKey)) {
            $baseKey = 'dept_'.substr(md5($validated['name'].microtime()), 0, 8);
        }
        $key = $baseKey;
        $i = 1;
        while (isset($departments[$key])) {
            $key = $baseKey.'_'.$i++;
        }

        $departments[$key] = trim($validated['name']);

        SiteSetting::set('task_departments_config', json_encode($departments, JSON_UNESCAPED_UNICODE));
        Task::clearOptionCaches();

        return back()->with('success', "تمت إضافة القسم الجديد ({$validated['name']}) بنجاح.");
    }

    public function updateDepartmentOption(Request $request, string $key)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتعديل الأقسام.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $departments = Task::getDepartments();
        if (isset($departments[$key])) {
            $departments[$key] = trim($validated['name']);
            SiteSetting::set('task_departments_config', json_encode($departments, JSON_UNESCAPED_UNICODE));
            Task::clearOptionCaches();

            return back()->with('success', "تم تعديل اسم القسم إلى ({$validated['name']}) بنجاح.");
        }

        return back()->with('error', 'القسم غير موجود.');
    }

    public function destroyDepartmentOption(string $key)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بحذف الأقسام.');
        }

        $departments = Task::getDepartments();
        if (count($departments) <= 1) {
            return back()->with('error', 'لا يمكن حذف آخر قسم متبقي في النظام.');
        }

        if (isset($departments[$key])) {
            $removedName = $departments[$key];
            unset($departments[$key]);
            SiteSetting::set('task_departments_config', json_encode($departments, JSON_UNESCAPED_UNICODE));
            Task::clearOptionCaches();

            return back()->with('success', "تم حذف القسم ({$removedName}) بنجاح.");
        }

        return back()->with('error', 'القسم غير موجود.');
    }

    /**
     * Convert numeric size + unit ('mb' or 'gb') to exact megabytes (1 GB = 1024 MB).
     */
    private function convertToMb($value, ?string $unit): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $num = (float) $value;
        if ($num < 0) {
            return null;
        }

        return strtolower((string) $unit) === 'gb'
            ? round($num * 1024, 2)
            : round($num, 2);
    }

    /**
     * Haversine formula to calculate distance in meters between two lat/lng coordinates.
     */
    private function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // in meters

        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDelta / 2) * sin($lonDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }
}
