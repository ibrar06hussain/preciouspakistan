<?php

declare(strict_types=1);

namespace App\Modules\Communications\Policies;

use App\Models\User;
use App\Modules\Communications\Models\TravellerReview;

class TravellerReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inquiries.view') || $user->can('cms.view');
    }

    public function view(User $user, TravellerReview $review): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('inquiries.manage') || $user->can('cms.update');
    }

    public function update(User $user, TravellerReview $review): bool
    {
        return $user->can('inquiries.manage') || $user->can('cms.update');
    }

    public function delete(User $user, TravellerReview $review): bool
    {
        return $user->can('inquiries.manage') || $user->can('cms.update');
    }
}
