@extends('layouts.public')

@section('title', 'خدماتنا الإبداعية والتسويقية المتكاملة')
@section('meta_description', 'استكشف خدمات وكالة بريق الإبداعية والتسويقية: تصوير الفيديو، مونتاج الفيديو، إدارة السوشيال ميديا، الإعلانات الممولة، التصوير، تصميم الجرافيك، الهوية البصرية، وكتابة المحتوى.')

@section('content')
@php
    $activeServices = isset($services) ? $services->values() : collect();
    $servicesCount = $activeServices->count();

    $resolveFilterGroup = function ($service): string {
        $cat = mb_strtolower((string) ($service->category ?? ''));
        $slug = mb_strtolower((string) ($service->slug ?? ''));
        $title = mb_strtolower((string) ($service->title_ar ?? ''));
        $haystack = $cat.' '.$slug.' '.$title;

        if (str_contains($haystack, 'video') || str_contains($haystack, 'edit') || str_contains($haystack, 'photo') || str_contains($haystack, 'تصوير') || str_contains($haystack, 'مونتاج')) {
            return 'video';
        }
        if (str_contains($haystack, 'design') || str_contains($haystack, 'brand') || str_contains($haystack, 'تصميم') || str_contains($haystack, 'هوية') || str_contains($haystack, 'هويات')) {
            return 'design';
        }
        if (str_contains($haystack, 'media') || str_contains($haystack, 'social') || str_contains($haystack, 'ads') || str_contains($haystack, 'إعلان') || str_contains($haystack, 'اعلان') || str_contains($haystack, 'سوشيال') || str_contains($haystack, 'تواصل')) {
            return 'marketing';
        }

        return 'strategy';
    };
@endphp

<!-- Top Hero Header for Services -->
<section class="relative pt-36 pb-16 lg:pt-44 lg:pb-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto z-10 text-center">

    <!-- Breadcrumb -->
    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#1A0833]/80 border border-purple-700/40 text-xs text-gray-300 mb-6">
        <a href="{{ route('home') }}" class="hover:text-brand-orange transition">الرئيسية</a>
        <span class="text-brand-orange">/</span>
        <span class="text-brand-orange font-bold">خدماتنا الإبداعية والتسويقية</span>
    </div>

    <h1 class="text-4xl sm:text-6xl font-black text-white leading-tight">
        حلول تسويقية وإنتاجية تصنع
        <span class="gold-gradient-text block mt-2 text-5xl sm:text-7xl">الفارق الحقيقي</span>
        لعلامتك التجارية
    </h1>

    <p class="text-sm sm:text-base text-gray-300 max-w-3xl mx-auto mt-6 leading-relaxed font-normal">
        نقدم منظومة عمل إبداعية متكاملة تغطي كافة مراحل الإنتاج الرقمي من الفكرة والسكريبت، مروراً بالتصوير والمونتاج المتقن، وصولاً إلى إدارة الحملات الإعلانية ومضاعفة المبيعات.
    </p>

    <!-- Trust Badges -->
    <div class="flex flex-wrap items-center justify-center gap-4 sm:gap-8 pt-8 text-xs sm:text-sm text-gray-300">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-camera text-brand-orange"></i>
            <span class="font-bold">معدات سينمائية 4K و 60 FPS</span>
        </div>
        <div class="text-purple-600">•</div>
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-bolt text-brand-orange"></i>
            <span class="font-bold">تسليم المسودات خلال 48-72 ساعة</span>
        </div>
        <div class="text-purple-600">•</div>
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-chart-line text-emerald-400"></i>
            <span class="font-bold">استهداف دقيق بحساب الـ ROAS</span>
        </div>
    </div>
</section>

