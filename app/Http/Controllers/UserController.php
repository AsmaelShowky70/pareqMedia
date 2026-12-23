<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        \App\Support\DatabaseSchemaAligner::alignUsers();

        if (! auth()->user()->isAdmin() && ! auth()->user()->isManager()) {
            abort(403, 'غير مصرح لك بالوصول لإدارة فريق العمل.');
        }

        $users = User::withCount(['assignedTasks'])
            ->latest()
            ->paginate(15);

        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'عفواً، إضافة موظفين جدد وتحديد صلاحياتهم مقتصرة فقط وحصرياً على صاحب المنصة المدير العام.');
        }

        $request->merge(['email' => trim((string) $request->input('email'))]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:50',
            'role' => 'required|in:admin,content_creator,manager,accountant,employee',
            'department' => 'required|string',
            'job_title' => 'required|string|max:255',
            'daily_quota' => 'nullable|string',
            'avatar_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $avatarFile = $request->hasFile('avatar_file') ? $request->file('avatar_file') : null;
        unset($validated['avatar_file']);

        $validated['password'] = Hash::make($validated['password']);
        $validated['is_active'] = true;

        \App\Support\DatabaseSchemaAligner::alignUsers();
        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('users');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        $newUser = User::create($validated);

        if ($avatarFile) {
            $avatarPath = $this->storeAvatarSafely($avatarFile, $newUser);
            $newUser->update(['avatar' => $avatarPath]);
        }

        return back()->with('success', 'تمت إضافة عضو الفريق الجديد وتحديد صلاحياته بنجاح.');
    }

    public function update(Request $request, User $user)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'عفواً، تعديل بيانات وصلاحيات الموظفين مقتصرة فقط وحصرياً على صاحب المنصة المدير العام.');
        }

        $request->merge(['email' => trim((string) $request->input('email'))]);

        // Prevent browser autofill from ever overwriting a user's password when the admin didn't explicitly opt in
        if ($request->boolean('change_password_guard') && ! $request->boolean('change_password')) {
            $request->merge(['password' => null]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:50',
            'role' => 'required|in:admin,content_creator,manager,accountant,employee',
            'department' => 'required|string',
            'job_title' => 'required|string|max:255',
            'daily_quota' => 'nullable|string',
            'is_active' => 'boolean',
            'avatar_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        if ($request->hasFile('avatar_file')) {
            $validated['avatar'] = $this->storeAvatarSafely($request->file('avatar_file'), $user);
        }
        unset($validated['avatar_file']);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['is_active'] = $request->has('is_active');

        \App\Support\DatabaseSchemaAligner::alignUsers();
        try {
            $availableCols = \Illuminate\Support\Facades\Schema::getColumnListing('users');
            if (!empty($availableCols)) {
                $validated = array_intersect_key($validated, array_flip($availableCols));
            }
        } catch (\Throwable $e) {}

        $user->update($validated);

        return back()->with('success', 'تم تحديث بيانات وصلاحيات الموظف بنجاح.');
    }

    public function destroy(User $user)
    {
        if (! auth()->user()->isAdmin()) {
            return back()->with('error', 'عفواً، حذف الموظفين من النظام مقتصر فقط وحصرياً على صاحب المنصة المدير العام.');
        }

        if ($user->id === auth()->id() || $user->isAdmin()) {
            return back()->with('error', 'لا يمكن حذف حساب صاحب المنصة المدير العام.');
        }

        $name = $user->name;
        $actorId = (int) auth()->id();

        // Payroll is accounting history: never delete it silently together with the employee. Offer deactivation instead.
        if (Schema::hasTable('employee_payrolls') && DB::table('employee_payrolls')->where('user_id', $user->id)->exists()) {
            return back()->with('error', "لا يمكن حذف ({$name}) لأن لديه سجلات رواتب محاسبية. يمكنك تعطيل حسابه من زر «تعديل» (إلغاء تفعيل الحساب) مع الاحتفاظ بالسجلات المالية.");
        }

        DB::transaction(function () use ($user, $actorId) {
            // Database FKs use ON DELETE CASCADE for these columns: transfer ownership to the acting admin so that
            // payments, accounting entries, expenses and tasks created by this user are NOT deleted with the account.
            $ownership = [
                'tasks' => 'created_by',
                'payments' => 'cashier_user_id',
                'financial_transactions' => 'created_by',
                'expenses' => 'created_by',
            ];
            foreach ($ownership as $table => $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    DB::table($table)->where($column, $user->id)->update([$column => $actorId]);
                }
            }
            if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'cashier_id')) {
                DB::table('payments')->where('cashier_id', $user->id)->update(['cashier_id' => $actorId]);
            }

            $user->delete();
        });

        return back()->with('success', "تم حذف الموظف ({$name}) من فريق العمل مع الاحتفاظ بكل السجلات المالية والمهام التي أنشأها.");
    }

    /**
     * Serve a user's avatar from DB backup (survives Hostinger Git redeploys) or local disk.
     */
    public function avatar(User $user)
    {
        $dataUri = SiteSetting::get("user_avatar_{$user->id}");
        if (! empty($dataUri) && preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/', $dataUri, $m)) {
            $bytes = base64_decode($m[2], true);
            if ($bytes !== false) {
                return response($bytes, 200, [
                    'Content-Type' => $m[1],
                    'Cache-Control' => 'public, max-age=86400',
                ]);
            }
        }

        if (! empty($user->avatar)) {
            $diskPath = public_path(ltrim($user->avatar, '/'));
            if (is_file($diskPath)) {
                return response()->file($diskPath, ['Cache-Control' => 'public, max-age=86400']);
            }
        }

        abort(404);
    }

    /**
     * Save uploaded avatar both to disk AND resized (max 256x256) into DB so Hostinger redeploys never wipe it.
     */
    private function storeAvatarSafely(\Illuminate\Http\UploadedFile $file, User $user): string
    {
        $mime = $file->getMimeType() ?: 'image/jpeg';
        $rawBytes = @file_get_contents($file->getRealPath());

        // Resize to max 256x256 JPEG when GD is available (keeps DB entry tiny ~10-20KB)
        $storedMime = $mime;
        $storedBytes = $rawBytes;
        if ($rawBytes !== false && function_exists('imagecreatefromstring')) {
            $src = @imagecreatefromstring($rawBytes);
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $maxDim = 256;
                if ($w > $maxDim || $h > $maxDim) {
                    $scale = min($maxDim / $w, $maxDim / $h);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($src);
                    $src = $dst;
                }
                ob_start();
                imagejpeg($src, null, 82);
                $jpegBytes = ob_get_clean();
                imagedestroy($src);
                if (! empty($jpegBytes)) {
                    $storedBytes = $jpegBytes;
                    $storedMime = 'image/jpeg';
                }
            }
        }

        if (! empty($storedBytes)) {
            \App\Support\DatabaseSchemaAligner::alignSiteSettings();
            SiteSetting::set("user_avatar_{$user->id}", 'data:'.$storedMime.';base64,'.base64_encode($storedBytes));
        }

        $uploadPath = public_path('uploads/avatars');
        if (! file_exists($uploadPath)) {
            @mkdir($uploadPath, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = time().'_'.Str::random(8).'.'.$ext;
        $file->move($uploadPath, $filename);

        return '/uploads/avatars/'.$filename;
    }
}
