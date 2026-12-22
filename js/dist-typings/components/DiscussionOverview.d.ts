import Component, { type ComponentAttrs } from 'flarum/common/Component';
import ItemList from 'flarum/common/utils/ItemList';
import type Discussion from 'flarum/common/models/Discussion';
import type Mithril from 'mithril';
export interface IDiscussionOverviewAttrs extends ComponentAttrs {
    discussion: Discussion;
}
export default class DiscussionOverview extends Component<IDiscussionOverviewAttrs> {
    view(): JSX.Element;
    statItems(): ItemList<Mithril.Children>;
    participants(): Mithril.Children;
    protected stat(icon: string, label: Mithril.Children, value: Mithril.Children): Mithril.Children;
    protected count(icon: string, labelKey: string, value: number): Mithril.Children;
}
