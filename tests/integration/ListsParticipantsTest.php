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

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class ListsParticipantsTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    /** @var array<string, mixed> */
    protected array $lastReplyResponse = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-discussion-overview');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'carol', 'email' => 'carol@machine.local', 'is_email_confirmed' => 1],
                ['id' => 4, 'username' => 'dave', 'email' => 'dave@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
    }

    #[Test]
    public function the_discussion_lists_its_authors_in_the_order_they_first_posted(): void
    {
        $id = $this->startDiscussion(2);
        $this->reply($id, 4);
        $this->reply($id, 3);

        $discussion = $this->show($id);

        $this->assertSame(['2', '4', '3'], $this->participantIds($discussion));
        $this->assertSame(3, $discussion['data']['attributes']['visibleParticipantCount']);
    }

    #[Test]
    public function the_participants_are_sent_as_users(): void
    {
        $id = $this->startDiscussion(2);

        $included = array_filter(
            $this->show($id)['included'],
            fn (array $resource) => $resource['type'] === 'users' && $resource['id'] === '2'
        );

        $this->assertSame('normal', array_values($included)[0]['attributes']['username']);
    }

    #[Test]
    public function the_reply_response_brings_the_new_participant(): void
    {
        $id = $this->startDiscussion(2);
        $this->reply($id, 3);

        $discussion = array_values(array_filter(
            $this->lastReplyResponse['included'],
            fn (array $resource) => $resource['type'] === 'discussions' && $resource['id'] === $id
        ))[0];

        $this->assertSame(['2', '3'], array_column($discussion['relationships']['participants']['data'], 'id'));
        $this->assertSame(2, $discussion['attributes']['visibleParticipantCount']);
    }

    #[Test]
    public function renaming_the_discussion_does_not_make_someone_a_participant(): void
    {
        $id = $this->startDiscussion(2);

        $response = $this->send(
            $this->request('PATCH', "/api/discussions/$id", [
                'authenticatedAs' => 1,
                'json' => ['data' => ['attributes' => ['title' => 'A new title']]],
            ])
        );

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(['2'], $this->participantIds($this->show($id)));
    }

    #[Test]
    public function an_author_whose_only_reply_was_hidden_is_left_out(): void
    {
        $id = $this->startDiscussion(2);
        $postId = $this->reply($id, 3);

        $response = $this->send(
            $this->request('PATCH', "/api/posts/$postId", [
                'authenticatedAs' => 1,
                'json' => ['data' => ['attributes' => ['isHidden' => true]]],
            ])
        );

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $discussion = $this->show($id);

        $this->assertSame(['2'], $this->participantIds($discussion));
        $this->assertSame(1, $discussion['data']['attributes']['visibleParticipantCount']);
        $this->assertSame(2, $discussion['data']['attributes']['participantCount']);
    }

    #[Test]
    public function the_discussion_list_does_not_send_participants(): void
    {
        $this->startDiscussion(2);

        foreach ([[], ['include' => 'participants']] as $query) {
            $response = $this->send($this->request('GET', '/api/discussions')->withQueryParams($query));
            $body = json_decode((string) $response->getBody(), true);

            $this->assertSame(200, $response->getStatusCode());
            $this->assertArrayNotHasKey('participants', $body['data'][0]['relationships']);
            $this->assertArrayNotHasKey('visibleParticipantCount', $body['data'][0]['attributes']);
        }
    }

    protected function startDiscussion(int $userId): string
    {
        $response = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => $userId,
                'json' => [
                    'data' => [
                        'type' => 'discussions',
                        'attributes' => [
                            'title' => 'Seasoning a cast iron pan',
                            'content' => 'How many coats of oil does it need?',
                        ],
                    ],
                ],
            ])
        );

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true)['data']['id'];
    }

    protected function reply(string $discussionId, int $userId): string
    {
        $response = $this->send(
            $this->request('POST', '/api/posts', [
                'authenticatedAs' => $userId,
                'json' => [
                    'data' => [
                        'type' => 'posts',
                        'attributes' => ['content' => 'Three thin coats, then cook with it.'],
                        'relationships' => [
                            'discussion' => ['data' => ['type' => 'discussions', 'id' => $discussionId]],
                        ],
                    ],
                ],
            ])
        );

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        $this->lastReplyResponse = json_decode((string) $response->getBody(), true);

        return $this->lastReplyResponse['data']['id'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function show(string $id): array
    {
        $response = $this->send($this->request('GET', "/api/discussions/$id"));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * @param array<string, mixed> $discussion
     * @return list<string>
     */
    protected function participantIds(array $discussion): array
    {
        return array_column($discussion['data']['relationships']['participants']['data'], 'id');
    }
}
