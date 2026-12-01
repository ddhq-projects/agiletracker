<?php

declare(strict_types=1);

use App\Actions\SyncGroupMembers;
use App\Enums\GroupMemberRole;
use App\Enums\GroupType;
use App\Enums\RoleName;
use App\Filament\Resources\GroupResource as MainGroupResource;
use App\Filament\Resources\GroupResource\Pages\CreateGroup as MainCreateGroup;
use App\Filament\Resources\GroupResource\Pages\EditGroup as MainEditGroup;
use App\Filament\Resources\GroupResource\Pages\ListGroups as MainListGroups;
use App\Filament\Settings\Resources\GroupResource;
use App\Filament\Settings\Resources\GroupResource\Pages\CreateGroup;
use App\Filament\Settings\Resources\GroupResource\Pages\EditGroup;
use App\Models\Group;
use App\Models\Item;
use App\Models\User;
use App\Policies\GroupPolicy;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('settings'));
    actingAsRole(RoleName::Admin);
});

// ─── Access ──────────────────────────────────────────────────────────────

test('groups are an administrative area', function (RoleName $role, int $status) {
    actingAsRole($role);

    $this->get('/settings/groups')->assertStatus($status);
})->with([
    'admin' => [RoleName::Admin, 200],
    'manager' => [RoleName::Manager, 403],
    'user' => [RoleName::User, 403],
]);

test('a non-administrator cannot create a group', function () {
    $group = Group::factory()->create();

    expect(app(GroupPolicy::class)->create(User::factory()->create()))
        ->toBeFalse()
        ->and(app(GroupPolicy::class)->update(User::factory()->create(), $group))
        ->toBeFalse();
});

// ─── Composition ─────────────────────────────────────────────────────────

