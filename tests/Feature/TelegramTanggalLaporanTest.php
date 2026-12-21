<?php

use App\Models\Report;
use App\Models\Technician;
use App\Services\ReportCollaborationNotifier;
use App\Services\Telegram\ReportWizardService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Format hari + tanggal hari ini untuk teks pertanyaan konfirmasi.
 */
function tanggalHariIniUji(): string
{
    $namaHari = [
        0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
        4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
    ];

    return $namaHari[now()->dayOfWeek] . ' ' . now()->format('d/m/Y');
}

beforeEach(function () {
    $this->seed();

    $this->teknisi = Technician::create([
        'name'        => 'Teknisi Tanggal',
        'nik'         => 'TGL001',
        'group'       => 'reguler',
        'status'      => 'active',
        'telegram_id' => '89001',
    ]);

    $this->chatId = '89001';
    $this->wizard = app(ReportWizardService::class);
});

test('wizard menampilkan pertanyaan konfirmasi saat teknisi menulis tanggal hari ini', function () {
    $tanggalTampil = tanggalHariIniUji();

    $respons = $this->wizard->startWizard($this->chatId, now()->format('d/m/Y') . ' laporan teknisi');
    $state   = $this->wizard->getState($this->chatId);

    expect($respons['message'])
        ->toContain("Apakah anda ingin menggunakan tanggal {$tanggalTampil} atau yang lain?")
        ->toContain('Silahkan tulis tanggal yang anda inginkan');

    $keyboard = json_encode($respons['keyboard'], JSON_UNESCAPED_SLASHES);

    expect($keyboard)->toContain('Ya, ' . $tanggalTampil)
        ->and($keyboard)->toContain('wizard:confirm:tanggal_hari_ini')
        ->and($keyboard)->toContain('Kembali')
        ->and($keyboard)->toContain('wizard:back')
        ->and($keyboard)->toContain('Batal')
        ->and($keyboard)->toContain('wizard:cancel_wizard');

    expect($state['step'])->toBe(ReportWizardService::STEP_DATE_CONFIRMATION)
        ->and($state['text'])->toBe('laporan teknisi')
        ->and($state['report_date'])->toBe(now()->toDateString())
        ->and($state['report_date_status'])->toBe('ok');
});

test('menekan Ya pada konfirmasi memakai tanggal hari ini dan lanjut ke klasifikasi', function () {
    $tanggalTampil = tanggalHariIniUji();

    $this->wizard->startWizard($this->chatId, now()->format('d/m/Y') . ' laporan teknisi');

    $respons = $this->wizard->handleCallback($this->chatId, 'wizard:confirm:tanggal_hari_ini');
    $state   = $this->wizard->getState($this->chatId);

    expect($state['step'])->toBe(ReportWizardService::STEP_WORK_CLASSIFICATION)
        ->and($state['report_date'])->toBe(now()->toDateString())
        ->and($state['report_date_status'])->toBe('today')
        ->and($state['text'])->toBe('laporan teknisi')
        ->and($respons['message'])->toContain('Tanggal laporan memakai ' . $tanggalTampil)
        ->and(json_encode($respons['keyboard']))->toContain('classification:zpm3');
});

test('mengetik tanggal lain pada konfirmasi memakai tanggal tersebut, input tidak terbaca ditolak', function () {
    $this->wizard->startWizard($this->chatId, now()->format('d/m/Y') . ' laporan teknisi');

    $respons = $this->wizard->handleTextInput($this->chatId, 'kemarin');
    $state   = $this->wizard->getState($this->chatId);

    expect($state['step'])->toBe(ReportWizardService::STEP_WORK_CLASSIFICATION)
        ->and($state['report_date'])->toBe(now()->subDay()->toDateString())
        ->and($state['report_date_status'])->toBe('ok')
        ->and($state['text'])->toBe('laporan teknisi')
        ->and($respons['message'])->toContain('Tanggal laporan diset:');

    $this->wizard->startWizard($this->chatId, now()->format('d/m/Y') . ' laporan teknisi');
    $gagal = $this->wizard->handleTextInput($this->chatId, 'entah kapan');

    expect($gagal['message'])->toContain('Tanggal tidak terbaca')
        ->and($this->wizard->getState($this->chatId)['step'])->toBe(ReportWizardService::STEP_DATE_CONFIRMATION);

    // Tombol Kembali mengembalikan prompt konfirmasi tanggal.
    $kembali = $this->wizard->handleCallback($this->chatId, 'wizard:back');

    expect($kembali['message'])->toContain('Apakah anda ingin menggunakan tanggal');
    expect($this->wizard->getState($this->chatId)['step'])->toBe(ReportWizardService::STEP_DATE_CONFIRMATION);

    // Tombol Batal memakai alur konfirmasi pembatalan standar.
    $batal = $this->wizard->handleCallback($this->chatId, 'wizard:cancel_wizard');

    expect($batal['message'])->toContain('Batalkan laporan ini?');
});

