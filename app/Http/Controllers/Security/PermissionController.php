<?php

namespace App\Http\Controllers\Security;

use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    /**
     * Label modul untuk pengelompokan hak akses.
     *
     * @var array<string, string>
     */
    protected const MODULES = [
        'dashboard' => 'Dashboard',
        'warehouse' => 'Gudang',
        'electrical' => 'Elektrikal',
        'borrow' => 'Peminjaman Alat',
        'reports' => 'Laporan',
        'audit' => 'Audit Log',
        'users' => 'Manajemen Pengguna',
        'security' => 'Keamanan Akun',
    ];

    public function index(Request $request): View
    {
        $roles = Role::query()
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $users = User::query()
            ->with('roles')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q');

                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('employee_id', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->paginate(PerPage::resolve($request, 15))
            ->withQueryString();

        return view('security.permissions.index', [
            'roles' => $roles,
            'roleLabels' => RoleEnum::options(),
            'groups' => $this->permissionGroups(),
            'users' => $users,
            'superAdminRole' => RoleEnum::SUPER_ADMIN->value,
        ]);
    }

    public function updateRoles(Request $request): RedirectResponse
    {
        $permissionNames = Permission::query()->pluck('name')->all();

        $input = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', Rule::in($permissionNames)],
        ])['permissions'] ?? [];

        $editableRoles = Role::query()
            ->where('name', '!=', RoleEnum::SUPER_ADMIN->value)
            ->get();

        DB::transaction(function () use ($editableRoles, $input): void {
            foreach ($editableRoles as $role) {
                $role->syncPermissions($input[$role->name] ?? []);
            }
        });

        app(AuditLogger::class)->record(
            'security',
            'permissions_updated',
            'Hak akses per role diperbarui',
            null,
            ['roles' => array_keys($input)],
        );

        return back()->with('status', 'Hak akses per role berhasil diperbarui.');
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(array_column(RoleEnum::cases(), 'value'))],
        ]);

        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat mengubah role akun sendiri.');
        }

        $isLastSuperAdmin = $user->isSuperAdmin()
            && User::role(RoleEnum::SUPER_ADMIN->value)->count() <= 1;

        if ($isLastSuperAdmin && $data['role'] !== RoleEnum::SUPER_ADMIN->value) {
            return back()->with('error', 'Sistem harus memiliki minimal satu Super Admin.');
        }

        $user->syncRoles([$data['role']]);

        app(AuditLogger::class)->record(
            'security',
            'user_role_updated',
            "Role pengguna {$user->name} diubah menjadi {$data['role']}",
            $user,
            ['role' => $data['role'], 'updated_by' => $request->user()->id],
        );

        $label = RoleEnum::tryFrom($data['role'])?->label() ?? $data['role'];

        return back()->with('status', "Akses {$user->name} diatur sebagai {$label}.");
    }

    /**
     * Kelompokkan permission berdasarkan prefix nama (modul).
     *
     * @return array<int, array{label: string, permissions: array<int, string>}>
     */
    protected function permissionGroups(): array
    {
        $groups = [];

        foreach (Permission::query()->orderBy('name')->pluck('name') as $name) {
            $module = str_contains($name, '.') ? str($name)->before('.')->value() : $name;

            $groups[$module]['label'] = self::MODULES[$module] ?? str($module)->replace(['_', '-'], ' ')->title()->value();
            $groups[$module]['permissions'][] = $name;
        }

        return array_values($groups);
    }
}
