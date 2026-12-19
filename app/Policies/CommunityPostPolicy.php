<?php

namespace App\Policies;

use App\Models\CommunityPost;
use App\Models\User;

class CommunityPostPolicy
{
    public function update(User $user, CommunityPost $post): bool
    {
        return $post->user_id === $user->id;
    }

    public function delete(User $user, CommunityPost $post): bool
    {
        return $post->user_id === $user->id;
    }

    public function acceptAnswer(User $user, CommunityPost $post): bool
    {
        return $post->user_id === $user->id;
    }
}