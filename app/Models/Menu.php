<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = ['name', 'items'];

    protected $casts = [
        'items' => 'array',
    ];

    /**
     * Items sorted by their `sort` key (then by original order).
     */
    public function sortedItems(): array
    {
        $items = $this->items ?? [];

        usort($items, function ($a, $b) {
            return ($a['sort'] ?? 0) <=> ($b['sort'] ?? 0);
        });

        return $items;
    }

    /**
     * The main site menu (first menu named «القائمة الرئيسية», else the first menu).
     */
    public static function main(): ?self
    {
        return static::where('name', 'القائمة الرئيسية')->first()
            ?? static::orderBy('id')->first();
    }
}
