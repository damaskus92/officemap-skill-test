<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'title',
        'content',
        'is_draft',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_draft' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Define the Eloquent scopes.
     */
    #[Scope]
    protected function isDraft(Builder $query): void
    {
        $query->where('is_draft', true);
    }

    #[Scope]
    protected function isScheduled(Builder $query): void
    {
        $query->where('is_draft', false)->whereNotNull('published_at')->where('published_at', '>', now());
    }

    #[Scope]
    protected function isPublished(Builder $query): void
    {
        $query->where('is_draft', false)->where(function (Builder $q) {
            $q->whereNull('published_at')->orWhere('published_at', '<=', now());
        });
    }

    /**
     * Define the Eloquent relationships.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
