<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\Group;
use App\Models\User;

/**
 * Reading the group directory is open to every role — groups are the access
 * participants of an item, so a user must know which ones exist. Changing a
 * group, its composition or its hierarchy stays administrative and needs
 * `groups.manage`.
 */
class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(PermissionName::GroupsView->value);
    }

    public function view(User $user, Group $group): bool
    {
        return $user->can(PermissionName::GroupsView->value);
    }

    public function create(User $user): bool
    {
        return $user->can(PermissionName::GroupsManage->value);
    }

    public function update(User $user, Group $group): bool
    {
        return $user->can(PermissionName::GroupsManage->value);
    }

    public function delete(User $user, Group $group): bool
    {
        return $user->can(PermissionName::GroupsManage->value);
    }
}
