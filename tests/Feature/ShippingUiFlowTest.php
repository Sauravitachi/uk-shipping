<?php

declare(strict_types=1);

use App\Enums\ShipmentStatus;
use App\Models\Address;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Livewire\Volt\Volt;

test('landing page renders instant quote hero and redirects valid quotes', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('Time-critical logistics on time, every time')
        ->assertSee('Freightline')
        ->assertSeeVolt('quote-hero');

    Volt::test('quote-hero')
        ->set('fromPostcode', 'cv346uw')
        ->set('toPostcode', 'm11ae')
        ->call('applyPreset', 'medium_box')
        ->call('compareRates')
        ->assertHasNoErrors()
        ->assertRedirect(route('quotes', [
            'from' => 'CV34 6UW',
            'to' => 'M1 1AE',
            'weight' => 5000,
            'length' => 45,
            'width' => 35,
            'height' => 25,
        ]));
});

test('instant quote hero rejects invalid uk postcodes with inline errors', function (): void {
    Volt::test('quote-hero')
        ->set('fromPostcode', 'INVALID')
        ->set('toPostcode', 'ZZ99 9ZZ')
        ->call('compareRates')
        ->assertHasErrors(['fromPostcode', 'toPostcode']);
});

test('quotes page renders freightline rates, filters, and invalid postcode error state', function (): void {
    $this->get(route('quotes', ['from' => 'CV34 6UW', 'to' => 'M1 1AE', 'weight' => 2000]))
        ->assertOk()
        ->assertSee('Freightline UK Express Road')
        ->assertSee('Freightline European Express Road')
        ->assertSee('Freightline Air Freight &amp; OBC', false);

    Volt::test('pages.quotes', ['from' => 'CV34 6UW', 'to' => 'M1 1AE', 'weight' => 2000])
        ->call('setFilter', 'drop_off')
        ->assertSee('Freightline UK Hub Drop-Off')
        ->assertDontSee('Freightline Air Freight & OBC');

    Volt::test('pages.quotes', ['from' => 'INVALID', 'to' => 'M1 1AE', 'weight' => 2000])
        ->assertSee("We couldn't fetch courier quotes for those postcodes.", false);
});

test('booking flow requires authentication and completes 3-step freightline consignment booking', function (): void {
    $this->get(route('book'))->assertRedirect(route('login'));

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Volt::test('pages.book', [
        'from' => 'CV34 6UW',
        'to' => 'M1 1AE',
        'weight' => 2000,
        'service' => 'freightline_next_day_road',
    ])
        ->set('fromPhone', '07700 900123')
        ->set('toFullName', 'Samira Khan')
        ->set('toPhone', '07700 900456')
        ->call('lookupAddress', 'from')
        ->call('selectSuggestion', 'from', '0')
        ->call('lookupAddress', 'to')
        ->call('selectSuggestion', 'to', '0')
        ->call('nextStep')
        ->assertSet('step', 2)
        ->set('includeExtendedCover', true)
        ->set('acceptedProhibitedItems', true)
        ->call('nextStep')
        ->assertSet('step', 3)
        ->call('completeBooking');

    $shipment = Shipment::query()->where('user_id', $user->id)->first();

    expect($shipment)->not->toBeNull()
        ->and($shipment->status)->toBe(ShipmentStatus::LabelGenerated)
        ->and($shipment->quoted_price_pence)->toBe(2645 + 150)
        ->and($shipment->trackingEvents)->toHaveCount(2);

    $component->assertRedirect(route('track.show', $shipment));
});

test('booking step 1 reveals and validates customs fields for northern ireland bt postcodes', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    Volt::test('pages.book', ['from' => 'CV34 6UW', 'to' => 'BT1 5GS'])
        ->set('fromPhone', '07700 900123')
        ->set('fromLine1', 'Unit 4, Warwick Technology Park')
        ->set('fromCity', 'Warwick')
        ->set('toFullName', 'Liam Byrne')
        ->set('toPhone', '07700 900789')
        ->set('toLine1', '14 Donegall Square West')
        ->set('toCity', 'Belfast')
        ->assertSee('Customs Declaration Required')
        ->call('nextStep')
        ->assertHasErrors(['customsDescription', 'customsValueGbp']);
});

test('tracking page displays progress tracker and authorizes label downloads by owner only', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $from = Address::factory()->for($owner)->create(['postcode' => 'CV34 6UW']);
    $to = Address::factory()->for($owner)->create(['postcode' => 'EH1 1YZ']);

    $shipment = Shipment::factory()->labelGenerated()->create([
        'user_id' => $owner->id,
        'from_address_id' => $from->id,
        'to_address_id' => $to->id,
        'quoted_price_pence' => 2495,
    ]);

    TrackingEvent::factory()->for($shipment)->create([
        'status' => ShipmentStatus::InTransit->value,
        'location' => 'Edinburgh Mail Centre',
    ]);

    $this->get(route('track.show', $shipment))
        ->assertOk()
        ->assertSee($shipment->order_ref)
        ->assertSee('Edinburgh Mail Centre')
        ->assertSee('£24.95');

    Volt::test('pages.track-search')
        ->set('reference', (string) $shipment->tracking_number)
        ->call('findShipment')
        ->assertRedirect(route('track.show', $shipment));

    $this->actingAs($otherUser)
        ->get(route('labels.download', $shipment))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('labels.download', $shipment))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('dashboard displays empty state and searchable shipment list', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('No consignments yet — book your first dispatch');

    $toAddress = Address::factory()->for($user)->create([
        'full_name' => 'Charlotte Evans',
        'postcode' => 'CF10 1EP',
    ]);

    Shipment::factory()->labelGenerated()->create([
        'user_id' => $user->id,
        'to_address_id' => $toAddress->id,
        'quoted_price_pence' => 6900,
    ]);

    Volt::test('dashboard-shipments')
        ->assertSee('Charlotte Evans')
        ->assertSee('CF10 1EP')
        ->assertSee('£69.00')
        ->set('search', 'CF10')
        ->assertSee('Charlotte Evans')
        ->set('search', 'NOMATCH999')
        ->assertDontSee('Charlotte Evans');
});
