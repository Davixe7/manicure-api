<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteRequest extends Model
{
    protected $fillable = [
        'client_name',
        'client_phone',
        'reference_image_path',
        'description',
        'quoted_price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quoted_price' => 'decimal:2',
        ];
    }
}
