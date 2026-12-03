<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('guests are forbidden from accessing horizon', function (): void {
    $this->get('/horizon')->assertForbidden();
});

test('non-admin users receive 403 when accessing horizon', function (): void {
    $user = User::factory()->create(['is_admin' => false]);

    expect(Gate::forUser($user)->allows('viewHorizon'))->toBeFalse();

    $this->actingAs($user)
        ->get('/horizon')
        ->assertForbidden();
});

test('admin users receive 200 when accessing horizon', function (): void {
    $admin = User::factory()->admin()->create();

    expect($admin->is_admin)->toBeTrue()
        ->and(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue();

    $this->actingAs($admin)
        ->get('/horizon')
        ->assertOk();
});
