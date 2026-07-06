<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Platform extends Model
{
    use HasUlids;

    public const FIT_COVER = 'cover';    // crop-to-fill
    public const FIT_CONTAIN = 'contain'; // pad (never distort, never blindly upscale)

    protected $fillable = [
        'name',
        'key',
        'width',
        'height',
        'fit_mode',
        'pad_color',
        'open_url',
        'open_label',
        'active',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'active' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('name');
    }
}
