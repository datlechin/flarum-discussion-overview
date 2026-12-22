<?php

/*
 * This file is part of datlechin/flarum-discussion-overview.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\DiscussionOverview\Tests\integration;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

/**
 * The overview reads the likes count off the first post that the discussion
 * page already includes, so it has to arrive with the discussion.
 */
class ShowsTheFirstPostLikesTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-likes', 'datlechin-discussion-overview');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'carol', 'email' => 'carol@machine.local', 'is_email_confirmed' => 1],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Seasoning a cast iron pan', 'created_at' => Carbon::now(), 'user_id' => 2, 'first_post_id' => 1, 'comment_count' => 1],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'created_at' => Carbon::now(), 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>How many coats?</p></t>'],
            ],
        ]);
    }

    #[Test]
    public function a_like_on_the_first_post_is_counted_on_the_discussion_page(): void
    {
        $response = $this->send(
            $this->request('PATCH', '/api/posts/1', [
                'authenticatedAs' => 3,
                'json' => ['data' => ['attributes' => ['isLiked' => true]]],
            ])
        );

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $body = json_decode((string) $this->send($this->request('GET', '/api/discussions/1'))->getBody(), true);

        $firstPost = array_values(array_filter(
            $body['included'],
            fn (array $resource) => $resource['type'] === 'posts' && $resource['id'] === '1'
        ))[0];

        $this->assertSame(1, $firstPost['attributes']['likesCount']);
    }
}
