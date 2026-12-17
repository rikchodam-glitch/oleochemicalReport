<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu keterangan kondisi unit alat yang berasal dari pengembalian.
 */
class ToolKeterangan extends Model
{
    protected $table = 'tool_keterangans';

    protected $fillable = [
        'tool_id',
        'tool_loan_id',
        'kondisi',
        'keterangan',
    ];

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class, 'tool_id');
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(ToolLoan::class, 'tool_loan_id');
    }

    public function kondisiLabel(): string
    {
        return ToolLoan::KONDISI[$this->kondisi] ?? 'Keterangan';
    }
}
