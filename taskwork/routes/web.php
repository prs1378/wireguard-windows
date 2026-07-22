<?php

use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceInvitationController;
use App\Http\Controllers\WorkspaceMemberController;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return auth()->check() ? to_route('dashboard') : to_route('login');
})->name('home');

// Invite landing is public so guests can see what they were invited to.
Route::get('invite/{token}', [WorkspaceInvitationController::class, 'show'])->name('invitations.show');
Route::post('invite/{token}', [WorkspaceInvitationController::class, 'accept'])
    ->middleware('auth')->name('invitations.accept');

Route::middleware('auth')->group(function () {
    Route::get('workspaces/create', [WorkspaceController::class, 'create'])->name('workspaces.create');
    Route::post('workspaces', [WorkspaceController::class, 'store'])->name('workspaces.store');
    Route::post('workspaces/{workspace}/switch', [WorkspaceController::class, 'switch'])->name('workspaces.switch');

    Route::get('dashboard', fn () => Inertia::render('Dashboard'))->name('dashboard');
    Route::get('chat', fn () => Inertia::render('chat/Index'))->name('chat.index');
    Route::get('projects', fn () => Inertia::render('projects/Index'))->name('projects.index');
    Route::get('tasks', fn () => Inertia::render('tasks/Index'))->name('tasks.index');
    Route::get('letters', fn () => Inertia::render('letters/Index'))->name('letters.index');
    Route::get('notes', fn () => Inertia::render('notes/Index'))->name('notes.index');
    Route::get('customers', fn () => Inertia::render('customers/Index'))->name('customers.index');
    Route::get('reports', fn () => Inertia::render('reports/Index'))->name('reports.index');
    Route::get('monitoring', fn () => Inertia::render('monitoring/Index'))->name('monitoring.index');

    Route::get('workspace/settings', function () {
        $workspace = app('workspace');

        return Inertia::render('workspace/Settings', [
            'canManage' => Gate::allows('manage', $workspace),
            'members' => $workspace->members()->with('user')->get()
                ->filter(fn ($m) => $m->user !== null)
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user->name,
                    'initials' => $m->user->initials(),
                    'avatar_color' => $m->user->avatar_color,
                    'job_title' => $m->job_title,
                    'role' => $m->role,
                    'status_message' => $m->status_message,
                ])->values(),
            'activeInvitation' => ($inv = $workspace->invitations()
                ->whereNull('revoked_at')->where('expires_at', '>', now())->latest('id')->first()) === null
                ? null
                : [
                    'url' => route('invitations.show', $inv->token),
                    'expires_at' => $inv->expires_at->toIso8601String(),
                ],
        ]);
    })->name('workspace.settings');

    Route::post('workspace/invitations', [WorkspaceInvitationController::class, 'store'])
        ->name('workspace.invitations.store');
    Route::patch('members/{member}', [WorkspaceMemberController::class, 'update'])->name('members.update');
    Route::delete('members/{member}', [WorkspaceMemberController::class, 'destroy'])->name('members.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
