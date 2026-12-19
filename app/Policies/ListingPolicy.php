<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    public function update(User $user, Listing $listing): bool
    {
        return $this->manage($user, $listing);
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $this->manage($user, $listing);
    }

    public function purchase(User $user, Listing $listing): bool
    {
        if ($listing->status !== 'active' || $listing->quantity < 1) {
            return false;
        }

        if ($listing->is_official_store) {
            return $user->role() === 'admin' ? false : true;
        }

        if ($listing->user_id === $user->id) {
            return false;
        }

        return true;
    }

    private function manage(User $user, Listing $listing): bool
    {
        if ($listing->is_official_store) {
            return $user->role() === 'admin';
        }

        return $listing->user_id === $user->id;
    }
}
