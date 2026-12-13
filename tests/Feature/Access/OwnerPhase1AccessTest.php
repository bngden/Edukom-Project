<?php

use App\Domain\Reference\LeaveRejectionReasons;
use App\Enums\Role;
use App\Models\HonorComponent;
use App\Models\PolicyParameter;
use Database\Seeders\HonorComponentSeeder;
use Database\Seeders\PolicyParameterSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
| Matriks akses semua endpoint Fase 0–1. Kolom ketiga = siapa yang boleh:
|   public       → tamu dan semua peran
|   all          → semua peran login (tamu 401)
|   owner,admin  → daftar peran (lainnya 403, tamu 401)
| "Boleh" berarti status bukan 401/403 (bisa 200, 404, 409, atau 422 karena payload kosong).
*/
const OWNER_PHASE1_MATRIX = [
    ['GET', 'health', 'public'],
    ['POST', 'auth/login', 'public'],
    ['GET', 'auth/me', 'all'],
    ['PUT', 'auth/password', 'all'],
    ['PUT', 'auth/profile', 'all'],
    ['POST', 'auth/logout', 'all'],
    ['GET', 'notifications', 'all'],
    ['GET', 'notifications/unread-count', 'all'],
    ['POST', 'notifications/read-all', 'all'],
    ['POST', 'notifications/{id}/read', 'all'],
    ['GET', 'tentor/beranda', 'tentor'],
    ['GET', 'tentor/meetings', 'tentor'],
    ['GET', 'tentor/meetings/{meeting}', 'tentor'],
    ['GET', 'tentor/schedules/export', 'tentor'],
    ['GET', 'tentor/attendance/today', 'tentor'],
    ['GET', 'tentor/attendance/history', 'tentor'],
    ['POST', 'tentor/attendance/check-out-and-in', 'tentor'],
    ['POST', 'tentor/meetings/{meeting}/check-in', 'tentor'],
    ['POST', 'tentor/meetings/{meeting}/check-out', 'tentor'],
    ['GET', 'tentor/meetings/{meeting}/lesson-plan', 'tentor'],
    ['PUT', 'tentor/meetings/{meeting}/lesson-plan', 'tentor'],
    ['GET', 'tentor/meetings/{meeting}/report-draft', 'tentor'],
    ['PUT', 'tentor/meetings/{meeting}/report-draft', 'tentor'],
    ['POST', 'tentor/meetings/{meeting}/report', 'tentor'],
    ['GET', 'tentor/meetings/{meeting}/reports', 'tentor'],
    ['GET', 'tentor/document-obligations', 'tentor'],
    ['POST', 'tentor/document-obligations/{obligation}/submissions', 'tentor'],
    ['GET', 'tentor/recap?academic_year=2026/2027&semester=odd', 'tentor'],
    ['GET', 'tentor/payroll-slips', 'tentor'],
    ['GET', 'tentor/objections', 'tentor'],
    ['GET', 'tentor/curriculum-attachments', 'tentor'],
    ['POST', 'tentor/curriculum-attachments', 'tentor'],
    ['GET', 'tentor/leave-history', 'tentor'],
    ['GET', 'tentor/leave-requests', 'tentor'],
    ['POST', 'tentor/leave-requests', 'tentor'],
    ['POST', 'tentor/leave-requests/{leave}/withdraw', 'tentor'],
    ['GET', 'tentor/substitute-requests', 'tentor'],
    ['POST', 'tentor/substitute-requests/items/{item}/respond', 'tentor'],
    ['POST', 'tentor/substitute-requests/items/{item}/withdraw', 'tentor'],
    ['GET', 'tentor/leave-requests/{leave}/candidates', 'tentor'],
    ['POST', 'tentor/leave-requests/{leave}/substitute-requests', 'tentor'],
    ['POST', 'tentor/leave-requests/{leave}/no-substitute', 'tentor'],
    ['GET', 'tentor/attendance-corrections', 'tentor'],
    ['POST', 'tentor/attendance-corrections', 'tentor'],
    ['POST', 'tentor/attendance-corrections/{correction}/withdraw', 'tentor'],
    ['POST', 'tentor/attendance-corrections/{correction}/info', 'tentor'],
    ['POST', 'tentor/attendances/{attendance}/clarification', 'tentor'],
    ['GET', 'tentor/meetings/{meeting}/assessments', 'tentor'],
    ['PUT', 'tentor/meetings/{meeting}/assessments', 'tentor'],
    ['POST', 'tentor/meetings/{meeting}/assessments/{activity}/students/{student}/portfolio', 'tentor'],
    ['GET', 'tentor/meetings/{meeting}/assessments/{activity}/students/{student}/portfolio', 'tentor'],
    ['GET', 'tentor/availabilities', 'tentor'],
    ['POST', 'tentor/availabilities', 'tentor'],
    ['GET', 'tentor/profile', 'tentor'],
    ['PUT', 'tentor/profile', 'tentor'],
    ['GET', 'audit-logs', 'owner,admin'],
    ['GET', 'owner/overview', 'owner'],
    ['GET', 'policy-parameters', 'owner,admin'],
    ['GET', 'policy-parameters/{policyParameter:key}', 'owner,admin'],
    ['POST', 'policy-parameters/{policyParameter:key}/versions', 'owner'],
    ['POST', 'policy-parameters/{policyParameter:key}/versions/{version}/cancel', 'owner'],
    ['GET', 'honor-components', 'owner,admin'],
    ['GET', 'honor-components/{honorComponent}', 'owner,admin'],
    ['POST', 'honor-components', 'owner'],
    ['PATCH', 'honor-components/{honorComponent}', 'owner'],
    ['POST', 'honor-components/{honorComponent}/rates', 'owner'],
    ['POST', 'honor-components/{honorComponent}/rates/{rate}/cancel', 'owner'],
    ['GET', 'honor-components/{honorComponent}/tier-sets', 'owner,admin'],
    ['POST', 'honor-components/{honorComponent}/tier-sets', 'owner'],
    ['POST', 'honor-components/{honorComponent}/tier-sets/{tierSet}/cancel', 'owner'],
    ['POST', 'honor-components/{honorComponent}/deactivate', 'owner'],
    ['POST', 'honor-components/{honorComponent}/cancel-deactivation', 'owner'],
    ['GET', 'leave-rejection-reasons', 'owner,admin'],
    ['POST', 'leave-rejection-reasons', 'owner'],
    ['PUT', 'leave-rejection-reasons/order', 'owner'],
    ['PATCH', 'leave-rejection-reasons/{leaveRejectionReason}', 'owner'],
    ['POST', 'leave-rejection-reasons/{leaveRejectionReason}/deactivate', 'owner'],
    ['POST', 'leave-rejection-reasons/{leaveRejectionReason}/activate', 'owner'],
    ['DELETE', 'leave-rejection-reasons/{leaveRejectionReason}', 'owner'],
    ['GET', 'retention', 'owner'],
    ['GET', 'retention-runs', 'owner'],
    ['POST', 'retention-runs/dry-run', 'owner'],
];

