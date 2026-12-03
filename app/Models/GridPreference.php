<?php

namespace App\Models;

use Database\Factories\GridPreferenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One user's saved settings for one data grid (App\Livewire\DataGrid\DataGrid), e.g. the columns they hid.
 * "grid" is the grid's Livewire name, e.g. "admin.restaurants-grid".
 */
class GridPreference extends Model
{
    /** @use HasFactory<GridPreferenceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'grid',
        'hidden_columns',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hidden_columns' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
