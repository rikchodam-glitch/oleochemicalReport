<?php

use App\Models\IpAddress;
use App\Models\IpNetwork;
use App\Models\ItAsset;
use App\Models\ItServiceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Tampilan tabel responsif halaman IT & Jaringan: desktop tetap tabel,
 * smartphone memakai card/grid ringkas dengan informasi tetap lengkap.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->perangkat = ItAsset::create([
        'device_type'       => 'PC',
        'tag_name'          => 'PC-MOB-01',
        'name'              => 'PC Mobile Uji',
        'brand'             => 'Dell',
        'model'             => 'Optiplex Mobile',
        'ip_address'        => '192.168.77.10',
        'plant'             => 'Plant Mobile',
        'department'        => 'IT',
        'location'          => 'Ruang Mobile',
        'status'            => 'active',
        'last_ping_status'  => 'offline',
        'last_ping_at'      => now(),
    ]);

    $this->layanan = ItServiceRecord::create([
        'it_asset_id' => $this->perangkat->id,
        'source'      => ItServiceRecord::SOURCE_MANUAL,
        'entry_date'  => now()->toDateString(),
        'status'      => ItServiceRecord::STATUS_PROSES,
        'note'        => 'Menunggu sparepart mobile',
    ]);

    $this->jaringan = IpNetwork::create([
        'vlan'       => 77,
        'cidr'       => 24,
        'network'    => '192.168.77.0',
        'netmask'    => '255.255.255.0',
        'broadcast'  => '192.168.77.255',
        'name'       => 'Subnet Mobile',
    ]);

    IpAddress::create([
        'ip_network_id' => $this->jaringan->id,
        'address'       => '192.168.77.1',
        'status'        => IpAddress::STATUS_AVAILABLE,
    ]);
});

test('tabel IT Assets memakai grid card di smartphone tanpa duplikasi data', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('it-assets.index'))
        ->assertOk()
        ->assertSee('data-tabel-it-assets', false)
        ->assertSee('md:table', false)
        ->assertSee('md:table-header-group', false)
        ->assertSee('>Tipe</span>', false)
        ->assertSee('>Brand / Model</span>', false)
        ->assertSee('>Status Ping</span>', false)
        ->assertSee('PC-MOB-01')
        ->assertSee('PC Mobile Uji')
        ->assertSee('Dell')
        ->assertSee('192.168.77.10')
        ->assertSee('Ruang Mobile')
        ->assertSee(route('it-assets.show', $this->perangkat), false)
        ->getContent();

    expect(substr_count($html, 'id="ping-badge-' . $this->perangkat->id . '"'))->toBe(1);
});

test('halaman Monitoring IT Assets memakai tabel responsif', function () {
    $this->actingAs($this->admin)
        ->get(route('it-assets.notifications'))
        ->assertOk()
        ->assertSee('data-tabel-it-monitoring', false)
        ->assertSee('md:table', false)
        ->assertSee('md:table-header-group', false)
        ->assertSee('>Perangkat</span>', false)
        ->assertSee('>Masalah</span>', false)
        ->assertSee('PC-MOB-01')
        ->assertSee('Offline')
        ->assertSee('192.168.77.10');
});

test('tabel Daftar IP memakai grid card dan detail subnet tetap bisa dibuka', function () {
    $this->actingAs($this->admin)
        ->get(route('it-assets.ip-addresses.index'))
        ->assertOk()
        ->assertSee('data-tabel-ip', false)
        ->assertSee('md:table', false)
        ->assertSee('md:table-header-group', false)
        ->assertSee('>VLAN</span>', false)
        ->assertSee('>IP Tersedia</span>', false)
        ->assertSee('192.168.77.0/24')
        ->assertSee('255.255.255.0')
        ->assertSee('Lihat IP')
        ->assertSee('data-detail="' . $this->jaringan->id . '"', false);
});

test('tabel Service IT memakai grid card di smartphone', function () {
    $this->actingAs($this->admin)
        ->get(route('it-service.index'))
        ->assertOk()
        ->assertSee('data-tabel-it-service', false)
        ->assertSee('md:table', false)
        ->assertSee('md:table-header-group', false)
        ->assertSee('>Tanggal Masuk</span>', false)
        ->assertSee('>Status</span>', false)
        ->assertSee('PC-MOB-01')
        ->assertSee('Ruang Mobile')
        ->assertSee('Menunggu sparepart mobile')
        ->assertSee('Edit');
});
