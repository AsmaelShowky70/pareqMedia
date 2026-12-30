@extends('layouts.app')

@section('title', 'نظام الحسابات والمالية المتكامل')
@section('page_title', 'النظام المحاسبي والمالي العام')
@section('page_subtitle', 'إدارة الخزائن والحسابات البنكية، قيود اليومية، تحليل ربحية المشاريع، والمصروفات التفصيلية')

@section('content')
@php
    $payrollMonthName = $arabicMonths[$payrollMonth] ?? '';
@endphp
<div class="space-y-6 pt-2" x-data="{
    addTxnModal: false,
    editTxnModal: false,
    addTreasuryModal: false,
    manageAccountingModal: false,
    txnType: 'expense',
    selectedTxn: null,
    editTxn: { id: '', type: 'expense', amount: '', date: '', treasury_id: '', category_id: '', payment_method: 'instapay', description: '' },
    openEditTxn(txn) {
        this.selectedTxn = txn;
        this.editTxn = {
            id: txn.id,
            type: txn.type || 'expense',
            amount: txn.amount || '',
            date: txn.transaction_date ? String(txn.transaction_date).substring(0, 10) : '',
            treasury_id: txn.treasury_account_id ? String(txn.treasury_account_id) : '',
            category_id: txn.accounting_category_id ? String(txn.accounting_category_id) : '',
            payment_method: txn.payment_method || 'instapay',
            description: txn.description || ''
        };
        this.editTxnModal = true;
    }
}">

    <!-- 12-MONTH BAR (تقسيم الحسابات والرواتب على 12 شهراً) -->
    @include('partials.month-bar', [
        'routeName' => 'accounting.index',
        'selectedYear' => $selectedYear,
        'selectedMonth' => $selectedMonth,
        'monthCounts' => $monthCounts,
        'yearTotalCount' => $yearTotalCount,
        'availableYears' => $availableYears,
        'barTitle' => 'الأرشيف الشهري للحسابات والرواتب (12 شهراً)',
        'barSubtitle' => 'يعرض القيود المالية والإيرادات والمصروفات والرواتب الشهرية لكل شهر على حدة أو للسنة كاملة',
    ])

    <!-- Top Financial Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Total Treasuries Balance -->
        <div class="bg-gradient-to-br from-brand-card via-brand-purple to-brand-card border border-brand-yellow/40 rounded-2xl p-5 shadow-lg relative overflow-hidden">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-gray-400">إجمالي الأرصدة في كافة الخزائن</span>
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-brand-gold flex items-center justify-center text-lg">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight">
                {{ number_format($totalTreasuryBalance, 2) }} <span class="text-sm font-bold text-brand-gold">ج.م</span>
            </div>
            <div class="mt-2 text-[11px] text-gray-300">
                موزعة على {{ $treasuries->count() }} حسابات وخزائن نقدية وبنكية
            </div>
        </div>

        <!-- Total Revenues -->
        <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 shadow group hover:border-emerald-500/40 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-gray-400">إجمالي الإيرادات المقبوضة</span>
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-arrow-down-left"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight">
                {{ number_format($totalRevenues, 2) }} <span class="text-sm font-bold text-emerald-400">ج.م</span>
            </div>
            <div class="mt-2 text-[11px] text-emerald-400 font-bold">
                إيرادات هذا الشهر: {{ number_format($monthRevenues, 2) }} ج.م
            </div>
        </div>

        <!-- Total Expenses -->
        <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 shadow group hover:border-rose-500/40 transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-gray-400">إجمالي المصروفات والتكاليف</span>
                <div class="w-10 h-10 rounded-xl bg-rose-500/15 text-rose-400 flex items-center justify-center text-lg">
                    <i class="fa-solid fa-arrow-up-right"></i>
                </div>
            </div>
            <div class="text-2xl font-black text-white tracking-tight">
                {{ number_format($totalExpenses, 2) }} <span class="text-sm font-bold text-rose-400">ج.م</span>
            </div>
            <div class="mt-2 text-[11px] text-rose-400 font-bold">
                مصروفات هذا الشهر: {{ number_format($monthExpenses, 2) }} ج.م
            </div>
        </div>

        <!-- Net Operating Income -->
        <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 shadow group hover:border-brand-gold transition">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-gray-400">صافي الدخل والأرباح الحقيقية</span>
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-brand-gold flex items-center justify-center text-lg">
                    <i class="fa-solid fa-vault"></i>
                </div>
            </div>
            <div class="text-2xl font-black {{ $netIncome >= 0 ? 'text-emerald-400' : 'text-rose-400' }} tracking-tight">
                {{ number_format($netIncome, 2) }} <span class="text-sm font-bold text-brand-gold">ج.م</span>
            </div>
            <div class="mt-2 text-[11px] text-gray-300">
                أرباح هذا الشهر الصافية: <strong class="text-emerald-400">{{ number_format($monthNet, 2) }} ج.م</strong>
            </div>
        </div>

    </div>

    <!-- Quick Accounting Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-brand-card/80 border border-brand-border p-4 rounded-2xl">
        <div class="flex flex-wrap items-center gap-2">
            <button @click="txnType = 'revenue'; addTxnModal = true;" type="button" 
                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow flex items-center gap-1.5 transition">
                <i class="fa-solid fa-plus-circle"></i>
                <span>تسجيل إيراد قبض (+)</span>
            </button>

            <button @click="txnType = 'expense'; addTxnModal = true;" type="button" 
                    class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs shadow flex items-center gap-1.5 transition">
                <i class="fa-solid fa-minus-circle"></i>
                <span>تسجيل مصروف صرف (-)</span>
            </button>

            <button @click="txnType = 'transfer'; addTxnModal = true;" type="button" 
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs shadow flex items-center gap-1.5 transition">
                <i class="fa-solid fa-right-left"></i>
                <span>تحويل بين الخزائن (⇄)</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button @click="manageAccountingModal = true" type="button"
                    class="px-3.5 py-2 rounded-xl bg-brand-purple hover:bg-brand-hover text-brand-gold border border-brand-gold/40 font-black text-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-sliders"></i>
                <span>إدارة البنود والخزائن</span>
            </button>

            <button @click="addTreasuryModal = true" type="button"
                    class="px-3.5 py-2 rounded-xl bg-brand-purple hover:bg-brand-hover text-gray-200 border border-brand-border font-bold text-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-wallet text-brand-gold"></i>
                <span>+ إضافة خزينة</span>
            </button>

            <a href="{{ route('accounting.reports') }}"
               class="px-4 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black text-xs shadow transition flex items-center gap-1.5">
                <i class="fa-solid fa-chart-line"></i>
                <span>قائمة الأرباح والخسائر (P&L)</span>
            </a>
        </div>
    </div>

    <!-- 1. TREASURY ACCOUNTS & FUNDS (الخزائن والحسابات المالية) -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-building-columns text-brand-gold"></i>
                <span>الخزائن والحسابات المالية النشطة ({{ $treasuries->count() }})</span>
            </h3>
            <span class="text-xs text-brand-gold font-bold">الرصيد الإجمالي: {{ number_format($totalTreasuryBalance, 2) }} ج.م</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @forelse($treasuries as $tr)
            <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-4 shadow-sm hover:border-brand-yellow/50 transition space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-brand-gold">{{ $tr->type_name_arabic }}</span>
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                </div>
                <h4 class="text-base font-black text-white">{{ $tr->name }}</h4>
                <div class="text-[11px] text-gray-400 font-mono">{{ $tr->account_number ?? 'حساب رئيسي' }}</div>
                <div class="pt-2 border-t border-brand-border/40 flex items-center justify-between">
                    <span class="text-xs text-gray-400">الرصيد الحالي:</span>
                    <span class="text-lg font-black text-emerald-400">{{ number_format($tr->balance, 2) }} ج.م</span>
                </div>
            </div>
            @empty
            <div class="col-span-4 p-8 text-center text-gray-400 text-xs">لا توجد خزائن مضافة.</div>
            @endforelse
        </div>
    </div>

    <!-- 2. FINANCIAL TRANSACTIONS JOURNAL (سجل القيود والمعاملات المحاسبية) -->
    <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 shadow-lg space-y-4">
        
        <!-- Filter Bar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-brand-border">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-book text-brand-gold"></i>
                <h3 class="text-base font-bold text-white">دفتر اليومية وسجل القيود المحاسبية</h3>
            </div>

            <form method="GET" action="{{ route('accounting.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                <select name="type" onchange="this.form.submit()" class="bg-brand-purple border border-brand-border rounded-xl text-white font-bold px-2.5 py-1.5 focus:outline-none">
                    <option value="">كافة الأنواع</option>
                    <option value="revenue" {{ request('type') == 'revenue' ? 'selected' : '' }}>إيراد مقبوض (+)</option>
                    <option value="expense" {{ request('type') == 'expense' ? 'selected' : '' }}>مصروف مسدد (-)</option>
                    <option value="transfer" {{ request('type') == 'transfer' ? 'selected' : '' }}>تحويل بين الخزائن</option>
                </select>

                <select name="treasury_id" onchange="this.form.submit()" class="bg-brand-purple border border-brand-border rounded-xl text-white font-bold px-2.5 py-1.5 focus:outline-none">
                    <option value="">كافة الخزائن</option>
                    @foreach($treasuries as $tOpt)
                    <option value="{{ $tOpt->id }}" {{ request('treasury_id') == $tOpt->id ? 'selected' : '' }}>{{ $tOpt->name }}</option>
                    @endforeach
                </select>

                <input type="date" name="from_date" value="{{ request('from_date') }}" onchange="this.form.submit()" class="bg-brand-purple border border-brand-border rounded-xl text-white px-2.5 py-1.5 focus:outline-none" title="من تاريخ">
                <input type="date" name="to_date" value="{{ request('to_date') }}" onchange="this.form.submit()" class="bg-brand-purple border border-brand-border rounded-xl text-white px-2.5 py-1.5 focus:outline-none" title="إلى تاريخ">

                @if(request()->anyFilled(['type', 'treasury_id', 'from_date', 'to_date']))
                <a href="{{ route('accounting.index', ['year' => $selectedYear, 'month' => $selectedMonth]) }}" class="text-amber-300 hover:text-white font-bold px-2">إلغاء الفلتر</a>
                @endif
            </form>
        </div>

        <!-- Transactions Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs font-bold">
                <thead>
                    <tr class="border-b border-brand-border text-white bg-brand-purple/60 font-black">
                        <th class="py-3 px-3">رقم القيد</th>
                        <th class="py-3 px-3">التاريخ</th>
                        <th class="py-3 px-3">النوع</th>
                        <th class="py-3 px-3">البيان والتفاصيل</th>
                        <th class="py-3 px-3">البند المحاسبي</th>
                        <th class="py-3 px-3">الخزينة</th>
                        <th class="py-3 px-3">المبلغ</th>
                        <th class="py-3 px-3">الطرف / المشروع</th>
                        <th class="py-3 px-3">المسجل</th>
                        <th class="py-3 px-3 text-left">تعديل / حذف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/40">
                    @forelse($transactions as $txn)
                    <tr class="hover:bg-brand-hover/40 transition">
                        <td class="py-3 px-3 font-mono font-bold text-brand-gold">#{{ $txn->transaction_number }}</td>
                        <td class="py-3 px-3 text-gray-200 whitespace-nowrap">{{ $txn->transaction_date->format('Y-m-d') }}</td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if($txn->type === 'revenue')
                            <span class="px-2 py-0.5 rounded-full font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">إيراد (+)</span>
                            @elseif($txn->type === 'expense')
                            <span class="px-2 py-0.5 rounded-full font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30">مصروف (-)</span>
                            @else
                            <span class="px-2 py-0.5 rounded-full font-bold bg-blue-500/20 text-blue-400 border border-blue-500/30">تحويل (⇄)</span>
                            @endif
                        </td>
                        <td class="py-3 px-3 font-bold text-white max-w-xs truncate">{{ $txn->description }}</td>
                        <td class="py-3 px-3 text-gray-200">{{ $txn->category->name ?? '-' }}</td>
                        <td class="py-3 px-3 text-gray-200 font-semibold">{{ $txn->treasuryAccount->name ?? '-' }}</td>
                        <td class="py-3 px-3 font-black text-sm whitespace-nowrap {{ $txn->type === 'revenue' ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $txn->type === 'revenue' ? '+' : '-' }}{{ number_format($txn->amount, 2) }} ج.م
                        </td>
                        <td class="py-3 px-3 text-gray-300">
                            {{ $txn->client->name ?? ($txn->project->title ?? ($txn->user->name ?? '-')) }}
                        </td>
                        <td class="py-3 px-3 text-gray-300 text-[11px]">{{ $txn->creator->name ?? '-' }}</td>
                        <td class="py-3 px-3 text-left whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" @click="openEditTxn({{ Js::from($txn) }})" class="p-1.5 rounded-lg bg-brand-purple hover:bg-brand-hover text-gray-200 hover:text-brand-gold transition" title="تعديل القيد">
                                    <i class="fa-solid fa-pen text-xs"></i>
                                </button>
                                <form method="POST" action="{{ route('accounting.transactions.destroy', $txn->id) }}" onsubmit="return confirm('هل أنت متأكد من حذف القيد #{{ $txn->transaction_number }} وعكس أثره على رصيد الخزينة؟')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-brand-purple hover:bg-rose-500/20 text-gray-300 hover:text-rose-400 transition" title="حذف القيد">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="py-8 text-center text-gray-400 font-bold">لا توجد قيود مسجلة في هذه الفترة.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $transactions->links() }}
        </div>
    </div>

    <!-- 2.5 MONTHLY & ANNUAL EMPLOYEE PAYROLLS (الرواتب الشهرية للموظفين والمونتيرين + التجميع السنوي) -->
    @php
        $payrollInitRows = [];
        foreach ($employees as $emp) {
            $pRow = $monthlyPayrolls[$emp->id] ?? null;
            $payrollInitRows[$emp->id] = [
                'base' => $pRow ? (float) $pRow->base_salary : 0,
                'days' => $pRow ? (int) $pRow->worked_days : 30,
                'bonus' => $pRow ? (float) $pRow->bonuses : 0,
                'ded' => $pRow ? (float) $pRow->deductions : 0,
            ];
        }
    @endphp
    <div class="bg-gradient-to-br from-brand-card via-brand-purple/40 to-brand-card border border-brand-yellow/40 rounded-2xl p-5 shadow-xl space-y-5"
         x-data="{
            rows: {{ \Illuminate\Support\Js::from($payrollInitRows) }},
            rowEarnedBase(id) {
                const r = this.rows[id] || { base: 0, days: 30 };
                const base = parseFloat(r.base) || 0;
                const days = Math.max(0, Math.min(31, parseInt(r.days, 10) || 0));
                return days === 30 ? base : Math.round(((base / 30) * days) * 100) / 100;
            },
            rowAbsenceDiff(id) {
                const r = this.rows[id] || { base: 0, days: 30 };
                const base = parseFloat(r.base) || 0;
                const days = Math.max(0, Math.min(31, parseInt(r.days, 10) || 0));
                if (days >= 30 || base <= 0) return 0;
                return Math.round((base - this.rowEarnedBase(id)) * 100) / 100;
            },
            rowNet(id) {
                const r = this.rows[id] || { base: 0, days: 30, bonus: 0, ded: 0 };
                const earned = this.rowEarnedBase(id);
                const bonus = parseFloat(r.bonus) || 0;
                const ded = parseFloat(r.ded) || 0;
                return Math.max(0, Math.round((earned + bonus - ded) * 100) / 100);
            },
            get totalBase() {
                return Object.values(this.rows).reduce((sum, r) => sum + (parseFloat(r.base) || 0), 0);
            },
            get totalDays() {
                return Object.values(this.rows).reduce((sum, r) => sum + (Math.max(0, Math.min(31, parseInt(r.days, 10) || 0))), 0);
            },
            get totalBonuses() {
                return Object.values(this.rows).reduce((sum, r) => sum + (parseFloat(r.bonus) || 0), 0);
            },
            get totalDeductions() {
                return Object.values(this.rows).reduce((sum, r) => sum + (parseFloat(r.ded) || 0), 0);
            },
            get totalNet() {
                return Object.keys(this.rows).reduce((sum, id) => sum + this.rowNet(id), 0);
            },
            fmt(v) {
                return (parseFloat(v) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
         }">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-brand-border">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-brand-yellow/20 text-brand-gold flex items-center justify-center text-lg">
                    <i class="fa-solid fa-money-check-dollar"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-white">الرواتب الشهرية للموظفين والمونتيرين — شهر {{ $payrollMonthName }} {{ $selectedYear }}</h3>
                    <p class="text-xs font-bold text-gray-300">سجّل الراتب الأساسي وأيام العمل (يُحتسب الغياب تلقائياً على أساس 30 يوماً) والحوافز والخصومات مع تجميع الأعمدة لحظياً</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-black">
                <span class="px-3 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300">
                    صافي شهر {{ $payrollMonthName }}: <span x-text="fmt(totalNet)">{{ number_format($monthPayrollSummary['net'], 2) }}</span> ج.م
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-amber-500/15 border border-amber-500/30 text-brand-gold">
                    إجمالي رواتب سنة {{ $selectedYear }}: {{ number_format($annualGrandTotals['net'], 2) }} ج.م
                </span>
            </div>
        </div>

        <!-- Monthly Editable Payroll Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs font-bold">
                <thead>
                    <tr class="border-b border-brand-border text-white bg-brand-purple/70 font-black">
                        <th class="py-3 px-2.5 whitespace-nowrap">الموظف / التخصص</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">الراتب الأساسي (ج.م)</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">أيام العمل (من 30)</th>
                        <th class="py-3 px-2.5 whitespace-nowrap text-emerald-300">الحوافز (+)</th>
                        <th class="py-3 px-2.5 whitespace-nowrap text-rose-300">الخصومات (-)</th>
                        <th class="py-3 px-2.5 whitespace-nowrap text-brand-gold">صافي المرتب للشهر</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">الحالة</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">ملاحظات</th>
                        <th class="py-3 px-2.5 text-left whitespace-nowrap">حفظ / حذف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/50">
                    @foreach($employees as $emp)
                    @php
                        $pRow = $monthlyPayrolls[$emp->id] ?? null;
                        $initStatus = $pRow ? $pRow->status : 'pending';
                        $initNotes = $pRow ? $pRow->notes : '';
                    @endphp
                    <tr class="hover:bg-brand-hover/30 transition">
                        <td class="py-2.5 px-2.5 whitespace-nowrap">
                            <div class="font-black text-white">{{ $emp->name }}</div>
                            <div class="text-[10px] text-brand-gold font-bold">{{ $emp->job_title }} • {{ $emp->department_name_arabic }}</div>
                        </td>
                        <td class="py-2.5 px-2">
                            <form id="payroll-form-{{ $emp->id }}" method="POST" action="{{ route('accounting.payrolls.store') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $emp->id }}">
                                <input type="hidden" name="year" value="{{ $selectedYear }}">
                                <input type="hidden" name="month" value="{{ $payrollMonth }}">
                            </form>
                            <input type="number" step="0.01" min="0" form="payroll-form-{{ $emp->id }}" name="base_salary" x-model.number="rows[{{ $emp->id }}].base"
                                   class="w-24 px-2 py-1.5 bg-brand-dark border border-brand-border rounded-lg text-white font-bold text-xs focus:border-brand-gold focus:outline-none">
                        </td>
                        <td class="py-2.5 px-2">
                            <input type="number" min="0" max="31" form="payroll-form-{{ $emp->id }}" name="worked_days" x-model.number="rows[{{ $emp->id }}].days"
                                   class="w-16 px-2 py-1.5 bg-brand-dark border border-brand-border rounded-lg text-white font-bold text-xs focus:border-brand-gold focus:outline-none">
                        </td>
                        <td class="py-2.5 px-2">
                            <input type="number" step="0.01" min="0" form="payroll-form-{{ $emp->id }}" name="bonuses" x-model.number="rows[{{ $emp->id }}].bonus"
                                   class="w-24 px-2 py-1.5 bg-brand-dark border border-emerald-500/40 rounded-lg text-emerald-300 font-bold text-xs focus:border-emerald-400 focus:outline-none">
                        </td>
                        <td class="py-2.5 px-2">
                            <input type="number" step="0.01" min="0" form="payroll-form-{{ $emp->id }}" name="deductions" x-model.number="rows[{{ $emp->id }}].ded"
                                   class="w-24 px-2 py-1.5 bg-brand-dark border border-rose-500/40 rounded-lg text-rose-300 font-bold text-xs focus:border-rose-400 focus:outline-none">
                        </td>
                        <td class="py-2.5 px-2.5 whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-lg bg-brand-yellow/15 border border-brand-yellow/40 text-brand-gold font-black text-sm inline-block"
                                  x-text="fmt(rowNet({{ $emp->id }})) + ' ج.م'"></span>
                            <div x-show="rowAbsenceDiff({{ $emp->id }}) > 0" class="text-[10px] text-rose-300 font-bold mt-0.5"
                                 x-text="'خصم غياب (' + (30 - (parseInt(rows[{{ $emp->id }}].days, 10) || 0)) + ' يوم): -' + fmt(rowAbsenceDiff({{ $emp->id }}))"></div>
                        </td>
                        <td class="py-2.5 px-2">
                            <select form="payroll-form-{{ $emp->id }}" name="status"
                                    class="px-2 py-1.5 bg-brand-dark border border-brand-border rounded-lg text-white font-bold text-[11px] focus:outline-none">
                                <option value="pending" {{ $initStatus === 'pending' ? 'selected' : '' }}>قيد الصرف</option>
                                <option value="paid" {{ $initStatus === 'paid' ? 'selected' : '' }}>تم الصرف</option>
                            </select>
                        </td>
                        <td class="py-2.5 px-2">
                            <input type="text" form="payroll-form-{{ $emp->id }}" name="notes" value="{{ $initNotes }}" placeholder="ملاحظة..."
                                   class="w-28 px-2 py-1.5 bg-brand-dark border border-brand-border rounded-lg text-white font-bold text-[11px] focus:outline-none">
                        </td>
                        <td class="py-2.5 px-2.5 text-left whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="submit" form="payroll-form-{{ $emp->id }}"
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white font-black text-[11px] transition shadow">
                                    <i class="fa-solid fa-floppy-disk ml-1"></i>حفظ
                                </button>
                                @if($pRow)
                                <form method="POST" action="{{ route('accounting.payrolls.destroy', $pRow->id) }}" onsubmit="return confirm('حذف راتب {{ $emp->name }} لشهر {{ $payrollMonthName }}؟')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg bg-brand-purple hover:bg-rose-500/20 text-gray-300 hover:text-rose-400 transition" title="حذف سجل الشهر">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-brand-purple/80 border-t-2 border-brand-gold/40 font-black text-white">
                        <td class="py-3 px-2.5">إجمالي شهر {{ $payrollMonthName }} {{ $selectedYear }}</td>
                        <td class="py-3 px-2.5"><span x-text="fmt(totalBase)">{{ number_format($monthPayrollSummary['base'], 2) }}</span> ج.م</td>
                        <td class="py-3 px-2.5 text-sky-300"><span x-text="totalDays">0</span> يوم</td>
                        <td class="py-3 px-2.5 text-emerald-300">+<span x-text="fmt(totalBonuses)">{{ number_format($monthPayrollSummary['bonuses'], 2) }}</span> ج.م</td>
                        <td class="py-3 px-2.5 text-rose-300">-<span x-text="fmt(totalDeductions)">{{ number_format($monthPayrollSummary['deductions'], 2) }}</span> ج.م</td>
                        <td class="py-3 px-2.5 text-brand-gold text-sm"><span x-text="fmt(totalNet)">{{ number_format($monthPayrollSummary['net'], 2) }}</span> ج.م</td>
                        <td colspan="3" class="py-3 px-2.5 text-[11px] text-gray-300">إجمالي الأعمدة يتحدث لحظياً — اضغط «حفظ» لتثبيت كل صف في الإجمالي السنوي</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Annual Payroll Summary Table (إجمالي الرواتب في نهاية السنة لكل موظف وللشركة بالكامل) -->
        <div class="pt-4 border-t border-brand-border/80 space-y-3">
            <h4 class="text-sm font-black text-brand-gold flex items-center gap-2">
                <i class="fa-solid fa-award"></i>
                <span>ملخص وإجمالي الرواتب السنوي لسنة {{ $selectedYear }} (لكل موظف + الإجمالي العام للشركة)</span>
            </h4>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs font-bold">
                    <thead>
                        <tr class="border-b border-brand-border text-white bg-brand-dark/70 font-black">
                            <th class="py-2.5 px-3">الموظف / المونتير</th>
                            <th class="py-2.5 px-3">الشهور المسجلة</th>
                            <th class="py-2.5 px-3">إجمالي أيام العمل</th>
                            <th class="py-2.5 px-3">إجمالي الأساسي السنوي</th>
                            <th class="py-2.5 px-3 text-emerald-300">إجمالي الحوافز السنوية</th>
                            <th class="py-2.5 px-3 text-rose-300">إجمالي الخصومات السنوية</th>
                            <th class="py-2.5 px-3 text-brand-gold">صافي مرتبات السنة للموظف</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border/40">
                        @foreach($employees as $emp)
                        @php $ann = $annualPayrollsByUser[$emp->id] ?? ['months_count' => 0, 'worked_days' => 0, 'base' => 0, 'bonuses' => 0, 'deductions' => 0, 'net' => 0]; @endphp
                        <tr class="hover:bg-brand-hover/30 transition">
                            <td class="py-2.5 px-3 font-black text-white">{{ $emp->name }} <span class="text-[10px] text-gray-400">({{ $emp->job_title }})</span></td>
                            <td class="py-2.5 px-3 text-gray-200">{{ $ann['months_count'] }} / 12 شهر</td>
                            <td class="py-2.5 px-3 text-gray-200">{{ $ann['worked_days'] }} يوم</td>
                            <td class="py-2.5 px-3 text-white">{{ number_format($ann['base'], 2) }} ج.م</td>
                            <td class="py-2.5 px-3 text-emerald-300">+{{ number_format($ann['bonuses'], 2) }} ج.م</td>
                            <td class="py-2.5 px-3 text-rose-300">-{{ number_format($ann['deductions'], 2) }} ج.م</td>
                            <td class="py-2.5 px-3 font-black text-brand-gold text-sm">{{ number_format($ann['net'], 2) }} ج.م</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="bg-gradient-to-l from-amber-950/70 via-brand-purple/80 to-brand-purple/80 border-t-2 border-brand-yellow/60 font-black text-white text-sm">
                            <td colspan="3" class="py-3.5 px-3">الإجمالي الكلي لرواتب الشركة بالكامل خلال سنة {{ $selectedYear }}</td>
                            <td class="py-3.5 px-3">{{ number_format($annualGrandTotals['base'], 2) }} ج.م</td>
                            <td class="py-3.5 px-3 text-emerald-300">+{{ number_format($annualGrandTotals['bonuses'], 2) }} ج.م</td>
                            <td class="py-3.5 px-3 text-rose-300">-{{ number_format($annualGrandTotals['deductions'], 2) }} ج.م</td>
                            <td class="py-3.5 px-3 text-brand-yellow text-base">{{ number_format($annualGrandTotals['net'], 2) }} ج.م</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. PROJECT PROFITABILITY ANALYSIS TABLE (تحليل ربحية كل مشروع) -->
    <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 shadow-lg space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-chart-pie text-brand-gold"></i>
                <span>تحليل ربحية المشروعات (الميزانية vs المصروفات vs صافي الأرباح)</span>
            </h3>
            <span class="text-xs text-gray-400">تحليل فوري لهامش ربح كل مشروع</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead>
                    <tr class="border-b border-brand-border text-gray-400 bg-brand-purple/40">
                        <th class="py-3 px-3">المشروع</th>
                        <th class="py-3 px-3">العميل</th>
                        <th class="py-3 px-3">ميزانية التعاقد</th>
                        <th class="py-3 px-3">المحصل (الإيراد)</th>
                        <th class="py-3 px-3">المصروف المباشر</th>
                        <th class="py-3 px-3">صافي ربح المشروع</th>
                        <th class="py-3 px-3">نسبة هامش الربح</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/40">
                    @forelse($projectProfitability as $pProf)
                    <tr class="hover:bg-brand-hover/40 transition">
                        <td class="py-3 px-3 font-bold text-white">
                            <a href="{{ route('projects.show', $pProf->id) }}" class="hover:text-brand-gold transition">{{ $pProf->title }}</a>
                        </td>
                        <td class="py-3 px-3 text-gray-300">{{ $pProf->client->name ?? '-' }}</td>
                        <td class="py-3 px-3 font-bold text-white">{{ number_format($pProf->total_budget, 2) }} ج.م</td>
                        <td class="py-3 px-3 font-bold text-emerald-400">{{ number_format($pProf->payments->sum('amount'), 2) }} ج.م</td>
                        <td class="py-3 px-3 font-bold text-rose-400">{{ number_format($pProf->expenses->sum('amount'), 2) }} ج.م</td>
                        <td class="py-3 px-3 font-black text-emerald-400">{{ number_format($pProf->net_profit, 2) }} ج.م</td>
                        <td class="py-3 px-3">
                            <span class="px-2.5 py-0.5 rounded-full font-bold text-[10px] {{ $pProf->profit_margin_percentage >= 50 ? 'bg-emerald-500/20 text-emerald-400' : 'bg-amber-500/20 text-amber-300' }}">
                                {{ $pProf->profit_margin_percentage }}%
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-gray-500">لا توجد مشاريع لتحليلها.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ADD TRANSACTION MODAL -->
    <div x-show="addTxnModal" 
         x-transition 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" 
         style="display: none;">
        <div @click.away="addTxnModal = false" 
             class="w-full max-w-xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            
            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-calculator text-brand-gold text-lg"></i>
                    <h3 class="text-base font-bold text-white">تسجيل قيد مالي في الدفتر المحاسبي</h3>
                </div>
                <button @click="addTxnModal = false" class="text-gray-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form action="{{ route('accounting.transactions.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-3 gap-2 p-1.5 rounded-xl bg-brand-purple border border-brand-border">
                    <button type="button" @click="txnType = 'revenue'" :class="txnType === 'revenue' ? 'bg-emerald-600 text-white font-bold' : 'text-gray-300'" class="py-2 rounded-lg text-xs transition">إيراد مقبوض (+)</button>
                    <button type="button" @click="txnType = 'expense'" :class="txnType === 'expense' ? 'bg-rose-600 text-white font-bold' : 'text-gray-300'" class="py-2 rounded-lg text-xs transition">مصروف مسدد (-)</button>
                    <button type="button" @click="txnType = 'transfer'" :class="txnType === 'transfer' ? 'bg-blue-600 text-white font-bold' : 'text-gray-300'" class="py-2 rounded-lg text-xs transition">تحويل بين خزائن (⇄)</button>
                </div>
                <input type="hidden" name="type" :value="txnType">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">المبلغ (ج.م) <span class="text-red-400">*</span></label>
                        <input type="number" step="0.01" name="amount" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold" placeholder="مثال: 4500">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">تاريخ المعاملة <span class="text-red-400">*</span></label>
                        <input type="date" name="transaction_date" required value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">الخزينة / الحساب المالي <span class="text-red-400">*</span></label>
                        <select name="treasury_account_id" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                            @foreach($treasuries as $trItem)
                            <option value="{{ $trItem->id }}">{{ $trItem->name }} ({{ number_format($trItem->balance) }} ج.م)</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Target treasury if transfer -->
                    <div x-show="txnType === 'transfer'">
                        <label class="block font-bold text-blue-300 mb-1">التحويل إلى خزينة:</label>
                        <select name="target_treasury_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                            @foreach($treasuries as $trItem2)
                            <option value="{{ $trItem2->id }}">{{ $trItem2->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="txnType !== 'transfer'">
                        <label class="block font-bold text-gray-300 mb-1">البند المحاسبي (التصنيف)</label>
                        <select name="accounting_category_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                            <option value="">بدون تصنيف محدد</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">[{{ $cat->type_name_arabic }}] {{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">طريقة الدفع</label>
                        <select name="payment_method" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold focus:outline-none focus:border-brand-gold">
                            @foreach($paymentMethods as $pmKey => $pmLabel)
                            <option value="{{ $pmKey }}">{{ $pmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">رقم المرجع / كود التحويل</label>
                        <input type="text" name="reference_number" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold" placeholder="مثال: REF-99238">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">العميل المرتبط (اختياري)</label>
                        <select name="client_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                            <option value="">لا يوجد</option>
                            @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">المشروع المرتبط (اختياري)</label>
                        <select name="project_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                            <option value="">لا يوجد</option>
                            @foreach($projects as $p)
                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-gray-300 mb-1">بيان ووصف القيد <span class="text-red-400">*</span></label>
                    <textarea name="description" rows="2" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold" placeholder="اكتب بياناً تفصيلياً للقيد المالي..."></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-brand-border">
                    <button @click="addTxnModal = false" type="button" class="px-4 py-2 rounded-xl text-gray-300 hover:bg-brand-hover">إلغاء</button>
                    <button type="submit" class="px-6 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black shadow">
                        حفظ القيد المحاسبي
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADD TREASURY MODAL -->
    <div x-show="addTreasuryModal" 
         x-transition 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm" 
         style="display: none;">
        <div @click.away="addTreasuryModal = false" 
             class="w-full max-w-md bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl space-y-4">
            
            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-wallet text-brand-gold"></i>
                    <span>إضافة خزينة أو حساب مالي جديد</span>
                </h3>
                <button @click="addTreasuryModal = false" class="text-gray-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form action="{{ route('accounting.treasuries.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-gray-300 mb-1">اسم الخزينة / الحساب <span class="text-red-400">*</span></label>
                    <input type="text" name="name" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold" placeholder="مثال: فودافون كاش رقم 2">
                </div>

                <div>
                    <label class="block font-bold text-gray-300 mb-1">نوع الحساب</label>
                    <select name="type" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                        <option value="instapay">انستاباي (InstaPay)</option>
                        <option value="vodafone_cash">محفظة ذكية (فودافون/أورنج/اتصالات)</option>
                        <option value="bank">حساب بنكي تجاري</option>
                        <option value="cash">خزينة المقر (نقدية كاش)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-300 mb-1">رقم الحساب / المحفظة</label>
                    <input type="text" name="account_number" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold" placeholder="010...">
                </div>

                <div>
                    <label class="block font-bold text-gray-300 mb-1">الرصيد الافتتاحي (ج.م)</label>
                    <input type="number" step="0.01" name="balance" value="0" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white focus:outline-none focus:border-brand-gold">
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-brand-border">
                    <button @click="addTreasuryModal = false" type="button" class="px-4 py-2 rounded-xl text-gray-300 hover:bg-brand-hover">إلغاء</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black shadow">حفظ الخزينة</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EDIT TRANSACTION MODAL (تعديل القيد المحاسبي) -->
    <div x-show="editTxnModal"
         x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="editTxnModal = false"
             class="w-full max-w-xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <h3 class="text-base font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-pen-to-square text-brand-gold"></i>
                    <span>تعديل القيد المحاسبي</span>
                </h3>
                <button @click="editTxnModal = false" type="button" class="text-gray-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form :action="'/accounting/transactions/' + editTxn.id" method="POST" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">النوع</label>
                        <select name="type" x-model="editTxn.type" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                            <option value="revenue">إيراد مقبوض (+)</option>
                            <option value="expense">مصروف مسدد (-)</option>
                            <option value="transfer">تحويل (⇄)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">المبلغ (ج.م)</label>
                        <input type="number" step="0.01" name="amount" required x-model="editTxn.amount" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">تاريخ المعاملة</label>
                        <input type="date" name="transaction_date" required x-model="editTxn.date" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">الخزينة</label>
                        <select name="treasury_account_id" x-model="editTxn.treasury_id" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                            @foreach($treasuries as $trItem)
                            <option value="{{ $trItem->id }}">{{ $trItem->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">البند المحاسبي</label>
                        <select name="accounting_category_id" x-model="editTxn.category_id" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                            <option value="">بدون تصنيف</option>
                            @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-gray-300 mb-1">طريقة الدفع</label>
                        <select name="payment_method" x-model="editTxn.payment_method" required class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                            @foreach($paymentMethods as $pmKey => $pmLabel)
                            <option value="{{ $pmKey }}">{{ $pmLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-bold text-gray-300 mb-1">البيان والوصف</label>
                    <textarea name="description" rows="2" required x-model="editTxn.description" class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold"></textarea>
                </div>
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-brand-border">
                    <button @click="editTxnModal = false" type="button" class="px-4 py-2 rounded-xl text-gray-300 hover:bg-brand-hover font-bold">إلغاء</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black shadow">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MANAGE CATEGORIES, TREASURIES & PAYMENT METHODS MODAL (إضافة / تعديل / حذف) -->
    <div x-show="manageAccountingModal"
         x-transition
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
         style="display: none;">
        <div @click.away="manageAccountingModal = false"
             class="w-full max-w-4xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl max-h-[90vh] overflow-y-auto space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-brand-border">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-brand-gold text-lg"></i>
                    <div>
                        <h3 class="text-base font-black text-white">إدارة البنود المحاسبية والخزائن وطرق الدفع</h3>
                        <p class="text-[11px] font-bold text-gray-400">أضف أو عدّل أو احذف أي بند أو خزينة أو طريقة دفع بحرية كاملة</p>
                    </div>
                </div>
                <button @click="manageAccountingModal = false" type="button" class="text-gray-400 hover:text-white"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                <!-- 1. Accounting Categories -->
                <div class="space-y-3 bg-brand-purple/40 border border-brand-border rounded-2xl p-4">
                    <h4 class="font-black text-white text-sm"><i class="fa-solid fa-tags text-brand-gold ml-1"></i>البنود المحاسبية ({{ $categories->count() }})</h4>
                    <div class="space-y-2 max-h-56 overflow-y-auto pl-1">
                        @foreach($categories as $cat)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-brand-dark/60 border border-brand-border/60">
                            <form method="POST" action="{{ route('accounting.categories.update', $cat->id) }}" class="flex items-center gap-2 flex-1 min-w-0">
                                @csrf
                                @method('PUT')
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black {{ $cat->type === 'revenue' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' }}">{{ $cat->type === 'revenue' ? 'إيراد' : 'مصروف' }}</span>
                                <input type="text" name="name" value="{{ $cat->name }}" required class="flex-1 min-w-0 bg-transparent border-b border-transparent focus:border-brand-gold text-white font-bold text-xs py-0.5 focus:outline-none">
                                <button type="submit" class="text-emerald-400 hover:text-emerald-300 px-1.5 py-1"><i class="fa-solid fa-check"></i></button>
                            </form>
                            <form method="POST" action="{{ route('accounting.categories.destroy', $cat->id) }}" onsubmit="return confirm('حذف البند ({{ $cat->name }})؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-rose-400 px-1.5 py-1"><i class="fa-solid fa-trash-can"></i></button>
                            </form>
                        </div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('accounting.categories.store') }}" class="pt-3 border-t border-brand-border space-y-2">
                        @csrf
                        <div class="grid grid-cols-3 gap-2">
                            <input type="text" name="name" required placeholder="اسم البند الجديد..." class="col-span-2 px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                            <select name="type" class="px-2 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                                <option value="expense">مصروف</option>
                                <option value="revenue">إيراد</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black shadow">إضافة بند جديد</button>
                    </form>
                </div>

                <!-- 2. Treasuries & Payment Methods -->
                <div class="space-y-3 bg-brand-purple/40 border border-brand-border rounded-2xl p-4">
                    <h4 class="font-black text-white text-sm"><i class="fa-solid fa-building-columns text-brand-gold ml-1"></i>الخزائن النشطة ({{ $treasuries->count() }})</h4>
                    <div class="space-y-2 max-h-56 overflow-y-auto pl-1">
                        @foreach($treasuries as $tr)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-brand-dark/60 border border-brand-border/60">
                            <form method="POST" action="{{ route('accounting.treasuries.update', $tr->id) }}" class="flex items-center gap-2 flex-1 min-w-0">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $tr->name }}" required class="flex-1 min-w-0 bg-transparent border-b border-transparent focus:border-brand-gold text-white font-bold text-xs py-0.5 focus:outline-none">
                                <input type="number" step="0.01" name="balance" value="{{ $tr->balance }}" required class="w-24 bg-brand-purple border border-brand-border rounded-lg px-2 py-1 text-emerald-300 font-bold text-[11px]">
                                <button type="submit" class="text-emerald-400 hover:text-emerald-300 px-1.5 py-1" title="حفظ"><i class="fa-solid fa-check"></i></button>
                            </form>
                            <form method="POST" action="{{ route('accounting.treasuries.destroy', $tr->id) }}" onsubmit="return confirm('حذف الخزينة ({{ $tr->name }})؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-gray-400 hover:text-rose-400 px-1.5 py-1"><i class="fa-solid fa-trash-can"></i></button>
                            </form>
                        </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-brand-border space-y-2">
                        <h5 class="font-black text-white text-xs">طرق الدفع ({{ count($paymentMethods) }})</h5>
                        <div class="space-y-1.5 max-h-32 overflow-y-auto pl-1">
                            @foreach($paymentMethods as $pmKey => $pmLabel)
                            <div class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-brand-dark/60 border border-brand-border/50">
                                <span class="font-bold text-white">{{ $pmLabel }}</span>
                                <form method="POST" action="{{ route('system-options.destroy', ['payment_methods', $pmKey]) }}" onsubmit="return confirm('حذف طريقة الدفع ({{ $pmLabel }})؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-gray-400 hover:text-rose-400 px-1"><i class="fa-solid fa-trash-can"></i></button>
                                </form>
                            </div>
                            @endforeach
                        </div>
                        <form method="POST" action="{{ route('system-options.store', 'payment_methods') }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="name" required placeholder="إضافة طريقة دفع جديدة..." class="flex-1 px-3 py-1.5 bg-brand-purple border border-brand-border rounded-xl text-white font-bold">
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-brand-yellow text-brand-dark font-black">إضافة</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

