import Component, { ComponentAttrs } from 'flarum/common/Component';
import Stream from 'flarum/common/utils/Stream';
import type Mithril from 'mithril';
export interface TagListConfigAttrs extends ComponentAttrs {
    config?: Record<string, unknown>;
    type: string;
    onchange: (newConfig: Record<string, unknown>) => void;
}
/**
 * Config UI for the builtin `tag` rule type.
 *
 * Rule config shape: { tagIds: number[] }
 */
export default class TagListConfig extends Component<TagListConfigAttrs> {
    tagIds: Stream<number[]>;
    tagsLoading: boolean;
    oninit(vnode: Mithril.Vnode<TagListConfigAttrs, this>): void;
    view(): Mithril.Children;
}
