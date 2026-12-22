<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'client_id',
        'assigned_to',
        'created_by',
        'title',
        'department',
        'status',
        'delivery_deadline',
        'daily_delivery_deadline',
        'material_link',
        'delivery_link',
        'notes',
        'priority',
        'completed_at',
        // Video Editing Data Usage Tracking (MB)
        'download_size_mb',
        'upload_size_mb',
        // Photographer & Location fields
        'location_address',
        'location_map_url',
        'location_lat',
        'location_lng',
        'geofence_radius_meters',
        'photographer_accepted_at',
        'photographer_start_lat',
        'photographer_start_lng',
        'photographer_arrived_at',
        'photographer_arrival_lat',
        'photographer_arrival_lng',
        'photographer_arrival_distance_meters',
        'attendance_status',
    ];

    protected $casts = [
        'delivery_deadline' => 'date:Y-m-d',
        'completed_at' => 'datetime',
        'photographer_accepted_at' => 'datetime',
        'photographer_arrived_at' => 'datetime',
        'location_lat' => 'float',
        'location_lng' => 'float',
        'photographer_start_lat' => 'float',
        'photographer_start_lng' => 'float',
        'photographer_arrival_lat' => 'float',
        'photographer_arrival_lng' => 'float',
        'geofence_radius_meters' => 'integer',
        'photographer_arrival_distance_meters' => 'integer',
        'download_size_mb' => 'float',
        'upload_size_mb' => 'float',
    ];

    public const STATUS_NOT_STARTED = 'not_started';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_NOT_WORKED = 'not_worked';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_ON_LEAVE = 'on_leave';

    protected static ?array $cachedStatuses = null;

    protected static ?array $cachedDepartments = null;

    public static function clearOptionCaches(): void
    {
        self::$cachedStatuses = null;
        self::$cachedDepartments = null;
    }

    public static function getDefaultStatuses(): array
    {
        return [
            self::STATUS_NOT_STARTED => [
                'name' => 'لم تبدأ',
                'badge' => 'bg-slate-500/20 text-slate-200 border-slate-400/40',
                'color' => '#64748b',
            ],
            self::STATUS_IN_PROGRESS => [
                'name' => 'جاري العمل',
                'badge' => 'bg-amber-500/20 text-amber-300 border-amber-400/40',
                'color' => '#f59e0b',
            ],
            self::STATUS_COMPLETED => [
                'name' => 'مكتمل',
                'badge' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40',
                'color' => '#10b981',
            ],
            self::STATUS_NOT_WORKED => [
                'name' => 'لم يتم العمل',
                'badge' => 'bg-orange-500/20 text-orange-300 border-orange-400/40',
                'color' => '#f97316',
            ],
            self::STATUS_CANCELLED => [
                'name' => 'إلغاء المشروع',
                'badge' => 'bg-rose-500/20 text-rose-300 border-rose-400/40',
                'color' => '#ef4444',
            ],
            self::STATUS_ON_LEAVE => [
                'name' => 'اجازه',
                'badge' => 'bg-purple-500/20 text-purple-200 border-purple-400/40',
                'color' => '#a855f7',
            ],
        ];
    }

    public static function getStatuses(): array
    {
        if (self::$cachedStatuses !== null) {
            return self::$cachedStatuses;
        }

        $raw = SiteSetting::get('task_statuses_config');
        if (! empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ! empty($decoded)) {
                return self::$cachedStatuses = $decoded;
            }
        }

        return self::$cachedStatuses = self::getDefaultStatuses();
    }

    public static function getDefaultDepartments(): array
    {
        return [
            'editing' => 'مونتاج وبوست برودكشن',
            'video' => 'تصوير سينمائي وميداني',
            'design' => 'تصميم جرافيك وهويات',
            'media_buyer' => 'إعلانات ممولة وميديا باينج',
            'management' => 'إدارة ومتابعة',
        ];
    }

    public static function getDepartments(): array
    {
        if (self::$cachedDepartments !== null) {
            return self::$cachedDepartments;
        }

        $raw = SiteSetting::get('task_departments_config');
        if (! empty($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ! empty($decoded)) {
                return self::$cachedDepartments = $decoded;
            }
        }

        return self::$cachedDepartments = self::getDefaultDepartments();
    }

    public static function getColorPresets(): array
    {
        return [
            'slate' => ['label' => 'رمادي', 'color' => '#64748b', 'badge' => 'bg-slate-500/20 text-slate-200 border-slate-400/40'],
            'amber' => ['label' => 'ذهبي / أصفر', 'color' => '#f59e0b', 'badge' => 'bg-amber-500/20 text-amber-300 border-amber-400/40'],
            'emerald' => ['label' => 'أخضر', 'color' => '#10b981', 'badge' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40'],
            'orange' => ['label' => 'برتقالي', 'color' => '#f97316', 'badge' => 'bg-orange-500/20 text-orange-300 border-orange-400/40'],
            'rose' => ['label' => 'أحمر', 'color' => '#ef4444', 'badge' => 'bg-rose-500/20 text-rose-300 border-rose-400/40'],
            'purple' => ['label' => 'بنفسجي', 'color' => '#a855f7', 'badge' => 'bg-purple-500/20 text-purple-200 border-purple-400/40'],
            'blue' => ['label' => 'أزرق', 'color' => '#3b82f6', 'badge' => 'bg-blue-500/20 text-blue-300 border-blue-400/40'],
            'cyan' => ['label' => 'سماوي', 'color' => '#06b6d4', 'badge' => 'bg-cyan-500/20 text-cyan-300 border-cyan-400/40'],
            'pink' => ['label' => 'وردي', 'color' => '#ec4899', 'badge' => 'bg-pink-500/20 text-pink-300 border-pink-400/40'],
        ];
    }

    public static function getArabicMonths(): array
    {
        return [
            1 => 'يناير',
            2 => 'فبراير',
            3 => 'مارس',
            4 => 'أبريل',
            5 => 'مايو',
            6 => 'يونيو',
            7 => 'يوليو',
            8 => 'أغسطس',
            9 => 'سبتمبر',
            10 => 'أكتوبر',
            11 => 'نوفمبر',
            12 => 'ديسمبر',
        ];
    }

    public static function formatDataSize(?float $mb): string
    {
        if ($mb === null || $mb <= 0) {
            return '-';
        }

        if ($mb >= 1024) {
            $gb = rtrim(rtrim(number_format($mb / 1024, 2, '.', ''), '0'), '.');

            return $gb.' جيجابايت';
        }

        $formattedMb = rtrim(rtrim(number_format($mb, 2, '.', ''), '0'), '.');

        return $formattedMb.' ميجابايت';
    }

    public static function formatDataSizeSummary(float $totalMb): array
    {
        $gb = round($totalMb / 1024, 2);
        $mb = round($totalMb, 2);
        $gbClean = rtrim(rtrim(number_format($gb, 2, '.', ''), '0'), '.');
        $mbClean = rtrim(rtrim(number_format($mb, 2, '.', ''), '0'), '.');

        return [
            'gb' => $gbClean,
            'mb' => $mbClean,
            'primary' => $totalMb >= 1024 ? ($gbClean.' جيجابايت') : ($mbClean.' ميجابايت'),
            'secondary' => $totalMb >= 1024 ? ($mbClean.' ميجابايت') : ($gbClean.' جيجابايت'),
        ];
    }

    public function isEditingDepartment(): bool
    {
        if ($this->department === 'editing') {
            return true;
        }
        $deptName = mb_strtolower($this->department_arabic.' '.$this->department);

        return str_contains($deptName, 'مونتاج') || str_contains($deptName, 'edit') || str_contains($deptName, 'montage');
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function getCompletedStatusKeys(): array
    {
        $keys = [self::STATUS_COMPLETED];
        foreach (self::getStatuses() as $k => $st) {
            $name = mb_strtolower($st['name'] ?? '');
            if (str_contains($name, 'مكتمل') || str_contains($name, 'تم التسليم') || str_contains($name, 'منتهي') || str_contains($name, 'done') || str_contains($name, 'complet')) {
                $keys[] = $k;
            }
        }

        return array_values(array_unique($keys));
    }

    public static function getInProgressStatusKeys(): array
    {
        $keys = [self::STATUS_IN_PROGRESS];
        foreach (self::getStatuses() as $k => $st) {
            $name = mb_strtolower($st['name'] ?? '');
            if (str_contains($name, 'جاري') || str_contains($name, 'قيد') || str_contains($name, 'progress')) {
                $keys[] = $k;
            }
        }

        return array_values(array_unique($keys));
    }

    public static function getCancelledStatusKeys(): array
    {
        $keys = [self::STATUS_CANCELLED];
        foreach (self::getStatuses() as $k => $st) {
            $name = mb_strtolower($st['name'] ?? '');
            if (str_contains($name, 'إلغاء') || str_contains($name, 'الغاء') || str_contains($name, 'ملغي') || str_contains($name, 'cancel')) {
                $keys[] = $k;
            }
        }

        return array_values(array_unique($keys));
    }

    public static function getPendingStatusKeys(): array
    {
        $completed = self::getCompletedStatusKeys();
        $inProgress = self::getInProgressStatusKeys();
        $cancelled = self::getCancelledStatusKeys();
        $keys = [self::STATUS_NOT_STARTED, self::STATUS_NOT_WORKED, self::STATUS_ON_LEAVE];
        foreach (array_keys(self::getStatuses()) as $k) {
            if (! in_array($k, $completed, true) && ! in_array($k, $inProgress, true) && ! in_array($k, $cancelled, true)) {
                $keys[] = $k;
            }
        }

        return array_values(array_unique($keys));
    }

    public function isCompletedStatus(): bool
    {
        return in_array($this->status, self::getCompletedStatusKeys(), true);
    }

    public function getStatusLabelAttribute(): string
    {
        $statuses = self::getStatuses();
        if (isset($statuses[$this->status]['name'])) {
            return $statuses[$this->status]['name'];
        }
        $defaults = self::getDefaultStatuses();

        return $defaults[$this->status]['name'] ?? ($this->status ?: 'غير محدد');
    }

    public function getStatusBadgeAttribute(): string
    {
        $statuses = self::getStatuses();
        if (isset($statuses[$this->status]['badge'])) {
            return $statuses[$this->status]['badge'];
        }
        $defaults = self::getDefaultStatuses();

        return $defaults[$this->status]['badge'] ?? 'bg-slate-500/20 text-slate-200 border-slate-400/40';
    }

    public function getDepartmentArabicAttribute(): string
    {
        $departments = self::getDepartments();

        return $departments[$this->department] ?? ($this->department ?: 'عام');
    }

    /**
     * Urgency Status for Colored Cards based on Delivery Deadline.
     * Red: very close (<= 1 day or overdue)
     * Yellow: approaching (<= 3 days)
     * Green: plenty of time remaining (> 3 days or open)
     */
    public function getUrgencyInfoAttribute(): array
    {
        if ($this->isCompletedStatus()) {
            return [
                'code' => 'completed',
                'label' => 'تم التسليم بنجاح',
                'border_class' => 'border-emerald-500/60 hover:border-emerald-400',
                'bg_class' => 'bg-emerald-950/20',
                'badge_class' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                'dot_color' => 'bg-emerald-400',
                'color_name' => 'أخضر',
            ];
        }

        if (! $this->delivery_deadline) {
            return [
                'code' => 'green',
                'label' => 'وقت مفتوح متاح',
                'border_class' => 'border-emerald-500/40 hover:border-emerald-400',
                'bg_class' => 'bg-emerald-950/10',
                'badge_class' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                'dot_color' => 'bg-emerald-400',
                'color_name' => 'أخضر',
            ];
        }

        $today = Carbon::today();
        $deadline = Carbon::parse($this->delivery_deadline)->startOfDay();
        $diffDays = $today->diffInDays($deadline, false); // negative if overdue

        if ($diffDays <= 1) {
            return [
                'code' => 'red',
                'label' => $diffDays < 0 ? 'متأخر عن موعد التسليم!' : 'تسليم عاجل جداً (اليوم أو خلال 24 ساعة)',
                'border_class' => 'border-rose-500 shadow-lg shadow-rose-950/50 hover:border-rose-400',
                'bg_class' => 'bg-gradient-to-br from-rose-950/30 via-brand-card to-rose-950/20',
                'badge_class' => 'bg-rose-500/25 text-rose-300 border-rose-500/50 animate-pulse',
                'dot_color' => 'bg-rose-500',
                'color_name' => 'أحمر',
            ];
        }

        if ($diffDays <= 3) {
            return [
                'code' => 'yellow',
                'label' => 'موعد التسليم يقترب (خلال '.$diffDays.' أيام)',
                'border_class' => 'border-amber-500 shadow-md shadow-amber-950/40 hover:border-amber-400',
                'bg_class' => 'bg-gradient-to-br from-amber-950/25 via-brand-card to-amber-950/15',
                'badge_class' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                'dot_color' => 'bg-amber-400',
                'color_name' => 'أصفر',
            ];
        }

        return [
            'code' => 'green',
            'label' => 'متبقي متسع كافي من الوقت ('.$diffDays.' يوم)',
            'border_class' => 'border-emerald-500/50 shadow-sm hover:border-emerald-400',
            'bg_class' => 'bg-gradient-to-br from-emerald-950/20 via-brand-card to-emerald-950/10',
            'badge_class' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
            'dot_color' => 'bg-emerald-400',
            'color_name' => 'أخضر',
        ];
    }

    public function getAttendanceStatusArabicAttribute(): string
    {
        return match ($this->attendance_status) {
            'on_the_way' => 'في الطريق لموقع التصوير',
            'checked_in' => 'تم تسجيل الحضور في الموقع',
            'shoot_completed' => 'انتهى التصوير وتم تسليم الماتريال',
            default => 'في انتظار التحرك',
        };
    }
}
