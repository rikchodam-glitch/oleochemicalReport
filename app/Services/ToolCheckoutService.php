<?php

namespace App\Services;

use App\Models\Tool;
use Illuminate\Support\Collection;

/**
 * Keranjang Checkout (disimpan di session per pengguna).
 */
class ToolCheckoutService
{
    private const KUNCI = 'tools_checkout';

    /**
     * @return array{tool_ids:array<int,int>}
     */
    public function data(): array
    {
        $data = (array) session()->get(self::KUNCI, []);

        return [
            'tool_ids' => array_values(array_unique(array_map('intval', (array) ($data['tool_ids'] ?? [])))),
        ];
    }

    /**
     * @return Collection<int,Tool>
     */
    public function extras(): Collection
    {
        $ids = $this->data()['tool_ids'];

        if ($ids === []) {
            return collect();
        }

        return Tool::query()
            ->with(['rack.location', 'group'])
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get();
    }

    public function tambahTool(int $toolId): void
    {
        $data = $this->data();
        $data['tool_ids'][] = $toolId;
        $data['tool_ids'] = array_values(array_unique($data['tool_ids']));
        session()->put(self::KUNCI, $data);
    }

    public function hapusTool(int $toolId): void
    {
        $data = $this->data();
        $data['tool_ids'] = array_values(array_filter(
            $data['tool_ids'],
            fn (int $id): bool => $id !== $toolId
        ));
        session()->put(self::KUNCI, $data);
    }

    public function kosongkan(): void
    {
        session()->forget(self::KUNCI);
    }

    public function jumlah(): int
    {
        return $this->extras()->count();
    }
}
