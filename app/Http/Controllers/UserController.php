<?php

namespace App\Http\Controllers;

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

        if ($request->hasFile('avatar_file')) {
            $file = $request->file('avatar_file');
            $uploadPath = public_path('uploads/avatars');
            if (! file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time().'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['avatar'] = '/uploads/avatars/'.$filename;
        }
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

        User::create($validated);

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
            $file = $request->file('avatar_file');
            $uploadPath = public_path('uploads/avatars');
            if (! file_exists($uploadPath)) {
                @mkdir($uploadPath, 0755, true);
            }
            $filename = time().'_'.Str::random(8).'.'.$file->getClientOriginalExtension();
            $file->move($uploadPath, $filename);
            $validated['avatar'] = '/uploads/avatars/'.$filename;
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
}
