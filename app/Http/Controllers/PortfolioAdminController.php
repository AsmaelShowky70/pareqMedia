<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Partner;
use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortfolioAdminController extends Controller
{
    public function index()
    {
        if (\Illuminate\Support\Facades\Auth::user()?->isEmployee() || \Illuminate\Support\Facades\Auth::user()?->isAccountant()) {
            abort(403, 'غير مصرح لك بالدخول إلى إدارة محتوى الموقع.');
        }

        \App\Support\DatabaseSchemaAligner::align();

        $services = Service::orderBy('sort_order')->latest()->get();
        $portfolioItems = PortfolioItem::with('service')->orderBy('sort_order')->latest()->get();
        $inquiries = Inquiry::latest()->paginate(15);
        $serviceCategories = Service::getCategories();

        try {
            $partners = Partner::orderBy('sort_order')->latest()->get();
        } catch (\Throwable $e) {
            $partners = collect();
        }

        try {
            $testimonials = Testimonial::orderBy('sort_order')->latest()->get();
        } catch (\Throwable $e) {
            $testimonials = collect();
        }

        try {
            $teamMembers = TeamMember::orderBy('sort_order')->get();
        } catch (\Throwable $e) {
            $teamMembers = collect();
        }

        $stats = SiteSetting::getFrontendStats();
        $promoVideo = SiteSetting::getPromoVideoData();
        $socialLinks = SiteSetting::getSocialLinks();

        return view('cms.index', compact('services', 'portfolioItems', 'inquiries', 'serviceCategories', 'partners', 'testimonials', 'teamMembers', 'stats', 'promoVideo', 'socialLinks'));
    }

    public function storeService(Request $request)
    {
        $validated = $request->validate([
            'title_ar' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'category' => 'required|string',
            'icon' => 'required|string',
            'image' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:12288',
            'short_description' => 'required|string',
            'full_description' => 'nullable|string',
            'starting_price' => 'nullable|numeric|min:0',
        ]);

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $uploadPath = public_path('uploads/services');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['image'] = '/uploads/services/' . $filename;
        } elseif (!empty($validated['image'])) {
            $validated['image'] = \App\Support\MediaHelper::downloadAndCacheGoogleDrive($validated['image']);
        }

        // Auto generate slug
        $baseSlug = ! empty($validated['title_en']) ? Str::slug($validated['title_en']) : Str::slug($validated['title_ar']);
        if (empty($baseSlug)) {
            $baseSlug = 'service';
        }
        $slug = $baseSlug.'-'.time();
        $validated['slug'] = $slug;
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = Service::count() + 1;

        \App\Support\DatabaseSchemaAligner::alignServices();
        try {
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing('services');
            if (!empty($cols)) {
                $validated = array_intersect_key($validated, array_flip($cols));
            }
        } catch (\Throwable $e) {}

        Service::create($validated);

        return back()->with('success', 'تمت إضافة الخدمة الجديدة بنجاح وربطها بالسلايدر 3D وباقي أقسام الموقع.');
    }

    public function updateService(Request $request, Service $service)
    {
        $validated = $request->validate([
            'title_ar' => 'required|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'category' => 'required|string',
            'icon' => 'required|string',
            'image' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:12288',
            'short_description' => 'required|string',
            'full_description' => 'nullable|string',
            'starting_price' => 'nullable|numeric|min:0',
            'sort_order' => 'nullable|integer',
        ]);

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $uploadPath = public_path('uploads/services');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['image'] = '/uploads/services/' . $filename;
        } elseif (!empty($validated['image'])) {
            $validated['image'] = \App\Support\MediaHelper::downloadAndCacheGoogleDrive($validated['image']);
        }

        $validated['is_active'] = $request->boolean('is_active');

        \App\Support\DatabaseSchemaAligner::alignServices();
        try {
            $cols = \Illuminate\Support\Facades\Schema::getColumnListing('services');
            if (!empty($cols)) {
                $validated = array_intersect_key($validated, array_flip($cols));
            }
        } catch (\Throwable $e) {}

        $service->update($validated);

        return back()->with('success', 'تم تعديل وتحديث بيانات الخدمة بنجاح.');
    }

    public function destroyService(Service $service)
    {
        $service->delete();

        return back()->with('success', 'تم حذف الخدمة بنجاح.');
    }

    public function storePortfolioItem(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_id' => 'nullable|exists:services,id',
            'client_name' => 'nullable|string',
            'client_country' => 'nullable|string',
            'category' => 'required|string',
            'video_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'thumbnail_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:12288',
            'video_file' => 'nullable|mimes:mp4,webm,mov,ogg|max:51200',
            'gallery_files' => 'nullable|array',
            'gallery_files.*' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:15360',
            'gallery_urls' => 'nullable|string',
            'metrics' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        // 1. Smart cross-input detection: If user pasted a Google Drive link into video_url,
        // treat it as the image/thumbnail and clear video_url so it doesn't fail as a video.
        if (!empty($validated['video_url'])) {
            $isDrive = str_contains($validated['video_url'], 'drive.google.com') || str_contains($validated['video_url'], 'googleusercontent.com');
            if ($isDrive) {
                if (empty($validated['thumbnail']) || $validated['thumbnail'] === '/images/portfolio/social_1.webp') {
                    $validated['thumbnail'] = $validated['video_url'];
                }
                $validated['video_url'] = null;
            }
        }

        // 2. Handle uploaded image file
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $uploadPath = public_path('uploads/portfolio');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['thumbnail'] = '/uploads/portfolio/' . $filename;
        } elseif (!empty($validated['thumbnail'])) {
            // Convert Google Drive links to direct Cloud CDN URL (0 MB hosting storage consumed!)
            $validated['thumbnail'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['thumbnail']);
        }

        // 3. Handle uploaded video file
        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $uploadPath = public_path('uploads/videos');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['video_url'] = '/uploads/videos/' . $filename;
        }

        // 4. Handle gallery images (Multi-Image Campaign Slides / Branding Items)
        $gallery = [];
        if ($request->hasFile('gallery_files')) {
            $galleryPath = public_path('uploads/portfolio/gallery');
            if (!file_exists($galleryPath)) {
                @mkdir($galleryPath, 0755, true);
            }
            foreach ($request->file('gallery_files') as $gFile) {
                if ($gFile && $gFile->isValid()) {
                    $gFilename = time() . '_' . Str::random(10) . '.' . $gFile->getClientOriginalExtension();
                    $gFile->move($galleryPath, $gFilename);
                    $gallery[] = '/uploads/portfolio/gallery/' . $gFilename;
                }
            }
        }
        if (!empty($validated['gallery_urls'])) {
            $rawLines = preg_split('/[\r\n,]+/', $validated['gallery_urls']);
            foreach ($rawLines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    $cleanUrl = \App\Support\MediaHelper::convertToDirectCdnUrl($line);
                    if ($cleanUrl && !in_array($cleanUrl, $gallery, true)) {
                        $gallery[] = $cleanUrl;
                    }
                }
            }
        }
        $validated['gallery_images'] = !empty($gallery) ? $gallery : null;

        // 5. Identify if category is an image/design type
        $imageCategories = ['social_design', 'branding', 'youtube_thumbnail', 'ad_results', 'design', 'campaigns'];
        $isImageCategory = in_array($validated['category'] ?? '', $imageCategories, true);

        // 6. If thumbnail was not provided and we have a YouTube video, auto-fetch high-res YouTube thumbnail
        if (empty($validated['thumbnail']) && !empty($validated['video_url'])) {
            $ytThumb = \App\Support\MediaHelper::fetchAndCacheYouTubeThumbnail($validated['video_url']);
            if ($ytThumb) {
                $validated['thumbnail'] = $ytThumb;
            }
        }

        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['thumbnail'] = $validated['thumbnail'] ?? '/images/portfolio/social_1.webp';
        $validated['thumbnail_url'] = $validated['thumbnail'];

        if ($isImageCategory || empty($validated['video_url'])) {
            $validated['media_type'] = 'image';
            $validated['media_url'] = $validated['thumbnail'];
            $validated['video_url'] = null;
        } else {
            $validated['media_type'] = 'video';
            $validated['media_url'] = $validated['video_url'];
        }

        $validated['sort_order'] = PortfolioItem::count() + 1;

        \App\Support\DatabaseSchemaAligner::alignPortfolioItems();
        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('portfolio_items');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        PortfolioItem::create($validated);

        return back()->with('success', 'تمت إضافة العمل إلى معرض أعمال الموقع بنجاح ويظهر الآن للزوار فوراً.');
    }

    public function updatePortfolioItem(Request $request, PortfolioItem $portfolioItem)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'service_id' => 'nullable|exists:services,id',
            'client_name' => 'nullable|string',
            'client_country' => 'nullable|string',
            'category' => 'required|string',
            'video_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'thumbnail_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:12288',
            'video_file' => 'nullable|mimes:mp4,webm,mov,ogg|max:51200',
            'gallery_files' => 'nullable|array',
            'gallery_files.*' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:15360',
            'gallery_urls' => 'nullable|string',
            'existing_gallery' => 'nullable|array',
            'existing_gallery.*' => 'nullable|string',
            'metrics' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        // 1. Smart cross-input detection: If user pasted a Google Drive link into video_url,
        // treat it as the image/thumbnail and clear video_url.
        if (!empty($validated['video_url'])) {
            $isDrive = str_contains($validated['video_url'], 'drive.google.com') || str_contains($validated['video_url'], 'googleusercontent.com');
            if ($isDrive) {
                if (empty($validated['thumbnail']) || $validated['thumbnail'] === '/images/portfolio/social_1.webp') {
                    $validated['thumbnail'] = $validated['video_url'];
                }
                $validated['video_url'] = null;
            }
        }

        // 2. Handle uploaded image file
        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $uploadPath = public_path('uploads/portfolio');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['thumbnail'] = '/uploads/portfolio/' . $filename;
            $validated['thumbnail_url'] = $validated['thumbnail'];
        } elseif (!empty($validated['thumbnail'])) {
            // Convert Google Drive links to direct Cloud CDN URL (0 MB hosting storage consumed!)
            $validated['thumbnail'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['thumbnail']);
            $validated['thumbnail_url'] = $validated['thumbnail'];
        }

        // 3. Handle uploaded video file
        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $uploadPath = public_path('uploads/videos');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['video_url'] = '/uploads/videos/' . $filename;
            $validated['media_url'] = $validated['video_url'];
        }

        // 4. Handle gallery images (existing, uploaded, and newly typed URLs)
        $currentGallery = is_array($portfolioItem->gallery_images) ? $portfolioItem->gallery_images : [];
        if ($request->has('existing_gallery')) {
            $currentGallery = array_values(array_filter($request->input('existing_gallery', [])));
        }

        if ($request->hasFile('gallery_files')) {
            $galleryPath = public_path('uploads/portfolio/gallery');
            if (!file_exists($galleryPath)) {
                @mkdir($galleryPath, 0755, true);
            }
            foreach ($request->file('gallery_files') as $gFile) {
                if ($gFile && $gFile->isValid()) {
                    $gFilename = time() . '_' . Str::random(10) . '.' . $gFile->getClientOriginalExtension();
                    $gFile->move($galleryPath, $gFilename);
                    $currentGallery[] = '/uploads/portfolio/gallery/' . $gFilename;
                }
            }
        }

        if (!empty($validated['gallery_urls'])) {
            $rawLines = preg_split('/[\r\n,]+/', $validated['gallery_urls']);
            foreach ($rawLines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    $cleanUrl = \App\Support\MediaHelper::convertToDirectCdnUrl($line);
                    if ($cleanUrl && !in_array($cleanUrl, $currentGallery, true)) {
                        $currentGallery[] = $cleanUrl;
                    }
                }
            }
        }
        $validated['gallery_images'] = !empty($currentGallery) ? $currentGallery : null;

        // 5. Identify if category is an image/design type
        $imageCategories = ['social_design', 'branding', 'youtube_thumbnail', 'ad_results', 'design', 'campaigns'];
        $isImageCategory = in_array($validated['category'] ?? '', $imageCategories, true);

        // 6. If thumbnail wasn't given, or is still the mock image, and video_url is a YouTube video:
        if (!empty($validated['video_url']) && (empty($validated['thumbnail']) || $validated['thumbnail'] === '/images/portfolio/social_1.webp')) {
            $ytThumb = \App\Support\MediaHelper::fetchAndCacheYouTubeThumbnail($validated['video_url']);
            if ($ytThumb) {
                $validated['thumbnail'] = $ytThumb;
                $validated['thumbnail_url'] = $ytThumb;
            }
        }

        $validated['is_featured'] = $request->boolean('is_featured');

        if ($isImageCategory || empty($validated['video_url'])) {
            $validated['media_type'] = 'image';
            $validated['video_url'] = null;
            $validated['media_url'] = $validated['thumbnail'] ?? ($portfolioItem->thumbnail ?: asset('images/portfolio/social_1.webp'));
        } else {
            $validated['media_type'] = 'video';
            $validated['media_url'] = $validated['video_url'];
        }

        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('portfolio_items');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        $portfolioItem->update($validated);

        return back()->with('success', 'تم تحديث بيانات العمل في معرض الموقع بنجاح.');
    }

    public function destroyPortfolioItem(PortfolioItem $portfolioItem)
    {
        $portfolioItem->delete();

        return back()->with('success', 'تم حذف العمل من المعرض بنجاح.');
    }

    public function updateInquiryStatus(Request $request, Inquiry $inquiry)
    {
        $inquiry->update([
            'status' => $request->status,
        ]);

        return back()->with('success', 'تم تحديث حالة طلب الاستشارة.');
    }

    // =========================================================================
    // PARTNERS CRUD (شركاء النجاح والعلامات التجارية)
    // =========================================================================
    public function storePartner(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'logo_url' => 'nullable|string',
            'logo_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:10240',
        ]);

        if ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $uploadPath = public_path('uploads/partners');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['logo_url'] = '/uploads/partners/' . $filename;
        } elseif (!empty($validated['logo_url'])) {
            $validated['logo_url'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['logo_url']);
        }

        \App\Support\DatabaseSchemaAligner::alignPartners();

        $validated['is_active'] = $request->boolean('is_active', true);
        try {
            $validated['sort_order'] = Partner::count() + 1;
        } catch (\Throwable $e) {
            \App\Support\DatabaseSchemaAligner::alignPartners();
            $validated['sort_order'] = 1;
        }

        Partner::create($validated);

        return back()->with('success', 'تمت إضافة الشريك أو العلامة التجارية بنجاح وتظهر في الموقع الرئيسي فوراً.');
    }

    public function updatePartner(Request $request, Partner $partner)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'logo_url' => 'nullable|string',
            'logo_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:10240',
        ]);

        if ($request->hasFile('logo_file')) {
            $file = $request->file('logo_file');
            $uploadPath = public_path('uploads/partners');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['logo_url'] = '/uploads/partners/' . $filename;
        } elseif (!empty($validated['logo_url'])) {
            $validated['logo_url'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['logo_url']);
        }

        $validated['is_active'] = $request->boolean('is_active');

        $partner->update($validated);

        return back()->with('success', 'تم تعديل بيانات الشريك بنجاح.');
    }

    public function destroyPartner(Partner $partner)
    {
        $partner->delete();

        return back()->with('success', 'تم حذف الشريك بنجاح.');
    }

    // =========================================================================
    // TESTIMONIALS CRUD (آراء العملاء وفيديوهات الفيدباك)
    // =========================================================================
    public function storeTestimonial(Request $request)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_title' => 'nullable|string|max:255',
            'client_country' => 'nullable|string|max:255',
            'type' => 'required|string|in:video_reel,image_review,text_review',
            'content' => 'nullable|string',
            'rating' => 'nullable|integer|min:1|max:5',
            'media_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'thumbnail_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'video_file' => 'nullable|mimes:mp4,webm,mov|max:51200',
        ]);

        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $uploadPath = public_path('uploads/testimonials');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['thumbnail'] = '/uploads/testimonials/' . $filename;
        } elseif (!empty($validated['thumbnail'])) {
            $validated['thumbnail'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['thumbnail']);
        }

        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $uploadPath = public_path('uploads/testimonials/videos');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['media_url'] = '/uploads/testimonials/videos/' . $filename;
        } elseif (!empty($validated['media_url'])) {
            // Normalize YouTube URL and support /shorts/...
            $validated['media_url'] = \App\Support\MediaHelper::normalizeYouTubeUrl($validated['media_url']);
        }

        // Auto-fetch YouTube thumbnail if thumbnail was not explicitly uploaded
        if (empty($validated['thumbnail']) && !empty($validated['media_url'])) {
            $ytThumb = \App\Support\MediaHelper::fetchAndCacheYouTubeThumbnail($validated['media_url']);
            if ($ytThumb) {
                $validated['thumbnail'] = $ytThumb;
            }
        }

        \App\Support\DatabaseSchemaAligner::alignTestimonials();

        $validated['rating'] = $validated['rating'] ?? 5;
        $validated['is_active'] = $request->boolean('is_active', true);
        try {
            $validated['sort_order'] = Testimonial::count() + 1;
        } catch (\Throwable $e) {
            \App\Support\DatabaseSchemaAligner::alignTestimonials();
            $validated['sort_order'] = 1;
        }

        Testimonial::create($validated);

        return back()->with('success', 'تمت إضافة رأي/فيديو الفيدباك بنجاح ويظهر في الموقع فوراً.');
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial)
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_title' => 'nullable|string|max:255',
            'client_country' => 'nullable|string|max:255',
            'type' => 'required|string|in:video_reel,image_review,text_review',
            'content' => 'nullable|string',
            'rating' => 'nullable|integer|min:1|max:5',
            'media_url' => 'nullable|string',
            'thumbnail' => 'nullable|string',
            'thumbnail_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'video_file' => 'nullable|mimes:mp4,webm,mov|max:51200',
        ]);

        if ($request->hasFile('thumbnail_file')) {
            $file = $request->file('thumbnail_file');
            $uploadPath = public_path('uploads/testimonials');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['thumbnail'] = '/uploads/testimonials/' . $filename;
        } elseif (!empty($validated['thumbnail'])) {
            $validated['thumbnail'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['thumbnail']);
        }

        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $uploadPath = public_path('uploads/testimonials/videos');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['media_url'] = '/uploads/testimonials/videos/' . $filename;
        } elseif (!empty($validated['media_url'])) {
            // Normalize YouTube URL and support /shorts/...
            $validated['media_url'] = \App\Support\MediaHelper::normalizeYouTubeUrl($validated['media_url']);
        }

        // Auto-fetch YouTube thumbnail if thumbnail was not explicitly uploaded
        if (empty($validated['thumbnail']) && !empty($validated['media_url'])) {
            $ytThumb = \App\Support\MediaHelper::fetchAndCacheYouTubeThumbnail($validated['media_url']);
            if ($ytThumb) {
                $validated['thumbnail'] = $ytThumb;
            }
        }

        $validated['is_active'] = $request->boolean('is_active');
        $testimonial->update($validated);

        return back()->with('success', 'تم تعديل بيانات الفيدباك بنجاح.');
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', 'تم حذف الفيدباك بنجاح.');
    }

    public function updateStats(Request $request)
    {
        $validated = $request->validate([
            'stat_sync_mode' => 'required|in:custom,live',
            'stat_projects_count' => 'required|numeric|min:0',
            'stat_projects_label' => 'required|string|max:255',
            'stat_clients_count' => 'required|numeric|min:0',
            'stat_clients_label' => 'required|string|max:255',
            'stat_years_count' => 'required|numeric|min:0',
            'stat_years_label' => 'required|string|max:255',
            'stat_team_count' => 'required|numeric|min:0',
            'stat_team_label' => 'required|string|max:255',
        ]);

        \App\Support\DatabaseSchemaAligner::alignSiteSettings();

        foreach ($validated as $key => $val) {
            SiteSetting::set($key, $val);
        }

        return back()->with('success', 'تم حفظ وتحديث إحصائيات المنصة ومؤشرات النجاح المعروضة في الموقع بنجاح.');
    }

    public function storeTeamMember(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|string|max:255',
            'dept' => 'nullable|string|max:255',
            'quote' => 'nullable|string',
            'image_url' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:10240',
            'icon' => 'nullable|string|max:100',
            'gradient' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable',
        ]);

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $uploadPath = public_path('uploads/team');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['image_url'] = '/uploads/team/' . $filename;
        } elseif (!empty($validated['image_url'])) {
            $validated['image_url'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['image_url']);
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $validated['sort_order'] ?? (TeamMember::count() + 1);
        $validated['letter'] = mb_substr($validated['name'], 0, 1, 'UTF-8');
        $validated['icon'] = $validated['icon'] ?? 'fa-solid fa-user';
        $validated['gradient'] = $validated['gradient'] ?? 'from-brand-orange to-[#FF7A00]';

        TeamMember::create($validated);

        return back()->with('success', 'تمت إضافة عضو الفريق بنجاح ويظهر في صفحة من نحن فوراً.');
    }

    public function updateTeamMember(Request $request, TeamMember $teamMember)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|string|max:255',
            'dept' => 'nullable|string|max:255',
            'quote' => 'nullable|string',
            'image_url' => 'nullable|string',
            'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif,svg|max:10240',
            'icon' => 'nullable|string|max:100',
            'gradient' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable',
        ]);

        if ($request->hasFile('image_file')) {
            $file = $request->file('image_file');
            $uploadPath = public_path('uploads/team');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['image_url'] = '/uploads/team/' . $filename;
        } elseif (!empty($validated['image_url'])) {
            $validated['image_url'] = \App\Support\MediaHelper::convertToDirectCdnUrl($validated['image_url']);
        }

        $validated['is_active'] = $request->boolean('is_active', true);
        if (isset($validated['name'])) {
            $validated['letter'] = mb_substr($validated['name'], 0, 1, 'UTF-8');
        }

        $teamMember->update($validated);

        return back()->with('success', 'تم تحديث بيانات عضو الفريق بنجاح.');
    }

    public function destroyTeamMember(TeamMember $teamMember)
    {
        $teamMember->delete();

        return back()->with('success', 'تم حذف عضو الفريق بنجاح.');
    }

    public function updatePromoVideo(Request $request)
    {
        $validated = $request->validate([
            'promo_title' => 'required|string|max:255',
            'promo_subtitle' => 'nullable|string|max:500',
            'promo_badge' => 'nullable|string|max:255',
            'promo_tag' => 'nullable|string|max:100',
            'promo_video_url' => 'nullable|string',
            'promo_video_file' => 'nullable|file|mimes:mp4,webm,mov,ogg,mkv|max:204800',
            'promo_poster_url' => 'nullable|string',
            'promo_poster_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:15360',
        ]);

        \App\Support\DatabaseSchemaAligner::alignSiteSettings();

        SiteSetting::set('promo_title', $validated['promo_title']);
        SiteSetting::set('promo_subtitle', $validated['promo_subtitle'] ?? '');
        SiteSetting::set('promo_badge', $validated['promo_badge'] ?? 'فيديو شو ريل وكالة بريق الرسمي');
        SiteSetting::set('promo_tag', $validated['promo_tag'] ?? 'PARIQ SHOWREEL • 4K');

        if ($request->hasFile('promo_video_file')) {
            $file = $request->file('promo_video_file');
            $uploadPath = public_path('uploads/videos');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = 'promo_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            SiteSetting::set('promo_video_url', '/uploads/videos/' . $filename);
        } elseif ($request->filled('promo_video_url')) {
            $videoUrl = $request->input('promo_video_url');
            $videoUrl = \App\Support\MediaHelper::convertToDirectCdnUrl($videoUrl);
            SiteSetting::set('promo_video_url', $videoUrl);
        }

        if ($request->hasFile('promo_poster_file')) {
            $file = $request->file('promo_poster_file');
            $uploadPath = public_path('uploads/videos');
            if (!file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = 'poster_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            SiteSetting::set('promo_poster_url', '/uploads/videos/' . $filename);
        } elseif ($request->filled('promo_poster_url')) {
            SiteSetting::set('promo_poster_url', \App\Support\MediaHelper::convertToDirectCdnUrl($request->input('promo_poster_url')));
        }

        return back()->with('success', 'تم حفظ وتحديث فيديو البرومو والشو ريل بنجاح.');
    }

    public function resetPromoVideo()
    {
        \App\Support\DatabaseSchemaAligner::alignSiteSettings();

        SiteSetting::set('promo_video_url', null);
        SiteSetting::set('promo_poster_url', null);
        SiteSetting::set('promo_title', 'شاهد إبداع بريق في دقيقة واحدة');
        SiteSetting::set('promo_subtitle', 'أعمالنا السينمائية ومونتاجنا الإعلاني بملء الشاشة بجودة فائقة');
        SiteSetting::set('promo_badge', 'فيديو شو ريل وكالة بريق الرسمي');
        SiteSetting::set('promo_tag', 'PARIQ SHOWREEL • 4K');

        return back()->with('success', 'تمت استعادة فيديو البرومو الافتراضي الأصلي للوكالة بنجاح.');
    }

    public function updateSocialLinks(Request $request)
    {
        $validated = $request->validate([
            'social_facebook' => 'nullable|string|max:500',
            'social_instagram' => 'nullable|string|max:500',
            'social_tiktok' => 'nullable|string|max:500',
            'social_whatsapp' => 'nullable|string|max:500',
        ]);

        \App\Support\DatabaseSchemaAligner::alignSiteSettings();

        if (array_key_exists('social_facebook', $validated)) {
            SiteSetting::set('social_facebook', $validated['social_facebook']);
        }
        if (array_key_exists('social_instagram', $validated)) {
            SiteSetting::set('social_instagram', $validated['social_instagram']);
        }
        if (array_key_exists('social_tiktok', $validated)) {
            SiteSetting::set('social_tiktok', $validated['social_tiktok']);
        }
        if (array_key_exists('social_whatsapp', $validated)) {
            SiteSetting::set('social_whatsapp', $validated['social_whatsapp']);
        }

        return back()->with('success', 'تم حفظ وتحديث روابط منصات التواصل الاجتماعي بنجاح.');
    }

    /**
     * Stream or redirect Google Drive cached media via internal domain URL.
     */
    public function streamDriveMedia(string $id)
    {
        $cached = \App\Support\MediaHelper::downloadAndCacheGoogleDrive($id);
        if ($cached && !str_starts_with($cached, 'http')) {
            $path = public_path(ltrim($cached, '/'));
            if (file_exists($path)) {
                return response()->file($path, [
                    'Cache-Control' => 'public, max-age=31536000',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }
        }

        // Direct cURL stream fallback (only if response is a genuine image, never HTML)
        $candidates = [
            'https://drive.google.com/thumbnail?id=' . $id . '&sz=w1920',
            'https://lh3.googleusercontent.com/d/' . $id . '=w1920',
        ];
        foreach ($candidates as $directUrl) {
            $ch = curl_init($directUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
            $data = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'image/jpeg';
            curl_close($ch);

            if ($httpCode === 200 && is_string($data) && \App\Support\MediaHelper::detectValidImageExtension($data, is_string($contentType) ? $contentType : null) !== null) {
                return response($data, 200, [
                    'Content-Type' => $contentType,
                    'Cache-Control' => 'public, max-age=31536000',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }
        }

        return redirect('https://drive.google.com/thumbnail?id=' . $id . '&sz=w1920');
    }
}
