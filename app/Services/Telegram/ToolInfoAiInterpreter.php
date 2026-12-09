<?php

namespace App\Services\Telegram;

use App\Services\Traits\AiProviderCallerTrait;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Penafsir maksud pencarian alat untuk perintah /info.
 *
 * Lapisan ini hanya dipakai ketika pencarian lokal (persis, kategori, dan
 * kemiripan ejaan) belum menemukan hasil yang meyakinkan. Kandidat dikirim
 * dalam jumlah terbatas agar token tetap hemat dan AI tidak mengarang alat
 * yang tidak ada di database.
 */
class ToolInfoAiInterpreter
{
    use AiProviderCallerTrait;

    /**
     * Minta AI mengoreksi maksud pencarian dan memilih kandidat alat.
     *
     * @param  string  $kata  Kata kunci asli teknisi
     * @param  Collection<int, \App\Models\Tool>  $kandidat
     * @return array{matched_ids: array<int, int>, corrected_query: string, confidence: int}|null
     */
    public function tafsir(string $kata, Collection $kandidat): ?array
    {
        if ($kandidat->isEmpty()) {
            return null;
        }

        try {
            $provider = $this->getBestProvider();
        } catch (\Throwable $galat) {
            Log::warning('ToolInfo AI: gagal memilih provider', ['error' => $galat->getMessage()]);

            return null;
        }

        if ($provider === null) {
            return null;
        }

        $daftar = $kandidat
            ->take(60)
            ->map(function ($alat): string {
                $lokasi = trim(($alat->rack?->location?->name ?? '-') . ' / ' . ($alat->rack?->name ?? '-'));

                return 'ID:' . $alat->id
                    . ' | Nama:' . $alat->name
                    . ' | Kode:' . $alat->code
                    . ' | Kelompok:' . ($alat->group?->name ?? '-')
                    . ' | Jenis:' . ($alat->group?->type?->name ?? '-')
                    . ' | Lokasi:' . $lokasi;
            })
            ->implode("\n");

        $prompt = <<<PROMPT
Kamu adalah asisten pencarian alat maintenance pabrik.

Kata kunci teknisi: "{$kata}"

DAFTAR ALAT YANG ADA (jangan mengarang alat di luar daftar):
{$daftar}

TUGAS:
1. Pahami maksud kata kunci, termasuk salah ketik (typo) dan singkatan.
2. Koreksi kata kunci bila perlu, mis. "kuting wel" menjadi "Cutting Wheel".
3. Cocokkan dengan nama alat, kode, kelompok, atau jenis.
4. Pilih ID alat yang paling relevan. Jika yang dimaksud adalah sebuah
   kelompok/kategori, pilih semua ID alat dalam kelompok tersebut (maksimum 10).
5. Isi confidence 0-100. Gunakan confidence rendah jika ragu.
6. Jangan memilih alat hanya karena satu huruf mirip.

Balas HANYA JSON tanpa markdown:
{
  "corrected_query": "kata kunci yang sudah dikoreksi",
  "category": "nama kelompok/jenis atau null",
  "matched_ids": [1, 2],
  "confidence": 0-100
}
PROMPT;

        try {
            $respons = $this->callGroq($provider, $prompt);

            if ($respons === null || trim($respons) === '') {
                return null;
            }

            $data = json_decode($this->stripJsonFence($respons), true);

            if (! is_array($data) || (int) ($data['confidence'] ?? 0) < 55) {
                return null;
            }

            $ids = collect($data['matched_ids'] ?? [])
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id) => $kandidat->contains('id', $id))
                ->unique()
                ->values()
                ->all();

            return [
                'matched_ids'     => $ids,
                'corrected_query' => trim((string) ($data['corrected_query'] ?? '')),
                'category'        => trim((string) ($data['category'] ?? '')),
                'confidence'      => (int) $data['confidence'],
            ];
        } catch (\Throwable $galat) {
            Log::warning('ToolInfo AI: gagal menafsirkan pencarian', [
                'kata'  => $kata,
                'error' => $galat->getMessage(),
            ]);

            return null;
        }
    }
}
