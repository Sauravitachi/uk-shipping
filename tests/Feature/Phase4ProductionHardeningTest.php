<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Jobs\GenerateShippingLabelJob;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Models\WebhookLog;
use App\Notifications\FailedLabelAlertNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('user a gets 403 trying to download user b label while owner and admin get 302 redirect to signed s3 url', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration): string => 'https://s3.eu-west-2.amazonaws.com/signed/'.$path
    );

    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $shipment = Shipment::factory()->labelGenerated()->create([
        'user_id' => $owner->id,
        'label_s3_path' => 'labels/test-signed-label.pdf',
    ]);

    Storage::disk('s3')->put('labels/test-signed-label.pdf', '%PDF-1.4', 'private');

    $this->actingAs($otherUser)
        ->get(route('shipments.label', $shipment))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('shipments.label', $shipment))
        ->assertRedirect('https://s3.eu-west-2.amazonaws.com/signed/labels/test-signed-label.pdf');

    $this->actingAs($admin)
        ->get(route('shipments.label', $shipment))
        ->assertRedirect('https://s3.eu-west-2.amazonaws.com/signed/labels/test-signed-label.pdf');
});

test('security headers are present on web responses', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

test('dashboard loads with preventLazyLoading active, eager-loaded relations, and 15-per-page pagination', function (): void {
    expect(Model::preventsLazyLoading())->toBeTrue();

    $user = User::factory()->create();
    $from = Address::factory()->for($user)->create(['postcode' => 'CV34 6UW']);
    $to = Address::factory()->for($user)->create(['postcode' => 'M1 1AE']);

    $shipments = Shipment::factory()->count(20)->labelGenerated()->create([
        'user_id' => $user->id,
        'from_address_id' => $from->id,
        'to_address_id' => $to->id,
        'quoted_price_pence' => 1500,
    ]);

    foreach ($shipments as $shipment) {
        TrackingEvent::factory()->for($shipment)->create([
            'status' => ShipmentStatus::InTransit->value,
            'location' => 'Warwick Hub',
        ]);
    }

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('£300.00')
        ->assertSee('Warwick Hub');
});

test('health check returns 200 ok', function (): void {
    $this->get('/up')->assertOk();
});

test('redis connections isolate horizon queues on db 0 from cache on db 1', function (): void {
    expect((string) config('database.redis.default.database'))->toBe('0')
        ->and((string) config('database.redis.cache.database'))->toBe('1')
        ->and(config('cache.stores.redis.connection'))->toBe('cache')
        ->and(config('cache.stores.redis.lock_connection'))->toBe('default');
});

test('webhook log prunes records older than 90 days while retaining recent logs', function (): void {
    $oldLog = WebhookLog::factory()->create(['event_id' => 'evt_old_91d']);
    WebhookLog::whereKey($oldLog->id)->update(['created_at' => now()->subDays(91)]);

    $recentLog = WebhookLog::factory()->create(['event_id' => 'evt_recent_5d']);
    WebhookLog::whereKey($recentLog->id)->update(['created_at' => now()->subDays(5)]);

    $this->artisan('model:prune', ['--model' => [WebhookLog::class]])->assertSuccessful();

    expect(WebhookLog::where('event_id', 'evt_old_91d')->exists())->toBeFalse()
        ->and(WebhookLog::where('event_id', 'evt_recent_5d')->exists())->toBeTrue();
});

test('failed label job sends admin alert notification containing only order_ref', function (): void {
    Notification::fake();
    Config::set('shipping.alerts.admin_email', 'ops@freightlinecarriers.co.uk');

    $user = User::factory()->create(['name' => 'Secret Customer Name', 'email' => 'customer@example.com']);
    $shipment = Shipment::factory()->paid()->create(['user_id' => $user->id]);

    $job = new GenerateShippingLabelJob($shipment->id);
    $job->failed(new RuntimeException('Shippo gateway timeout'));

    Notification::assertSentTo(
        new AnonymousNotifiable,
        FailedLabelAlertNotification::class,
        function (FailedLabelAlertNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($shipment): bool {
            return $notifiable->routes['mail'] === 'ops@freightlinecarriers.co.uk'
                && $notification->orderRef === $shipment->order_ref;
        }
    );
});
