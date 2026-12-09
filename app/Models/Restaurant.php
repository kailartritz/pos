<?php

namespace App\Models;

use App\Support\Constants;
use Database\Factories\RestaurantFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Restaurant extends Model
{
    /** @use HasFactory<RestaurantFactory> */
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'address',
        'city',
        'state',
        'zip',
        'website_url',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * The restaurant's areas in display order.
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class)->orderBy('display_order');
    }

    /**
     * Every location in the restaurant's areas, in display order (one order across the restaurant).
     */
    public function locations(): HasManyThrough
    {
        return $this->hasManyThrough(Location::class, Area::class)->orderBy('locations.display_order');
    }

    /**
     * Public URL of the uploaded logo, or null when the restaurant has none.
     *
     * @return Attribute<?string, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : null);
    }

    /**
     * Save the details from the restaurant form. A new logo replaces the current one,
     * whose file is deleted once the restaurant is saved; no logo keeps the current one.
     *
     * @param  array{name: string, address: string, city: string, state: string, zip: string, website_url?: ?string}  $details
     */
    public function updateDetails(array $details, ?UploadedFile $logo): void
    {
        $this->fill($details);

        $replacedLogoPath = null;

        if ($logo !== null) {
            $replacedLogoPath = $this->logo_path;
            $this->logo_path = $logo->store('restaurants/logos', 'public');
        }

        $this->save();

        if ($replacedLogoPath !== null) {
            Storage::disk('public')->delete($replacedLogoPath);
        }
    }

    public function isApproved(): bool
    {
        return $this->status === 'A';
    }

    public function statusLabel(): string
    {
        return Constants::RESTAURANT_STATUS[$this->status] ?? $this->status;
    }
}
