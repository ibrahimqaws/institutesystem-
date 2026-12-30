<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * إذا عُطّل حساب المستخدم أثناء جلسته المفتوحة يتم إخراجه فوراً (UC-02: تفعيل/تعطيل الحسابات).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'تم تعطيل هذا الحساب. يرجى مراجعة إدارة المعهد.',
            ]);
        }

        return $next($request);
    }
}
