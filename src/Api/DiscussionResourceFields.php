<?php

/*
 * This file is part of datlechin/flarum-discussion-overview.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\DiscussionOverview\Api;

use Flarum\Api\Context;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Resource\PostResource;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;
use Flarum\User\User;
use Illuminate\Database\Query\Builder;

class DiscussionResourceFields
{
    public const PARTICIPANTS_LIMIT = 20;

    public function __invoke(): array
    {
        // On a discussion's page, and in the reply response that updates it.
        $visible = fn (Discussion $discussion, Context $context) => $context->showing(DiscussionResource::class)
            || $context->creating(PostResource::class);

        return [
            // Core's participantCount also counts the authors of hidden replies.
            Schema\Integer::make('visibleParticipantCount')
                ->visible($visible)
                ->get(fn (Discussion $discussion, Context $context) => $this->comments($discussion, $context->getActor())
                    ->distinct()
                    ->count('posts.user_id')),

            Schema\Relationship\ToMany::make('participants')
                ->type('users')
                ->includable()
                ->visible($visible)
                ->get(fn (Discussion $discussion, Context $context) => $this->participants($discussion, $context->getActor())),
        ];
    }

    /**
     * Authors of the comments the actor can see, in the order they first posted.
     *
     * @return array<int, User>
     */
    protected function participants(Discussion $discussion, User $actor): array
    {
        $ids = $this->comments($discussion, $actor)
            ->select('posts.user_id')
            ->groupBy('posts.user_id')
            ->orderByRaw('MIN(number)')
            ->limit(self::PARTICIPANTS_LIMIT)
            ->pluck('posts.user_id')
            ->all();

        return User::query()
            // Read by the user policies while each participant is serialized.
            ->with('groups')
            ->whereVisibleTo($actor)
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (User $user) => array_search($user->id, $ids))
            ->values()
            ->all();
    }

    /**
     * Comments the actor can see that have an author.
     */
    protected function comments(Discussion $discussion, User $actor): Builder
    {
        return $discussion->posts()
            ->whereVisibleTo($actor)
            ->where('posts.type', 'comment')
            // Core's participantCount leaves out private posts too.
            ->where('posts.is_private', false)
            ->whereNotNull('posts.user_id')
            ->toBase();
    }
}
