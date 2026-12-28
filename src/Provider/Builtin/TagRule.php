<?php

/*
 * This file is part of huoxin/filter-rule-manager.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\FilterRuleManager\Provider\Builtin;

use Huoxin\FilterRuleManager\Model\EvaluationContext;
use Symfony\Contracts\Translation\TranslatorInterface;

class TagRule extends AbstractBuiltinRule
{
    public function name(): string
    {
        return 'tag';
    }

    public function label(TranslatorInterface $translator): string
    {
        return $translator->trans('huoxin-filter-rule-manager.admin.type_tag');
    }

    public function providedTokens(): array
    {
        return [
            ['name' => 'matched_tag', 'description' => 'huoxin-filter-rule-manager.admin.token_matched_tag_desc'],
        ];
    }

    public function evaluate(array $config, EvaluationContext $context): ?array
    {
        $discussion = $context->post?->discussion;
        if ($discussion === null) {
            return null;
        }

        /** @phpstan-ignore-next-line */
        $tags = $discussion->tags;
        if (! $tags) {
            return null;
        }

        $targetTags = $config['tagIds'] ?? [];
        if (! is_array($targetTags)) {
            $targetTags = [$targetTags];
        }

        $targetTags = array_values(array_filter(array_map('intval', $targetTags), fn (int $id) => $id > 0));
        if (empty($targetTags)) {
            return null;
        }

        $matched = [];
        foreach ($tags as $tag) {
            $tagId = (int) $tag->id;
            if (in_array($tagId, $targetTags, true)) {
                $matched[] = ! empty($tag->name) ? (string) $tag->name : (string) $tagId;
            }
        }

        if (! empty($matched)) {
            return ['matched_tag' => implode(', ', array_unique($matched))];
        }

        return null;
    }
}
