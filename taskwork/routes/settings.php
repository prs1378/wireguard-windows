<?php

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('settings/avatar', function (Request $request) {
        $request->validate(['avatar' => ['required', 'image', 'max:4096']]);

        $user = $request->user();
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
        $user->update(['avatar' => $request->file('avatar')->store('avatars', 'public')]);

        return back()->with('success', 'تصویر پروفایل به‌روزرسانی شد.');
    })->name('settings.avatar');

    Route::delete('settings/avatar', function (Request $request) {
        $user = $request->user();
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->update(['avatar' => null]);
        }

        return back()->with('info', 'تصویر پروفایل حذف شد.');
    })->name('settings.avatar.destroy');

    Route::patch('settings/notifications', function (Request $request) {
        $validated = $request->validate([
            'sound_messages' => ['required', 'boolean'],
            'sound_notifications' => ['required', 'boolean'],
            'toast_messages' => ['required', 'boolean'],
        ]);

        $request->user()->update(['notification_prefs' => $validated]);

        return back()->with('success', 'تنظیمات اعلان ذخیره شد.');
    })->name('settings.notifications');

    // The app is light-only; the starter's appearance page is gone.
    Route::redirect('settings/appearance', 'settings/profile')->name('appearance');
});
