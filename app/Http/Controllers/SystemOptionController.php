<?php

namespace App\Http\Controllers;

use App\Support\DynamicOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SystemOptionController extends Controller
{
    public function store(Request $request, string $group)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتعديل قوائم النظام.');
        }

        if (! in_array($group, DynamicOptions::allowedGroups(), true)) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        DynamicOptions::add($group, $validated['name']);

        return back()->with('success', "تمت إضافة ({$validated['name']}) إلى القائمة بنجاح.");
    }

    public function update(Request $request, string $group, string $key)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بتعديل قوائم النظام.');
        }

        if (! in_array($group, DynamicOptions::allowedGroups(), true)) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        if (DynamicOptions::rename($group, $key, $validated['name'])) {
            return back()->with('success', "تم تعديل الاسم إلى ({$validated['name']}) بنجاح.");
        }

        return back()->with('error', 'العنصر غير موجود.');
    }

    public function destroy(string $group, string $key)
    {
        if (Auth::user()->isEmployee()) {
            abort(403, 'غير مصرح للموظفين بحذف عناصر القوائم.');
        }

        if (! in_array($group, DynamicOptions::allowedGroups(), true)) {
            abort(404);
        }

        if (DynamicOptions::remove($group, $key)) {
            return back()->with('success', 'تم حذف العنصر من القائمة بنجاح.');
        }

        return back()->with('error', 'لا يمكن حذف آخر عنصر متبقي في القائمة.');
    }
}
