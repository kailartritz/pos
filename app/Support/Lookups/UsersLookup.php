<?php

namespace App\Support\Lookups;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every user, for system admins. Each typed word must start the first name, last name or email,
 * so "jo sm" finds John Smith.
 */
class UsersLookup extends Lookup
{
    public function authorize(User $user): bool
    {
        return (bool) $user->system_admin;
    }

    protected function query(): Builder
    {
        return User::query()->orderBy('last_name')->orderBy('first_name')->orderBy('email');
    }

    protected function search(Builder $query, string $term): void
    {
        foreach (preg_split('/\s+/', $term) as $word) {
            $prefix = $word.'%';

            $query->where(fn (Builder $query) => $query
                ->where('first_name', 'like', $prefix)
                ->orWhere('last_name', 'like', $prefix)
                ->orWhere('email', 'like', $prefix));
        }
    }

    /**
     * @param  User  $row
     */
    protected function label(Model $row): string
    {
        return $row->full_name.' ('.$row->email.')';
    }
}
