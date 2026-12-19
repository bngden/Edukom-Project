<?php

use App\Domain\Repair\RepairTickets;
use App\Enums\RepairTicketStatus;
use App\Enums\Role;
use App\Models\RepairTicket;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

/**
 * TTK4: matriks akses seluruh rute Teknisi (web dan API). Rute diambil dari daftar rute sehingga rute baru otomatis ikut diuji.
 */
beforeEach(function () {
    $this->ticket = ttk1Ticket();
    actingAsRole(Role::Teknisi);
    RepairTickets::start($this->ticket, now()->toDateString());
    $this->action = RepairTickets::addAction($this->ticket, now()->toDateString(), 'Tindakan awal');
    $this->part = RepairTickets::addPart($this->ticket, 'Kabel', 1);
    auth()->forgetGuards();
});

function ttk4Routes(): array
{
    $out = [];
    foreach (Route::getRoutes() as $r) {
        $uri = $r->uri();
        if (! (str_starts_with($uri, 'teknisi') || str_starts_with($uri, 'api/v1/technician'))) {
            continue;
        }
        foreach ($r->methods() as $m) {
            if ($m !== 'HEAD') {
                $out[] = [$m, $uri];
            }
        }
    }

    return $out;
}

function ttk4Call(string $m, string $uri)
{
    $t = test();
    $url = '/'.str_replace(['{repairTicket}', '{action}', '{part}'], [$t->ticket->id, $t->action->id, $t->part->id], $uri);
    $json = str_starts_with($uri, 'api/');

    return $t->withHeaders($json ? ['Accept' => 'application/json'] : ['Accept' => 'text/html', 'X-Requested-With' => ''])->call($m, $url);
}

it('daftar rute Teknisi lengkap: 17 rute web dan 11 rute API', function () {
    $r = collect(ttk4Routes());
    expect($r->filter(fn ($x) => str_starts_with($x[1], 'api/v1/technician'))->count())->toBe(11)
        ->and($r->filter(fn ($x) => str_starts_with($x[1], 'teknisi'))->count())->toBe(17);
});

it('tamu ditolak di setiap rute Teknisi (web dialihkan ke login, API 401)', function () {
    foreach (ttk4Routes() as [$m, $uri]) {
        $res = ttk4Call($m, $uri);
        if (str_starts_with($uri, 'api/')) {
            expect($res->status())->toBe(401, "$m $uri");
        } else {
            expect($res->status())->toBe(302, "$m $uri")->and($res->headers->get('Location'))->toEndWith('/login');
        }
    }
});

it('Kurir, Tentor, Admin, dan Owner mendapat 403 di setiap rute Teknisi dan tiket tidak berubah', function () {
    $before = $this->ticket->fresh()->only(['status', 'cost', 'finished_at', 'closed_at']);
    foreach ([Role::Kurir, Role::Tentor, Role::Admin, Role::Owner] as $role) {
        auth()->forgetGuards();
        $this->actingAs(User::factory()->role($role)->create(), 'web');
        foreach (ttk4Routes() as [$m, $uri]) {
            expect(ttk4Call($m, $uri)->status())->toBe(403, "{$role->value} $m $uri");
        }
    }
    expect($this->ticket->fresh()->only(['status', 'cost', 'finished_at', 'closed_at']))->toEqual($before)
        ->and($this->ticket->fresh()->actions)->toHaveCount(1)->and($this->ticket->fresh()->parts)->toHaveCount(1);
});

it('token API Sanctum milik peran lain ditolak 403 di rute API Teknisi', function () {
    foreach ([Role::Kurir, Role::Admin] as $role) {
        Sanctum::actingAs(User::factory()->role($role)->create());
        foreach (ttk4Routes() as [$m, $uri]) {
            if (str_starts_with($uri, 'api/')) {
                expect(ttk4Call($m, $uri)->status())->toBe(403, "{$role->value} $m $uri");
            }
        }
    }
});

it('Teknisi dapat memanggil setiap rute tanpa galat server, juga dengan muatan kosong', function () {
    $this->actingAs(User::factory()->role(Role::Teknisi)->create(), 'web');
    foreach (ttk4Routes() as [$m, $uri]) {
        if (str_ends_with($uri, '/complete') || str_ends_with($uri, '/selesai') || str_contains($uri, '/mulai') || str_ends_with($uri, '/start')) {
            continue; // mengubah status; dicakup mesin status
        }
        expect(ttk4Call($m, $uri)->status())->toBeLessThan(500, "$m $uri");
    }
});

it('Teknisi melihat tiket semua Teknisi (PRD TK-01) tetapi tiket yang tidak ada memberi 404', function () {
    $this->actingAs(User::factory()->role(Role::Teknisi)->create(), 'web');
    $this->getJson('/api/v1/technician/tickets/'.$this->ticket->id)->assertOk();
    $this->getJson('/api/v1/technician/tickets/999999')->assertNotFound();
    $this->withHeaders(['Accept' => 'text/html', 'X-Requested-With' => ''])->get('/teknisi/tiket/999999')->assertNotFound();
    $this->getJson('/api/v1/technician/tickets/abc')->assertNotFound();
});

it('tiket Teknisi lain: tindakan milik tiket berbeda tidak dapat dihapus lewat tiket ini', function () {
    $other = ttk1Ticket();
    actingAsRole(Role::Teknisi);
    RepairTickets::start($other);
    $this->deleteJson('/api/v1/technician/tickets/'.$other->id.'/actions/'.$this->action->id)->assertNotFound();
    $this->deleteJson('/api/v1/technician/tickets/'.$other->id.'/parts/'.$this->part->id)->assertNotFound();
    expect($this->ticket->fresh()->actions)->toHaveCount(1)->and(RepairTicket::query()->count())->toBe(2);
    expect($other->fresh()->status)->toBe(RepairTicketStatus::InProgress);
});
