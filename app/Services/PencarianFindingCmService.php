<?php

namespace App\Services;

use App\Models\CmEquipment;
use App\Models\CmFinding;
use App\Support\PencarianKataKunci;
use Illuminate\Database\Eloquent\Builder;

/**
 * PencarianFindingCmService
 *
 * Satu sumber aturan pencarian halaman Finding CM dan dropdown sarannya.
 * Kata kunci dipecah menjadi beberapa kata; SEMUA kata harus cocok (AND), satu
 * kata boleh cocok di kolom atau relasi mana pun (OR).
 *
 * Kolom langsung: kode finding, deskripsi, kategori, severity, status, PIC,
 * analisa, tindakan, dan remark. Relasi: equipment (tag, PT, plant) serta
 * asset terkait equipment (deskripsi, model, equipment no).
 */
class PencarianFindingCmService
{
    /**
     * Panjang kata kunci minimum yang boleh diproses.
     */
    public function minHuruf(): int
    {
        return (int) config('pencarian_entitas.min_huruf', 2);
    }

    /**
     * Terapkan filter kata kunci ke query finding CM.
     *
     * @param  Builder<CmFinding>  $query  Query finding CM
     * @param  string  $kataKunci  Kata kunci dari pengguna
     * @return Builder<CmFinding>
     */
    public function terapkan(Builder $query, string $kataKunci): Builder
    {
        $token = $this->token($kataKunci);

        if ($token === []) {
            return $query;
        }

        foreach ($token as $kata) {
            $pola = '%'.$kata.'%';

            $query->where(function (Builder $sub) use ($pola) {
                $sub->where('cm_findings.kode_finding', 'like', $pola)
                    ->orWhere('cm_findings.deskripsi', 'like', $pola)
                    ->orWhere('cm_findings.kategori', 'like', $pola)
                    ->orWhere('cm_findings.severity', 'like', $pola)
                    ->orWhere('cm_findings.status', 'like', $pola)
                    ->orWhere('cm_findings.pic', 'like', $pola)
                    ->orWhere('cm_findings.analysis', 'like', $pola)
                    ->orWhere('cm_findings.action', 'like', $pola)
                    ->orWhere('cm_findings.remark', 'like', $pola)
                    ->orWhereHas('equipment', function (Builder $equipment) use ($pola) {
                        $equipment->where('equipment_tag', 'like', $pola)
                            ->orWhere('pt_location', 'like', $pola)
                            ->orWhere('plant', 'like', $pola);
                    })
                    ->orWhereHas('equipment.asset', function (Builder $asset) use ($pola) {
                        $asset->where('description', 'like', $pola)
                            ->orWhere('model_number', 'like', $pola)
                            ->orWhere('equipment_no', 'like', $pola);
                    });
            });
        }

        return $query;
    }

    /**
     * Urutkan hasil pencarian dari yang paling relevan.
     *
     * Skor dihitung sebagai kolom terpilih `relevansi` lalu diurutkan lewat
     * alias, karena SQLite tidak mengikat parameter ORDER BY dengan benar.
     *
     * @param  Builder<CmFinding>  $query  Query finding CM
     * @param  string  $kataKunci  Kata kunci dari pengguna
     */
    public function terapkanUrutan(Builder $query, string $kataKunci): void
    {
        $kunci = PencarianKataKunci::bersihkan($kataKunci);

        if ($kunci === '') {
            return;
        }

        $token = $this->token($kataKunci);
        $utama = $token[0] ?? $kunci;
        $awalan = $kunci.'%';
        $pola = '%'.$kunci.'%';
        $polaUtama = '%'.$utama.'%';

        $ekspresi = <<<'SQL'
CASE
    WHEN LOWER(cm_findings.kode_finding) = LOWER(?) THEN 1000
    WHEN cm_findings.kode_finding LIKE ? THEN 950
    WHEN cm_findings.deskripsi LIKE ? THEN 800
    WHEN cm_findings.kategori LIKE ? THEN 700
    WHEN cm_findings.deskripsi LIKE ? THEN 650
    WHEN cm_findings.pic LIKE ? THEN 550
    WHEN cm_findings.kode_finding LIKE ? THEN 500
    ELSE 100
END
SQL;

        $query->select('cm_findings.*')
            ->selectRaw($ekspresi.' as relevansi', [
                $kunci,
                $awalan,
                $awalan,
                $awalan,
                $pola,
                $polaUtama,
                $polaUtama,
            ])
            ->orderByDesc('relevansi');
    }

