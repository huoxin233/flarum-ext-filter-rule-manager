/*
 * This file is part of huoxin/filter-rule-manager.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import app from 'flarum/admin/app';
import Component, { ComponentAttrs } from 'flarum/common/Component';
import Stream from 'flarum/common/utils/Stream';
import type Mithril from 'mithril';
import InlineTagSelector, { Tag } from '../InlineTagSelector';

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
  tagIds!: Stream<number[]>;
  tagsLoading: boolean = false;

  oninit(vnode: Mithril.Vnode<TagListConfigAttrs, this>) {
    super.oninit(vnode);

    const cfg = this.attrs.config || {};
    let initial: number[] = [];
    if (Array.isArray(cfg.tagIds)) {
      initial = cfg.tagIds.map((id: unknown) => parseInt(String(id), 10)).filter((id: number) => !Number.isNaN(id) && id > 0);
    }

    this.tagIds = Stream(initial);

    if (app.initializers.has('flarum-tags') && app.store.all('tags').length === 0) {
      this.tagsLoading = true;
      app.store
        .find('tags', { include: 'parent' })
        .then(() => {
          this.tagsLoading = false;
          m.redraw();
        })
        .catch(() => {
          this.tagsLoading = false;
          m.redraw();
        });
    }
  }

  view(): Mithril.Children {
    const hasTags = app.initializers.has('flarum-tags');
    const availableTags = hasTags ? ((app.store.all('tags') || []) as unknown as Tag[]) : [];
    const getTagsLabel = hasTags ? (window as Record<string, any>).flarum?.core?.compat?.['tags/common/helpers/tagsLabel'] : null;
    const selectedTags = availableTags.filter((t) => (this.tagIds() || []).includes(parseInt(String(t.id()), 10)));

    return (
      <div className="FilterRuleManager-ConfigForm">
        <div className="Form-group">
          <label>{app.translator.trans('huoxin-filter-rule-manager.admin.config_tags_label')}</label>
          <div className="helpText">{app.translator.trans('huoxin-filter-rule-manager.admin.config_tags_help')}</div>
          {hasTags ? (
            <div className="FilterRuleManager-RulesetEditor-tagsSelection">
              {selectedTags.length > 0 && getTagsLabel && (
                <div className="FilterRuleManager-RulesetEditor-tagsSelection-labels">{getTagsLabel(selectedTags)}</div>
              )}
              <InlineTagSelector
                tags={availableTags}
                selectedIds={this.tagIds}
                onchange={(ids: number[]) => {
                  this.attrs.onchange({ ...(this.attrs.config || {}), tagIds: ids });
                }}
              />
            </div>
          ) : (
            <span className="helpText">{app.translator.trans('huoxin-filter-rule-manager.admin.tags_extension_required')}</span>
          )}
        </div>
      </div>
    );
  }
}
