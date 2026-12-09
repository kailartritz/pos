<?php

namespace App\Http\Requests;

use App\Models\ListItem;
use App\Models\Restaurant;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A location's name must be new within its restaurant, across all of its areas. Deleted locations don't
 * count, so their names can be used again. The area must be one of this restaurant's areas. The type must
 * be a switched-on location type, or the one the location already has.
 */
class StoreLocationRequest extends FormRequest
{
    /**
     * The most seats a location may have. It only catches typos (400 for 4), so raise it here if needed.
     */
    public const MaxSeats = 99;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Restaurant $restaurant */
        $restaurant = $this->route('restaurant');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('locations', 'name')
                    ->whereIn('area_id', $restaurant->areas()->pluck('id')->all())
                    ->withoutTrashed()
                    ->ignore($this->route('location')?->id),
            ],
            'area_id' => [
                'required',
                'string',
                Rule::exists('areas', 'id')
                    ->where('restaurant_id', $restaurant->id)
                    ->withoutTrashed(),
            ],
            'location_type_id' => [
                'required',
                'string',
                Rule::exists('list_items', 'id')
                    ->where('list', ListItem::LocationTypes)
                    ->where(fn (Builder $query) => $query
                        ->where('is_active', true)
                        ->when($this->route('location')?->location_type_id, fn (Builder $query, string $currentTypeId) => $query->orWhere('id', $currentTypeId))),
            ],
            'seats' => ['required', 'integer', 'min:1', 'max:'.self::MaxSeats],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'area_id' => 'area',
            'location_type_id' => 'type',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'This restaurant already has a location with this name.',
            'area_id.exists' => 'Pick one of this restaurant\'s areas.',
            'location_type_id.exists' => 'Pick one of the listed types.',
        ];
    }
}
