<?php

declare(strict_types=1);

namespace App\Modules\Cms\Policies;

use App\Models\User;
use App\Modules\Cms\Models\AwardRecognition;

class AwardRecognitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.view');
    }

    public function view(User $user, AwardRecognition $award): bool
    {
        return $user->can('cms.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.update');
    }

    public function update(User $user, AwardRecognition $award): bool
    {
        return $user->can('cms.update');
    }

    public function delete(User $user, AwardRecognition $award): bool
    {
        return $user->can('cms.update');
    }
}
