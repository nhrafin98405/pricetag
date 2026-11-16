<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductMedia extends Model
{
    use HasFactory;

    protected $table = 'product_media';

    protected $fillable = [
        'product_id',
        'type',
        'source_type',
        'disk',
        'file_path',
        'external_url',
        'thumbnail',
        'title',
        'alt_text',
        'mime_type',
        'file_size',
        'duration',
        'sort_order',
        'is_primary',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'file_size' => 'integer',
            'duration' => 'decimal:2',
            'sort_order' => 'integer',
            'is_primary' => 'boolean',
            'status' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Product Relationship
    |--------------------------------------------------------------------------
    */

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
