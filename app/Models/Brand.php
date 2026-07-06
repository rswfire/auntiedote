<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasUlids;

    protected $fillable = [
        'name',
        'contact_text',
        'signup_url',
        'logo_path',
        'post_footer',
        'qr_path',
    ];

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
