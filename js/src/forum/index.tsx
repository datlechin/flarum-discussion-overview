import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import DiscussionPage from 'flarum/forum/components/DiscussionPage';
import type PostStream from 'flarum/forum/components/PostStream';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';

import DiscussionOverview from './components/DiscussionOverview';

export { default as extend } from './extend';

app.initializers.add('datlechin-discussion-overview', () => {
  extend<PostStream, 'afterFirstPostItems'>(
    'flarum/forum/components/PostStream',
    'afterFirstPostItems',
    function (items: ItemList<Mithril.Children>) {
      // Other pages, such as a blog article, can render a post stream too.
      if (!app.current.matches(DiscussionPage)) return;

      items.add('discussionOverview', <DiscussionOverview discussion={this.discussion} />);
    }
  );
});
