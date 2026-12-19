<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $body
 * @property string $category
 * @property string|null $image_url
 * @property int|null $accepted_comment_id
 * @property Carbon|null $reported_at
 * @property string $status
 * @property string $author_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $comments_count
 */
#[Fillable([
    'user_id',
    'title',
    'body',
    'category',
    'image_url',
    'accepted_comment_id',
    'reported_at',
    'status',
    'author_name',
])]
class CommunityPost extends Model
{
    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'accepted_comment_id' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class);
    }

    public function acceptedComment(): BelongsTo
    {
        return $this->belongsTo(PostComment::class, 'accepted_comment_id');
    }
}