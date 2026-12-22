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
use Datlechin\DiscussionOverview\Api\DiscussionResourceFields;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class KeepsParticipantsToWhatTheReaderCanSeeTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    /** @var array<string, mixed> */
    protected array $lastBody = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-discussion-overview');
    }

    #[Test]
    public function a_moderator_still_sees_the_author_of_a_hidden_reply(): void
    {
        $this->discussionWith([
            ['user_id' => 2],
            ['user_id' => 3, 'hidden_at' => Carbon::now(), 'hidden_user_id' => 1],
        ]);

        $this->assertSame(['2'], $this->participantIds(2));
        $this->assertSame(['2', '3'], $this->participantIds(1));
        $this->assertSame(2, $this->lastBody['data']['attributes']['visibleParticipantCount']);
    }

    #[Test]
    public function an_author_of_a_private_reply_is_left_out_even_for_themselves(): void
    {
        $this->discussionWith([
            ['user_id' => 2],
            ['user_id' => 3, 'is_private' => true],
        ]);

        $this->assertSame(['2'], $this->participantIds(3));
        $this->assertSame(['2'], $this->participantIds(1));
    }

    #[Test]
    public function a_reply_by_a_deleted_user_is_left_out(): void
    {
        $this->discussionWith([
            ['user_id' => 2],
            ['user_id' => null],
        ]);

        $this->assertSame(['2'], $this->participantIds(null));
    }

    #[Test]
    public function at_most_twenty_participants_are_sent(): void
    {
        $posts = array_map(fn (int $userId) => ['user_id' => $userId], range(2, 26));

        $this->discussionWith($posts);

        // As an admin, for whom every participant's permissions are checked.
        $ids = $this->participantIds(1);

        $this->assertCount(DiscussionResourceFields::PARTICIPANTS_LIMIT, $ids);
        $this->assertSame('2', $ids[0]);
        $this->assertSame(25, $this->lastBody['data']['attributes']['visibleParticipantCount']);
    }

    /**
     * @param list<array<string, mixed>> $posts
     */
    protected function discussionWith(array $posts): void
    {
        $userIds = array_unique(array_filter(array_column($posts, 'user_id')));

        $this->prepareDatabase([
            User::class => array_values(array_map(fn (int $id) => [
                'id' => $id,
                'username' => "user$id",
                'email' => "user$id@machine.local",
                'is_email_confirmed' => 1,
            ], $userIds)),
            Discussion::class => [
                ['id' => 1, 'title' => 'Seasoning a cast iron pan', 'created_at' => Carbon::now(), 'user_id' => 2, 'first_post_id' => 1, 'comment_count' => count($posts)],
            ],
            Post::class => array_map(fn (array $post, int $i) => $post + [
                'id' => $i + 1,
                'discussion_id' => 1,
                'number' => $i + 1,
                'created_at' => Carbon::now(),
                'type' => 'comment',
                'content' => '<t><p>Three thin coats.</p></t>',
            ], $posts, array_keys($posts)),
        ]);
    }

    /**
     * @return list<string>
     */
    protected function participantIds(?int $actorId): array
    {
        $response = $this->send(
            $this->request('GET', '/api/discussions/1', $actorId ? ['authenticatedAs' => $actorId] : [])
        );

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $this->lastBody = json_decode((string) $response->getBody(), true);

        return array_column($this->lastBody['data']['relationships']['participants']['data'], 'id');
    }
}