dataset('owner_phase1_matrix', fn () => collect(OWNER_PHASE1_MATRIX)
    ->mapWithKeys(fn (array $row) => ["{$row[0]} /{$row[1]} → {$row[2]}" => $row])
    ->all());

function resolveMatrixUri(string $pattern): string
{
    // Rute tarif memakai komponen bertarif flat; selain itu komponen transport (punya set tingkatan).
    $component = HonorComponent::query()->where('code', str_contains($pattern, '{rate}') ? 'attendance' : HonorComponent::TRANSPORT)->firstOrFail();
    $parameter = PolicyParameter::query()->where('key', 'late_tolerance_minutes')->firstOrFail();

    return '/api/v1/'.strtr($pattern, [
        '{policyParameter:key}' => $parameter->key,
        '{version}' => (string) $parameter->versions()->value('id'),
        '{honorComponent}' => (string) $component->id,
        '{rate}' => (string) $component->rates()->value('id'),
        '{tierSet}' => (string) $component->tierSets()->value('id'),
        '{leaveRejectionReason}' => str_contains($pattern, '{leaveRejectionReason}')
            ? (string) LeaveRejectionReasons::create(['name' => 'Alasan uji akses'])->id
            : '',
        '{id}' => (string) Str::uuid(),
    ]);
}

beforeEach(function () {
    $this->withHeaders(spaHeaders());
    (new PolicyParameterSeeder)->run();
    (new HonorComponentSeeder)->run();
});

it('menerapkan matriks akses', function (string $method, string $pattern, string $allowed) {
    $uri = resolveMatrixUri($pattern);
    $allowedRoles = match ($allowed) {
        'public', 'all' => Role::cases(),
        default => array_map(fn (string $r) => Role::from($r), explode(',', $allowed)),
    };

    $guest = $this->json($method, $uri)->status();
    $allowed === 'public'
        ? expect($guest)->not->toBeIn([401, 403], "tamu seharusnya boleh: {$method} {$uri} → {$guest}")
        : expect($guest)->toBe(401, "tamu seharusnya 401: {$method} {$uri} → {$guest}");

    // Owner terakhir: aksinya bisa mengubah/menghapus data uji.
    $roles = [...array_filter(Role::cases(), fn (Role $r) => $r !== Role::Owner), Role::Owner];

    foreach ($roles as $role) {
        actingAsRole($role);
        $status = $this->json($method, $uri)->status();

        if (in_array($role, $allowedRoles, true)) {
            expect($status)->not->toBeIn([401, 403], "{$role->value} seharusnya boleh: {$method} {$uri} → {$status}");
        } else {
            expect($status)->toBe(403, "{$role->value} seharusnya 403: {$method} {$uri} → {$status}");
        }
    }
})->with('owner_phase1_matrix');

it('setiap rute api/v1 tercantum di matriks akses atau dilindungi auth:sanctum dan role', function () {
    $matrix = collect(OWNER_PHASE1_MATRIX)->map(fn (array $row) => "{$row[0]} {$row[1]}")->all();

    // Rute peran lain (Admin dst.) diuji aksesnya pada test modulnya; di sini cukup dipastikan tidak ada yang terbuka.
    $unprotected = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/'))
        ->reject(function ($route) {
            $middleware = $route->gatherMiddleware();

            return in_array('auth:sanctum', $middleware, true)
                && collect($middleware)->contains(fn ($m) => is_string($m) && str_starts_with($m, 'role:'));
        })
        ->flatMap(fn ($route) => collect($route->methods())
            ->reject(fn (string $m) => $m === 'HEAD')
            ->map(fn (string $m) => $m.' '.Str::after($route->uri(), 'api/v1/')))
        ->sort()
        ->values();

    expect($unprotected->diff($matrix)->values()->all())->toBe([], 'Rute tanpa auth:sanctum + role belum dimasukkan ke OWNER_PHASE1_MATRIX');
});
