<?php

namespace App\Services\Telegram;

use App\Models\Tool;
use Illuminate\Support\Collection;

/**
 * Pencarian alat untuk perintah /info.
 *
 * Pencarian dilakukan berlapis:
 *   1. kode persis,
 *   2. kategori (kelompok/jenis) dan nama alat persis,
 *   3. pencarian teks langsung,
 *   4. kemiripan ejaan (typo) dengan pembanding Levenshtein + similar_text,
 *   5. penafsiran AI bila hasil lokal belum meyakinkan.
 *
 * Pencarian lokal tetap menjadi lapisan utama supaya /info tetap cepat dan
 * tetap berfungsi ketika provider AI sedang tidak tersedia.
 */
class ToolInfoSearchService
{
    /**
     * Ambang minimum kemiripan agar sebuah tebakan dianggap layak.
     */
    private const AMBANG_MIRIP = 0.62;

    /**
     * Kata yang hanya menandakan maksud pencarian, bukan bagian nama alat.
     *
     * @var array<int, string>
     */
    private const KATA_INTENT = [
        'KATEGORI', 'KELOMPOK', 'JENIS', 'TIPE', 'ALAT', 'CARI', 'INFO',
        'DIMANA', 'LOKASI', 'ADA', 'YANG', 'UNTUK', 'SAYA', 'MAU', 'INGIN',
        'MENCARI', 'CEK', 'KODE',
    ];

    public function __construct(
        protected ToolInfoAiInterpreter $ai
    ) {
    }

    /**
     * Cari alat dan kembalikan data yang siap dipakai bot /info.
     *
     * @return array{
     *   status: string,
     *   tools: Collection<int, Tool>,
     *   total: int,
     *   tebakan: string|null,
     *   jenis: string|null,
     *   sumber: string,
     *   koreksi: array{dari: string, ke: string}|null
     * }
     */
    public function cari(string $kata): array
    {
        return $this->cariInternal($kata, true);
    }

