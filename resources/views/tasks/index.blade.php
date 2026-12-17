@extends('layouts.app')

@section('title', 'إدارة المهام وسير العمل اليومي')
@section('page_title', 'محرك إدارة المهام والعمليات اليومية')
@section('page_subtitle', 'توزيع المهام على 12 شهراً، متابعة المونتاج وحجم الداتا، التصوير، والتصاميم')

@section('content')
@php
    $currentMonthName = $selectedMonth === 'all' ? 'السنة كاملة' : ($arabicMonths[$selectedMonth] ?? '');
@endphp

<div class="space-y-5 pt-2" x-data="{
    createModalOpen: false,
    editModalOpen: false,
    optionsModalOpen: false,
    selectedTask: null,
    createDept: '{{ array_key_first($departments) ?? 'editing' }}',
    editDept: 'editing',
    editAssignedTo: '',
    editStatus: 'in_progress',
    editDownloadVal: '',
    editDownloadUnit: 'mb',
    editUploadVal: '',
    editUploadUnit: 'mb',
    viewMode: '{{ $viewMode }}',
    departmentsMap: {{ Js::from($departments) }},
    isEditingDept(deptKey) {
        if (!deptKey) return false;
        if (deptKey === 'editing') return true;
        const label = (this.departmentsMap[deptKey] || deptKey).toLowerCase();
        return label.includes('مونتاج') || label.includes('edit') || label.includes('montage');
    },
    openEditModal(task) {
        this.selectedTask = task;
        this.editDept = task.department || 'editing';
        this.editAssignedTo = task.assigned_to ? String(task.assigned_to) : '';
        this.editStatus = task.status || 'in_progress';
        if (task.download_size_mb !== null && task.download_size_mb !== '' && parseFloat(task.download_size_mb) > 0) {
            const dMb = parseFloat(task.download_size_mb);
            if (dMb >= 1024) {
                this.editDownloadVal = parseFloat((dMb / 1024).toFixed(2));
                this.editDownloadUnit = 'gb';
            } else {
                this.editDownloadVal = parseFloat(dMb.toFixed(2));
                this.editDownloadUnit = 'mb';
            }
        } else {
            this.editDownloadVal = '';
            this.editDownloadUnit = 'mb';
        }
        if (task.upload_size_mb !== null && task.upload_size_mb !== '' && parseFloat(task.upload_size_mb) > 0) {
            const uMb = parseFloat(task.upload_size_mb);
            if (uMb >= 1024) {
                this.editUploadVal = parseFloat((uMb / 1024).toFixed(2));
                this.editUploadUnit = 'gb';
            } else {
                this.editUploadVal = parseFloat(uMb.toFixed(2));
                this.editUploadUnit = 'mb';
            }
        } else {
            this.editUploadVal = '';
            this.editUploadUnit = 'mb';
        }
        this.editModalOpen = true;
    }
}">

    @if(Auth::user()->isAdmin())
    <!-- Task Distribution Banner for General Manager -->
    <div class="bg-gradient-to-r from-brand-card via-brand-purple to-brand-card border border-brand-yellow/30 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-brand-yellow/20 text-brand-gold flex items-center justify-center text-lg">
                <i class="fa-solid fa-people-arrows"></i>
            </div>
            <div>
                <h3 class="text-xs font-black text-white">لوحة توزيع وإسناد المهام اليومية على فريق العمل</h3>
                <p class="text-[11px] font-bold text-gray-300">تابع العمل شهراً بشهر، وتحكم في الأقسام والحالات، واحسب استهلاك الداتا للمونتاج بدقة.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <button @click="optionsModalOpen = true" type="button"
                    class="px-3.5 py-2 rounded-xl bg-brand-purple hover:bg-brand-hover border border-brand-gold/40 text-brand-gold font-black text-xs transition flex items-center gap-1.5 shadow whitespace-nowrap">
                <i class="fa-solid fa-sliders"></i>
                <span>إدارة الأقسام والحالات</span>
            </button>
            <button @click="createModalOpen = true" type="button"
                    class="px-4 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black text-xs transition flex items-center gap-1.5 shadow whitespace-nowrap">
                <i class="fa-solid fa-plus-circle"></i>
                <span>توزيع مهمة جديدة لموظف</span>
            </button>
        </div>
    </div>
    @elseif(Auth::user()->isContentCreator())
    <!-- Task Banner for Content Creator -->
    <div class="bg-gradient-to-r from-blue-950/40 via-brand-card to-brand-card border border-blue-500/30 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-blue-500/20 text-blue-300 flex items-center justify-center text-lg">
                <i class="fa-solid fa-user-tie"></i>
            </div>
            <div>
                <h3 class="text-xs font-black text-white">إدارة وتوزيع مهام فريق صانع المحتوى</h3>
                <p class="text-[11px] font-bold text-gray-300">أنت تشاهد مهام مشاريعك الخاصة مقسمة على 12 شهراً مع تتبع التسليمات والداتا.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <button @click="optionsModalOpen = true" type="button"
                    class="px-3.5 py-2 rounded-xl bg-brand-purple hover:bg-brand-hover border border-blue-400/40 text-blue-200 font-black text-xs transition flex items-center gap-1.5 shadow whitespace-nowrap">
                <i class="fa-solid fa-sliders"></i>
                <span>إدارة الأقسام والحالات</span>
            </button>
            <button @click="createModalOpen = true" type="button"
                    class="px-4 py-2 rounded-xl bg-gradient-to-l from-brand-amber to-brand-yellow text-brand-dark font-black text-xs transition flex items-center gap-1.5 shadow whitespace-nowrap">
                <i class="fa-solid fa-plus-circle"></i>
                <span>تكليف موظف بمهمة جديدة</span>
            </button>
        </div>
    </div>
    @endif

    <!-- 12 MONTHS TIMELINE BAR (تقسيم المهام على 12 شهر) -->
    <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-4 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-brand-yellow/15 text-brand-gold flex items-center justify-center">
                    <i class="fa-regular fa-calendar-days"></i>
                </span>
                <div>
                    <h3 class="text-xs font-black text-white">الأرشيف الشهري للمهام (12 شهراً) — {{ $currentMonthName }} {{ $selectedYear }}</h3>
                    <p class="text-[11px] font-bold text-gray-400">اختر الشهر لعرض كل الشغل أو فلترته بالموظف أو القسم مع إجمالي استهلاك الداتا للشهر</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <!-- Year Selector -->
                <form method="GET" action="{{ route('tasks.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <input type="hidden" name="month" value="{{ $selectedMonth }}">
                    @if(request('assigned_to'))<input type="hidden" name="assigned_to" value="{{ request('assigned_to') }}">@endif
                    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                    @if(request('department'))<input type="hidden" name="department" value="{{ request('department') }}">@endif
                    @if(request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
                    <label class="text-xs font-bold text-gray-300">السنة:</label>
                    <select name="year" onchange="this.form.submit()"
                            class="bg-brand-purple border border-brand-border rounded-xl text-xs font-bold text-white py-1.5 px-3 focus:outline-none focus:border-brand-gold">
                        @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ $selectedYear == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </form>

                <!-- All Months Toggle -->
                <a href="{{ route('tasks.index', array_merge(request()->query(), ['year' => $selectedYear, 'month' => 'all'])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-black transition border flex items-center gap-1.5 {{ $selectedMonth === 'all' ? 'bg-brand-yellow text-brand-dark border-brand-yellow shadow' : 'bg-brand-purple text-gray-200 border-brand-border hover:border-brand-gold' }}">
                    <span>كل السنة</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black {{ $selectedMonth === 'all' ? 'bg-brand-dark/20 text-brand-dark' : 'bg-brand-dark/70 text-brand-gold' }}">{{ $yearTotalCount }}</span>
                </a>
            </div>
        </div>

        <!-- 12 Months Grid -->
        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-12 gap-2">
            @foreach($arabicMonths as $mNum => $mName)
            @php
                $isSelectedMonth = ($selectedMonth !== 'all' && (int) $selectedMonth === $mNum);
                $mCount = $monthCounts[$mNum] ?? 0;
            @endphp
            <a href="{{ route('tasks.index', array_merge(request()->query(), ['year' => $selectedYear, 'month' => $mNum])) }}"
               class="px-2 py-2 rounded-xl border text-center transition flex flex-col items-center justify-center gap-1 {{ $isSelectedMonth ? 'bg-gradient-to-b from-brand-yellow to-brand-amber text-brand-dark border-brand-yellow shadow-md scale-[1.02]' : 'bg-brand-purple/70 text-gray-200 border-brand-border hover:border-brand-gold/60 hover:bg-brand-purple' }}">
                <span class="text-[10px] font-black opacity-80">شهر {{ $mNum }}</span>
                <span class="text-xs font-black leading-tight">{{ $mName }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $isSelectedMonth ? 'bg-brand-dark/20 text-brand-dark' : ($mCount > 0 ? 'bg-brand-yellow/20 text-brand-gold' : 'bg-brand-dark/50 text-gray-400') }}">
                    {{ $mCount }}
                </span>
            </a>
            @endforeach
        </div>
    </div>

    <!-- Filter & Actions Bar -->
    <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">

        <!-- Filters Form -->
        <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-center gap-2.5 flex-1">
            <input type="hidden" name="view" :value="viewMode">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">

            <!-- Search box -->
            <div class="relative min-w-[200px] flex-1 sm:flex-initial">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="بحث في المهام أو الموقع..."
                       class="w-full pl-3 pr-8 py-2 bg-brand-purple border border-brand-border rounded-xl text-xs font-bold text-white placeholder-gray-400 focus:outline-none focus:border-brand-gold">
                <i class="fa-solid fa-magnifying-glass absolute right-2.5 top-2.5 text-gray-400 text-xs"></i>
            </div>

            @if(!Auth::user()->isEmployee())
            <!-- Assignee Filter -->
            <select name="assigned_to" onchange="this.form.submit()"
                    class="bg-brand-purple border border-brand-border rounded-xl text-xs font-bold text-white py-2 px-3 focus:outline-none focus:border-brand-gold">
                <option value="">جميع الموظفين</option>
                @foreach($employees as $emp)
                <option value="{{ $emp->id }}" {{ request('assigned_to') == $emp->id ? 'selected' : '' }}>
                    {{ $emp->name }} ({{ $emp->job_title }})
                </option>
                @endforeach
            </select>
            @endif

            <!-- Status Filter (Dynamic) -->
            <select name="status" onchange="this.form.submit()"
                    class="bg-brand-purple border border-brand-border rounded-xl text-xs font-bold text-white py-2 px-3 focus:outline-none focus:border-brand-gold">
                <option value="">جميع الحالات</option>
                @foreach($statuses as $key => $st)
                <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $st['name'] }}</option>
                @endforeach
            </select>

            @if(!Auth::user()->isEmployee())
            <!-- Department Filter (Dynamic) -->
            <select name="department" onchange="this.form.submit()"
                    class="bg-brand-purple border border-brand-border rounded-xl text-xs font-bold text-white py-2 px-3 focus:outline-none focus:border-brand-gold">
                <option value="">جميع الأقسام</option>
                @foreach($departments as $deptKey => $deptName)
                <option value="{{ $deptKey }}" {{ request('department') == $deptKey ? 'selected' : '' }}>{{ $deptName }}</option>
                @endforeach
            </select>
            @endif

            @if(request()->anyFilled(['search', 'assigned_to', 'status', 'department']))
            <a href="{{ route('tasks.index', ['view' => $viewMode, 'year' => $selectedYear, 'month' => $selectedMonth]) }}" class="text-xs font-bold text-amber-300 hover:text-white px-2 py-1">
                <i class="fa-solid fa-rotate-left ml-1"></i>إعادة ضبط
            </a>
            @endif
        </form>

        <!-- View switcher & New Task Button -->
        <div class="flex items-center gap-2.5 self-end lg:self-auto">
            <!-- View toggles -->
            <div class="p-1 rounded-xl bg-brand-purple border border-brand-border flex items-center gap-1">
                <button type="button"
                        @click="viewMode = 'list'; window.location.href='{{ route('tasks.index', array_merge(request()->query(), ['view' => 'list', 'year' => $selectedYear, 'month' => $selectedMonth])) }}'"
                        :class="viewMode === 'list' ? 'bg-brand-yellow text-brand-dark font-black' : 'text-gray-300 font-bold hover:text-white'"
                        class="px-2.5 py-1 rounded-lg text-xs transition flex items-center gap-1.5">
                    <i class="fa-solid fa-list"></i>
                    <span>جدول</span>
                </button>

                <button type="button"
                        @click="viewMode = 'kanban'; window.location.href='{{ route('tasks.index', array_merge(request()->query(), ['view' => 'kanban', 'year' => $selectedYear, 'month' => $selectedMonth])) }}'"
                        :class="viewMode === 'kanban' ? 'bg-brand-yellow text-brand-dark font-black' : 'text-gray-300 font-bold hover:text-white'"
                        class="px-2.5 py-1 rounded-lg text-xs transition flex items-center gap-1.5">
                    <i class="fa-solid fa-table-columns"></i>
                    <span>كانبان</span>
                </button>
            </div>

            @if(!Auth::user()->isEmployee())
            <button @click="createModalOpen = true"
                    type="button"
                    class="px-4 py-2 rounded-xl bg-gradient-to-l from-brand-amber to-brand-yellow text-brand-dark font-black text-xs hover:brightness-110 transition flex items-center gap-2 shadow-md">
                <i class="fa-solid fa-plus"></i>
                <span>مهمة جديدة</span>
            </button>
            @endif
        </div>

    </div>

    <!-- 1. KANBAN BOARD VIEW -->
    <div x-show="viewMode === 'kanban'" class="overflow-x-auto pb-4">
        <div class="flex gap-4 min-w-[1250px]">
            @foreach($statuses as $statusKey => $statusData)
            @php
                $columnTasks = $tasks->where('status', $statusKey);
            @endphp
            <div class="flex-1 min-w-[230px] bg-brand-card/70 border border-brand-border rounded-2xl flex flex-col max-h-[800px] overflow-hidden">

                <!-- Column Header -->
                <div class="p-3.5 border-b border-brand-border/80 flex items-center justify-between bg-brand-purple/50">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $statusData['color'] }}"></span>
                        <h3 class="text-xs font-black text-white">{{ $statusData['name'] }}</h3>
                    </div>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-black bg-brand-dark/80 text-white">
                        {{ $columnTasks->count() }}
                    </span>
                </div>

                <!-- Column Task Cards -->
                <div class="flex-1 p-3 space-y-3 overflow-y-auto">
                    @forelse($columnTasks as $task)
                    @php $urg = $task->urgency_info; @endphp
                    <div class="p-3.5 rounded-xl bg-brand-purple/70 border-2 {{ $urg['border_class'] }} transition shadow space-y-2.5 group">

                        <!-- Header / Urgency Dot / Dept -->
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="text-gray-200 font-bold">
                                <i class="fa-solid fa-layer-group text-[9px] ml-1 text-brand-gold"></i>
                                {{ $task->department_arabic }}
                            </span>

                            <!-- Urgency badge -->
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black border {{ $urg['badge_class'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $urg['dot_color'] }}"></span>
                                <span>{{ $urg['color_name'] }}</span>
                            </span>
                        </div>

                        <!-- Title -->
                        <h4 class="text-xs font-black text-white leading-relaxed group-hover:text-brand-gold transition-colors">
                            {{ $task->title }}
                        </h4>

                        <!-- Client / Project -->
                        @if($task->client)
                        <div class="text-[11px] text-brand-gold font-bold flex items-center gap-1">
                            <i class="fa-solid fa-building text-[10px]"></i>
                            <span>{{ $task->client->name }}</span>
                            @if($task->project)
                            <span class="text-gray-300 font-bold">({{ $task->project->title }})</span>
                            @endif
                        </div>
                        @endif

                        <!-- Video Editing Data Sizes (Download / Upload) -->
                        @if($task->isEditingDepartment() && ($task->download_size_mb > 0 || $task->upload_size_mb > 0))
                        <div class="grid grid-cols-2 gap-1.5 text-[10px] font-black">
                            <div class="px-2 py-1 rounded-lg bg-red-950/70 border border-red-500/40 text-amber-300 flex items-center justify-between">
                                <span>تنزيل:</span>
                                <span>{{ \App\Models\Task::formatDataSize($task->download_size_mb) }}</span>
                            </div>
                            <div class="px-2 py-1 rounded-lg bg-sky-950/70 border border-sky-500/40 text-sky-300 flex items-center justify-between">
                                <span>رفع:</span>
                                <span>{{ \App\Models\Task::formatDataSize($task->upload_size_mb) }}</span>
                            </div>
                        </div>
                        @endif

                        <!-- Photographer Location & Attendance status badge -->
                        @if($task->location_address)
                        <div class="p-2 rounded-lg bg-indigo-950/40 border border-indigo-500/30 text-[10px] space-y-1 font-bold">
                            <div class="flex items-center gap-1 text-indigo-300">
                                <i class="fa-solid fa-map-pin"></i>
                                <span class="truncate">{{ $task->location_address }}</span>
                            </div>
                            <div class="flex items-center justify-between text-gray-200">
                                <span>حالة الحضور:</span>
                                <span class="{{ $task->attendance_status === 'checked_in' ? 'text-emerald-400' : 'text-amber-400' }}">
                                    {{ $task->attendance_status_arabic }}
                                </span>
                            </div>
                        </div>
                        @endif

                        <!-- Daily Delivery Deadline -->
                        @if($task->daily_delivery_deadline)
                        <div class="p-1.5 rounded-lg bg-amber-500/10 border border-amber-500/20 text-[10px] text-amber-300 flex items-center gap-1.5 font-bold">
                            <i class="fa-regular fa-clock"></i>
                            <span class="truncate">اليومية: {{ $task->daily_delivery_deadline }}</span>
                        </div>
                        @endif

                        <!-- Materials & Delivery Links -->
                        <div class="pt-2 border-t border-brand-border/40 flex items-center justify-between text-[11px]">
                            <div class="flex items-center gap-2">
                                @if($task->material_link)
                                <a href="{{ $task->material_link }}" target="_blank" title="لينك الماتريال الخام" class="text-blue-400 hover:text-blue-300">
                                    <i class="fa-brands fa-google-drive"></i>
                                </a>
                                @endif

                                @if($task->delivery_link)
                                <a href="{{ $task->delivery_link }}" target="_blank" title="لينك التسليم المعتمد" class="text-emerald-400 hover:text-emerald-300">
                                    <i class="fa-solid fa-link"></i>
                                </a>
                                @endif
                            </div>

                            <!-- Assignee -->
                            <div class="flex items-center gap-1.5">
                                <span class="text-[11px] text-white font-bold">{{ $task->assignee->name ?? 'غير مسند' }}</span>
                                <div class="w-5 h-5 rounded-full bg-brand-yellow/20 text-brand-gold font-black flex items-center justify-center text-[9px]">
                                    {{ mb_substr($task->assignee->name ?? 'U', 0, 1) }}
                                </div>
                            </div>
                        </div>

                        <!-- Card Action Dropdown -->
                        <div class="pt-2 border-t border-brand-border/30 flex items-center justify-between">
                            <form method="POST" action="{{ route('tasks.status', $task->id) }}">
                                @csrf
                                <select name="status" onchange="this.form.submit()"
                                        class="bg-brand-dark border border-brand-border rounded text-[10px] font-bold text-white py-0.5 px-1.5 focus:outline-none">
                                    @foreach($statuses as $k => $st)
                                    <option value="{{ $k }}" {{ $task->status === $k ? 'selected' : '' }}>نقل إلى: {{ $st['name'] }}</option>
                                    @endforeach
                                </select>
                            </form>

                            <div class="flex items-center gap-1">
                                <button @click="openEditModal({{ Js::from($task) }})"
                                        type="button" class="text-gray-300 hover:text-brand-gold p-1 text-xs" title="تعديل">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>

                                @if(!Auth::user()->isEmployee())
                                <form method="POST" action="{{ route('tasks.destroy', $task->id) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذه المهمة؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-rose-400 p-1 text-xs" title="حذف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </div>

                    </div>
                    @empty
                    <div class="py-8 text-center text-gray-400 font-bold text-xs">
                        لا توجد مهام في هذه الحالة
                    </div>
                    @endforelse
                </div>

            </div>
            @endforeach
        </div>
    </div>

    <!-- 2. TABLE / LIST VIEW (خط بولد واضح على كل الأعمدة + تنزيل الداتا ورفع الشغل) -->
    <div x-show="viewMode === 'list'" class="bg-brand-card/90 border border-brand-border rounded-2xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs font-bold">
                <thead>
                    <tr class="border-b border-brand-border text-white bg-brand-purple/70 font-black">
                        <th class="py-3.5 px-3 whitespace-nowrap">الاستعجال</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">المهمة</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">القسم</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">المسؤول</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">العميل / المشروع</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">الحالة</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">موعد التسليم</th>
                        <th class="py-3.5 px-3 whitespace-nowrap bg-red-950/60 text-amber-300 border-x border-red-500/20">
                            <i class="fa-solid fa-cloud-arrow-down ml-1"></i>تنزيل الداتا
                        </th>
                        <th class="py-3.5 px-3 whitespace-nowrap bg-sky-950/60 text-sky-300 border-l border-sky-500/20">
                            <i class="fa-solid fa-cloud-arrow-up ml-1"></i>رفع الشغل
                        </th>
                        <th class="py-3.5 px-3 whitespace-nowrap">موقع التصوير</th>
                        <th class="py-3.5 px-3 whitespace-nowrap">التسليم</th>
                        <th class="py-3.5 px-3 text-left whitespace-nowrap">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/50 font-bold">
                    @forelse($tasks as $t)
                    @php $urg = $t->urgency_info; @endphp
                    <tr class="hover:bg-brand-hover/40 transition">
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-black border {{ $urg['badge_class'] }}">
                                <span class="w-2 h-2 rounded-full {{ $urg['dot_color'] }}"></span>
                                <span>{{ $urg['color_name'] }}</span>
                            </span>
                        </td>
                        <td class="py-3.5 px-3 font-black text-white">{{ $t->title }}</td>
                        <td class="py-3.5 px-3 font-bold text-gray-100 whitespace-nowrap">{{ $t->department_arabic }}</td>
                        <td class="py-3.5 px-3 font-black text-brand-gold whitespace-nowrap">{{ $t->assignee->name ?? '-' }}</td>
                        <td class="py-3.5 px-3 font-bold text-gray-100 whitespace-nowrap">{{ $t->client->name ?? ($t->project->title ?? '-') }}</td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-black border {{ $t->status_badge }}">{{ $t->status_label }}</span>
                        </td>
                        <td class="py-3.5 px-3 font-bold text-white whitespace-nowrap font-mono">
                            {{ $t->delivery_deadline ? $t->delivery_deadline->format('Y-m-d') : '-' }}
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap bg-red-950/35 border-x border-red-500/15">
                            @if($t->isEditingDepartment() || $t->download_size_mb > 0)
                                <button type="button" @click="openEditModal({{ Js::from($t) }})" class="hover:underline text-right" title="اضغط لتسجيل أو تعديل مساحة تنزيل الداتا">
                                    @if($t->download_size_mb > 0)
                                    <span class="text-amber-300 font-black">{{ \App\Models\Task::formatDataSize($t->download_size_mb) }}</span>
                                    @else
                                    <span class="text-amber-200/80 font-bold text-[11px]"><i class="fa-solid fa-plus-circle ml-1"></i>تسجيل مساحة</span>
                                    @endif
                                </button>
                            @else
                                <span class="text-gray-300 font-bold">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap bg-sky-950/35 border-l border-sky-500/15">
                            @if($t->isEditingDepartment() || $t->upload_size_mb > 0)
                                <button type="button" @click="openEditModal({{ Js::from($t) }})" class="hover:underline text-right" title="اضغط لتسجيل أو تعديل مساحة رفع الشغل">
                                    @if($t->upload_size_mb > 0)
                                    <span class="text-sky-300 font-black">{{ \App\Models\Task::formatDataSize($t->upload_size_mb) }}</span>
                                    @else
                                    <span class="text-sky-200/80 font-bold text-[11px]"><i class="fa-solid fa-plus-circle ml-1"></i>تسجيل مساحة</span>
                                    @endif
                                </button>
                            @else
                                <span class="text-gray-300 font-bold">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            @if($t->location_address)
                            <span class="text-indigo-300 font-bold" title="{{ $t->location_address }}">
                                <i class="fa-solid fa-map-pin ml-1"></i>{{ Str::limit($t->location_address, 20) }}
                            </span>
                            @else
                            <span class="text-gray-300 font-bold">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            @if($t->delivery_link)
                            <a href="{{ $t->delivery_link }}" target="_blank" class="text-emerald-400 font-black hover:underline">
                                <i class="fa-solid fa-link ml-1"></i>معاينة
                            </a>
                            @else
                            <span class="text-gray-200 font-bold">لم يسلم</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-left whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button @click="openEditModal({{ Js::from($t) }})" class="p-1.5 rounded-lg bg-brand-purple text-gray-200 hover:text-brand-gold transition" title="تعديل المهمة ومساحات الداتا">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                @if(!Auth::user()->isEmployee())
                                <form method="POST" action="{{ route('tasks.destroy', $t->id) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذه المهمة؟')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-brand-purple text-gray-300 hover:text-rose-400 transition" title="حذف">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="py-10 text-center text-gray-300 font-bold">
                            لا توجد مهام مسجلة في {{ $currentMonthName }} {{ $selectedYear }} مطابقة للبحث.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($tasks->count() > 0)
                <tfoot>
                    <tr class="bg-brand-purple/80 border-t-2 border-brand-gold/40 font-black text-white">
                        <td colspan="7" class="py-3.5 px-4 text-xs">
                            <i class="fa-solid fa-calculator text-brand-gold ml-1.5"></i>
                            إجمالي استهلاك الداتا ({{ $currentMonthName }} {{ $selectedYear }}) — عدد المهام: {{ $tasks->count() }}
                        </td>
                        <td class="py-3.5 px-3 bg-red-950/70 text-amber-300 border-x border-red-500/30 whitespace-nowrap">
                            <div>{{ $downloadSummary['primary'] }}</div>
                            <div class="text-[10px] text-amber-200/80 font-bold">({{ $downloadSummary['gb'] }} GB / {{ $downloadSummary['mb'] }} MB)</div>
                        </td>
                        <td class="py-3.5 px-3 bg-sky-950/70 text-sky-300 border-l border-sky-500/30 whitespace-nowrap">
                            <div>{{ $uploadSummary['primary'] }}</div>
                            <div class="text-[10px] text-sky-200/80 font-bold">({{ $uploadSummary['gb'] }} GB / {{ $uploadSummary['mb'] }} MB)</div>
                        </td>
                        <td colspan="3" class="py-3.5 px-3 text-emerald-300 whitespace-nowrap">
                            الإجمالي الكلي: {{ $combinedSummary['primary'] }}
                            <span class="text-[10px] text-emerald-200/80 font-bold">({{ $combinedSummary['gb'] }} GB)</span>
                        </td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- MONTHLY DATA USAGE SUMMARY CARDS (إجمالي تنزيل الداتا ورفع الشغل لنهاية الشهر) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- Total Download -->
        <div class="rounded-2xl bg-gradient-to-br from-red-950/60 via-brand-card to-brand-card border border-red-500/30 p-4 flex items-center justify-between shadow">
            <div class="space-y-1">
                <div class="text-xs font-black text-amber-300">إجمالي تنزيل الداتا — {{ $currentMonthName }} {{ $selectedYear }}</div>
                <div class="text-xl font-black text-white">{{ $downloadSummary['primary'] }}</div>
                <div class="text-[11px] font-bold text-gray-300">
                    بالجيجا: <span class="text-amber-300 font-black">{{ $downloadSummary['gb'] }} جيجابايت</span>
                    • بالميجا: <span class="text-white font-black">{{ $downloadSummary['mb'] }} ميجابايت</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-red-500/20 border border-red-500/40 text-amber-300 flex items-center justify-center text-xl">
                <i class="fa-solid fa-cloud-arrow-down"></i>
            </div>
        </div>

        <!-- Total Upload -->
        <div class="rounded-2xl bg-gradient-to-br from-sky-950/60 via-brand-card to-brand-card border border-sky-500/30 p-4 flex items-center justify-between shadow">
            <div class="space-y-1">
                <div class="text-xs font-black text-sky-300">إجمالي رفع الشغل — {{ $currentMonthName }} {{ $selectedYear }}</div>
                <div class="text-xl font-black text-white">{{ $uploadSummary['primary'] }}</div>
                <div class="text-[11px] font-bold text-gray-300">
                    بالجيجا: <span class="text-sky-300 font-black">{{ $uploadSummary['gb'] }} جيجابايت</span>
                    • بالميجا: <span class="text-white font-black">{{ $uploadSummary['mb'] }} ميجابايت</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-sky-500/20 border border-sky-500/40 text-sky-300 flex items-center justify-center text-xl">
                <i class="fa-solid fa-cloud-arrow-up"></i>
            </div>
        </div>

        <!-- Combined Total Internet Consumption -->
        <div class="rounded-2xl bg-gradient-to-br from-emerald-950/50 via-brand-card to-brand-card border border-emerald-500/30 p-4 flex items-center justify-between shadow">
            <div class="space-y-1">
                <div class="text-xs font-black text-emerald-300">إجمالي استهلاك الإنترنت (تنزيل + رفع)</div>
                <div class="text-xl font-black text-white">{{ $combinedSummary['primary'] }}</div>
                <div class="text-[11px] font-bold text-gray-300">
                    بالجيجا: <span class="text-emerald-300 font-black">{{ $combinedSummary['gb'] }} جيجابايت</span>
                    • بالميجا: <span class="text-white font-black">{{ $combinedSummary['mb'] }} ميجابايت</span>
                </div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 flex items-center justify-center text-xl">
                <i class="fa-solid fa-gauge-high"></i>
            </div>
        </div>
    </div>

    <!-- DYNAMIC OPTIONS MANAGEMENT MODAL (إدارة الأقسام والحالات: إضافة وحذف) -->
    @if(!Auth::user()->isEmployee())
    <div x-show="optionsModalOpen"
         x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="optionsModalOpen = false"
             class="w-full max-w-3xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl max-h-[90vh] overflow-y-auto space-y-5">

            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-brand-gold text-lg"></i>
                    <div>
                        <h3 class="text-base font-black text-white">إدارة الأقسام والحالات (تحكم كامل)</h3>
                        <p class="text-[11px] font-bold text-gray-400">أضف أو احذف أي حالة أو قسم بحرية كاملة وسيتم تحديث كل القوائم والفلاتر فوراً</p>
                    </div>
                </div>
                <button @click="optionsModalOpen = false" class="text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                <!-- 1. Statuses Management -->
                <div class="space-y-3 bg-brand-purple/40 border border-brand-border rounded-2xl p-4">
                    <h4 class="font-black text-white flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-tags text-brand-gold"></i>
                        <span>حالات المهام ({{ count($statuses) }})</span>
                    </h4>

                    <div class="space-y-2 max-h-60 overflow-y-auto pl-1">
                        @foreach($statuses as $sKey => $sData)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-brand-dark/60 border border-brand-border/60">
                            <form method="POST" action="{{ route('tasks.options.statuses.update', $sKey) }}" class="flex items-center gap-2 flex-1 min-w-0">
                                @csrf
                                @method('PUT')
                                <span class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $sData['color'] }}"></span>
                                <input type="text" name="name" value="{{ $sData['name'] }}" required
                                       class="flex-1 min-w-0 bg-transparent border-b border-transparent focus:border-brand-gold text-white font-bold text-xs py-0.5 focus:outline-none">
                                <button type="submit" class="text-emerald-400 hover:text-emerald-300 px-1.5 py-1 rounded-lg hover:bg-emerald-500/10 transition shrink-0" title="حفظ التعديل">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('tasks.options.statuses.destroy', $sKey) }}" onsubmit="return confirm('هل تريد حذف الحالة ({{ $sData['name'] }})؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-rose-400 px-1.5 py-1 rounded-lg hover:bg-rose-500/10 transition shrink-0" title="حذف الحالة">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('tasks.options.statuses.store') }}" class="pt-3 border-t border-brand-border space-y-2.5">
                        @csrf
                        <div>
                            <label class="block font-bold text-gray-300 mb-1">اسم الحالة الجديدة</label>
                            <input type="text" name="name" required placeholder="مثال: بانتظار المراجعة / تعديلات عميل"
                                   class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-300 mb-1">لون التمييز</label>
                            <select name="color_preset" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                                @foreach($colorPresets as $pKey => $pVal)
                                <option value="{{ $pKey }}">{{ $pVal['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black text-xs transition shadow">
                            <i class="fa-solid fa-plus ml-1"></i>إضافة حالة جديدة
                        </button>
                    </form>
                </div>

                <!-- 2. Departments Management -->
                <div class="space-y-3 bg-brand-purple/40 border border-brand-border rounded-2xl p-4">
                    <h4 class="font-black text-white flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-layer-group text-brand-gold"></i>
                        <span>أقسام العمل ({{ count($departments) }})</span>
                    </h4>

                    <div class="space-y-2 max-h-60 overflow-y-auto pl-1">
                        @foreach($departments as $dKey => $dName)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-brand-dark/60 border border-brand-border/60">
                            <form method="POST" action="{{ route('tasks.options.departments.update', $dKey) }}" class="flex items-center gap-2 flex-1 min-w-0">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $dName }}" required
                                       class="flex-1 min-w-0 bg-transparent border-b border-transparent focus:border-brand-gold text-white font-bold text-xs py-0.5 focus:outline-none">
                                <button type="submit" class="text-emerald-400 hover:text-emerald-300 px-1.5 py-1 rounded-lg hover:bg-emerald-500/10 transition shrink-0" title="حفظ التعديل">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('tasks.options.departments.destroy', $dKey) }}" onsubmit="return confirm('هل تريد حذف القسم ({{ $dName }})؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-rose-400 px-1.5 py-1 rounded-lg hover:bg-rose-500/10 transition shrink-0" title="حذف القسم">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('tasks.options.departments.store') }}" class="pt-3 border-t border-brand-border space-y-2.5">
                        @csrf
                        <div>
                            <label class="block font-bold text-gray-300 mb-1">اسم القسم الجديد</label>
                            <input type="text" name="name" required placeholder="مثال: موشن جرافيك / كتابة محتوى"
                                   class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black text-xs transition shadow">
                            <i class="fa-solid fa-plus ml-1"></i>إضافة قسم جديد
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- CREATE TASK MODAL -->
    <div x-show="createModalOpen"
         x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="createModalOpen = false"
             class="w-full max-w-2xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">

            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-plus-circle text-brand-gold text-lg"></i>
                    <h3 class="text-base font-black text-white">إضافة وتكليف مهمة جديدة لموظف</h3>
                </div>
                <button @click="createModalOpen = false" class="text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('tasks.store') }}" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block font-bold text-gray-200 mb-1">عنوان المهمة <span class="text-red-400">*</span></label>
                        <input type="text" name="title" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="مثال: مونتاج ريل احمد الديب 4">
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">الموظف المكلف <span class="text-red-400">*</span></label>
                        <select name="assigned_to" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->job_title }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">القسم التشغيلي <span class="text-red-400">*</span></label>
                        <select name="department" required x-model="createDept" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            @foreach($departments as $deptKey => $deptName)
                            <option value="{{ $deptKey }}">{{ $deptName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">حالة المهمة</label>
                        <select name="status" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            @foreach($statuses as $sKey => $sData)
                            <option value="{{ $sKey }}" {{ $sKey === 'in_progress' ? 'selected' : '' }}>{{ $sData['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">الأولوية</label>
                        <select name="priority" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            <option value="low">منخفضة</option>
                            <option value="medium" selected>متوسطة</option>
                            <option value="high">عالية</option>
                            <option value="urgent">عاجل جداً</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">موعد التسليم النهائي (Deadline)</label>
                        <input type="date" name="delivery_deadline" value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    <div>
                        <label class="block font-bold text-amber-300 mb-1">موعد التسليم اليومي (تارجت اليوم)</label>
                        <input type="text" name="daily_delivery_deadline" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="مثال: اليوم الساعة 6:00 مساءً">
                    </div>

                    <!-- Video Editing Data Sizes Section (Only for Montage / Editing) -->
                    <div x-show="isEditingDept(createDept)" class="md:col-span-2 p-3.5 rounded-xl bg-gradient-to-l from-red-950/40 via-brand-purple/50 to-sky-950/40 border border-amber-500/30 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-hard-drive text-brand-gold"></i>
                                <span class="font-black text-white">مساحة تنزيل الداتا ورفع الشغل (للمونتاج فقط):</span>
                            </div>
                            <span class="text-[10px] font-bold text-amber-300">يُحسب تلقائياً في إجمالي الشهر</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-amber-300 mb-1">تنزيل الداتا (مساحة الفيديو الخام)</label>
                                <div class="flex gap-1.5">
                                    <input type="number" step="0.01" min="0" name="download_size_value" placeholder="مثال: 313 أو 1.5"
                                           class="flex-1 px-3 py-2 bg-brand-dark border border-red-500/40 rounded-xl text-white font-bold text-xs focus:outline-none focus:border-amber-400">
                                    <select name="download_size_unit" class="w-28 px-2 py-2 bg-brand-dark border border-red-500/40 rounded-xl text-amber-300 font-black text-xs focus:outline-none">
                                        <option value="mb">ميجابايت (MB)</option>
                                        <option value="gb">جيجابايت (GB)</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block font-bold text-sky-300 mb-1">رفع الشغل (مساحة الفيديو النهائي)</label>
                                <div class="flex gap-1.5">
                                    <input type="number" step="0.01" min="0" name="upload_size_value" placeholder="مثال: 91 أو 0.5"
                                           class="flex-1 px-3 py-2 bg-brand-dark border border-sky-500/40 rounded-xl text-white font-bold text-xs focus:outline-none focus:border-sky-400">
                                    <select name="upload_size_unit" class="w-28 px-2 py-2 bg-brand-dark border border-sky-500/40 rounded-xl text-sky-300 font-black text-xs focus:outline-none">
                                        <option value="mb">ميجابايت (MB)</option>
                                        <option value="gb">جيجابايت (GB)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Client & Project -->
                    <div>
                        <label class="block font-bold text-gray-200 mb-1">العميل</label>
                        <select name="client_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            <option value="">بدون عميل (مهمة داخلية)</option>
                            @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">المشروع التابع له</label>
                        <select name="project_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            <option value="">بدون مشروع محدد</option>
                            @foreach($projects as $p)
                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Photographer Location Fields -->
                    <div class="md:col-span-2 p-3.5 rounded-xl bg-indigo-950/40 border border-indigo-500/30 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-camera text-indigo-400"></i>
                                <span class="font-black text-white">بيانات جلسة التصوير الميدانية وبصمة الحضور (GPS):</span>
                            </div>
                            <span class="text-[11px] font-bold text-indigo-300">خاصة بالمصور فقط</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block font-bold text-gray-200 mb-1">عنوان موقع التصوير</label>
                                <input type="text" name="location_address" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="مثال: مصر الجديدة - شارع الثورة - برج الأطباء">
                            </div>

                            <div>
                                <label class="block font-bold text-gray-200 mb-1">رابط Google Maps للموقع</label>
                                <input type="url" name="location_map_url" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="https://maps.google.com/?q=...">
                            </div>

                            <div>
                                <label class="block font-bold text-gray-200 mb-1">نصف قطر البصمة المسموح (متر)</label>
                                <input type="number" name="geofence_radius_meters" value="100" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="100">
                            </div>

                            <div>
                                <label class="block font-bold text-gray-200 mb-1">إحداثيات خط العرض (Latitude)</label>
                                <input type="number" step="any" name="location_lat" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="مثال: 30.0886">
                            </div>

                            <div>
                                <label class="block font-bold text-gray-200 mb-1">إحداثيات خط الطول (Longitude)</label>
                                <input type="number" step="any" name="location_lng" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="مثال: 31.3325">
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-bold text-blue-400 mb-1">رابط الماتريال الخام (Google Drive / Dropbox)</label>
                        <input type="url" name="material_link" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="https://drive.google.com/...">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-bold text-gray-200 mb-1">ملاحظات العمل والتوجيهات</label>
                        <textarea name="notes" rows="3" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold" placeholder="اكتب البريف أو تعليمات التصوير أو المونتاج..."></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-brand-border">
                    <button @click="createModalOpen = false" type="button" class="px-4 py-2 rounded-xl font-bold text-gray-300 hover:bg-brand-hover">إلغاء</button>
                    <button type="submit" class="px-6 py-2 rounded-xl bg-gradient-to-l from-brand-amber to-brand-yellow text-brand-dark font-black shadow-md">
                        إنشاء المهمة وإشعار الموظف
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT TASK MODAL -->
    <div x-show="editModalOpen"
         x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="editModalOpen = false"
             class="w-full max-w-2xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">

            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-brand-gold text-lg"></i>
                    <h3 class="text-base font-black text-white">تعديل بيانات ومواعيد ومساحات المهمة</h3>
                </div>
                <button @click="editModalOpen = false" class="text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form :action="'/tasks/' + (selectedTask ? selectedTask.id : '')" method="POST" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="md:col-span-2">
                        <label class="block font-bold text-gray-200 mb-1">عنوان المهمة</label>
                        <input type="text" name="title" required :value="selectedTask ? selectedTask.title : ''"
                               class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    @if(!Auth::user()->isEmployee())
                    <div>
                        <label class="block font-bold text-gray-200 mb-1">الموظف المكلف</label>
                        <select name="assigned_to" required x-model="editAssignedTo"
                                class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">
                                {{ $emp->name }} — {{ $emp->job_title }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">القسم</label>
                        <select name="department" required x-model="editDept"
                                class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            @foreach($departments as $deptKey => $deptName)
                            <option value="{{ $deptKey }}">{{ $deptName }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">الحالة</label>
                        <select name="status" required x-model="editStatus"
                                class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                            @foreach($statuses as $sKey => $sData)
                            <option value="{{ $sKey }}">{{ $sData['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-amber-300 mb-1">موعد التسليم اليومي</label>
                        <input type="text" name="daily_delivery_deadline" :value="selectedTask ? selectedTask.daily_delivery_deadline : ''"
                               class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    <div>
                        <label class="block font-bold text-gray-200 mb-1">موعد التسليم النهائي</label>
                        <input type="date" name="delivery_deadline" :value="selectedTask ? (selectedTask.delivery_deadline ? selectedTask.delivery_deadline.substring(0,10) : '') : ''"
                               class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    <!-- Video Editing Data Sizes Section (Only for Montage / Editing) -->
                    <div x-show="isEditingDept(editDept)" class="md:col-span-2 p-3.5 rounded-xl bg-gradient-to-l from-red-950/40 via-brand-purple/50 to-sky-950/40 border border-amber-500/30 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-hard-drive text-brand-gold"></i>
                                <span class="font-black text-white">مساحة تنزيل الداتا ورفع الشغل (للمونتاج فقط):</span>
                            </div>
                            <span class="text-[10px] font-bold text-amber-300">حساب دقيق بالميجا والجيجا</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold text-amber-300 mb-1">تنزيل الداتا (مساحة الفيديو الخام)</label>
                                <div class="flex gap-1.5">
                                    <input type="number" step="0.01" min="0" name="download_size_value" x-model="editDownloadVal" placeholder="مثال: 313 أو 1.5"
                                           class="flex-1 px-3 py-2 bg-brand-dark border border-red-500/40 rounded-xl text-white font-bold text-xs focus:outline-none focus:border-amber-400">
                                    <select name="download_size_unit" x-model="editDownloadUnit" class="w-28 px-2 py-2 bg-brand-dark border border-red-500/40 rounded-xl text-amber-300 font-black text-xs focus:outline-none">
                                        <option value="mb">ميجابايت (MB)</option>
                                        <option value="gb">جيجابايت (GB)</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block font-bold text-sky-300 mb-1">رفع الشغل (مساحة الفيديو النهائي)</label>
                                <div class="flex gap-1.5">
                                    <input type="number" step="0.01" min="0" name="upload_size_value" x-model="editUploadVal" placeholder="مثال: 91 أو 0.5"
                                           class="flex-1 px-3 py-2 bg-brand-dark border border-sky-500/40 rounded-xl text-white font-bold text-xs focus:outline-none focus:border-sky-400">
                                    <select name="upload_size_unit" x-model="editUploadUnit" class="w-28 px-2 py-2 bg-brand-dark border border-sky-500/40 rounded-xl text-sky-300 font-black text-xs focus:outline-none">
                                        <option value="mb">ميجابايت (MB)</option>
                                        <option value="gb">جيجابايت (GB)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-bold text-indigo-300 mb-1">عنوان موقع التصوير (للمصورين)</label>
                        <input type="text" name="location_address" :value="selectedTask ? selectedTask.location_address : ''"
                               class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-bold text-blue-400 mb-1">لينك الماتريال الخام</label>
                        <input type="url" name="material_link" :value="selectedTask ? selectedTask.material_link : ''"
                               class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-bold text-emerald-400 mb-1">لينك التسليم النهائي</label>
                        <input type="url" name="delivery_link" :value="selectedTask ? selectedTask.delivery_link : ''"
                               class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block font-bold text-gray-200 mb-1">الملاحظات والتوجيهات</label>
                        <textarea name="notes" rows="3" :value="selectedTask ? selectedTask.notes : ''"
                                  class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold"></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-brand-border">
                    <button @click="editModalOpen = false" type="button" class="px-4 py-2 rounded-xl font-bold text-gray-300 hover:bg-brand-hover">إلغاء</button>
                    <button type="submit" class="px-6 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black shadow-md">
                        تحديث المهمة
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
