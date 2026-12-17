{{-- Reusable Dynamic Options Management Modal (Add / Rename / Delete) --}}
{{-- Props: $modalVar (Alpine boolean name), $modalTitle, $groups (array of ['key', 'title', 'icon', 'placeholder']) --}}
@if(!Auth::user()->isEmployee())
<div x-show="{{ $modalVar }}"
     x-transition
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
     style="display: none;">
    <div @click.away="{{ $modalVar }} = false"
         class="w-full max-w-3xl bg-brand-card border border-brand-border rounded-2xl p-6 shadow-2xl max-h-[90vh] overflow-y-auto space-y-5">

        <div class="flex items-center justify-between pb-3 border-b border-brand-border">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-sliders text-brand-gold text-lg"></i>
                <div>
                    <h3 class="text-base font-black text-white">{{ $modalTitle ?? 'إدارة القوائم والخانات (تحكم كامل)' }}</h3>
                    <p class="text-[11px] font-bold text-gray-400">يمكنك الإضافة أو التعديل المباشر للاسم أو الحذف بحرية كاملة وسيتم التحديث فوراً</p>
                </div>
            </div>
            <button @click="{{ $modalVar }} = false" type="button" class="text-gray-400 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 {{ count($groups) > 1 ? 'md:grid-cols-2' : '' }} gap-5 text-xs">
            @foreach($groups as $grp)
            @php $items = \App\Support\DynamicOptions::get($grp['key']); @endphp
            <div class="space-y-3 bg-brand-purple/40 border border-brand-border rounded-2xl p-4">
                <h4 class="font-black text-white flex items-center gap-2 text-sm">
                    <i class="{{ $grp['icon'] ?? 'fa-solid fa-list' }} text-brand-gold"></i>
                    <span>{{ $grp['title'] }} ({{ count($items) }})</span>
                </h4>

                <div class="space-y-2 max-h-60 overflow-y-auto pl-1">
                    @foreach($items as $optKey => $optLabel)
                    <div class="flex items-center justify-between gap-2 p-2 rounded-xl bg-brand-dark/60 border border-brand-border/60">
                        <form method="POST" action="{{ route('system-options.update', [$grp['key'], $optKey]) }}" class="flex items-center gap-2 flex-1 min-w-0">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $optLabel }}" required
                                   class="flex-1 min-w-0 bg-transparent border-b border-transparent focus:border-brand-gold text-white font-bold text-xs py-0.5 focus:outline-none">
                            <button type="submit" class="text-emerald-400 hover:text-emerald-300 px-1.5 py-1 rounded-lg hover:bg-emerald-500/10 transition shrink-0" title="حفظ التعديل">
                                <i class="fa-solid fa-check"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('system-options.destroy', [$grp['key'], $optKey]) }}" onsubmit="return confirm('هل تريد حذف ({{ $optLabel }})؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-gray-400 hover:text-rose-400 px-1.5 py-1 rounded-lg hover:bg-rose-500/10 transition shrink-0" title="حذف">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('system-options.store', $grp['key']) }}" class="pt-3 border-t border-brand-border space-y-2">
                    @csrf
                    <label class="block font-bold text-gray-300">إضافة عنصر جديد</label>
                    <div class="flex gap-2">
                        <input type="text" name="name" required placeholder="{{ $grp['placeholder'] ?? 'اكتب الاسم الجديد...' }}"
                               class="flex-1 px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-brand-yellow hover:bg-brand-gold text-brand-dark font-black text-xs transition shadow whitespace-nowrap">
                            <i class="fa-solid fa-plus ml-1"></i>إضافة
                        </button>
                    </div>
                </form>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif
