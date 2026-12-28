/*
 * This file is part of huoxin/filter-rule-manager.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import app from 'flarum/forum/app';
import filterEngine from '../../../common/FilterEngine';
import { AbstractBuiltinRule } from './AbstractBuiltinRule';

export default class TagRule extends AbstractBuiltinRule {
  name(): string {
    return 'tag';
  }

  evaluate(content: string, config: Record<string, unknown>): Record<string, string> | null {
    const tags = filterEngine.getComposerTags((app as any).composer);
    if (!tags || tags.length === 0) return null;

    let targetTags = config.tagIds || [];
    if (!Array.isArray(targetTags)) targetTags = [targetTags];

    const targets = (targetTags as unknown[]).map((id) => parseInt(String(id), 10)).filter((id) => !Number.isNaN(id) && id > 0);
    if (targets.length === 0) return null;

    const matched = tags.filter((t) => targets.includes(parseInt(String(t.id()), 10)));
    if (matched.length > 0) {
      const names = Array.from(new Set(matched.map((t) => (typeof t.name === 'function' && t.name() ? String(t.name()) : String(t.id())))));
      return { matched_tag: names.join(', ') };
    }

    return null;
  }
}
