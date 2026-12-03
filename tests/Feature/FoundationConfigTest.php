<?php

declare(strict_types=1);

use App\Models\User;

test('application timezone is configured to Europe/London', function (): void {
    expect(config('app.timezone'))->toBe('Europe/London');
});

test('s3 filesystem disk defaults to eu-west-2', function (): void {
    expect(config('filesystems.disks.s3.driver'))->toBe('s3')
        ->and(config('filesystems.disks.s3.region'))->toBe('eu-west-2');
});

test('horizon configures labels and webhooks supervisors with exponential backoff and safe retry_after', function (): void {
    $defaults = config('horizon.defaults');
    $redisRetryAfter = config('queue.connections.redis.retry_after');
    $databaseRetryAfter = config('queue.connections.database.retry_after');

    expect($defaults)->toHaveKeys(['supervisor-default', 'supervisor-labels', 'supervisor-webhooks'])
        ->and($defaults['supervisor-labels']['queue'])->toBe(['labels'])
        ->and($defaults['supervisor-webhooks']['queue'])->toBe(['webhooks'])
        ->and($defaults['supervisor-labels']['backoff'])->toBe([10, 30, 90])
        ->and($defaults['supervisor-webhooks']['backoff'])->toBe([10, 30, 90])
        ->and($redisRetryAfter)->toBeGreaterThan($defaults['supervisor-labels']['timeout'])
        ->and($redisRetryAfter)->toBeGreaterThan($defaults['supervisor-webhooks']['timeout'])
        ->and($databaseRetryAfter)->toBeGreaterThan($defaults['supervisor-labels']['timeout']);
});

test('health check endpoint returns 200', function (): void {
    $this->get('/up')->assertOk();
});

test('newly created users default to non-admin', function (): void {
    $user = User::factory()->create();

    expect($user->fresh()->is_admin)->toBeFalse();
});
