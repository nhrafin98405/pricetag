<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomepageSectionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'homepage_section_id',
        'item_type',
        'item_id',
        'sort_order',
        'is_active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(HomepageSection::class, 'homepage_section_id');
    }

    /**
     * Resolve the linked product, category, or collection.
     */
    public function target(): ?Model
    {
        if (!$this->item_id) {
            return null;
        }

        return match ($this->item_type) {
            'product' => Product::query()->find($this->item_id),
            'category' => Category::query()->find($this->item_id),
            'collection' => Collection::query()->find($this->item_id),
            default => null,
        };
    }
}