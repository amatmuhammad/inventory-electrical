<?php

namespace App\Http\Controllers\Security;

use App\Enums\DivisionEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->with('roles')
            ->withCount('passkeys')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q');

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('employee_id', 'like', "%{$term}%")
                        ->orWhere('phone_number', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->role($request->string('role')))
            ->when($request->filled('division'), fn ($query) => $query->where('primary_division', $request->string('division')))
            ->orderBy('name')
            ->paginate(PerPage::resolve($request, 12))
            ->withQueryString();

        return view('security.users.index', [
            'users' => $users,
            'roles' => RoleEnum::options(),
            'divisions' => DivisionEnum::options(),
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'passkeys' => User::whereHas('passkeys')->count(),
                'locked' => User::where('locked_until', '>', now())->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('security.users.create', [
            'roles' => RoleEnum::options(),
            'divisions' => DivisionEnum::options(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = $data['role'];
        unset($data['role']);

        // Password tidak dipakai untuk login, tetapi kolom database tetap
        // diisi nilai acak agar akun tidak memiliki kredensial yang diketahui.
        $data['password'] = Str::random(64);

        $user = DB::transaction(function () use ($data, $role): User {
            $user = User::create($data);
            $user->syncRoles([$role]);

            return $user;
        });

        app(AuditLogger::class)->record(
            'users',
            'user_created',
            "Akun pengguna {$user->name} dibuat",
            $user,
            ['email' => $user->email, 'role' => $role, 'division' => $user->primary_division?->value],
        );

        return redirect()
            ->route('security.users.index')
            ->with('status', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        $user->load('roles');

        return view('security.users.edit', [
            'user' => $user,
            'roles' => RoleEnum::options(),
            'divisions' => DivisionEnum::options(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $role = $data['role'];
        unset($data['role']);

        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        DB::transaction(function () use ($user, $data, $role): void {
            $user->update($data);
            $user->syncRoles([$role]);
        });

        app(AuditLogger::class)->record(
            'users',
            'user_updated',
            "Akun pengguna {$user->name} diperbarui",
            $user,
            ['email' => $user->email, 'role' => $role, 'division' => $user->primary_division?->value],
        );

        return redirect()
            ->route('security.users.index')
            ->with('status', "Data pengguna {$user->name} diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        app(AuditLogger::class)->record(
            'users',
            $user->is_active ? 'user_activated' : 'user_deactivated',
            "Akun {$user->name} ".($user->is_active ? 'diaktifkan' : 'dinonaktifkan'),
            $user,
            ['is_active' => $user->is_active],
        );

        return back()->with('status', "Status akun {$user->name} diperbarui.");
    }

    public function passkeyLink(Request $request, User $user): View
    {
        $url = URL::temporarySignedRoute(
            'passkeys.enroll',
            now()->addHours(24),
            ['user' => $user],
        );

        app(AuditLogger::class)->record(
            'users',
            'passkey_enrollment_link_created',
            "Link pendaftaran passkey untuk {$user->name} dibuat",
            $user,
            ['created_by' => $request->user()->id, 'expires_in_hours' => 24],
        );

        return view('security.users.passkey-link', [
            'user' => $user,
            'url' => $url,
        ]);
    }
}
