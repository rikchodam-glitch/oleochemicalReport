<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu transaksi peminjaman sekaligus untuk beberapa alat (Tools Box).
 */
class ToolBoxLoan extends Model
{
    protected $fillable = [
        'tool_box_id',
        'name',
        'borrower_type',
        'technician_id',
        'borrower_name',
        'borrower_department_id',
        'borrower_department_nama',
        'borrowed_at',
        'handled_by_type',
        'handled_by_technician_id',
        'handled_by_user_id',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function toolBox(): BelongsTo
    {
        return $this->belongsTo(ToolBox::class, 'tool_box_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(ToolLoan::class)->orderBy('id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function borrowerDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'borrower_department_id');
    }

    public function handlerTechnician(): BelongsTo
    {
        return $this->belongsTo(Technician::class, 'handled_by_technician_id');
    }

    public function handlerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_user_id');
    }

    public function peminjamLabel(): string
    {
        if ($this->borrower_type === ToolLoan::BORROWER_TEKNISI) {
            return $this->technician?->name ?? $this->borrower_name;
        }

        $departemen = $this->borrower_department_nama ?? $this->borrowerDepartment?->name;

        return $departemen ? $this->borrower_name . ' (' . $departemen . ')' : $this->borrower_name;
    }

    public function semuaKembali(): bool
    {
        return $this->returned_at !== null
            || $this->loans()->whereNull('returned_at')->doesntExist();
    }
}