    /**
     * Susun rekomendasi pencarian untuk dropdown halaman Finding CM.
     *
     * Kelompok: finding (hasil teratas), equipment, PIC, dan kategori. Setiap
     * item sudah membawa URL tujuan.
     *
     * @param  string  $kataKunci  Kata kunci dari pengguna
     * @return array{kata_kunci: string, total: int, kelompok: array<int, array<string, mixed>>}
     */
    public function saran(string $kataKunci): array
    {
        $kunci = PencarianKataKunci::bersihkan($kataKunci);
        $token = $this->token($kataKunci);

        if ($kunci === '' || $token === []) {
            return ['kata_kunci' => $kunci, 'total' => 0, 'kelompok' => []];
        }

        $kelompok = [];
        $temuan = $this->saranTemuan($kunci);

        if ($temuan['items'] !== []) {
            $kelompok[] = $temuan;
        }

        foreach ([
            $this->saranEquipment($token),
            $this->saranPic($token),
            $this->saranKategori($token),
        ] as $grup) {
            if ($grup['items'] !== []) {
                $kelompok[] = $grup;
            }
        }

        return [
            'kata_kunci' => $kunci,
            'total' => $temuan['jumlah'],
            'kelompok' => $kelompok,
        ];
    }

    /**
     * Saran potongan finding yang cocok, maksimal batas_saran_aset.
     *
     * @param  string  $kunci  Kata kunci yang sudah dibersihkan
     * @return array<string, mixed>
     */
    private function saranTemuan(string $kunci): array
    {
        $dasar = CmFinding::query();

        $this->terapkan($dasar, $kunci);

        $jumlah = (clone $dasar)->count();

        $query = (clone $dasar)->with('equipment');

        $this->terapkanUrutan($query, $kunci);

        $findings = $query
            ->orderByDesc('cm_findings.tanggal_temuan')
            ->orderByDesc('cm_findings.id')
            ->limit((int) config('pencarian_entitas.batas_saran_aset', 5))
            ->get();

        $items = $findings->map(function (CmFinding $finding) {
            $kode = trim((string) ($finding->kode_finding ?? ''));
            $tag = $finding->equipment?->equipment_tag;
            $meta = array_filter([
                $tag,
                $finding->severity ? ucfirst((string) $finding->severity) : null,
                $finding->status ? ucfirst((string) $finding->status) : null,
                $finding->pic ?: null,
            ], fn ($nilai) => $nilai !== null && $nilai !== '');

            return [
                'kunci' => 'finding-'.$finding->id,
                'judul' => $kode !== '' ? $kode : ('#'.$finding->id),
                'subjudul' => trim((string) ($finding->deskripsi ?? '')) ?: '(tanpa deskripsi)',
                'meta' => implode(' · ', array_map('strval', $meta)),
                'url' => $kode !== ''
                    ? route('cm.findings.show', $kode)
                    : route('cm.findings', ['search' => $tag ?: $kode]),
            ];
        })->values()->all();

        return [
            'tipe' => 'finding',
            'label' => 'Finding',
            'jumlah' => $jumlah,
            'items' => $items,
        ];
    }

    /**
     * Saran equipment yang memiliki finding dan cocok dengan kata kunci.
     *
     * @param  array<int, string>  $token  Token pencarian
     * @return array<string, mixed>
     */
    private function saranEquipment(array $token): array
    {
        $query = CmEquipment::query()
            ->whereHas('findings')
            ->withCount('findings');

        $this->terapkanTokenEquipment($query, $token);

        $jumlah = (clone $query)->count();

        $items = $query
            ->orderByRaw('CASE WHEN LOWER(equipment_tag) LIKE ? THEN 0 ELSE 1 END', [mb_strtolower($token[0]).'%'])
            ->orderBy('equipment_tag')
            ->limit((int) config('pencarian_entitas.batas_saran_entitas', 3))
            ->get(['id', 'equipment_tag', 'pt_location', 'plant'])
            ->map(function (CmEquipment $equipment) {
                $lokasi = array_filter([$equipment->pt_location, $equipment->plant], fn ($nilai) => $nilai !== null && $nilai !== '');

                return [
                    'kunci' => 'equipment-'.$equipment->id,
                    'judul' => (string) $equipment->equipment_tag,
                    'subjudul' => implode(' · ', array_map('strval', $lokasi)),
                    'meta' => number_format((int) $equipment->findings_count).' finding',
                    'url' => route('cm.findings', ['search' => $equipment->equipment_tag]),
                ];
            })
            ->values()
            ->all();

        return [
            'tipe' => 'equipment',
            'label' => 'Equipment',
            'jumlah' => $jumlah,
            'items' => $items,
        ];
    }

