<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RestaurantPolicy
{
    /**
     * Only the owner may open an approved restaurant. Everyone else gets a 404
     * so they cannot learn that the restaurant exists.
     */
    public function view(User $user, Restaurant $restaurant): Response
    {
        if ($restaurant->created_by_id === $user->id && $restaurant->isApproved()) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    /**
     * Only the owner may edit a restaurant, pending or approved. Everyone else gets a 404.
     */
    public function update(User $user, Restaurant $restaurant): Response
    {
        return $restaurant->created_by_id === $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
