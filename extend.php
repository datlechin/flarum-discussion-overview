<?php

/*
 * This file is part of datlechin/flarum-discussion-overview.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\DiscussionOverview;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Resource\PostResource;
use Flarum\Extend;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ApiResource(DiscussionResource::class))
        ->fields(Api\DiscussionResourceFields::class)
        ->endpoint(Endpoint\Show::class, fn (Endpoint\Show $endpoint) => $endpoint
            ->addDefaultInclude(['participants'])),

    (new Extend\ApiResource(PostResource::class))
        ->endpoint(Endpoint\Create::class, fn (Endpoint\Create $endpoint) => $endpoint
            ->addDefaultInclude(['discussion.participants'])),
];