test('an administrator creates a typed group with members and managers', function () {
    $member = User::factory()->create();
    $manager = User::factory()->create();

    Livewire::test(CreateGroup::class)
        ->fillForm([
            'name' => 'Platform team',
            'type' => GroupType::Team->value,
            'description' => 'Owns the shared services',
            'member_ids' => [$member->getKey()],
            'manager_ids' => [$manager->getKey()],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $group = Group::query()->where('name', 'Platform team')->firstOrFail();

    expect($group->type)->toBe(GroupType::Team)
        ->and($group->members()->pluck('users.id')->all())->toBe([$member->getKey()])
        ->and($group->managers()->pluck('users.id')->all())->toBe([$manager->getKey()]);
});

test('a user listed as both member and manager ends up a manager', function () {
    $user = User::factory()->create();
    $group = Group::factory()->create();

    app(SyncGroupMembers::class)($group, [$user->getKey()], [$user->getKey()]);

    expect($group->fresh()->users()->first()->pivot->role)->toBe(GroupMemberRole::Manager->value);
});

test('the composition difference is recorded as group_members_updated', function () {
    $group = Group::factory()->create();
    $stays = User::factory()->create();
    $leaves = User::factory()->create();
    $joins = User::factory()->create();

    app(SyncGroupMembers::class)($group, [$stays->getKey(), $leaves->getKey()], []);

    app(SyncGroupMembers::class)($group, [$stays->getKey(), $joins->getKey()], [$joins->getKey()]);

    $activity = $group->activitiesAsSubject()->where('event', 'group_members_updated')->latest('id')->first();

    expect($activity)->not->toBeNull()
        ->and($activity->attribute_changes->get('attributes')['members_added'])->toBe([$joins->getKey()])
        ->and($activity->attribute_changes->get('attributes')['members_removed'])->toBe([$leaves->getKey()])
        ->and($activity->attribute_changes->get('attributes')['member_roles'])->toBe([$joins->getKey() => 'manager']);
});

test('editing a group replaces its composition', function () {
    $group = Group::factory()->create();
    $old = User::factory()->create();
    $new = User::factory()->create();
    app(SyncGroupMembers::class)($group, [$old->getKey()], []);

    Livewire::test(EditGroup::class, ['record' => $group->getKey()])
        ->fillForm(['member_ids' => [$new->getKey()], 'manager_ids' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($group->fresh()->members()->pluck('users.id')->all())->toBe([$new->getKey()]);
});

// ─── Main panel directory ────────────────────────────────────────────────

test('the group directory sits in the main navigation next to the collections', function () {
    Filament::setCurrentPanel(Filament::getPanel('main'));

    expect(MainGroupResource::getNavigationGroup())->toBe('Collections')
        ->and(MainGroupResource::getNavigationSort())->toBe(5)
        ->and(MainGroupResource::getSlug())->toBe('groups')
        ->and(MainGroupResource::shouldRegisterNavigation())->toBeTrue();
});

test('every role reads the group directory in the main panel', function (RoleName $role) {
    Filament::setCurrentPanel(Filament::getPanel('main'));
    actingAsRole($role);

    $group = Group::factory()->team()->create(['name' => 'Platform team']);

    $this->get('/groups')
        ->assertOk()
        ->assertSee('Groups')
        ->assertSee($group->name);
})->with(RoleName::cases());

test('a non-administrator reads the directory but cannot manage a group', function () {
    Filament::setCurrentPanel(Filament::getPanel('main'));
    actingAsRole(RoleName::Manager);

    $group = Group::factory()->create();

    Livewire::test(MainListGroups::class)
        ->assertCanSeeTableRecords([$group])
        ->assertTableActionHidden('edit', $group)
        ->assertTableActionHidden('delete', $group)
        ->assertActionHidden('create');

    $this->get('/groups/create')->assertForbidden();
    $this->get("/groups/{$group->getKey()}/edit")->assertForbidden();
});

test('an administrator creates a group from the main panel', function () {
    Filament::setCurrentPanel(Filament::getPanel('main'));
    actingAsRole(RoleName::Admin);

    $member = User::factory()->create();

    Livewire::test(MainCreateGroup::class)
        ->fillForm([
            'name' => 'Support',
            'type' => GroupType::Department->value,
            'member_ids' => [$member->getKey()],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $group = Group::query()->where('name', 'Support')->firstOrFail();

    expect($group->type)->toBe(GroupType::Department)
        ->and($group->members()->pluck('users.id')->all())->toBe([$member->getKey()]);
});

test('an administrator edits a group from the main panel', function () {
    Filament::setCurrentPanel(Filament::getPanel('main'));
    actingAsRole(RoleName::Admin);

    $group = Group::factory()->create(['name' => 'Old name']);

    Livewire::test(MainEditGroup::class, ['record' => $group->getKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($group->fresh()->name)->toBe('Renamed');
});

// ─── Integrity ───────────────────────────────────────────────────────────

test('a group cannot become its own parent or a descendant of itself', function () {
    $root = Group::factory()->create();
    $child = Group::factory()->childOf($root)->create();
    $grandchild = Group::factory()->childOf($child)->create();

    expect(fn () => $root->update(['parent_id' => $root->getKey()]))
        ->toThrow(ValidationException::class);

    expect(fn () => $root->update(['parent_id' => $grandchild->getKey()]))
        ->toThrow(ValidationException::class);

    expect($root->fresh()->parent_id)->toBeNull();
});

test('the parent options leave out the group and its descendants', function () {
    $root = Group::factory()->create();
    $child = Group::factory()->childOf($root)->create();
    $sibling = Group::factory()->create();

    $options = GroupResource::parentOptions($root);

    expect($options)->toHaveKey($sibling->getKey())
        ->and($options)->not->toHaveKey($child->getKey())
        ->and($options)->not->toHaveKey($root->getKey());
});

test('a project group that names existing items cannot be deleted', function () {
    $project = Group::factory()->project()->create();
    Item::factory()->create(['project_group_id' => $project->getKey()]);

    expect(fn () => $project->delete())->toThrow(ValidationException::class);

    expect(Group::query()->whereKey($project->getKey())->exists())->toBeTrue();
});

test('deleting a user removes only the membership', function () {
    $group = Group::factory()->team()->create();
    $user = User::factory()->create();
    app(SyncGroupMembers::class)($group, [$user->getKey()], []);

    $user->delete();

    expect($group->users()->count())->toBe(0)
        ->and(Group::query()->whereKey($group->getKey())->exists())->toBeTrue();
});

test('a group change is tracked on its own fields', function () {
    $group = Group::factory()->create(['name' => 'Old name']);

    $group->update(['name' => 'New name', 'description' => 'Now described']);

    $activity = $group->activitiesAsSubject()->latest('id')->first();

    expect($activity->attribute_changes->get('attributes'))->toMatchArray([
        'name' => 'New name',
        'description' => 'Now described',
    ]);
});
