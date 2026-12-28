import Component, { ComponentAttrs } from 'flarum/common/Component';
import Stream from 'flarum/common/utils/Stream';
import type Mithril from 'mithril';
export interface Tag {
    id: () => string | number;
    name: () => string;
    icon: () => string | null;
    color: () => string | null;
    position: () => number | null | undefined;
    isChild: () => boolean;
    parent: () => Tag | null;
}
export interface InlineTagSelectorAttrs extends ComponentAttrs {
    tags?: Tag[];
    selectedIds: Stream<number[]>;
    excludedIds?: Stream<number[]>;
    onchange?: (selectedIds: number[], excludedIds: number[]) => void;
}
export default class InlineTagSelector extends Component<InlineTagSelectorAttrs> {
    selectedIds: Stream<number[]>;
    oninit(vnode: Mithril.Vnode<InlineTagSelectorAttrs, this>): void;
    private normalizeIds;
    private getTagStateFromSets;
    view(): Mithril.Children;
    renderTag(tag: Tag, children: Tag[], selectedSet: Set<number>, excludedSet: Set<number>): Mithril.Children;
    cycleTag(id: number): void;
    toggleTag(id: number, checked: boolean): void;
}
