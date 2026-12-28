/*
 * This file is part of huoxin/filter-rule-manager.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import Component, { ComponentAttrs } from 'flarum/common/Component';
import app from 'flarum/admin/app';
import icon from 'flarum/common/helpers/icon';
import classList from 'flarum/common/utils/classList';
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

type TagSelectionState = 'neutral' | 'included' | 'excluded';

export default class InlineTagSelector extends Component<InlineTagSelectorAttrs> {
  tags: Tag[] = [];
  selectedIds!: Stream<number[]>;

  oninit(vnode: Mithril.Vnode<InlineTagSelectorAttrs, this>) {
    super.oninit(vnode);
    this.tags = this.attrs.tags || [];
    this.selectedIds = this.attrs.selectedIds;
  }

  private normalizeIds(ids: (string | number)[] | null | undefined): number[] {
    return (ids || []).map((id) => parseInt(String(id), 10)).filter((id) => !Number.isNaN(id));
  }

  private getTagState(id: number): TagSelectionState {
    const selected = this.normalizeIds(this.selectedIds());
    if (selected.includes(id)) return 'included';

    if (this.attrs.excludedIds) {
      const excluded = this.normalizeIds(this.attrs.excludedIds());
      if (excluded.includes(id)) return 'excluded';
    }

    return 'neutral';
  }

  view(): Mithril.Children {
    const tags = this.attrs.tags || [];
    const primaryTags = tags
      .filter((t) => t.position() !== null && t.position() !== undefined && !t.isChild())
      .sort((a, b) => (a.position() || 0) - (b.position() || 0));
    const secondaryTags = tags.filter((t) => t.position() === null || t.position() === undefined).sort((a, b) => a.name().localeCompare(b.name()));
    const childTags = tags.filter((t) => t.isChild());

    return (
      <div className="FilterRuleManager-InlineTagSelector">
        {primaryTags.length > 0 && (
          <div className="FilterRuleManager-InlineTagSelector-group">
            <label className="FilterRuleManager-InlineTagSelector-groupLabel">
              {app.translator.trans('huoxin-filter-rule-manager.admin.ruleset_primary_tags')}
            </label>
            <div className="FilterRuleManager-InlineTagSelector-list">
              {primaryTags.map((tag) =>
                this.renderTag(
                  tag,
                  childTags.filter((c) => c.parent() === tag)
                )
              )}
            </div>
          </div>
        )}
        {secondaryTags.length > 0 && (
          <div className="FilterRuleManager-InlineTagSelector-group">
            <label className="FilterRuleManager-InlineTagSelector-groupLabel">
              {app.translator.trans('huoxin-filter-rule-manager.admin.ruleset_secondary_tags')}
            </label>
            <div className="FilterRuleManager-InlineTagSelector-list">{secondaryTags.map((tag) => this.renderTag(tag, []))}</div>
          </div>
        )}
      </div>
    );
  }

  renderTag(tag: Tag, children: Tag[]): Mithril.Children {
    const id = parseInt(String(tag.id()), 10);
    const isTriState = Boolean(this.attrs.excludedIds);
    const state = this.getTagState(id);

    return (
      <div className="FilterRuleManager-InlineTagSelector-itemContainer" key={id}>
        {isTriState ? (
          <button
            type="button"
            className={classList('FilterRuleManager-InlineTagSelector-item', {
              active: state === 'included',
              'is-included': state === 'included',
              'is-excluded': state === 'excluded',
            })}
            role="checkbox"
            aria-checked={state === 'included' ? 'true' : state === 'excluded' ? 'mixed' : 'false'}
            onclick={() => this.cycleTag(id)}
          >
            <span
              className={classList('FilterRuleManager-InlineTagSelector-triStateBox', {
                'is-included': state === 'included',
                'is-excluded': state === 'excluded',
              })}
              aria-hidden="true"
            >
              {state === 'included' ? icon('fas fa-check') : state === 'excluded' ? icon('fas fa-times') : null}
            </span>
            <span className="FilterRuleManager-InlineTagSelector-icon" style={{ backgroundColor: tag.color() }}>
              {tag.icon() && icon(tag.icon() as string)}
            </span>
            <span className="FilterRuleManager-InlineTagSelector-name">{tag.name()}</span>
          </button>
        ) : (
          <label className={classList('FilterRuleManager-InlineTagSelector-item', { active: state === 'included' })}>
            <input
              type="checkbox"
              checked={state === 'included'}
              onchange={(e: Event) => this.toggleTag(id, (e.target as HTMLInputElement).checked)}
            />
            <span className="FilterRuleManager-InlineTagSelector-icon" style={{ backgroundColor: tag.color() }}>
              {tag.icon() && icon(tag.icon() as string)}
            </span>
            <span className="FilterRuleManager-InlineTagSelector-name">{tag.name()}</span>
          </label>
        )}
        {children && children.length > 0 && (
          <div className="FilterRuleManager-InlineTagSelector-children">{children.map((child) => this.renderTag(child, []))}</div>
        )}
      </div>
    );
  }

  cycleTag(id: number) {
    let selected = this.normalizeIds(this.selectedIds());
    let excluded = this.normalizeIds(this.attrs.excludedIds ? this.attrs.excludedIds() : []);
    const state = this.getTagState(id);

    if (state === 'neutral') {
      if (!selected.includes(id)) selected.push(id);
      excluded = excluded.filter((i) => i !== id);
    } else if (state === 'included') {
      selected = selected.filter((i) => i !== id);
      if (!excluded.includes(id)) excluded.push(id);
    } else {
      excluded = excluded.filter((i) => i !== id);
    }

    this.selectedIds(selected);
    if (this.attrs.excludedIds) {
      this.attrs.excludedIds(excluded);
    }
    this.attrs.onchange?.(selected, excluded);
  }

  toggleTag(id: number, checked: boolean) {
    let ids = this.normalizeIds(this.selectedIds());
    if (checked) {
      if (!ids.includes(id)) ids.push(id);
    } else {
      ids = ids.filter((i: number) => i !== id);
    }
    this.selectedIds(ids);
    this.attrs.onchange?.(ids, []);
  }
}
