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
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author' => $this->publicAuthorName(),
            'body' => $this->body,
            'createdAt' => $this->created_at?->toIso8601String(),
            // Autor do comentário pode apagá-lo (nunca expõe e-mail nem IP).
            'mine' => $this->user_id !== null && $this->user_id === $request->user()?->id,
            // O leitor já denunciou (esconde o botão). Só existe quando a consulta usou withMyReport().
            'reported' => (bool) ($this->resource->getAttributes()['reported_by_me'] ?? false),
            'reportUrl' => route('comments.report', $this->id),
            // resolve(): lista simples (sem a chave "data" que coleções de resource adicionam)
            'replies' => $this->relationLoaded('replies')
                ? CommentResource::collection($this->replies)->resolve($request)
                : [],
        ];
    }
}
