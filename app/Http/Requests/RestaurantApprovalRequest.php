<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The admin "Approval" popup: approve or disapprove, applied to the selected
 * restaurants or to every pending restaurant.
 */
class RestaurantApprovalRequest extends FormRequest
{
    public const string DecisionApprove = 'approve';

    public const string DecisionDisapprove = 'disapprove';

    public const string ScopeSelected = 'selected';

    public const string ScopeAllPending = 'all_pending';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([self::DecisionApprove, self::DecisionDisapprove])],
            'scope' => ['required', Rule::in([self::ScopeSelected, self::ScopeAllPending])],
            'restaurants' => ['required_if:scope,'.self::ScopeSelected, 'array'],
            'restaurants.*' => ['uuid'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'restaurants.required_if' => 'Select at least one restaurant.',
        ];
    }

    public function isDisapproval(): bool
    {
        return $this->validated('decision') === self::DecisionDisapprove;
    }

    public function isForSelectedOnly(): bool
    {
        return $this->validated('scope') === self::ScopeSelected;
    }
}
