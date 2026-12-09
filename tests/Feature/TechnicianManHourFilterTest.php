<?php

use App\Models\Report;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->teknisi = Technician::create([
        'name'   => 'Teknisi Filter Man Hour',
        'nik'    => 'FILTER-MH-1',
        'group'  => 'reguler',
        'status' => 'active',
    ]);

    $this->laporanDesember = Report::create([
        'technician_id'    => $this->teknisi->id,
        'creator_id'       => $this->teknisi->id,
        'report_date'      => '2025-12-28',
        'report_code'      => 'MH-DES-28',
        'work_description' => 'Pekerjaan Desember 28',
        'status'           => 'completed',
    ]);

    $this->laporanJanuariAwal = Report::create([
        'technician_id'    => $this->teknisi->id,
        'creator_id'       => $this->teknisi->id,
        'report_date'      => '2026-01-05',
        'report_code'      => 'MH-JAN-05',
        'work_description' => 'Pekerjaan Januari 05',
        'status'           => 'completed',
    ]);

    $this->laporanJanuariAkhir = Report::create([
        'technician_id'    => $this->teknisi->id,
        'creator_id'       => $this->teknisi->id,
        'report_date'      => '2026-01-20',
        'report_code'      => 'MH-JAN-20',
        'work_description' => 'Pekerjaan Januari 20',
        'status'           => 'completed',
    ]);
});

test('filter bulan target pada daftar teknisi memakai periode 26-25 bulan yang dipilih', function () {
    $this->actingAs($this->admin)
        ->get(route('technicians.index', ['bulan_target' => '2026-01']))
        ->assertOk()
        ->assertSee('26/12/2025 - 25/01/2026')
        ->assertSee('name="bulan_target"', false)
        ->assertSee('value="2026-01"', false);
});

test('rincian dan pekerjaan harian memakai bulan terpilih dan tanggal laporan terakhir', function () {
    $this->actingAs($this->admin)
        ->get(route('technicians.show', [
            'technician'      => $this->teknisi,
            'bulan_man_hour'  => 1,
            'tahun_man_hour'  => 2026,
        ]))
        ->assertOk()
        ->assertSee('id="bulan-man-hour"', false)
        ->assertSee('id="tahun-man-hour"', false)
        ->assertSee('id="tanggal-laporan"', false)
        ->assertSee('Pekerjaan Januari 20')
        ->assertDontSee('Pekerjaan Januari 05')
        ->assertDontSee('Pekerjaan Desember 28');
});

test('kalender pekerjaan harian dapat memilih tanggal tertentu', function () {
    $this->actingAs($this->admin)
        ->get(route('technicians.show', [
            'technician'        => $this->teknisi,
            'tanggal_laporan'   => '2026-01-05',
        ]))
        ->assertOk()
        ->assertSee('Pekerjaan Januari 05')
        ->assertDontSee('Pekerjaan Januari 20')
        ->assertSee('value="2026-01-05"', false);
});

test('bulan lalu menampilkan tanggal laporan paling akhir pada bulan itu', function () {
    $this->actingAs($this->admin)
        ->get(route('technicians.show', [
            'technician'      => $this->teknisi,
            'bulan_man_hour'  => 12,
            'tahun_man_hour'  => 2025,
        ]))
        ->assertOk()
        ->assertSee('Pekerjaan Desember 28')
        ->assertDontSee('Pekerjaan Januari 20');
});
