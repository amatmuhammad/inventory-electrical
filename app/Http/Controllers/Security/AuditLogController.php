<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $activities = Activity::query()
            ->with('causer')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q');

                $query->where(function ($query) use ($term): void {
                    $query->where('description', 'like', "%{$term}%")
                        ->orWhere('event', 'like', "%{$term}%")
                        ->orWhere('ip_address', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('module'), fn ($query) => $query->where('module', $request->string('module')))
            ->when($request->boolean('cross'), fn ($query) => $query->where('is_cross_division', true))
            ->when($request->filled('user'), fn ($query) => $query->where('causer_id', $request->string('user')))
            ->latest()
            ->paginate(PerPage::resolve($request, 25))
            ->withQueryString();

        return view('security.audit.index', [
            'activities' => $activities,
            'modules' => [
                'auth' => 'Autentikasi',
                'warehouse' => 'Gudang',
                'electrical' => 'Elektrikal',
                'security' => 'Keamanan',
                'users' => 'Pengguna',
            ],
            'users' => User::orderBy('name')->get(['id', 'name']),
            'stats' => [
                'today' => Activity::whereDate('created_at', today())->count(),
                'cross' => Activity::where('is_cross_division', true)->count(),
                'security' => Activity::whereIn('module', ['auth', 'security', 'users'])->count(),
                'actors' => Activity::whereNotNull('causer_id')->distinct('causer_id')->count('causer_id'),
            ],
            'moduleLabel' => fn (?string $module): string => AuditLogger::moduleLabel($module),
        ]);
    }
}
