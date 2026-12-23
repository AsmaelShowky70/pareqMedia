@extends('layouts.app')

@section('title', 'لوحة التحكم المالية | المحاسب')
@section('page_title', 'لوحة التحكم المالية والمحاسبية')
@section('page_subtitle', 'إدارة الكاشير، القيود المحاسبية، الخزائن، الرواتب، والتقارير المالية')

@section('content')
<div class="space-y-6 pt-2">

    <!-- Quick Actions Bar -->
    <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 flex items-center justify-center">
                <i class="fa-solid fa-calculator"></i>
            </div>
            <div>
                <div class="text-sm font-black text-white">مرحباً، {{ $user->name }}</div>
                <div class="text-[11px] text-emerald-300 font-semibold">لوحة المحاسب المالي — الكاشير والنظام المحاسبي المتكامل</div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('cashier.index') }}" class="px-3.5 py-2 rounded-xl bg-gradient-to-l from-brand-amber to-brand-yellow text-brand-dark font-black shadow hover:brightness-110 transition flex items-center gap-1.5">
                <i class="fa-solid fa-cash-register"></i>
                <span>نقطة الكاشير</span>
            </a>
            <a href="{{ route('accounting.index') }}" class="px-3.5 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 font-bold border border-emerald-500/30 transition flex items-center gap-1.5">
                <i class="fa-solid fa-scale-balanced"></i>
                <span>المحاسب المتكامل والرواتب</span>
            </a>
            <a href="{{ route('cashier.settlement') }}" class="px-3.5 py-2 rounded-xl bg-brand-purple hover:bg-brand-hover text-white font-bold border border-brand-border transition flex items-center gap-1.5">
                <i class="fa-solid fa-file-invoice-dollar text-brand-gold"></i>
                <span>تقفيل اليومية</span>
            </a>
            <a href="{{ route('expenses.index') }}" class="px-3.5 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 font-bold border border-rose-500/30 transition flex items-center gap-1.5">
                <i class="fa-solid fa-money-bill-wave"></i>
                <span>المصروفات</span>
            </a>
            <a href="{{ route('accounting.reports') }}" class="px-3.5 py-2 rounded-xl bg-sky-500/15 hover:bg-sky-500/25 text-sky-300 font-bold border border-sky-500/30 transition flex items-center gap-1.5">
                <i class="fa-solid fa-chart-pie"></i>
                <span>التقارير</span>
            </a>
        </div>
    </div>

    <!-- Primary Financial KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-400">
                <span>إجمالي رصيد الخزائن</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/20 text-brand-gold flex items-center justify-center"><i class="fa-solid fa-vault"></i></span>
            </div>
            <div class="text-2xl font-black text-brand-gold">{{ number_format($treasuryBalance, 2) }} <span class="text-xs font-bold">ج.م</span></div>
            <div class="text-[11px] text-gray-400">عدد الخزائن النشطة: <strong class="text-white">{{ $treasuries->count() }}</strong></div>
        </div>

        <div class="bg-brand-card/90 border border-emerald-500/30 rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-400">
                <span>إجمالي الإيرادات</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center"><i class="fa-solid fa-arrow-trend-up"></i></span>
            </div>
            <div class="text-2xl font-black text-emerald-400">{{ number_format($totalRevenue, 2) }} <span class="text-xs font-bold">ج.م</span></div>
            <div class="text-[11px] text-gray-400">إيراد اليوم: <strong class="text-emerald-300">{{ number_format($todayRevenue, 2) }} ج.م</strong> • الشهر: <strong class="text-white">{{ number_format($monthRevenue, 2) }}</strong></div>
        </div>

        <div class="bg-brand-card/90 border border-rose-500/30 rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-400">
                <span>إجمالي المصروفات</span>
                <span class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center"><i class="fa-solid fa-arrow-trend-down"></i></span>
            </div>
            <div class="text-2xl font-black text-rose-400">{{ number_format($totalExpenses, 2) }} <span class="text-xs font-bold">ج.م</span></div>
            <div class="text-[11px] text-gray-400">مصروف اليوم: <strong class="text-rose-300">{{ number_format($todayExpenses, 2) }} ج.م</strong> • الشهر: <strong class="text-white">{{ number_format($monthExpenses, 2) }}</strong></div>
        </div>

        <div class="bg-brand-card/90 border border-sky-500/30 rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between text-xs text-gray-400">
                <span>صافي الربح</span>
                <span class="w-8 h-8 rounded-xl bg-sky-500/20 text-sky-400 flex items-center justify-center"><i class="fa-solid fa-coins"></i></span>
            </div>
            <div class="text-2xl font-black {{ $netProfit >= 0 ? 'text-sky-300' : 'text-rose-400' }}">{{ number_format($netProfit, 2) }} <span class="text-xs font-bold">ج.م</span></div>
            <div class="text-[11px] text-gray-400">صافي هذا الشهر: <strong class="{{ $monthNet >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">{{ number_format($monthNet, 2) }} ج.م</strong></div>
        </div>
    </div>

    <!-- Active Treasuries Row -->
    @if($treasuries->isNotEmpty())
    <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-building-columns text-brand-gold"></i>
                <span>أرصدة الخزائن والحسابات المالية</span>
            </h2>
            <a href="{{ route('accounting.index') }}" class="text-xs text-brand-gold hover:underline font-bold">إدارة الخزائن ←</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach($treasuries as $tr)
            <div class="p-3.5 rounded-xl bg-brand-purple/60 border border-brand-border/70 flex items-center justify-between">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ $tr->name }}</div>
                    <div class="text-[10px] text-gray-400">{{ $tr->account_number ?: $tr->type }}</div>
                </div>
                <div class="text-sm font-black text-emerald-400 shrink-0">{{ number_format((float) $tr->balance, 2) }} ج.م</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Recent Financial Transactions & Upcoming Installments -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Recent Transactions -->
        <div class="lg:col-span-2 bg-brand-card/90 border border-brand-border rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-receipt text-brand-gold"></i>
                    <span>أحدث القيود والمعاملات المالية</span>
                </h2>
                <a href="{{ route('accounting.index') }}" class="text-xs text-brand-gold hover:underline font-bold">عرض السجل الكامل ←</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-right">
                    <thead class="text-[11px] text-gray-400 border-b border-brand-border">
                        <tr>
                            <th class="py-2 px-2">الرقم</th>
                            <th class="py-2 px-2">البيان / العميل</th>
                            <th class="py-2 px-2">الخزينة</th>
                            <th class="py-2 px-2">التاريخ</th>
                            <th class="py-2 px-2 text-left">المبلغ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border/40">
                        @forelse($recentTransactions as $tx)
                        <tr class="hover:bg-brand-purple/40 transition">
                            <td class="py-2.5 px-2 font-mono text-[11px] text-gray-400">{{ $tx->transaction_number }}</td>
                            <td class="py-2.5 px-2">
                                <div class="font-bold text-white">{{ \Illuminate\Support\Str::limit($tx->description, 45) }}</div>
                                @if($tx->client)
                                <div class="text-[10px] text-brand-gold">{{ $tx->client->name }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-2 text-gray-300">{{ $tx->treasuryAccount?->name ?? '-' }}</td>
                            <td class="py-2.5 px-2 text-gray-400 whitespace-nowrap">{{ $tx->transaction_date?->format('Y-m-d') ?? '-' }}</td>
                            <td class="py-2.5 px-2 text-left font-black whitespace-nowrap {{ $tx->type === 'revenue' ? 'text-emerald-400' : ($tx->type === 'expense' ? 'text-rose-400' : 'text-sky-300') }}">
                                {{ $tx->type === 'revenue' ? '+' : ($tx->type === 'expense' ? '-' : '⇄') }}{{ number_format((float) $tx->amount, 2) }} ج.م
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-400">لا توجد معاملات مالية مسجلة حتى الآن.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Cashier Today + Approaching Installments -->
        <div class="space-y-5">
            <div class="bg-brand-card/90 border border-brand-yellow/30 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black text-white flex items-center gap-2">
                        <i class="fa-solid fa-cash-register text-brand-gold"></i>
                        <span>ملخص الكاشير اليوم</span>
                    </h3>
                    <a href="{{ route('cashier.settlement') }}" class="text-[11px] text-brand-gold hover:underline font-bold">التقفيل</a>
                </div>
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="p-3 rounded-xl bg-brand-purple/60 border border-brand-border/60">
                        <div class="text-[11px] text-gray-400">إيصالات اليوم</div>
                        <div class="text-xl font-black text-white mt-1">{{ $todayCashierCount }}</div>
                    </div>
                    <div class="p-3 rounded-xl bg-brand-purple/60 border border-brand-border/60">
                        <div class="text-[11px] text-gray-400">تحصيل اليوم</div>
                        <div class="text-lg font-black text-emerald-400 mt-1">{{ number_format($todayCashierTotal, 0) }} ج.م</div>
                    </div>
                </div>
            </div>

            <div class="bg-brand-card/90 border border-brand-border rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-bell text-amber-400"></i>
                    <span>دفعات وأقساط مستحقة قريباً</span>
                </h3>
                <div class="space-y-2">
                    @forelse($approachingInstallments as $inst)
                    <div class="p-3 rounded-xl bg-brand-purple/50 border border-brand-border/60 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-white truncate">{{ $inst->client?->name ?? 'عميل' }}</div>
                            <div class="text-[10px] text-gray-400 truncate">{{ $inst->title }} • {{ $inst->due_date?->format('Y-m-d') ?? '-' }}</div>
                        </div>
                        <div class="font-black text-amber-300 shrink-0">{{ number_format((float) $inst->amount, 0) }} ج.م</div>
                    </div>
                    @empty
                    <div class="text-xs text-gray-400 text-center py-4">لا توجد أقساط مستحقة خلال الأيام القادمة.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
