<?php

namespace App\Services;

use App\Models\Tool;
use App\Models\ToolBox;
use Illuminate\Support\Collection;

/**
 * Keranjang checkout Tools Box (disimpan di session per pengguna).
 */
class ToolCheckoutService
{
    private const KUNCI = 'tools_checkout';

    /**
     * @return array{box_id:int|null,tool_ids:array<int,int>}
     */
    public function data(): array
    {
        $data = (array) session()->get(self::KUNCI, []);

        return [
            'box_id'   => isset($data['box_id']) ? (int) $data['box_id'] : null,
            'tool_ids' => array_values(array_unique(array_map('intval', (array) ($data['tool_ids'] ?? [])))),
        ];
    }

    public function box(): ?ToolBox
    {
        $id = $this->data()['box_id'];

        return $id === null ? null : ToolBox::query()->with('tools.rack.location')->find($id);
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
            ->whereDoesntHave('boxes')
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

    public function pilihBox(?int $boxId): void
    {
        $data = $this->data();
        $data['box_id'] = $boxId;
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
        return ($this->box()?->tools->count() ?? 0) + $this->extras()->count();
    }
}
