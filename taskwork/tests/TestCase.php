<?php

namespace Tests;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create (or take) a user and make them a member of a fresh workspace, so
     * requests survive the SetCurrentWorkspace redirect.
     */
    protected function withWorkspace(?User $user = null, string $role = 'owner'): User
    {
        $user ??= User::factory()->create();

        $workspace = Workspace::create([
            'name' => 'میزکار تست',
            'slug' => 'test-'.uniqid(),
            'owner_id' => $user->id,
        ]);

        $workspace->members()->create([
            'user_id' => $user->id,
            'role' => $role,
        ]);

        return $user;
    }
}