    /**
     * Saran PIC yang cocok, lengkap dengan jumlah finding.
     *
     * @param  array<int, string>  $token  Token pencarian
     * @return array<string, mixed>
     */
    private function saranPic(array $token): array
    {
        $query = CmFinding::query()
            ->whereNotNull('pic')
            ->where('pic', '!=', '');

        $this->terapkanTokenKolom($query, 'pic', $token);

        $jumlah = (clone $query)->distinct()->count('pic');

        $items = $query
            ->selectRaw('pic, COUNT(*) as total')
            ->groupBy('pic')
            ->orderByDesc('total')
            ->orderBy('pic')
            ->limit((int) config('pencarian_entitas.batas_saran_entitas', 3))
            ->get()
            ->map(function ($baris) {
                return [
                    'kunci' => 'pic-'.$baris->pic,
                    'judul' => (string) $baris->pic,
                    'subjudul' => 'PIC finding',
                    'meta' => number_format((int) $baris->total).' finding',
                    'url' => route('cm.findings', ['pic' => $baris->pic]),
                ];
            })
            ->values()
            ->all();

        return [
            'tipe' => 'pic',
            'label' => 'PIC',
            'jumlah' => $jumlah,
            'items' => $items,
        ];
    }

    /**
     * Saran kategori finding yang cocok, lengkap dengan jumlah finding.
     *
     * @param  array<int, string>  $token  Token pencarian
     * @return array<string, mixed>
     */
    private function saranKategori(array $token): array
    {
        $query = CmFinding::query()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '');

        $this->terapkanTokenKolom($query, 'kategori', $token);

        $jumlah = (clone $query)->distinct()->count('kategori');

        $items = $query
            ->selectRaw('kategori, COUNT(*) as total')
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->orderBy('kategori')
            ->limit((int) config('pencarian_entitas.batas_saran_entitas', 3))
            ->get()
            ->map(function ($baris) {
                return [
                    'kunci' => 'kategori-'.$baris->kategori,
                    'judul' => (string) $baris->kategori,
                    'subjudul' => 'Kategori finding',
                    'meta' => number_format((int) $baris->total).' finding',
                    'url' => route('cm.findings', ['search' => $baris->kategori]),
                ];
            })
            ->values()
            ->all();

        return [
            'tipe' => 'kategori',
            'label' => 'Kategori',
            'jumlah' => $jumlah,
            'items' => $items,
        ];
    }

    /**
     * Terapkan semua token (AND) ke kolom equipment dan asset terkaitnya.
     *
     * @param  Builder<CmEquipment>  $query  Query equipment CM
     * @param  array<int, string>  $token  Token pencarian
     */
    private function terapkanTokenEquipment(Builder $query, array $token): void
    {
        foreach ($token as $kata) {
            $pola = '%'.$kata.'%';

            $query->where(function (Builder $sub) use ($pola) {
                $sub->where('equipment_tag', 'like', $pola)
                    ->orWhere('pt_location', 'like', $pola)
                    ->orWhere('plant', 'like', $pola)
                    ->orWhereHas('asset', function (Builder $asset) use ($pola) {
                        $asset->where('description', 'like', $pola)
                            ->orWhere('model_number', 'like', $pola)
                            ->orWhere('equipment_no', 'like', $pola);
                    });
            });
        }
    }

    /**
     * Terapkan semua token (AND) ke satu kolom finding.
     *
     * @param  Builder<CmFinding>  $query  Query finding CM
     * @param  string  $kolom  Nama kolom yang dicari
     * @param  array<int, string>  $token  Token pencarian
     */
    private function terapkanTokenKolom(Builder $query, string $kolom, array $token): void
    {
        foreach ($token as $kata) {
            $query->where($kolom, 'like', '%'.$kata.'%');
        }
    }

    /**
     * Token pencarian dari kata kunci mentah.
     *
     * @param  string  $kataKunci  Kata kunci mentah
     * @return array<int, string>
     */
    private function token(string $kataKunci): array
    {
        return PencarianKataKunci::token(
            $kataKunci,
            $this->minHuruf(),
            (int) config('pencarian_entitas.maks_token', 8)
        );
    }
}
