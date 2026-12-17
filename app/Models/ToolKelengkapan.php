<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu item kelengkapan milik unit alat.
 */
class ToolKelengkapan extends Model
{
    protected $table = 'tool_kelengkapans';

    protected $fillable = [
        'tool_id',
        'nama',
        'keterangan',
    ];

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class, 'tool_id');
    }
}
