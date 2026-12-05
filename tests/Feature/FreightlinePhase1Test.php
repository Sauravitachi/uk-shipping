<?php

declare(strict_types=1);

use App\Enums\CustomsStatus;
use App\Enums\DocumentType;
use App\Enums\JobStatus;
use App\Enums\PaymentTerms;
use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Enums\VehicleType;
use App\Models\Company;
use App\Models\FreightJob;
use App\Models\FreightQuote;
use App\Models\Haulier;
use App\Models\JobDocument;
use App\Models\JobTrackingEvent;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

test('horizon rbac restricts access to admin and dispatcher roles', function (): void {
    $client = User::factory()->create(['role' => UserRole::Client, 'is_admin' => false]);
    $accountManager = User::factory()->accountManager()->create();
    $dispatcher = User::factory()->dispatcher()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($client)->get('/horizon')->assertForbidden();
    $this->actingAs($accountManager)->get('/horizon')->assertForbidden();
    $this->actingAs($dispatcher)->get('/horizon')->assertOk();
    $this->actingAs($admin)->get('/horizon')->assertOk();
});

test('b2b models auto-generate uuids, 64-char driver_token, and enforce unique driver_token', function (): void {
    $company = Company::create([
        'name' => 'Midlands Aerospace Ltd',
        'payment_terms' => PaymentTerms::Net30,
        'credit_limit_minor' => 5000000,
        'currency' => 'GBP',
    ]);

    $haulier = Haulier::create([
        'company_name' => 'Apex Express Haulage',
        'contact_name' => 'Gareth Davies',
        'phone' => '+447700900111',
        'email' => 'ops@apexhaulage.co.uk',
        'vehicle_types' => [VehicleType::Sprinter->value, VehicleType::Truck18T->value],
    ]);

    $quote = FreightQuote::create([
        'company_id' => $company->id,
        'service_type' => ServiceType::TimeCriticalRoad,
        'vehicle_type' => VehicleType::Sprinter,
        'collection_postcode' => 'CV34 6UW',
        'delivery_postcode' => 'DE24 8BJ',
        'pallets_count' => 2,
        'weight_kg' => '320.50',
        'quoted_client_minor' => 42500,
    ]);

    $job = FreightJob::create([
        'freight_quote_id' => $quote->id,
        'company_id' => $company->id,
        'haulier_id' => $haulier->id,
        'po_number' => 'PO-90125',
        'collection_address' => ['line_1' => 'Warwick Tech Park', 'postcode' => 'CV34 6UW'],
        'delivery_address' => ['line_1' => 'Sinfin Lane', 'postcode' => 'DE24 8BJ'],
        'client_price_minor' => 42500,
        'haulier_cost_minor' => 29000,
        'currency' => 'GBP',
    ]);

    expect(Str::isUuid($company->uuid))->toBeTrue()
        ->and($company->getRouteKeyName())->toBe('uuid')
        ->and(Str::isUuid($haulier->uuid))->toBeTrue()
        ->and($haulier->getRouteKeyName())->toBe('uuid')
        ->and(Str::isUuid($quote->quote_ref))->toBeTrue()
        ->and($quote->getRouteKeyName())->toBe('quote_ref')
        ->and(Str::isUuid($job->job_ref))->toBeTrue()
        ->and($job->getRouteKeyName())->toBe('job_ref')
        ->and(strlen($job->driver_token))->toBe(64);

    expect(fn () => FreightJob::factory()->create(['driver_token' => $job->driver_token]))
        ->toThrow(QueryException::class);
});

test('b2b models cast all enums and connect relationships cleanly', function (): void {
    $accountManager = User::factory()->accountManager()->create();
    $company = Company::factory()->create([
        'account_manager_id' => $accountManager->id,
        'payment_terms' => PaymentTerms::Net15,
    ]);
    $clientUser = User::factory()->create([
        'company_id' => $company->id,
        'role' => UserRole::Client,
    ]);
    $haulier = Haulier::factory()->create([
        'is_adr_certified' => true,
    ]);

    $quote = FreightQuote::factory()->create([
        'company_id' => $company->id,
        'user_id' => $clientUser->id,
        'service_type' => ServiceType::AirFreight,
        'vehicle_type' => VehicleType::Aircraft,
    ]);

    $job = FreightJob::factory()->create([
        'freight_quote_id' => $quote->id,
        'company_id' => $company->id,
        'haulier_id' => $haulier->id,
        'requires_customs' => true,
        'customs_status' => CustomsStatus::Cleared,
        'status' => JobStatus::InTransit,
        'client_price_minor' => 150000,
        'haulier_cost_minor' => 112500,
        'currency' => 'EUR',
    ]);

    $event = JobTrackingEvent::factory()->for($job)->create([
        'status' => JobStatus::InTransit,
        'location_name' => 'Eurotunnel Folkestone Terminal',
    ]);

    $document = JobDocument::factory()->for($job)->create([
        'type' => DocumentType::CmrNote,
    ]);

    expect($clientUser->role)->toBe(UserRole::Client)
        ->and($clientUser->company->is($company))->toBeTrue()
        ->and($accountManager->managedCompanies->first()->is($company))->toBeTrue()
        ->and($company->payment_terms)->toBe(PaymentTerms::Net15)
        ->and($quote->service_type)->toBe(ServiceType::AirFreight)
        ->and($quote->vehicle_type)->toBe(VehicleType::Aircraft)
        ->and($quote->freightJob->is($job))->toBeTrue()
        ->and($job->freightQuote->is($quote))->toBeTrue()
        ->and($job->company->is($company))->toBeTrue()
        ->and($job->haulier->is($haulier))->toBeTrue()
        ->and($job->customs_status)->toBe(CustomsStatus::Cleared)
        ->and($job->status)->toBe(JobStatus::InTransit)
        ->and($job->trackingEvents->first()->is($event))->toBeTrue()
        ->and($job->documents->first()->is($document))->toBeTrue()
        ->and($event->status)->toBe(JobStatus::InTransit)
        ->and($document->type)->toBe(DocumentType::CmrNote)
        ->and($haulier->freightJobs->first()->is($job))->toBeTrue()
        ->and($job->profitMinor())->toBe(37500);

    $job->delete();

    expect(JobTrackingEvent::find($event->id))->toBeNull()
        ->and(JobDocument::find($document->id))->toBeNull();
});

test('freight job profitMinor helper calculates exact minor integer margin', function (): void {
    $job = FreightJob::factory()->make([
        'client_price_minor' => 58900,
        'haulier_cost_minor' => 41250,
    ]);

    expect($job->profitMinor())->toBeInt()->toBe(17650);
});

test('horizon configures sla-alerts, documents, and default queues alongside private eu-west-2 s3', function (): void {
    $defaults = config('horizon.defaults');

    expect($defaults)->toHaveKeys(['supervisor-default', 'supervisor-sla-alerts', 'supervisor-documents'])
        ->and($defaults['supervisor-sla-alerts']['queue'])->toBe(['sla-alerts'])
        ->and($defaults['supervisor-documents']['queue'])->toBe(['documents'])
        ->and(config('filesystems.disks.s3.region'))->toBe('eu-west-2')
        ->and(config('filesystems.disks.s3.visibility'))->toBe('private');

    $this->get('/up')->assertOk();
});
