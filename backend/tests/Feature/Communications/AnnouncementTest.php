<?php

use App\Models\Announcement;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    $this->school = School::factory()->create();
    $this->director = User::factory()->create(['school_id' => $this->school->id]);
    $this->director->assignRole('school_director');

    $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
    $this->teacher->assignRole('teacher');
});

it('publishes an announcement to all users and notifies them', function () {
    $response = $this->actingAs($this->director)->postJson('/api/v1/announcements', [
        'title' => 'Sports day',
        'body' => 'Sports day is next Friday.',
        'audience' => 'all',
        'publish_now' => true,
    ])->assertCreated();

    $a = Announcement::first();
    expect($a->published_at)->not->toBeNull();
    expect($this->teacher->unreadNotifications()->count())->toBe(1);
    expect($this->director->unreadNotifications()->count())->toBe(1);
});

it('only notifies users in the targeted role', function () {
    $this->actingAs($this->director)->postJson('/api/v1/announcements', [
        'title' => 'Staff meeting',
        'body' => 'All teachers, in the library at 4 PM.',
        'audience' => 'role',
        'target_role' => 'teacher',
        'publish_now' => true,
    ])->assertCreated();

    expect($this->teacher->unreadNotifications()->count())->toBe(1);
    expect($this->director->unreadNotifications()->count())->toBe(0);
});

it('allows marking a notification as read', function () {
    $this->actingAs($this->director)->postJson('/api/v1/announcements', [
        'title' => 'Test',
        'body' => 'Body',
        'audience' => 'all',
        'publish_now' => true,
    ])->assertCreated();

    $notification = $this->teacher->unreadNotifications()->first();
    expect($notification->read_at)->toBeNull();

    $this->actingAs($this->teacher)
        ->postJson("/api/v1/notifications/{$notification->id}/read")
        ->assertNoContent();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('marks all notifications as read at once', function () {
    foreach (['A', 'B', 'C'] as $title) {
        $this->actingAs($this->director)->postJson('/api/v1/announcements', [
            'title' => $title, 'body' => 'x', 'audience' => 'all', 'publish_now' => true,
        ]);
    }
    expect($this->teacher->unreadNotifications()->count())->toBe(3);

    $this->actingAs($this->teacher)->postJson('/api/v1/notifications/read-all')->assertNoContent();
    expect($this->teacher->unreadNotifications()->count())->toBe(0);
});

it('blocks teachers from creating announcements', function () {
    $this->actingAs($this->teacher)->postJson('/api/v1/announcements', [
        'title' => 'Nope', 'body' => 'x', 'audience' => 'all',
    ])->assertForbidden();
});

it('reports enrollment summary', function () {
    $this->actingAs($this->director)->getJson('/api/v1/reports/enrollment')
        ->assertOk()
        ->assertJsonStructure(['data' => ['academic_year', 'by_grade', 'total_active']]);
});
