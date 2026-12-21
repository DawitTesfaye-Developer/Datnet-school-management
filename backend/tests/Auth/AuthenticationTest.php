<?php

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
});

it('logs in a user with valid credentials', function () {
    $school = School::factory()->create();
    $user = User::factory()->create([
        'school_id' => $school->id,
        'email' => 'director@example.com',
        'password' => 'password',
    ]);
    $user->assignRole('school_director');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'director@example.com',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.email', 'director@example.com')
        ->assertJsonPath('data.roles.0', 'school_director');

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create(['password' => 'password']);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'wrong',
    ])->assertStatus(422);
});

it('rejects deactivated users', function () {
    $user = User::factory()->create([
        'password' => 'password',
        'is_active' => false,
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertStatus(422);
});

it('returns the authenticated user on /me', function () {
    $school = School::factory()->create();
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole('teacher');

    $this->actingAs($user)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.school.id', $school->id);
});

it('rejects unauthenticated access to /me', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});