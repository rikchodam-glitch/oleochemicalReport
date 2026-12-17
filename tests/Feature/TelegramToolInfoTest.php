<?php

use App\Models\AiProvider;
use App\Models\Technician;
use App\Models\Tool;
use App\Models\ToolGroup;
use App\Models\ToolLoan;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Models\ToolType;
use App\Services\Telegram\AssetInfoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('/info dapat mencari alat dan menampilkan status serta lokasinya', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Info']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Info']);

    Tool::create([
        'tool_rack_id' => $rak->id,
        'name'         => 'Bor Info',
        'code'         => 'INFO001',
        'status'       => Tool::STATUS_TERSEDIA,
    ]);

    $hasil = app(AssetInfoService::class)->search('INFO001');

    expect($hasil['message'])
        ->toContain('Informasi Alat')
        ->toContain('Bor Info')
        ->toContain('Tersedia')
        ->toContain('Lemari Info')
        ->toContain('Rak Info');
});

test('/info mengoreksi typo ejaan dan menampilkan pilihan alat', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Cutting']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Cutting']);
    $jenis  = ToolType::create(['name' => 'Abrasive', 'is_active' => true]);
    $grup   = ToolGroup::create(['tool_type_id' => $jenis->id, 'name' => 'Cutting Wheel']);

    $pertama = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Cutting Wheel 4 Inci',
        'code'          => 'CUT001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $kedua = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Cutting Wheel 6 Inci',
        'code'          => 'CUT002',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    $teknisi = Technician::create([
        'name'   => 'Teknisi Peminjam',
        'status' => 'active',
    ]);

    ToolLoan::create([
        'kode'          => 'LOAN-CUT-1',
        'tool_id'       => $kedua->id,
        'tool_name'     => $kedua->name,
        'tool_code'     => $kedua->code,
        'borrower_type' => ToolLoan::BORROWER_TEKNISI,
        'technician_id' => $teknisi->id,
        'borrower_name' => $teknisi->name,
        'borrowed_at'   => now(),
        'handled_by_type' => ToolLoan::HANDLED_ADMIN,
    ]);

    $hasil = app(AssetInfoService::class)->search('kuting wel');

    expect($hasil['message'])
        ->toContain('Cutting Wheel')
        ->toContain('Cutting Wheel 4 Inci')
        ->toContain('Cutting Wheel 6 Inci')
        ->toContain('Lemari Cutting')
        ->toContain('Rak Cutting')
        ->toContain('Dipakai oleh Teknisi Peminjam')
        ->toContain('koreksi ejaan');

    expect($hasil['keyboard'])->toHaveCount(4)
        ->and($hasil['keyboard'][0]['callback_data'])->toBe('info:tool:' . $pertama->id);

    $detail = app(AssetInfoService::class)->handleCallback('info:tool:' . $kedua->id);

    expect($detail['message'])
        ->toContain('Ketersediaan: Dipakai oleh Teknisi Peminjam')
        ->toContain('Lokasi: Lemari Cutting / Rak Cutting')
        ->toContain('Cutting Wheel');
});

test('/info mencari berdasarkan nama, kelompok, dan deskripsi alat', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Deskripsi']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Deskripsi']);
    $jenis  = ToolType::create(['name' => 'Power Tool', 'is_active' => true]);
    $grup   = ToolGroup::create(['tool_type_id' => $jenis->id, 'name' => 'Bor Kayu']);

    $alat = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Bor Kayu 18V',
        'code'          => 'DSK001',
        'status'        => Tool::STATUS_TERSEDIA,
        'note'          => 'Alat untuk mengencangkan baut kayu',
    ]);

    $berdasarkanNama = app(AssetInfoService::class)->search('bor kayu 18v');

    expect($berdasarkanNama['message'])
        ->toContain('Bor Kayu 18V')
        ->toContain('Kelompok: Bor Kayu')
        ->toContain('Deskripsi: Alat untuk mengencangkan baut kayu');

    $berdasarkanKelompok = app(AssetInfoService::class)->search('kategori Bor Kayu');

    expect($berdasarkanKelompok['message'])
        ->toContain('Bor Kayu 18V')
        ->toContain('Kelompok: Bor Kayu');

    $berdasarkanDeskripsi = app(AssetInfoService::class)->search('mengencangkan baut kayu');

    expect($berdasarkanDeskripsi['message'])
        ->toContain('Bor Kayu 18V')
        ->toContain('Deskripsi: Alat untuk mengencangkan baut kayu');

    $detail = app(AssetInfoService::class)->handleCallback('info:tool:' . $alat->id);

    expect($detail['message'])
        ->toContain('Kelompok: Bor Kayu')
        ->toContain('Deskripsi: Alat untuk mengencangkan baut kayu');
});

test('/info dapat mencari berdasarkan kategori jenis alat', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari Kategori']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak Kategori']);
    $jenis  = ToolType::create(['name' => 'Abrasive', 'is_active' => true]);
    $grup   = ToolGroup::create(['tool_type_id' => $jenis->id, 'name' => 'Mata Potong']);

    foreach (['CAT001', 'CAT002'] as $kode) {
        Tool::create([
            'tool_rack_id'  => $rak->id,
            'tool_group_id' => $grup->id,
            'name'          => 'Mata Potong ' . $kode,
            'code'          => $kode,
            'status'        => Tool::STATUS_TERSEDIA,
        ]);
    }

    $hasil = app(AssetInfoService::class)->search('kategori abrasive');

    expect($hasil['message'])
        ->toContain('Ditemukan *2* alat')
        ->toContain('Mata Potong CAT001')
        ->toContain('Mata Potong CAT002')
        ->toContain('Tersedia');
});

test('/info memakai bantuan AI ketika pencarian lokal tidak menemukan alat', function () {
    $lokasi = ToolLocation::create(['name' => 'Lemari AI']);
    $rak    = ToolRack::create(['tool_location_id' => $lokasi->id, 'name' => 'Rak AI']);
    $jenis  = ToolType::create(['name' => 'Abrasive', 'is_active' => true]);
    $grup   = ToolGroup::create(['tool_type_id' => $jenis->id, 'name' => 'Cutting Wheel']);

    $alat = Tool::create([
        'tool_rack_id'  => $rak->id,
        'tool_group_id' => $grup->id,
        'name'          => 'Cutting Wheel 4 Inci',
        'code'          => 'AI001',
        'status'        => Tool::STATUS_TERSEDIA,
    ]);

    AiProvider::create([
        'name'                => 'Provider Uji Info',
        'provider_type'       => 'groq',
        'api_key_encrypted'   => 'kunci-uji',
        'model'               => 'openai/gpt-oss-120b',
        'endpoint_url'        => 'https://api.groq.com/openai/v1/chat/completions',
        'priority'            => 1,
        'monthly_token_limit' => 100000,
        'daily_token_limit'   => 10000,
        'status'              => 'healthy',
    ]);

    Http::fake([
        '*/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => json_encode([
                        'corrected_query' => 'Cutting Wheel',
                        'category'        => 'Cutting Wheel',
                        'matched_ids'     => [$alat->id],
                        'confidence'      => 90,
                    ]),
                ],
            ]],
            'usage' => ['total_tokens' => 20],
        ]),
    ]);

    $hasil = app(AssetInfoService::class)->search('mesin potong logam');

    expect($hasil['message'])
        ->toContain('Cutting Wheel 4 Inci')
        ->toContain('bantuan AI');
});