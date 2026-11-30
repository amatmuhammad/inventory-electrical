<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\UserAgentParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('passkeys', 'roles');

        $currentSession = $request->session()->getId();

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session): object => (object) [
                'id' => $session->id,
                'ip_address' => $session->ip_address,
                'browser' => UserAgentParser::browser($session->user_agent),
                'platform' => UserAgentParser::platform($session->user_agent),
                'last_activity' => \Carbon\Carbon::createFromTimestamp($session->last_activity),
                'is_current' => $session->id === $currentSession,
            ]);

        return view('security.index', [
            'user' => $user,
            'sessions' => $sessions,
            'passkeys' => $user->passkeys()->latest()->get(),
        ]);
    }

    public function logoutOtherSessions(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.current_password' => 'Password saat ini tidak sesuai.',
        ]);

        $currentSession = $request->session()->getId();

        Auth::logoutOtherDevices($request->string('password'));

        DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $currentSession)
            ->delete();

        app(AuditLogger::class)->record(
            'security',
            'sessions_revoked',
            'Logout dari semua perangkat lain',
            $request->user(),
            ['current_session' => $currentSession],
        );

        return back()->with('status', 'Semua sesi di perangkat lain telah diakhiri.');
    }

    public function revokeSession(Request $request, string $session): RedirectResponse
    {
        $currentSession = $request->session()->getId();

        if ($session === $currentSession) {
            return back()->with('error', 'Sesi yang sedang digunakan tidak dapat diakhiri dari daftar ini.');
        }

        $deleted = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', $session)
            ->delete();

        if ($deleted) {
            app(AuditLogger::class)->record(
                'security',
                'session_revoked',
                'Sesi perangkat diakhiri',
                $request->user(),
                ['session_id' => $session],
            );
        }

        return back()->with('status', 'Sesi perangkat berhasil diakhiri.');
    }
}
