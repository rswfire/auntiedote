<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Photo extends Model
{
    use HasUlids;

    protected $fillable = [
        'batch_id',
        'intake_path',
        'original_filename',
        'source_width',
        'source_height',
        'heading_text',
        'caption_text',
        'style_id',
        'position',
        'processed',
    ];

    protected function casts(): array
    {
        return [
            'source_width' => 'integer',
            'source_height' => 'integer',
            'position' => 'integer',
            'processed' => 'boolean',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function style(): BelongsTo
    {
        return $this->belongsTo(Style::class);
    }

    public function renders(): HasMany
    {
        return $this->hasMany(Render::class);
    }

    /**
     * The style this photo renders with: its own override, else the batch default.
     */
    public function effectiveStyle(): ?Style
    {
        return $this->style ?? $this->batch?->style;
    }
}
