import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Avatar from 'flarum/common/components/Avatar';
import Icon from 'flarum/common/components/Icon';
import Link from 'flarum/common/components/Link';
import Tooltip from 'flarum/common/components/Tooltip';
import humanTime from 'flarum/common/helpers/humanTime';
import listItems from 'flarum/common/helpers/listItems';
import abbreviateNumber from 'flarum/common/utils/abbreviateNumber';
import ItemList from 'flarum/common/utils/ItemList';
import type Discussion from 'flarum/common/models/Discussion';
import type User from 'flarum/common/models/User';
import type Mithril from 'mithril';

export interface IDiscussionOverviewAttrs extends ComponentAttrs {
  discussion: Discussion;
}

export default class DiscussionOverview extends Component<IDiscussionOverviewAttrs> {
  view() {
    return (
      <div className="DiscussionOverview">
        <ul className="DiscussionOverview-stats">{listItems(this.statItems().toArray())}</ul>
        {this.participants()}
      </div>
    );
  }

  statItems(): ItemList<Mithril.Children> {
    const items = new ItemList<Mithril.Children>();
    const discussion = this.attrs.discussion;
    const replyCount = discussion.replyCount() ?? 0;

    items.add(
      'created',
      this.stat(
        'far fa-clock',
        app.translator.trans('datlechin-discussion-overview.forum.overview.created_label'),
        humanTime(discussion.createdAt()!)
      ),
      100
    );

    if (replyCount > 0) {
      const lastPostedUser = discussion.lastPostedUser();

      items.add(
        'lastReply',
        this.stat(
          'fas fa-reply',
          app.translator.trans('datlechin-discussion-overview.forum.overview.last_reply_label'),
          <Link href={app.route.discussion(discussion, discussion.lastPostNumber() ?? undefined)}>
            {lastPostedUser ? <Avatar user={lastPostedUser} /> : null}
            {humanTime(discussion.lastPostedAt()!)}
          </Link>
        ),
        90
      );
    }

    items.add(
      'replies',
      this.count('far fa-comment', app.translator.trans('datlechin-discussion-overview.forum.overview.replies_label'), replyCount),
      80
    );

    // Only sent by michaelbelgium/flarum-discussion-views, to users who may see it.
    const viewCount = discussion.attribute<number | undefined>('viewCount');

    if (typeof viewCount === 'number') {
      items.add('views', this.count('far fa-eye', app.translator.trans('datlechin-discussion-overview.forum.overview.views_label'), viewCount), 70);
    }

    // Only sent by flarum/likes.
    const firstPost = discussion.firstPost();
    const likesCount = firstPost ? firstPost.attribute<number | undefined>('likesCount') : undefined;

    if (typeof likesCount === 'number') {
      items.add(
        'likes',
        this.count('far fa-thumbs-up', app.translator.trans('datlechin-discussion-overview.forum.overview.likes_label'), likesCount),
        60
      );
    }

    return items;
  }

  participants(): Mithril.Children {
    const discussion = this.attrs.discussion;
    const users = (discussion.participants() || []).filter((user): user is User => !!user);

    if (users.length === 0) return null;

    return (
      <div className="DiscussionOverview-participants">
        <div className="DiscussionOverview-participants-avatars">
          {users.map((user) => (
            <Tooltip key={user.id()} text={user.displayName()}>
              <Link href={app.route.user(user)} className="DiscussionOverview-participants-avatar">
                <Avatar user={user} />
              </Link>
            </Tooltip>
          ))}
        </div>
        <span className="DiscussionOverview-participants-count">
          {app.translator.trans('datlechin-discussion-overview.forum.overview.participants_text', {
            count: discussion.visibleParticipantCount(),
          })}
        </span>
      </div>
    );
  }

  protected stat(icon: string, label: Mithril.Children, value: Mithril.Children): Mithril.Children {
    return (
      <div className="DiscussionOverview-stat">
        <Icon name={icon} />
        <div className="DiscussionOverview-stat-content">
          <span className="DiscussionOverview-stat-label">{label}</span>
          <span className="DiscussionOverview-stat-value">{value}</span>
        </div>
      </div>
    );
  }

  protected count(icon: string, label: Mithril.Children, value: number): Mithril.Children {
    return (
      <div className="DiscussionOverview-stat">
        <Icon name={icon} />
        <div className="DiscussionOverview-stat-content">
          <span className="DiscussionOverview-stat-value DiscussionOverview-stat-value--number">{abbreviateNumber(value)}</span>
          <span className="DiscussionOverview-stat-label">{label}</span>
        </div>
      </div>
    );
  }
}
