<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Penjaga penempatan tombol/popup export CM sesuai fungsinya:
 * Readings di Equipment Status, Findings di Finding CM, Monitoring di
 * CM Monitoring, dan Analisa Vibrasi tetap di Report & Analysis.
 */
beforeEach(function () {
    $this->seed();

    $this->admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();
});

test('halaman Equipment Status memuat tombol dan popup Export Readings', function () {
    $response = $this->actingAs($this->admin)->get('/cm/equipment-status');

    $response->assertOk()
        ->assertSee('data-buka-export="modal-export-readings"', false)
        ->assertSee('id="modal-export-readings"', false)
        ->assertSee(route('cm.export-readings'), false)
        ->assertSee('name="date_from"', false)
        ->assertSee('name="date_to"', false)
        ->assertDontSee(route('cm.export-findings'), false)
        ->assertDontSee(route('cm.export-monitoring'), false)
        ->assertDontSee(route('cm.export-analysis'), false);
});

test('halaman Finding CM memuat tombol dan popup Export Findings', function () {
    $response = $this->actingAs($this->admin)->get('/cm/findings');

    $response->assertOk()
        ->assertSee('data-buka-export="modal-export-findings"', false)
        ->assertSee('id="modal-export-findings"', false)
        ->assertSee(route('cm.export-findings'), false)
        ->assertSee('name="date_from"', false)
        ->assertSee('name="date_to"', false)
        ->assertDontSee(route('cm.export-readings'), false)
        ->assertDontSee(route('cm.export-monitoring'), false)
        ->assertDontSee(route('cm.export-analysis'), false);
});

test('halaman CM Monitoring memuat tombol dan popup Export Monitoring', function () {
    $response = $this->actingAs($this->admin)->get('/cm/monitoring');

    $response->assertOk()
        ->assertSee('data-buka-export="modal-export-monitoring"', false)
        ->assertSee('id="modal-export-monitoring"', false)
        ->assertSee(route('cm.export-monitoring'), false)
        ->assertSee('name="bulan_dari"', false)
        ->assertSee('name="bulan_sampai"', false)
        ->assertDontSee(route('cm.export-readings'), false)
        ->assertDontSee(route('cm.export-findings'), false)
        ->assertDontSee(route('cm.export-analysis'), false);
});

test('halaman Report & Analysis hanya memuat Export Analisa Vibrasi', function () {
    $response = $this->actingAs($this->admin)->get('/cm/report-analysis');

    $response->assertOk()
        ->assertSee('data-buka-export="modal-export-analysis"', false)
        ->assertSee('id="modal-export-analysis"', false)
        ->assertSee(route('cm.export-analysis'), false)
        ->assertSee('name="date_from"', false)
        ->assertSee('name="date_to"', false)
        ->assertDontSee(route('cm.export-readings'), false)
        ->assertDontSee(route('cm.export-findings'), false)
        ->assertDontSee(route('cm.export-monitoring'), false);
});
