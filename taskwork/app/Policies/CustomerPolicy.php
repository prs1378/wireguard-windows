<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Models\WorkspaceMember;

class CustomerPolicy
{
    /**
     * ACL rule (spec «پرونده مشتریان»): a file is visible only to the
     * workspace owner/admins, the file owner («مسئول پرونده») and the
     * members explicitly granted access on the customer_user pivot.
     */
    public function view(User $user, Customer $customer): bool
    {
        return $this->isWorkspaceManager($user, $customer)
            || $customer->owner_id === $user->id
            || $customer->users()->whereKey($user->id)->exists();
    }

    /** Editing the file (info, debt, access list) is for managers and the file owner. */
    public function update(User $user, Customer $customer): bool
    {
        return $this->isWorkspaceManager($user, $customer)
            || $customer->owner_id === $user->id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->update($user, $customer);
    }

    private function isWorkspaceManager(User $user, Customer $customer): bool
    {
        return WorkspaceMember::query()
            ->where('workspace_id', $customer->workspace_id)
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }
}
