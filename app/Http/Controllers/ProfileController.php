<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * UC-01: إدارة الحساب (البيانات الشخصية + كلمة المرور).
 * حذف الحسابات يتم من لوحة المدير فقط (UC-02) لأن حذف المستخدم قد يمسح سجلات مالية وأكاديمية مرتبطة به.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit');
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // الحقول مفلترة بـ ProfileUpdateRequest (لا role ولا is_active ولا salary)
        $request->user()->fill($request->validated())->save();

        return Redirect::route('profile.edit')->with('success', 'تم حفظ بياناتك بنجاح.');
    }

    /** UC-01: رفع أو استبدال الصورة الشخصية للمستخدم نفسه فقط. */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'اختر صورة أولاً.',
            'avatar.image' => 'الملف المختار ليس صورة.',
            'avatar.mimes' => 'الصيغ المسموحة: JPG وPNG وWEBP.',
            'avatar.max' => 'حجم الصورة يجب ألا يتجاوز 2 ميغابايت.',
        ]);

        $user = $request->user();
        $oldPath = $user->avatar_path;

        $newPath = $request->file('avatar')->store('avatars', 'public');
        $user->forceFill(['avatar_path' => $newPath])->save();

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return Redirect::route('profile.edit')->with('success', 'تم تحديث صورتك الشخصية.');
    }

    /** UC-01: إزالة الصورة الشخصية والعودة إلى الصورة الافتراضية. */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->forceFill(['avatar_path' => null])->save();
        }

        return Redirect::route('profile.edit')->with('success', 'تمت إزالة الصورة الشخصية.');
    }
}