<!-- MAIN DYNAMIC SERVICES SECTION (مرتبطة بالكامل 100% بلوحة التحكم CMS) -->
<section class="py-16 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto relative z-10" x-data="{ activeCategory: 'all' }">

    <!-- Section Header -->
    <div class="text-center max-w-3xl mx-auto mb-12 space-y-3">
        <span class="text-xs font-black text-brand-orange uppercase tracking-widest px-4 py-1.5 rounded-full bg-brand-orange/10 border border-brand-orange/30 inline-flex items-center gap-2">
            <i class="fa-solid fa-sparkles text-brand-orange"></i>
            <span>منظومة متكاملة من {{ $servicesCount }} خدمات متخصصة</span>
        </span>
        <h2 class="text-3xl sm:text-5xl font-black text-white tracking-tight">خدماتنا التسويقية والإبداعية</h2>
        <p class="text-xs sm:text-sm text-gray-300 leading-relaxed max-w-2xl mx-auto">
            نقدم حلولاً مدروسة تجمع بين دقة الاستهداف وأعلى جودة إنتاج سينمائي ورقمي لبناء حضور استثنائي لعلامتك التجارية.
        </p>
    </div>

    <!-- Category Filter Tabs -->
    <div class="flex flex-wrap items-center justify-center gap-2.5 mb-14">
        <button type="button" @click="activeCategory = 'all'"
                :class="activeCategory === 'all' ? 'bg-gradient-to-r from-[#FF9420] via-[#FFBA70] to-[#BC6200] text-black font-black shadow-[0_0_25px_rgba(255,148,32,0.55)] scale-105' : 'bg-[#1B082B] text-gray-200 hover:text-white border-2 border-[#3E24C5]/60 hover:border-[#FF9420]'"
                class="px-5 py-2.5 rounded-2xl text-xs transition-all duration-200 flex items-center gap-2">
            <i class="fa-solid fa-layer-group"></i>
            <span>كافة الخدمات ({{ $servicesCount }})</span>
        </button>
        <button type="button" @click="activeCategory = 'video'"
                :class="activeCategory === 'video' ? 'bg-gradient-to-r from-[#FF9420] via-[#FFBA70] to-[#BC6200] text-black font-black shadow-[0_0_25px_rgba(255,148,32,0.55)] scale-105' : 'bg-[#1B082B] text-gray-200 hover:text-white border-2 border-[#3E24C5]/60 hover:border-[#FF9420]'"
                class="px-5 py-2.5 rounded-2xl text-xs transition-all duration-200 flex items-center gap-2">
            <i class="fa-solid fa-video text-[#FF9420]"></i>
            <span>الإنتاج المرئي والمونتاج</span>
        </button>
        <button type="button" @click="activeCategory = 'design'"
                :class="activeCategory === 'design' ? 'bg-gradient-to-r from-[#FF9420] via-[#FFBA70] to-[#BC6200] text-black font-black shadow-[0_0_25px_rgba(255,148,32,0.55)] scale-105' : 'bg-[#1B082B] text-gray-200 hover:text-white border-2 border-[#3E24C5]/60 hover:border-[#FF9420]'"
                class="px-5 py-2.5 rounded-2xl text-xs transition-all duration-200 flex items-center gap-2">
            <i class="fa-solid fa-bezier-curve text-[#FFBA70]"></i>
            <span>التصميم والبراندينج</span>
        </button>
        <button type="button" @click="activeCategory = 'marketing'"
                :class="activeCategory === 'marketing' ? 'bg-gradient-to-r from-[#FF9420] via-[#FFBA70] to-[#BC6200] text-black font-black shadow-[0_0_25px_rgba(255,148,32,0.55)] scale-105' : 'bg-[#1B082B] text-gray-200 hover:text-white border-2 border-[#3E24C5]/60 hover:border-[#FF9420]'"
                class="px-5 py-2.5 rounded-2xl text-xs transition-all duration-200 flex items-center gap-2">
            <i class="fa-solid fa-chart-line text-emerald-400"></i>
            <span>التسويق والإعلانات الممولة</span>
        </button>
        <button type="button" @click="activeCategory = 'strategy'"
                :class="activeCategory === 'strategy' ? 'bg-gradient-to-r from-[#FF9420] via-[#FFBA70] to-[#BC6200] text-black font-black shadow-[0_0_25px_rgba(255,148,32,0.55)] scale-105' : 'bg-[#1B082B] text-gray-200 hover:text-white border-2 border-[#3E24C5]/60 hover:border-[#FF9420]'"
                class="px-5 py-2.5 rounded-2xl text-xs transition-all duration-200 flex items-center gap-2">
            <i class="fa-solid fa-lightbulb text-[#FFBA70]"></i>
            <span>الخطط وتحليل البيانات والمحتوى</span>
        </button>
    </div>

    <!-- Dynamic Services List (Exactly matching CMS active services, alternating right/left) -->
    <div class="space-y-12">
        @forelse($activeServices as $idx => $service)
        @php
            $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            $isOdd = ($idx % 2 === 0);
            $filterGroup = $resolveFilterGroup($service);
            $bulletLines = [];
            if (! empty($service->full_description)) {
                $rawLines = preg_split('/[\r\n]+/', trim((string) $service->full_description));
                foreach ($rawLines as $line) {
                    $clean = trim(ltrim(trim($line), "-•*✓✔▪ "));
                    if ($clean !== '') {
                        $bulletLines[] = $clean;
                    }
                }
            }
        @endphp
        <div id="{{ $service->slug }}"
             x-show="activeCategory === 'all' || activeCategory === '{{ $filterGroup }}'"
             x-transition
             class="relative rounded-[2.2rem] p-6 sm:p-10 lg:p-12 bg-gradient-to-br from-[#130426]/90 via-[#180730]/85 to-[#0E031E]/95 border border-purple-800/60 hover:border-brand-orange/80 transition-all duration-500 shadow-2xl hover:shadow-[0_0_45px_rgba(255,148,32,0.18)] group overflow-hidden">

            <!-- Watermark Number & Ambient Glow -->
            <div class="absolute top-3 left-6 text-7xl sm:text-8xl font-black text-white/[0.04] select-none font-mono pointer-events-none group-hover:text-brand-orange/[0.08] transition-colors">{{ $num }}</div>
            <div class="absolute -bottom-24 {{ $isOdd ? '-left-24 bg-brand-orange/10 group-hover:bg-brand-orange/15' : '-right-24 bg-purple-600/10 group-hover:bg-purple-600/15' }} w-72 h-72 rounded-full blur-3xl pointer-events-none transition-all"></div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center relative z-10">
                <div class="lg:col-span-7 space-y-5 {{ $isOdd ? 'lg:order-1' : 'lg:order-2' }}">
                    <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full {{ $isOdd ? 'bg-brand-orange/15 border border-brand-orange/40 text-brand-orange' : 'bg-purple-500/20 border border-purple-500/40 text-purple-200' }} text-xs font-black shadow-sm">
                        <i class="{{ $service->display_icon }}"></i>
                        <span>الخدمة {{ $num }} • {{ $service->subtitle ?: $service->category_arabic }}</span>
                    </div>

                    <h2 class="text-2xl sm:text-4xl font-black text-white tracking-tight group-hover:text-brand-orange transition-colors">
                        {{ $service->title_ar }}
                    </h2>

                    @if($service->short_description)
                    <p class="text-xs sm:text-sm text-gray-300 leading-relaxed font-normal">
                        {{ $service->short_description }}
                    </p>
                    @endif

                    @if(count($bulletLines) > 1)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        @foreach(array_slice($bulletLines, 0, 6) as $bLine)
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-[#1b0a33]/60 border border-purple-800/40 text-gray-200 text-xs">
                            <span class="w-6 h-6 rounded-lg bg-brand-orange/20 text-brand-orange flex items-center justify-center text-xs shrink-0"><i class="fa-solid fa-check"></i></span>
                            <span>{{ $bLine }}</span>
                        </div>
                        @endforeach
                    </div>
                    @elseif(count($bulletLines) === 1 && $bulletLines[0] !== trim((string) $service->short_description))
                    <p class="text-xs text-gray-400 leading-relaxed">
                        {{ $bulletLines[0] }}
                    </p>
                    @endif
                </div>

                <!-- Visual Image Frame -->
                <div class="lg:col-span-5 bg-[#140528]/80 rounded-2xl p-4 border border-purple-800/60 hover:border-brand-orange/50 transition shadow-inner space-y-4 {{ $isOdd ? 'lg:order-2' : 'lg:order-1' }}">
                    <div class="relative aspect-video rounded-xl overflow-hidden bg-black/60 border border-purple-700/40 group/img">
                        <img src="{{ $service->display_image }}"
                             alt="{{ $service->title_ar }}"
                             loading="lazy"
                             onerror="this.onerror=null;this.src='{{ asset('images/portfolio/social_1.webp') }}';"
                             class="w-full h-full object-cover group-hover/img:scale-105 transition-transform duration-700">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent"></div>
                        @if($service->subtitle || $service->category_arabic)
                        <span class="absolute bottom-3 right-3 text-[11px] font-bold text-white bg-black/75 px-3 py-1.5 rounded-xl backdrop-blur-md border border-brand-orange/40 shadow-lg">
                            <i class="{{ $service->display_icon }} text-brand-orange ml-1"></i> {{ $service->subtitle ?: $service->category_arabic }}
                        </span>
                        @endif
                    </div>
                    <a href="https://wa.me/201062330838?text={{ urlencode('مرحباً وكالة بريق، أرغب في الاستفسار عن خدمة '.$service->title_ar) }}"
                       target="_blank"
                       class="w-full py-3.5 rounded-xl bg-gradient-to-l from-brand-orange to-[#FF7A00] text-brand-dark font-black text-xs transition flex items-center justify-center gap-2 shadow-lg shadow-orange-500/20 hover:brightness-110 active:scale-95">
                        <i class="fa-brands fa-whatsapp text-base"></i>
                        <span>طلب هذه الخدمة المباشرة</span>
                    </a>
                </div>
            </div>
        </div>
        @empty
        <div class="text-center py-16 rounded-3xl bg-[#130426]/80 border border-purple-800/50 text-gray-300">
            <i class="fa-solid fa-briefcase text-4xl text-brand-orange mb-3"></i>
            <p class="text-sm font-bold">جاري تحديث قائمة الخدمات، يرجى المحاولة بعد قليل.</p>
        </div>
        @endforelse
    </div>

</section>

<!-- BOTTOM CTA -->
<section class="py-20 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto text-center relative z-10">
    <div class="glass-card-purple rounded-[2.5rem] p-10 sm:p-14 border border-brand-orange/40 shadow-2xl space-y-6">
        <h2 class="text-3xl sm:text-4xl font-black text-white">هل تحتاج باقة مخصصة تجمع أكثر من خدمة؟</h2>
        <p class="text-xs sm:text-sm text-gray-300 max-w-2xl mx-auto leading-relaxed">
            نقوم بتصميم خطط إنتاج وتسويق مخصصة تدمج التصوير والمونتاج وإدارة الإعلانات لتلبية أهداف نشاطك التجاري بأفضل عائد استثماري.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-4 pt-2">
            <a href="{{ route('public.contact') }}" class="px-8 py-3.5 rounded-xl bg-gradient-to-l from-brand-orange to-[#FF7A00] text-brand-dark font-black text-xs shadow-xl transition hover:brightness-110">
                طلب استشارة تسويقية مخصصة
            </a>
            <a href="https://wa.me/201062330838" target="_blank" class="px-8 py-3.5 rounded-xl bg-[#1D0838] hover:bg-purple-900/60 border border-brand-orange/50 text-white font-bold text-xs transition flex items-center gap-2">
                <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                <span>محادثة واتساب مباشرة</span>
            </a>
        </div>
    </div>
</section>
@endsection
