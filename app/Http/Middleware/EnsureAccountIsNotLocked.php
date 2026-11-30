<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsNotLocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->is('login')) {
            return $next($request);
        }

        $email = Str::lower((string) $request->input('email'));
        $user = User::where('email', $email)->first();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini dinonaktifkan. Hubungi Super Admin untuk mengaktifkan kembali.',
            ]);
        }

        if ($user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => 'Akun terkunci sementara karena terlalu banyak percobaan login. Coba lagi dalam '
                    .$user->locked_until->diffInMinutes(now()).' menit.',
            ]);
        }

        return $next($request);
    }
}
