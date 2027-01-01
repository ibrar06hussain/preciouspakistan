<?php

declare(strict_types=1);

namespace App\Modules\Blog\Policies;

use App\Models\User;
use App\Modules\Blog\Models\BlogPost;

class BlogPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cms.view');
    }

    public function view(User $user, BlogPost $post): bool
    {
        return $user->can('cms.view');
    }

    public function create(User $user): bool
    {
        return $user->can('cms.update');
    }

    public function update(User $user, BlogPost $post): bool
    {
        return $user->can('cms.update');
    }

    public function delete(User $user, BlogPost $post): bool
    {
        return $user->can('cms.publish') || $user->can('cms.update');
    }
}
