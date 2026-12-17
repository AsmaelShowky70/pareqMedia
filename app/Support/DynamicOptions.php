<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Str;

class DynamicOptions
{
    protected static array $cache = [];

    public static function defaults(string $group): array
    {
        return match ($group) {
            'client_statuses' => [
                'active' => 'تعاقد نشط',
                'lead' => 'عميل محتمل (Lead)',
                'paused' => 'متوقف مؤقتاً',
                'completed' => 'منتهي التعاقد',
            ],
            'project_statuses' => [
                'planning' => 'تخطيط وتجهيز',
                'in_progress' => 'جاري التنفيذ',
                'review' => 'مراجعة العميل',
                'delivered' => 'تم التسليم للمدير',
                'completed' => 'مكتمل ومعتمد',
                'cancelled' => 'ملغي',
            ],
            'project_categories' => [
                'video_production' => 'إنتاج مرئي وتصوير سينمائي',
                'social_media' => 'إدارة سوشيال ميديا ومحتوى',
                'branding' => 'تصميم هوية بصرية وبراندينج',
                'paid_ads' => 'حملات إعلانية وميديا باينج',
                'motion_graphics' => 'موشن جرافيك',
                'full_package' => 'باقة تسويقية متكاملة',
            ],
            'content_statuses' => [
                'scheduled' => 'مجدول للنشر',
                'in_progress' => 'جاري التجهيز',
                'ready' => 'جاهز للنشر',
                'published' => 'تم النشر',
                'delayed' => 'مؤجل',
                'cancelled' => 'ملغي',
            ],
            'content_types' => [
                'reel' => 'فيديو ريلز (Reel)',
                'post' => 'بوست تصميم (Post)',
                'carousel' => 'كاروسيل (Carousel)',
                'story' => 'ستوري (Story)',
                'video' => 'فيديو طويل (YouTube)',
                'motion' => 'موشن جرافيك',
            ],
            'payment_methods' => [
                'instapay' => 'إنستاباي (InstaPay)',
                'vodafone_cash' => 'فودافون كاش',
                'bank' => 'تحويل بنكي',
                'cash' => 'كاش / خزينة نقدية',
            ],
            default => [],
        };
    }

    public static function allowedGroups(): array
    {
        return [
            'client_statuses',
            'project_statuses',
            'project_categories',
            'content_statuses',
            'content_types',
            'payment_methods',
        ];
    }

    public static function get(string $group): array
    {
        if (isset(self::$cache[$group])) {
            return self::$cache[$group];
        }

        $raw = SiteSetting::get('dynamic_opt_'.$group);
        if (! empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ! empty($decoded)) {
                return self::$cache[$group] = $decoded;
            }
        }

        return self::$cache[$group] = self::defaults($group);
    }

    public static function label(string $group, ?string $key, string $fallback = '-'): string
    {
        if (empty($key)) {
            return $fallback;
        }
        $opts = self::get($group);

        return $opts[$key] ?? $key;
    }

    public static function add(string $group, string $name): string
    {
        DatabaseSchemaAligner::alignSiteSettings();
        $opts = self::get($group);
        $baseKey = Str::slug($name, '_');
        if (empty($baseKey)) {
            $baseKey = 'opt_'.substr(md5($name.microtime()), 0, 8);
        }
        $key = $baseKey;
        $i = 1;
        while (isset($opts[$key])) {
            $key = $baseKey.'_'.$i++;
        }

        $opts[$key] = trim($name);
        SiteSetting::set('dynamic_opt_'.$group, json_encode($opts, JSON_UNESCAPED_UNICODE));
        unset(self::$cache[$group]);

        return $key;
    }

    public static function rename(string $group, string $key, string $newName): bool
    {
        DatabaseSchemaAligner::alignSiteSettings();
        $opts = self::get($group);
        if (! isset($opts[$key])) {
            return false;
        }

        $opts[$key] = trim($newName);
        SiteSetting::set('dynamic_opt_'.$group, json_encode($opts, JSON_UNESCAPED_UNICODE));
        unset(self::$cache[$group]);

        return true;
    }

    public static function remove(string $group, string $key): bool
    {
        DatabaseSchemaAligner::alignSiteSettings();
        $opts = self::get($group);
        if (count($opts) <= 1 || ! isset($opts[$key])) {
            return false;
        }

        unset($opts[$key]);
        SiteSetting::set('dynamic_opt_'.$group, json_encode($opts, JSON_UNESCAPED_UNICODE));
        unset(self::$cache[$group]);

        return true;
    }
}
