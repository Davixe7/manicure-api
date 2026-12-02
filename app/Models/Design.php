<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Design extends Model
{
    protected $fillable = [
        'service_id',
        'title',
        'category',
        'image_path',
        'estimated_price',
        'duration_minutes',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'estimated_price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function getImageUrlAttribute(): string
    {
        $baseUrl = rtrim((string) env('MEDIA_BASE_URL'), '/');

        if ($baseUrl !== '') {
            $filename = basename($this->image_path);
            return "{$baseUrl}/{$filename}";
        }

        return asset('storage/' . $this->image_path);
    }
}
