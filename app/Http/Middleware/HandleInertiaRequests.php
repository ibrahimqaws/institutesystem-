<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * البيانات المشتركة مع كل الصفحات: بيانات آمنة فقط عن المستخدم + رسائل النجاح/الخطأ.
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'thresholds' => config('institute.thresholds'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'phone' => $user->phone,
                    'is_active' => $user->is_active,
                    'avatar_url' => $user->avatar_url,
                ] : null,
            ],
            // شارة طلبات التسجيل المعلّقة في قائمة المدير (استعلام خفيف يُحمّل عند الطلب فقط)
            'pending_enrollments' => fn () => $user && $user->role === 'admin'
                ? \App\Models\Enrollment::where('status', 'pending')->count()
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
