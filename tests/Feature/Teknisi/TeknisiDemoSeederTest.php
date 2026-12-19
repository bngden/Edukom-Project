<?php

use App\Enums\DeviceStatus;
use App\Enums\Role;
use App\Models\RepairTicket;
use App\Models\School;
use App\Models\User;
use Database\Seeders\TeknisiDemoSeeder;

it('seeder demo membuat lima tiket berstatus berbeda dan bersifat idempoten', function () {
    config(['app.env' => 'testing']);
    putenv('DEMO_TEKNISI_PASSWORD=Demo-Teknisi-123');
    $_ENV['DEMO_TEKNISI_PASSWORD'] = 'Demo-Teknisi-123';
    User::factory()->role(Role::Admin)->create();
    School::factory()->create();

    $this->seed(TeknisiDemoSeeder::class);
    $this->seed(TeknisiDemoSeeder::class);

    $tickets = RepairTicket::query()->with('device')->orderBy('id')->get();
    expect(User::query()->where('email', 'tkn001@edukom.test')->count())->toBe(1)
        ->and($tickets)->toHaveCount(5)
        ->and($tickets->pluck('status')->map->value->all())->toBe(['open', 'open', 'in_progress', 'in_progress', 'unrepairable_proposed'])
        ->and($tickets[0]->device->school_id)->not->toBeNull()->and($tickets[0]->arrived_at_office_at)->toBeNull()
        ->and($tickets[3]->finished_at)->not->toBeNull()->and($tickets[3]->actions)->toHaveCount(1)
        ->and($tickets->every(fn ($t) => $t->device->status === DeviceStatus::Repair))->toBeTrue();

    $this->actingAs(User::query()->where('email', 'tkn001@edukom.test')->firstOrFail(), 'web');
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/teknisi/tiket')->assertOk()->assertSee($tickets[2]->number);
});
