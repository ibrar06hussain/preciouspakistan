<?php

declare(strict_types=1);

namespace App\Modules\Cms\Policies;

use App\Models\User;
use App\Modules\Cms\Models\CmsPageSection;

class CmsPageSectionPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isActiveStaff() && $actor->can('cms.view');
    }

    public function view(User $actor, CmsPageSection $section): bool
    {
        return $this->viewAny($actor);
    }

    public function create(User $actor): bool
    {
        return $actor->isActiveStaff() && $actor->can('cms.update');
    }

    public function update(User $actor, CmsPageSection $section): bool
    {
        return $actor->isActiveStaff() && $actor->can('cms.update');
    }

    public function delete(User $actor, CmsPageSection $section): bool
    {
        return $actor->isActiveStaff() && $actor->can('cms.update');
    }
}
