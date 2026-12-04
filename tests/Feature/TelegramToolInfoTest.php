<?php

use App\Models\Tool;
use App\Models\ToolLocation;
use App\Models\ToolRack;
use App\Services\Telegram\AssetInfoService;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