test('laporan tanpa tanggal tetap menampilkan pertanyaan konfirmasi tanggal', function () {
    $tanggalTampil = tanggalHariIniUji();

    $respons = $this->wizard->startWizard($this->chatId, 'Perbaikan pompa transfer');
    $state   = $this->wizard->getState($this->chatId);

    expect($respons['message'])
        ->toContain("Apakah anda ingin menggunakan tanggal {$tanggalTampil} atau yang lain?")
        ->toContain('Silahkan tulis tanggal yang anda inginkan')
        ->and(json_encode($respons['keyboard']))->toContain('wizard:confirm:tanggal_hari_ini')
        ->and($state['step'])->toBe(ReportWizardService::STEP_DATE_CONFIRMATION)
        ->and($state['text'])->toBe('Perbaikan pompa transfer')
        ->and($state['report_date'])->toBeNull()
        ->and($state['report_date_status'])->toBe('not_detected');

    $ya = $this->wizard->handleCallback($this->chatId, 'wizard:confirm:tanggal_hari_ini');
    $stateYa = $this->wizard->getState($this->chatId);

    expect($stateYa['step'])->toBe(ReportWizardService::STEP_WORK_CLASSIFICATION)
        ->and($stateYa['report_date'])->toBe(now()->toDateString())
        ->and($stateYa['report_date_status'])->toBe('today')
        ->and($ya['message'])->toContain('klasifikasi pekerjaan');

    // Mulai lagi tanpa tanggal, lalu ketik tanggal lain pada konfirmasi.
    $this->wizard->startWizard($this->chatId, 'Perbaikan pompa transfer');
    $lain = $this->wizard->handleTextInput($this->chatId, now()->subDay()->format('d/m/Y'));
    $stateLain = $this->wizard->getState($this->chatId);

    expect($stateLain['step'])->toBe(ReportWizardService::STEP_WORK_CLASSIFICATION)
        ->and($stateLain['report_date'])->toBe(now()->subDay()->toDateString())
        ->and($stateLain['report_date_status'])->toBe('ok')
        ->and($stateLain['text'])->toBe('Perbaikan pompa transfer')
        ->and($lain['message'])->toContain('Tanggal laporan diset:');
});

test('laporan dengan tanggal tidak valid tetap menampilkan pertanyaan konfirmasi tanggal', function () {
    $besok = now()->addDay()->format('d/m/Y');

    $respons = $this->wizard->startWizard($this->chatId, $besok . ' laporan teknisi');
    $state   = $this->wizard->getState($this->chatId);

    expect($respons['message'])->toContain('Apakah anda ingin menggunakan tanggal')
        ->and($state['step'])->toBe(ReportWizardService::STEP_DATE_CONFIRMATION)
        ->and($state['text'])->toBe('laporan teknisi')
        ->and($state['report_date'])->toBeNull()
        ->and($state['report_date_status'])->toBe('future');
});

test('tanggal selain hari ini langsung dipakai tanpa pertanyaan dan dibuang dari deskripsi', function () {
    $kemarin = now()->subDay();

    $respons = $this->wizard->startWizard($this->chatId, $kemarin->format('d/m/Y') . ' laporan teknisi');
    $state   = $this->wizard->getState($this->chatId);

    expect($state['step'])->toBe(ReportWizardService::STEP_WORK_CLASSIFICATION)
        ->and($state['report_date'])->toBe($kemarin->toDateString())
        ->and($state['report_date_status'])->toBe('ok')
        ->and($state['text'])->toBe('laporan teknisi')
        ->and($respons['message'])->not->toContain('Apakah anda ingin menggunakan tanggal')
        ->and(json_encode($respons['keyboard']))->toContain('classification:zpm3');
});

test('stripDateFromText membuang berbagai format tanggal dari deskripsi', function () {
    expect($this->wizard->stripDateFromText('21/12/2026 laporan teknisi'))->toBe('laporan teknisi')
        ->and($this->wizard->stripDateFromText('laporan teknisi 21/12/2026'))->toBe('laporan teknisi')
        ->and($this->wizard->stripDateFromText('hari ini laporan teknisi'))->toBe('laporan teknisi')
        ->and($this->wizard->stripDateFromText('kemarin laporan teknisi'))->toBe('laporan teknisi')
        ->and($this->wizard->stripDateFromText('1 Juli 2026 laporan teknisi'))->toBe('laporan teknisi')
        ->and($this->wizard->stripDateFromText('laporan teknisi'))->toBe('laporan teknisi');
});

test('deskripsi laporan tersimpan dan broadcast bersih dari tanggal', function () {
    $tanggalDeskripsi = now()->subDays(3)->format('d/m/Y');
    $teksKotor        = $tanggalDeskripsi . ' laporan teknisi';

    $this->wizard->saveState($this->chatId, [
        'chat_id'                 => $this->chatId,
        'text'                    => $teksKotor,
        'step'                    => ReportWizardService::STEP_COLLABORATOR,
        'step_history'            => [],
        'work_classification'     => 'zpm3',
        'jenis_pekerjaan'         => 'CM/PM',
        'equipment_id'            => null,
        'is_area_work'            => true,
        'work_duration_minutes'   => 90,
        'start_time'              => '08:00',
        'end_time'                => '09:30',
        'root_cause'              => 'Seal aus',
        'report_date'             => now()->toDateString(),
        'photo_documentation'     => [],
        'photo_hygiene_clearance' => [],
        'collaborator_niks'       => [],
        'collaborator_names'      => [],
        'created_at'              => now()->toIso8601String(),
    ]);

    $this->wizard->handleCallback($this->chatId, 'wizard:confirm:collab_done');
    $simpan = $this->wizard->handleCallback($this->chatId, 'wizard:confirm:save_done');

    expect($simpan['saved'] ?? false)->toBeTrue();

    $laporan = Report::query()->latest('id')->firstOrFail();

    expect($laporan->work_description)->toBe('laporan teknisi')
        ->and($simpan['success_message'] ?? '')->toContain('laporan teknisi')
        ->and($simpan['success_message'] ?? '')->not->toContain($tanggalDeskripsi);

    $broadcast = app(ReportCollaborationNotifier::class)->pesan($laporan, collect());

    expect($broadcast)->toContain('laporan teknisi')
        ->and($broadcast)->not->toContain($tanggalDeskripsi);
});
