<?php

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Comentário público. Nunca expõe e-mail nem hash de IP.
 *
 * @mixin Comment
 */
class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author' => $this->authorName(),
            'body' => $this->body,
            'createdAt' => $this->created_at?->toIso8601String(),
            // Autor do comentário pode apagá-lo (nunca expõe e-mail nem IP).
            'mine' => $this->user_id !== null && $this->user_id === $request->user()?->id,
            // resolve(): lista simples (sem a chave "data" que coleções de resource adicionam)
            'replies' => $this->relationLoaded('replies')
                ? CommentResource::collection($this->replies)->resolve($request)
                : [],
        ];
    }
}
