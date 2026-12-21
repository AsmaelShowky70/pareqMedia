{{-- Privacy Client Selector: Admin gets full select; Content Creator gets 2+ char autocomplete search (never dumps full list) --}}
@if(Auth::user()->isAdmin())
<select name="{{ $fieldName ?? 'client_id' }}" {{ ($required ?? false) ? 'required' : '' }}
        class="w-full px-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
    @if(!($required ?? false))
    <option value="">{{ $emptyLabel ?? 'بدون عميل (مهمة داخلية)' }}</option>
    @endif
    @foreach($clients as $c)
    <option value="{{ $c->id }}">{{ $c->name }}{{ $c->brand_name ? ' (' . $c->brand_name . ')' : '' }}</option>
    @endforeach
</select>
@else
<div class="relative" x-data="{
    query: '',
    selectedId: '',
    results: [],
    open: false,
    loading: false,
    timer: null,
    onInput() {
        this.selectedId = '';
        clearTimeout(this.timer);
        if (this.query.trim().length < 2) {
            this.results = [];
            this.open = false;
            return;
        }
        this.loading = true;
        this.timer = setTimeout(() => {
            fetch('/api/clients/search?q=' + encodeURIComponent(this.query.trim()))
                .then(r => r.json())
                .then(data => {
                    this.results = Array.isArray(data) ? data : [];
                    this.open = true;
                    this.loading = false;
                })
                .catch(() => { this.loading = false; });
        }, 200);
    },
    pick(c) {
        this.selectedId = c.id;
        this.query = c.name + (c.brand_name ? ' (' + c.brand_name + ')' : '');
        this.open = false;
    },
    clear() {
        this.selectedId = '';
        this.query = '';
        this.results = [];
        this.open = false;
    }
}">
    <input type="hidden" name="{{ $fieldName ?? 'client_id' }}" :value="selectedId" {{ ($required ?? false) ? 'required' : '' }}>
    <div class="relative">
        <input type="text" x-model="query" @input="onInput()" @click.away="open = false"
               autocomplete="off"
               placeholder="اكتب أول حرفين من اسم العميل للبحث..."
               class="w-full pl-8 pr-3 py-2 bg-brand-purple border border-brand-border rounded-xl text-white font-bold text-xs focus:outline-none focus:border-brand-gold">
        <button type="button" x-show="query.length > 0" @click="clear()"
                class="absolute left-2.5 top-2 text-gray-400 hover:text-white text-xs">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div x-show="open" class="absolute z-50 mt-1 w-full bg-brand-dark border border-brand-gold/50 rounded-xl shadow-2xl max-h-48 overflow-y-auto divide-y divide-brand-border/40" style="display: none;">
        <template x-for="c in results" :key="c.id">
            <button type="button" @click="pick(c)" class="w-full text-right px-3 py-2 text-xs font-bold text-white hover:bg-brand-purple flex items-center justify-between">
                <span x-text="c.name"></span>
                <span class="text-[10px] text-brand-gold" x-text="c.brand_name || ''"></span>
            </button>
        </template>
        <div x-show="!loading && results.length === 0" class="px-3 py-2 text-[11px] text-gray-400 font-bold text-center">
            لا يوجد عميل مطابق للاسم المكتوب
        </div>
    </div>
    <p class="text-[10px] text-gray-400 mt-1 font-bold" x-show="!selectedId">
        <i class="fa-solid fa-shield-halved text-brand-gold ml-1"></i>اكتب حرفين على الأقل ليظهر اقتراح اسم العميل
    </p>
</div>
@endif
