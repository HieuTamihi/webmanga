<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Form trong trang quản trị được gửi ngầm (admin-form.js) để khi nhập thiếu thì không mất gì đã nhập.
 * Trả về địa chỉ cần chuyển tới dưới dạng JSON, vì fetch không cho đọc địa chỉ của một lệnh chuyển trang.
 */
class RedirectAsJson
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        return $request->hasHeader('X-Keep-Form') && $response->isRedirect()
            ? response()->json(['redirect' => $response->headers->get('Location')])
            : $response;
    }
}
