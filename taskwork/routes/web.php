<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\BoardColumnController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerItemsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MessageTaskController;
use App\Http\Controllers\MinutesController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\ProjectChatController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFilesController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\RecurrenceController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskItemsController;
use App\Http\Controllers\TasksPageController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceInvitationController;
use App\Http\Controllers\WorkspaceMemberController;
use App\Models\Conversation;
use App\Models\Project;
use Illuminate\Http\Request;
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

    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('search', SearchController::class)->name('search');
    Route::get('recurrences', [RecurrenceController::class, 'index'])->name('recurrences.index');
    Route::post('recurrences', [RecurrenceController::class, 'store'])->name('recurrences.store');
    Route::post('recurrences/{recurrence}/toggle', [RecurrenceController::class, 'toggle'])->name('recurrences.toggle');
    Route::delete('recurrences/{recurrence}', [RecurrenceController::class, 'destroy'])->name('recurrences.destroy');
    Route::post('labels', [LabelController::class, 'store'])->name('labels.store');
    Route::patch('labels/{label}', [LabelController::class, 'update'])->name('labels.update');
    Route::delete('labels/{label}', [LabelController::class, 'destroy'])->name('labels.destroy');
    Route::post('conversations/{conversation}/messages/{message}/to-task', [MessageTaskController::class, 'store'])->name('messages.toTask');
    Route::get('projects/{project}/files', ProjectFilesController::class)->name('projects.files');
    Route::get('projects/{project}/chat', ProjectChatController::class)->name('projects.chat');
    Route::get('projects/{project}/meet', function (Project $project) {
        Gate::authorize('view', $project);

        return Inertia::render('meet/Show', [
            'room' => [
                'key' => 'p'.$project->id,
                'name' => $project->name,
                'color' => $project->color,
                'back' => route('projects.show', $project, false),
            ],
        ]);
    })->name('projects.meet');
    Route::get('conversations/{conversation}/meet', function (Conversation $conversation) {
        abort_unless($conversation->participants()->where('user_id', auth()->id())->exists(), 403);

        return Inertia::render('meet/Show', [
            'room' => [
                'key' => 'c'.$conversation->id,
                'name' => $conversation->name ?? 'گفتگو',
                'color' => $conversation->color ?? '#2b90d9',
                'back' => route('chat.index', ['c' => $conversation->id], false),
            ],
        ]);
    })->name('conversations.meet');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // «نشان‌شده‌ها» — bookmark anything, from anywhere.
    Route::get('bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
    Route::post('bookmarks/toggle', [BookmarkController::class, 'toggle'])->name('bookmarks.toggle');
    Route::delete('bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');

    // Web Push subscriptions (OS/phone notifications).
    Route::post('push-subscriptions', function (Request $request) {
        $validated = $request->validate([
            'endpoint' => ['required', 'string'],
            'keys.p256dh' => ['required', 'string'],
            'keys.auth' => ['required', 'string'],
        ]);

        $request->user()->updatePushSubscription(
            $validated['endpoint'],
            $validated['keys']['p256dh'],
            $validated['keys']['auth'],
        );

        return response()->noContent();
    })->name('push.store');
    Route::delete('push-subscriptions', function (Request $request) {
        $request->validate(['endpoint' => ['required', 'string']]);
        $request->user()->deletePushSubscription($request->string('endpoint')->toString());

        return response()->noContent();
    })->name('push.destroy');
    Route::get('chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('chat/direct', [ChatController::class, 'openDirect'])->name('chat.direct');
    Route::post('chat/groups', [ChatController::class, 'storeGroup'])->name('chat.groups.store');
    Route::patch('conversations/{conversation}', [ChatController::class, 'updateGroup'])->name('conversations.update');
    Route::delete('conversations/{conversation}', [ChatController::class, 'destroyGroup'])->name('conversations.destroy');
    Route::post('conversations/{conversation}/participants', [ChatController::class, 'addParticipants'])->name('conversations.participants.store');
    Route::delete('conversations/{conversation}/participants/{user}', [ChatController::class, 'removeParticipant'])->name('conversations.participants.destroy');
    Route::post('conversations/{conversation}/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::post('conversations/{conversation}/polls', [PollController::class, 'store'])->name('polls.store');
    Route::post('conversations/{conversation}/minutes', [MinutesController::class, 'store'])->name('minutes.store');
    Route::post('conversations/{conversation}/messages/{message}/vote', [PollController::class, 'vote'])->name('polls.vote');
    Route::get('conversations/{conversation}/messages/older', [MessageController::class, 'older'])->name('messages.older');
    Route::get('conversations/{conversation}/messages/{message}/download', [MessageController::class, 'download'])->name('messages.download');
    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::post('projects/{project}/members', [ProjectMemberController::class, 'store'])->name('projects.members.store');
    Route::delete('projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy'])->name('projects.members.destroy');

    Route::get('tasks', [TasksPageController::class, 'index'])->name('tasks.index');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::patch('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
    Route::post('tasks/{task}/reopen', [TaskController::class, 'reopen'])->name('tasks.reopen');
    Route::patch('tasks/{task}/move', [TaskController::class, 'move'])->name('tasks.move');
    Route::post('projects/{project}/columns', [BoardColumnController::class, 'store'])->name('columns.store');
    Route::patch('columns/{column}', [BoardColumnController::class, 'update'])->name('columns.update');
    Route::delete('columns/{column}', [BoardColumnController::class, 'destroy'])->name('columns.destroy');
    Route::post('tasks/{task}/checklist', [TaskItemsController::class, 'storeChecklistItem'])->name('tasks.checklist.store');
    Route::patch('checklist-items/{item}', [TaskItemsController::class, 'updateChecklistItem'])->name('checklist.update');
    Route::delete('checklist-items/{item}', [TaskItemsController::class, 'destroyChecklistItem'])->name('checklist.destroy');
    Route::post('tasks/{task}/comments', [TaskItemsController::class, 'storeComment'])->name('tasks.comments.store');
    Route::post('tasks/{task}/attachments', [AttachmentController::class, 'store'])->name('tasks.attachments.store');
    Route::get('attachments/{attachment}', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
    Route::get('letters', [LetterController::class, 'index'])->name('letters.index');
    Route::post('letters', [LetterController::class, 'store'])->name('letters.store');
    Route::get('letters/{letter}', [LetterController::class, 'show'])->name('letters.show');
    Route::get('notes', [NoteController::class, 'index'])->name('notes.index');
    Route::post('notes', [NoteController::class, 'store'])->name('notes.store');
    Route::post('notes/{note}/pin', [NoteController::class, 'togglePin'])->name('notes.pin');
    Route::patch('notes/{note}/checklist', [NoteController::class, 'updateChecklist'])->name('notes.checklist');
    Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
    Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::patch('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::post('customers/{customer}/activities', [CustomerItemsController::class, 'storeActivity'])->name('customers.activities.store');
    Route::post('customers/{customer}/messages', [CustomerItemsController::class, 'storeMessage'])->name('customers.messages.store');
    Route::post('customers/{customer}/cheques', [CustomerItemsController::class, 'storeCheque'])->name('customers.cheques.store');
    Route::patch('cheques/{cheque}', [CustomerItemsController::class, 'updateCheque'])->name('cheques.update');
    Route::delete('cheques/{cheque}', [CustomerItemsController::class, 'destroyCheque'])->name('cheques.destroy');
    Route::get('reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportsController::class, 'export'])->name('reports.export');
    Route::get('monitoring', MonitoringController::class)->name('monitoring.index');

    Route::get('workspace/settings', function () {
        $workspace = app('workspace');
        Gate::authorize('administer', $workspace);

        return Inertia::render('workspace/Settings', [
            'canManage' => Gate::allows('administer', $workspace),
            'members' => $workspace->members()->with('user')->get()
                ->filter(fn ($m) => $m->user !== null)
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'user_id' => $m->user_id,
                    'name' => $m->user->name,
                    'initials' => $m->user->initials(),
                    'avatar_url' => $m->user->avatarUrl(),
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
