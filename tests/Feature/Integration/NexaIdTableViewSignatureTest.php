<?php

use App\Models\TableViewSignature;
use App\Models\User;
use App\Services\DailyReport\TableViewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeTableViewUsers(): array
{
    $rani = User::factory()->create([
        'name' => 'Rani Pengumpul',
        'nip' => '199201012020122001',
        'email' => 'rani@rs.local',
        'status' => 'active',
    ]);

    $agung = User::factory()->create([
        'name' => 'Agung Validator',
        'nip' => '198805052018011002',
        'email' => 'agung@rs.local',
        'status' => 'active',
    ]);

    return [$rani, $agung];
}

function bindMockTableViewService(User $rani, User $agung, array &$rows): void
{
    $mock = Mockery::mock(TableViewService::class);
    $mock->shouldReceive('buildTableViewData')
        ->andReturnUsing(function () use ($rani, $agung, &$rows): array {
            return [
                'isMultiUnit' => false,
                'tableTitle' => 'Indikator Cuci Tangan',
                'tableConfig' => ['headers' => []],
                'tableData' => $rows,
                'summary' => ['total_entries' => count($rows)],
                'usersByUnit' => [
                    'pengumpul_data' => [
                        ['id' => $rani->id, 'name' => $rani->name, 'email' => $rani->email],
                    ],
                    'validator' => [
                        ['id' => $agung->id, 'name' => $agung->name, 'email' => $agung->email],
                    ],
                ],
            ];
        });

    app()->instance(TableViewService::class, $mock);
}

