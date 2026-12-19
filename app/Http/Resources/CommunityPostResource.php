<?php

namespace App\Http\Resources;

use App\Models\CommunityPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CommunityPost */
class CommunityPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $acceptedId = $this->accepted_comment_id;

        return [
            'id' => (string) $this->id,
            'authorId' => $this->user?->email ?? '',
            'authorName' => $this->author_name,
            'title' => $this->title,
            'body' => $this->body,
            'category' => $this->category,
            'imageUri' => $this->image_url,
            'acceptedAnswerId' => $acceptedId !== null ? (string) $acceptedId : null,
            'acceptedAnswerPreview' => $this->when(
                $acceptedId !== null && $this->relationLoaded('acceptedComment'),
                fn () => $this->acceptedComment?->body,
            ),
            'commentCount' => (int) ($this->comments_count ?? (
                $this->relationLoaded('comments') ? $this->comments->count() : 0
            )),
            'createdAt' => $this->created_at?->toIso8601String(),
            'reported' => $this->reported_at !== null,
        ];
    }
}