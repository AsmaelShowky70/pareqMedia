@php
    $arabicMonths = \App\Models\Task::getArabicMonths();
    $currentMonthLabel = ($selectedMonth === 'all') ? 'السنة كاملة' : ($arabicMonths[(int) $selectedMonth] ?? '');
    $baseQuery = collect(request()->query())->except(['page', 'year', 'month'])->toArray();
@endphp

<div class="bg-brand-card/90 border border-brand-border rounded-2xl p-4 shadow-sm space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="w-8 h-8 rounded-xl bg-brand-yellow/15 text-brand-gold flex items-center justify-center">
                <i class="fa-regular fa-calendar-days"></i>
            </span>
            <div>
                <h3 class="text-xs font-black text-white">{{ $barTitle ?? 'الأرشيف الشهري (12 شهراً)' }} — {{ $currentMonthLabel }} {{ $selectedYear }}</h3>
                @if(!empty($barSubtitle))
                <p class="text-[11px] font-bold text-gray-400">{{ $barSubtitle }}</p>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2">
            <form method="GET" action="{{ route($routeName) }}" class="flex items-center gap-2">
                @foreach($baseQuery as $qk => $qv)
                    @if(!is_array($qv))
                    <input type="hidden" name="{{ $qk }}" value="{{ $qv }}">
                    @endif
                @endforeach
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                <label class="text-xs font-bold text-gray-300">السنة:</label>
                <select name="year" onchange="this.form.submit()"
                        class="bg-brand-purple border border-brand-border rounded-xl text-xs font-bold text-white py-1.5 px-3 focus:outline-none focus:border-brand-gold">
                    @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </form>

            @if(!($hideAllOption ?? false))
            <a href="{{ route($routeName, array_merge($baseQuery, ['year' => $selectedYear, 'month' => 'all'])) }}"
               class="px-3 py-1.5 rounded-xl text-xs font-black transition border flex items-center gap-1.5 {{ $selectedMonth === 'all' ? 'bg-brand-yellow text-brand-dark border-brand-yellow shadow' : 'bg-brand-purple text-gray-200 border-brand-border hover:border-brand-gold' }}">
                <span>كل السنة</span>
                @if(isset($yearTotalCount))
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-black {{ $selectedMonth === 'all' ? 'bg-brand-dark/20 text-brand-dark' : 'bg-brand-dark/70 text-brand-gold' }}">{{ $yearTotalCount }}</span>
                @endif
            </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-12 gap-2">
        @foreach($arabicMonths as $mNum => $mName)
        @php
            $isSelectedMonth = ($selectedMonth !== 'all' && (int) $selectedMonth === $mNum);
            $mCount = $monthCounts[$mNum] ?? 0;
        @endphp
        <a href="{{ route($routeName, array_merge($baseQuery, ['year' => $selectedYear, 'month' => $mNum])) }}"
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