it('enforces personal non-delegable signing, print lock, new-data diff, and clear across si-IMUT and NexaID', function () {
    $this->withoutMiddleware(\App\Http\Middleware\EnsureUserIsActive::class);

    config([
        'nexaid.issuer' => 'http://127.0.0.1:8010',
        'nexaid.backchannel_base_url' => 'http://127.0.0.1:8010',
        'nexaid.client_id' => 'siimut',
        'nexaid.client_secret' => 'test-secret',
    ]);

    [$rani, $agung] = makeTableViewUsers();

    $rows = [
        ['id' => 1, 'tanggal' => '2026-12-01', 'nilai' => 'Ya'],
        ['id' => 2, 'tanggal' => '2026-12-02', 'nilai' => 'Ya'],
    ];

    bindMockTableViewService($rani, $agung, $rows);

    $captured = [];
    Http::fake([
        'http://127.0.0.1:8010/api/v1/signatures/requests' => function ($request) use (&$captured) {
            $body = $request->data();
            $uuid = count($captured) === 0
                ? '11111111-1111-4111-8111-111111111111'
                : '22222222-2222-4222-8222-222222222222';
            $code = count($captured) === 0 ? 'NXD-202612-RANI0001' : 'NXD-202612-AGNG0002';

            $captured[$uuid] = [
                'nonce' => $body['nonce'],
                'document_hash' => $body['document_hash'],
                'signer_nip' => $body['signer_nip'],
                'tracking_code' => $code,
            ];

            return Http::response([
                'data' => [
                    'uuid' => $uuid,
                    'tracking_code' => $code,
                    'sign_url' => "http://127.0.0.1:3000/sign/{$uuid}",
                    'verify_url' => "http://127.0.0.1:3000/verify/{$code}",
                ],
            ], 201);
        },
        'http://127.0.0.1:8010/api/v1/signatures/requests/*/receipt' => function ($request) use (&$captured, $rani, $agung) {
            preg_match('#requests/([^/]+)/receipt#', $request->url(), $m);
            $uuid = $m[1] ?? '';
            $meta = $captured[$uuid];
            $isRani = $meta['signer_nip'] === $rani->nip;

            return Http::response([
                'data' => [
                    'uuid' => $uuid,
                    'status' => 'signed',
                    'nonce' => $meta['nonce'],
                    'document_hash' => $meta['document_hash'],
                    'tracking_code' => $meta['tracking_code'],
                    'verify_url' => "http://127.0.0.1:3000/verify/{$meta['tracking_code']}",
                    'signed_at' => now()->toIso8601String(),
                    'signer' => [
                        'name' => $isRani ? $rani->name : $agung->name,
                        'nip' => $meta['signer_nip'],
                        'position' => $isRani ? 'Perawat' : 'Kepala Ruangan',
                    ],
                    'ttd_image_data_uri' => 'data:image/png;base64,iVBORw0KGgo=',
                ],
            ], 200);
        },
    ]);

    $basePayload = [
        'form_template_id' => 242,
        'unit_kerja_id' => 26,
        'period' => '2026-12',
    ];

    // 1. Rani CANNOT sign Agung's validator slot (non-delegable)
    $this->actingAs($rani)->postJson('/table-view/signature/request', array_merge($basePayload, [
        'signatory_role' => 'validator',
    ]))->assertStatus(403);

    // 2. Rani signs pengumpul_data slot
    $this->actingAs($rani)->postJson('/table-view/signature/request', array_merge($basePayload, [
        'signatory_role' => 'pengumpul_data',
    ]))->assertOk()->assertJsonStructure(['sign_url', 'nonce']);

    $this->actingAs($rani)->postJson('/table-view/signature/confirm', array_merge($basePayload, [
        'signatory_role' => 'pengumpul_data',
    ]))->assertOk()->assertJsonPath('tracking_code', 'NXD-202612-RANI0001');

    // Print is still locked until Agung signs validator slot
    $this->actingAs($rani)->getJson('/api/table-data?form_template_id=242&unit_kerja_id=26&period=2026-12')
        ->assertOk()
        ->assertJsonPath('signature.can_print', false)
        ->assertJsonPath('signature.pengumpul_data.status', 'signed')
        ->assertJsonPath('signature.pengumpul_data.ttd_image_data_uri', 'data:image/png;base64,iVBORw0KGgo=')
        ->assertJsonPath('signature.validator.can_sign', false);

    // 3. Agung logs in, sees validator button, and signs validator slot
    $this->actingAs($agung)->getJson('/api/table-data?form_template_id=242&unit_kerja_id=26&period=2026-12')
        ->assertOk()
        ->assertJsonPath('signature.validator.can_sign', true)
        ->assertJsonPath('signature.pengumpul_data.can_sign', false);

    $this->actingAs($agung)->postJson('/table-view/signature/request', array_merge($basePayload, [
        'signatory_role' => 'validator',
    ]))->assertOk();

    $this->actingAs($agung)->postJson('/table-view/signature/confirm', array_merge($basePayload, [
        'signatory_role' => 'validator',
    ]))->assertOk()->assertJsonPath('tracking_code', 'NXD-202612-AGNG0002');

    // Now both slots are signed -> can_print is true
    $this->actingAs($agung)->getJson('/api/table-data?form_template_id=242&unit_kerja_id=26&period=2026-12')
        ->assertOk()
        ->assertJsonPath('signature.can_print', true);

    // 4. New data added after confirmation: print locks & auto re-sign is blocked without confirm_new_data
    $rows[] = ['id' => 3, 'tanggal' => '2026-12-03', 'nilai' => 'Tidak'];

    $this->actingAs($rani)->getJson('/api/table-data?form_template_id=242&unit_kerja_id=26&period=2026-12')
        ->assertOk()
        ->assertJsonPath('signature.can_print', false)
        ->assertJsonPath('signature.pengumpul_data.has_new_or_changed_data', true)
        ->assertJsonPath('signature.pengumpul_data.confirmed_count', 2)
        ->assertJsonPath('signature.pengumpul_data.new_count', 1)
        ->assertJsonPath('signature.unconfirmed_indices', [2]);

    $this->actingAs($rani)->postJson('/table-view/signature/request', array_merge($basePayload, [
        'signatory_role' => 'pengumpul_data',
    ]))->assertStatus(422);

    // 5. Rani cannot clear Agung's signature, but can clear her own
    $this->actingAs($rani)->postJson('/table-view/signature/clear', array_merge($basePayload, [
        'signatory_role' => 'validator',
    ]))->assertStatus(403);

    $this->actingAs($rani)->postJson('/table-view/signature/clear', array_merge($basePayload, [
        'signatory_role' => 'pengumpul_data',
    ]))->assertOk()->assertJsonPath('status', 'cleared');

    expect(TableViewSignature::where('signatory_role', 'pengumpul_data')->exists())->toBeFalse();
    expect(TableViewSignature::where('signatory_role', 'validator')->exists())->toBeTrue();
});
