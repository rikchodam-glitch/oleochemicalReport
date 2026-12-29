<?php

use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// ============================================================
// MENU PERINTAH BOT TELEGRAM
// ============================================================

test('service mendaftarkan command dan menu button default', function () {
    config(['services.telegram.bot_token' => '123:menu-uji']);
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $hasil = app(TelegramService::class)->sinkronkanMenuBot();

    expect($hasil)->toBe(['commands' => true, 'menu' => true]);

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/setMyCommands')) {
            return false;
        }

        $daftar = collect($request['commands']);

        return $daftar->contains(fn ($command) => $command['command'] === 'laporan')
            && $daftar->contains(fn ($command) => $command['command'] === 'req')
            && ! $daftar->contains(fn ($command) => $command['command'] === 'pakai')
            && ! $daftar->contains(fn ($command) => $command['command'] === 'pinjam')
            && ! $daftar->contains(fn ($command) => $command['command'] === 'selesai')
            && $daftar->contains(fn ($command) => $command['command'] === 'info')
            && ! $daftar->contains(fn ($command) => $command['command'] === 'start')
            && ! $daftar->contains(fn ($command) => $command['command'] === 'cuti');
    });

    Http::assertSent(fn ($request) => str_contains($request->url(), '/setChatMenuButton')
        && ($request['menu_button']['type'] ?? null) === 'default');
});

test('service membersihkan command lama di semua scope menu Telegram', function () {
    config(['services.telegram.bot_token' => '123:menu-uji']);
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $hasil = app(TelegramService::class)->setBotCommands();

    expect($hasil)->toBeTrue();

    $permintaan = collect(Http::recorded())
        ->map(fn ($pasangan) => $pasangan[0])
        ->filter(fn ($request) => str_contains($request->url(), '/setMyCommands'))
        ->values();

    expect($permintaan)->toHaveCount(count(TelegramService::MENU_SCOPES));

    $scopeTerkirim = $permintaan
        ->map(fn ($request) => $request['scope']['type'] ?? null)
        ->sort()
        ->values()
        ->all();

    $scopeDiharapkan = collect(TelegramService::MENU_SCOPES)
        ->pluck('type')
        ->sort()
        ->values()
        ->all();

    expect($scopeTerkirim)->toBe($scopeDiharapkan);

    foreach ($permintaan as $request) {
        $daftar = collect($request['commands'])->pluck('command')->all();

        expect($daftar)->toBe(['laporan', 'req', 'info', 'reset']);
    }
});

test('admin bisa sinkronkan menu dari halaman bot', function () {
    $this->seed();
    config(['services.telegram.bot_token' => '123:menu-uji']);
    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true], 200),
    ]);

    $admin = User::where('email', 'admin@oleochemical.pro')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('bot.menu.sync'))
        ->assertRedirect()
        ->assertSessionHas('success', 'Menu bot berhasil disinkronkan: /laporan, /req, /info, /reset.');
});

test('tanpa token bot, sinkronisasi tidak memanggil Telegram API', function () {
    config(['services.telegram.bot_token' => '']);
    Http::fake();

    $hasil = app(TelegramService::class)->sinkronkanMenuBot();

    expect($hasil)->toBe(['commands' => false, 'menu' => false]);
    Http::assertNothingSent();
});
