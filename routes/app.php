<?php

use App\Http\Controllers\Auth\PasskeyEnrollmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionScopeController;
use App\Http\Controllers\Electrical\BorrowController;
use App\Http\Controllers\Electrical\ElectricalToolController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Security\AuditLogController;
use App\Http\Controllers\Security\PermissionController;
use App\Http\Controllers\Security\SecurityController;
use App\Http\Controllers\Security\UserController;
use App\Http\Controllers\Warehouse\ContainerController;
use App\Http\Controllers\Warehouse\ContainerItemController;
use App\Http\Controllers\Warehouse\StockItemController;
use App\Http\Controllers\Warehouse\StockMutationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['guest', 'signed'])->group(function (): void {
    Route::get('passkeys/enroll/{user}', [PasskeyEnrollmentController::class, 'show'])
        ->name('passkeys.enroll');

    Route::get('passkeys/enroll/{user}/options', [PasskeyEnrollmentController::class, 'options'])
        ->name('passkeys.enroll.options');

    Route::post('passkeys/enroll/{user}', [PasskeyEnrollmentController::class, 'store'])
        ->name('passkeys.enroll.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::post('division-scope', [DivisionScopeController::class, 'update'])->name('division-scope.update');

    Route::get('notifications/poll', [NotificationController::class, 'poll'])
        ->middleware('throttle:60,1')
        ->name('notifications.poll');

    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('push-subscriptions.store');

    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:20,1')
        ->name('push-subscriptions.destroy');

    Route::get('reports', [ReportController::class, 'index'])
        ->middleware('permission:reports.export')
        ->name('reports.index');

    Route::get('reports/export/{type}/{format}', [ReportController::class, 'export'])
        ->middleware('permission:reports.export')
        ->name('reports.export');

    Route::get('security', [SecurityController::class, 'index'])->name('security.index');
    Route::post('security/logout-others', [SecurityController::class, 'logoutOtherSessions'])->name('security.logout-others');
    Route::delete('security/sessions/{session}', [SecurityController::class, 'revokeSession'])->name('security.sessions.destroy');

    Route::get('audit-log', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('security.audit.index');

    Route::prefix('permissions')->name('security.permissions.')
        ->middleware('can:permissions.manage')
        ->group(function (): void {
            Route::get('/', [PermissionController::class, 'index'])->name('index');
            Route::put('roles', [PermissionController::class, 'updateRoles'])->name('roles.update');
            Route::put('users/{user}', [PermissionController::class, 'updateUser'])->name('users.update');
        });

    Route::prefix('users')->name('security.users.')->middleware('permission:users.manage')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('{user}/passkey-link', [UserController::class, 'passkeyLink'])->name('passkey-link');
        Route::get('{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('{user}', [UserController::class, 'update'])->name('update');
        Route::post('{user}/toggle-active', [UserController::class, 'toggleActive'])->name('toggle-active');
    });

    Route::prefix('electrical')->name('electrical.')->group(function (): void {
        Route::get('tools', [ElectricalToolController::class, 'index'])
            ->middleware('permission:electrical.view')
            ->name('tools.index');

        Route::get('tools/labels', [ElectricalToolController::class, 'labels'])
            ->middleware('permission:electrical.manage')
            ->name('tools.labels');

        Route::get('tools/create', [ElectricalToolController::class, 'create'])
            ->middleware('permission:electrical.manage')
            ->name('tools.create');

        Route::post('tools', [ElectricalToolController::class, 'store'])
            ->middleware('permission:electrical.manage')
            ->name('tools.store');

        Route::get('tools/{tool}', [ElectricalToolController::class, 'show'])
            ->middleware('permission:electrical.view')
            ->name('tools.show');

        Route::get('tools/{tool}/edit', [ElectricalToolController::class, 'edit'])
            ->middleware('permission:electrical.manage')
            ->name('tools.edit');

        Route::put('tools/{tool}', [ElectricalToolController::class, 'update'])
            ->middleware('permission:electrical.manage')
            ->name('tools.update');

        Route::delete('tools/{tool}', [ElectricalToolController::class, 'destroy'])
            ->middleware('permission:electrical.manage')
            ->name('tools.destroy');

        Route::get('borrowed', [BorrowController::class, 'index'])
            ->middleware('permission:electrical.view')
            ->name('borrows.index');

        Route::get('my-borrows', [BorrowController::class, 'mine'])
            ->name('borrows.mine');

        Route::post('borrows', [BorrowController::class, 'store'])
            ->middleware('permission:borrow.create')
            ->name('borrows.store');

        Route::post('borrows/{borrow}/return', [BorrowController::class, 'returnTool'])
            ->middleware('permission:borrow.return')
            ->name('borrows.return');

        Route::patch('borrows/{borrow}/extend', [BorrowController::class, 'extend'])
            ->middleware('permission:borrow.create')
            ->name('borrows.extend');
    });

    Route::prefix('warehouse')->name('warehouse.')->group(function (): void {
        Route::get('items', [StockItemController::class, 'index'])
            ->middleware('permission:warehouse.view')
            ->name('items.index');

        Route::get('mutations', [StockMutationController::class, 'index'])
            ->middleware('permission:warehouse.view')
            ->name('mutations.index');

        Route::get('containers', [ContainerController::class, 'index'])
            ->middleware('permission:warehouse.view')
            ->name('containers.index');

        Route::get('containers/template', [ContainerController::class, 'template'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.template');

        Route::get('containers/create', [ContainerController::class, 'create'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.create');

        Route::post('containers', [ContainerController::class, 'store'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.store');

        Route::get('containers/{container}', [ContainerController::class, 'show'])
            ->middleware('permission:warehouse.view')
            ->name('containers.show');

        Route::get('containers/{container}/edit', [ContainerController::class, 'edit'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.edit');

        Route::put('containers/{container}', [ContainerController::class, 'update'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.update');

        Route::delete('containers/{container}', [ContainerController::class, 'destroy'])
            ->middleware('permission:warehouse.delete')
            ->name('containers.destroy');

        Route::post('containers/{container}/verify', [ContainerController::class, 'verify'])
            ->middleware('permission:warehouse.verify')
            ->name('containers.verify');

        Route::post('containers/{container}/complete', [ContainerController::class, 'complete'])
            ->middleware('permission:warehouse.verify')
            ->name('containers.complete');

        Route::get('containers/{container}/manifest', [ContainerController::class, 'downloadManifest'])
            ->middleware('permission:warehouse.view')
            ->name('containers.manifest');

        Route::post('containers/{container}/import', [ContainerController::class, 'import'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.import');

        Route::post('containers/{container}/items', [ContainerItemController::class, 'store'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.items.store');

        Route::put('containers/{container}/items/{item}', [ContainerItemController::class, 'update'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.items.update');

        Route::delete('containers/{container}/items/{item}', [ContainerItemController::class, 'destroy'])
            ->middleware('permission:warehouse.delete')
            ->name('containers.items.destroy');

        Route::post('containers/{container}/items/{item}/mutations', [StockMutationController::class, 'store'])
            ->middleware('permission:warehouse.manage')
            ->name('containers.items.mutations.store');
    });
});