    /**
     * @return array{
     *   status: string,
     *   tools: Collection<int, Tool>,
     *   total: int,
     *   tebakan: string|null,
     *   jenis: string|null,
     *   sumber: string,
     *   koreksi: array{dari: string, ke: string}|null
     * }
     */
    private function cariInternal(string $kata, bool $bolehAi): array
    {
        $mentah = trim($kata);
        $query  = $this->normalisasi($mentah);

        if ($query === '') {
            return $this->kosong();
        }

        $alat = $this->semuaAlat();

        if ($alat->isEmpty()) {
            return $this->kosong();
        }

        $intentKategori = $this->punyaKataIntent($query, ['KATEGORI', 'KELOMPOK', 'JENIS', 'TIPE']);
        $inti           = $this->buangKataIntent($query);

        if ($inti === '') {
            $inti = $query;
        }

        $kode = $this->ringkas($inti);

        if (mb_strlen($kode) >= 2) {
            $kodeCocok = $alat
                ->filter(fn (Tool $unit) => $this->ringkas((string) $unit->code) === $kode)
                ->values();

            if ($kodeCocok->isNotEmpty()) {
                return $this->susunHasil($kodeCocok, [
                    'tebakan' => (string) $kodeCocok->first()->code,
                    'jenis'   => 'kode',
                    'sumber'  => 'persis',
                ]);
            }
        }

        $kategori = $this->entitasKategori($alat);
        $nama     = $this->entitasNama($alat);

        $pilihKategori  = $this->pilihTerbaik($kategori, $inti);
        $pilihNama      = $this->pilihTerbaik($nama, $inti);
        $pilih          = $this->pilihEntitas($pilihKategori, $pilihNama, $intentKategori);
        $pilihDeskripsi = $this->pilihTerbaik($this->entitasDeskripsi($alat), $inti);

        if ($pilihDeskripsi !== null && ($pilih === null || $pilihDeskripsi['skor'] > $pilih['skor'])) {
            $pilih = $pilihDeskripsi;
        }

        if ($pilih !== null && $pilih['skor'] >= self::AMBANG_MIRIP) {
            $sumber = $pilih['skor'] >= 0.97
                ? 'persis'
                : ($pilih['skor'] >= 0.84 ? 'langsung' : 'mirip');

            return $this->susunHasil($pilih['tools'], [
                'tebakan' => $pilih['label'],
                'jenis'   => $pilih['jenis'],
                'sumber'  => $sumber,
                'koreksi' => $sumber === 'mirip' && $pilih['jenis'] !== 'deskripsi'
                    ? ['dari' => $mentah, 'ke' => $pilih['label']]
                    : null,
            ]);
        }

        if (! $bolehAi) {
            return $this->kosong();
        }

        $tafsir = $this->ai->tafsir($mentah, $this->kandidatAi($alat, $inti));

        if ($tafsir !== null) {
            $idCocok = collect($tafsir['matched_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();

            if ($idCocok->isNotEmpty()) {
                $hasilAi = $alat->whereIn('id', $idCocok->all())->values();

                if ($hasilAi->isNotEmpty()) {
                    return $this->susunHasil($hasilAi, [
                        'tebakan' => $tafsir['category'] !== ''
                            ? $tafsir['category']
                            : $tafsir['corrected_query'],
                        'jenis'   => $tafsir['category'] !== '' ? 'kategori' : 'nama',
                        'sumber'  => 'ai',
                        'koreksi' => $tafsir['corrected_query'] !== ''
                            ? ['dari' => $mentah, 'ke' => $tafsir['corrected_query']]
                            : null,
                    ]);
                }
            }

            $koreksi = trim((string) ($tafsir['corrected_query'] ?? ''));

            if ($koreksi !== '' && $this->normalisasi($koreksi) !== $query) {
                $ulang = $this->cariInternal($koreksi, false);

                if ($ulang['status'] !== 'none') {
                    $ulang['sumber']  = 'ai';
                    $ulang['koreksi'] = ['dari' => $mentah, 'ke' => $koreksi];
                    $ulang['tebakan'] = $ulang['tebakan'] ?? $koreksi;

                    return $ulang;
                }
            }
        }

        return $this->kosong();
    }

    /**
     * Ambil seluruh alat beserta relasi yang dibutuhkan untuk detail dan
     * tampilan kandidat.
     *
     * @return Collection<int, Tool>
     */
    private function semuaAlat(): Collection
    {
        return Tool::query()
            ->with([
                'rack.location',
                'group.type',
                'pinjamanAktif.technician',
                'pinjamanAktif.borrowerDepartment',
            ])
            ->get();
    }

    /**
     * Entitas kategori dari kelompok dan jenis alat.
     *
     * @param  Collection<int, Tool>  $alat
     * @return Collection<int, array{label: string, jenis: string, tools: Collection<int, Tool>}>
     */
    private function entitasKategori(Collection $alat): Collection
    {
        $hasil = [];

        foreach ($alat as $unit) {
            $kelompok = trim((string) ($unit->group?->name ?? ''));

            if ($kelompok !== '') {
                $kunci = $this->normalisasi($kelompok);

                if (! isset($hasil[$kunci])) {
                    $hasil[$kunci] = [
                        'label' => $kelompok,
                        'jenis' => 'Kelompok',
                        'tools' => collect(),
                    ];
                }

                $hasil[$kunci]['tools']->push($unit);
            }

            $jenis = trim((string) ($unit->group?->type?->name ?? ''));

            if ($jenis !== '') {
                $kunci = $this->normalisasi($jenis);

                if (! isset($hasil[$kunci])) {
                    $hasil[$kunci] = [
                        'label' => $jenis,
                        'jenis' => 'Jenis',
                        'tools' => collect(),
                    ];
                }

                $hasil[$kunci]['tools']->push($unit);
            }
        }

        return collect($hasil);
    }

    /**
     * Entitas nama alat; beberapa unit dengan nama sama digabung agar bisa
     * langsung ditampilkan sebagai pilihan.
     *
     * @param  Collection<int, Tool>  $alat
     * @return Collection<int, array{label: string, jenis: string, tools: Collection<int, Tool>}>
     */
    private function entitasNama(Collection $alat): Collection
    {
        $hasil = [];

        foreach ($alat as $unit) {
            $nama  = trim((string) $unit->name);
            $kunci = $this->normalisasi($nama);

            if ($kunci === '') {
                continue;
            }

            if (! isset($hasil[$kunci])) {
                $hasil[$kunci] = [
                    'label' => $nama,
                    'jenis' => 'nama',
                    'tools' => collect(),
                ];
            }

            $hasil[$kunci]['tools']->push($unit);
        }

        return collect($hasil);
    }

    /**
     * Entitas deskripsi alat; pencarian juga mencakup kolom Deskripsi (note).
     *
     * @param  Collection<int, Tool>  $alat
     * @return Collection<int, array{label: string, jenis: string, tools: Collection<int, Tool>}>
     */
    private function entitasDeskripsi(Collection $alat): Collection
    {
        $hasil = [];

        foreach ($alat as $unit) {
            $teks = trim((string) $unit->note);

            if ($teks === '') {
                continue;
            }

            $kunci = $this->normalisasi($teks);

            if ($kunci === '') {
                continue;
            }

            if (! isset($hasil[$kunci])) {
                $hasil[$kunci] = [
                    'label' => $teks,
                    'jenis' => 'deskripsi',
                    'tools' => collect(),
                ];
            }

            $hasil[$kunci]['tools']->push($unit);
        }

        return collect($hasil);
    }

    /**
     * @param  Collection<int, array{label: string, jenis: string, tools: Collection<int, Tool>}>  $entitas
     * @return array{label: string, jenis: string, tools: Collection<int, Tool>, skor: float}|null
     */
    private function pilihTerbaik(Collection $entitas, string $inti): ?array
    {
        return $entitas
            ->map(function (array $baris) use ($inti): array {
                $baris['skor'] = $this->skorTeks($inti, $baris['label']);

                return $baris;
            })
            ->sortByDesc('skor')
            ->first();
    }

    /**
     * Utamakan kategori bila skornya setara; jangan sampai nama unit yang
     * kebetulan sama dengan nama kategori menghilangkan unit lain.
     *
     * @param  array{label: string, jenis: string, tools: Collection<int, Tool>, skor: float}|null  $kategori
     * @param  array{label: string, jenis: string, tools: Collection<int, Tool>, skor: float}|null  $nama
     * @return array{label: string, jenis: string, tools: Collection<int, Tool>, skor: float}|null
     */
    private function pilihEntitas(?array $kategori, ?array $nama, bool $intentKategori): ?array
    {
        if ($kategori === null) {
            return $nama;
        }

        if ($nama === null) {
            return $kategori;
        }

        $skorKategori = $kategori['skor'] + ($intentKategori ? 0.05 : 0);

        return $skorKategori >= ($nama['skor'] - 0.02) ? $kategori : $nama;
    }

    /**
     * Hitung kemiripan teks query dengan nama entitas.
     */
    private function skorTeks(string $query, string $label): float
    {
        $query = $this->normalisasi($query);
        $label = $this->normalisasi($label);

        if ($query === '' || $label === '') {
            return 0.0;
        }

        if ($query === $label) {
            return 1.0;
        }

        if (str_contains($label, $query)) {
            return 0.94;
        }

        if (str_contains($query, $label)) {
            return 0.90;
        }

        $tokenQuery = $this->token($query);
        $tokenLabel = $this->token($label);

        if ($tokenQuery === [] || $tokenLabel === []) {
            return 0.0;
        }

        $skorQuery = 0.0;

        foreach ($tokenQuery as $kata) {
            $terbaik = 0.0;

            foreach ($tokenLabel as $pembanding) {
                $terbaik = max($terbaik, $this->skorToken($kata, $pembanding));
            }

            $skorQuery += $terbaik;
        }

        $skorQuery /= count($tokenQuery);

        $skorLabel = 0.0;

        foreach ($tokenLabel as $kata) {
            $terbaik = 0.0;

            foreach ($tokenQuery as $pembanding) {
                $terbaik = max($terbaik, $this->skorToken($kata, $pembanding));
            }

            $skorLabel += $terbaik;
        }

        $skorLabel /= count($tokenLabel);

        $skorToken = (0.65 * $skorQuery) + (0.35 * $skorLabel);

        $padatQuery = str_replace(' ', '', $query);
        $padatLabel = str_replace(' ', '', $label);
        $panjang    = max(mb_strlen($padatQuery), mb_strlen($padatLabel));

        if ($panjang === 0) {
            return $skorToken;
        }

        $levenshtein = 1.0 - (levenshtein($padatQuery, $padatLabel) / $panjang);
        similar_text($padatQuery, $padatLabel, $persen);

        $skorPenuh = max($levenshtein, $persen / 100);

        return max($skorToken, $skorPenuh * 0.95);
    }

    /**
     * Kemiripan dua kata, dengan toleransi salah ketik.
     */
    private function skorToken(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }

        $panjang = max(mb_strlen($a), mb_strlen($b));

        if ($panjang === 0) {
            return 0.0;
        }

        if (mb_strlen($a) < 3 || mb_strlen($b) < 3) {
            return (str_contains($a, $b) || str_contains($b, $a)) ? 0.90 : 0.0;
        }

        $levenshtein = 1.0 - (levenshtein($a, $b) / $panjang);
        similar_text($a, $b, $persen);

        return max($levenshtein, $persen / 100);
    }

    /**
     * Kandidat ringkas untuk AI, diurutkan dari yang paling mirip secara lokal.
     *
     * @param  Collection<int, Tool>  $alat
     * @return Collection<int, Tool>
     */
    private function kandidatAi(Collection $alat, string $inti): Collection
    {
        return $alat
            ->sortByDesc(function (Tool $unit) use ($inti): float {
                return max(
                    $this->skorTeks($inti, (string) $unit->name),
                    $this->skorTeks($inti, (string) ($unit->group?->name ?? '')),
                    $this->skorTeks($inti, (string) ($unit->group?->type?->name ?? '')),
                    $this->skorTeks($inti, (string) $unit->code),
                    $this->skorTeks($inti, (string) $unit->note)
                );
            })
            ->take(60)
            ->values();
    }

    /**
     * @param  Collection<int, Tool>  $alat
     * @param  array<string, mixed>  $meta
     * @return array{
     *   status: string,
     *   tools: Collection<int, Tool>,
     *   total: int,
     *   tebakan: string|null,
     *   jenis: string|null,
     *   sumber: string,
     *   koreksi: array{dari: string, ke: string}|null
     * }
     */
    private function susunHasil(Collection $alat, array $meta): array
    {
        $unik = $alat->unique('id')->values();

        return [
            'status'  => $unik->count() === 1 ? 'single' : ($unik->isEmpty() ? 'none' : 'multiple'),
            'tools'   => $unik,
            'total'   => $unik->count(),
            'tebakan' => $meta['tebakan'] ?? null,
            'jenis'   => $meta['jenis'] ?? null,
            'sumber'  => $meta['sumber'] ?? 'persis',
            'koreksi' => $meta['koreksi'] ?? null,
        ];
    }

    /**
     * @return array{status: string, tools: Collection<int, Tool>, total: int, tebakan: string|null, jenis: string|null, sumber: string, koreksi: array{dari: string, ke: string}|null}
     */
    private function kosong(): array
    {
        return [
            'status'  => 'none',
            'tools'   => collect(),
            'total'   => 0,
            'tebakan' => null,
            'jenis'   => null,
            'sumber'  => 'tidak-ada',
            'koreksi' => null,
        ];
    }

    private function normalisasi(string $teks): string
    {
        $bersih = preg_replace('/[^A-Za-z0-9]+/', ' ', strtoupper($teks)) ?? '';
        $bersih = preg_replace('/\s+/', ' ', $bersih) ?? '';

        return trim($bersih);
    }

    /**
     * @return array<int, string>
     */
    private function token(string $teks): array
    {
        $bagian = preg_split('/\s+/', $teks, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(
            $bagian,
            fn (string $kata) => mb_strlen($kata) >= 2
        ));
    }

    private function ringkas(string $teks): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($teks)) ?? '';
    }

    /**
     * @param  array<int, string>  $daftar
     */
    private function punyaKataIntent(string $query, array $daftar): bool
    {
        foreach ($daftar as $kata) {
            if (in_array($kata, $this->token($query), true)) {
                return true;
            }
        }

        return false;
    }

    private function buangKataIntent(string $query): string
    {
        $token = array_filter(
            $this->token($query),
            fn (string $kata) => ! in_array($kata, self::KATA_INTENT, true)
        );

        return trim(implode(' ', $token));
    }
}
