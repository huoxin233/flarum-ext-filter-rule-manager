<?php

/*
 * This file is part of huoxin/filter-rule-manager.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\FilterRuleManager\Tests\integration;

use Carbon\Carbon;

class ScopeTest extends FilterTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareDatabase([
            'tags' => [
                ['id' => 3, 'name' => 'RPG', 'slug' => 'rpg', 'parent_id' => 2, 'position' => 0],
                ['id' => 4, 'name' => 'Trading', 'slug' => 'trading', 'parent_id' => 2, 'position' => 1],
            ],
            'discussions' => [
                // Private discussion (for User 3)
                ['id' => 2, 'title' => 'Private Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 3, 'first_post_id' => 2, 'comment_count' => 1, 'is_private' => 1],
                // Normal discussion with Gaming tag
                ['id' => 3, 'title' => 'Gaming Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 1, 'first_post_id' => 3, 'comment_count' => 1, 'is_private' => 0],
                // Private discussion (for User 2)
                ['id' => 4, 'title' => 'Private Discussion 2', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 2, 'first_post_id' => 4, 'comment_count' => 1, 'is_private' => 1],
                // Normal discussion with Gaming + RPG child tag
                ['id' => 5, 'title' => 'Gaming RPG Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 1, 'first_post_id' => 5, 'comment_count' => 1, 'is_private' => 0],
                // Normal discussion with Gaming + Trading child tag
                ['id' => 6, 'title' => 'Gaming Trading Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 1, 'first_post_id' => 6, 'comment_count' => 1, 'is_private' => 0],
                // Normal discussion with Gaming + RPG + Trading child tags
                ['id' => 7, 'title' => 'Gaming Multi Tag Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 1, 'first_post_id' => 7, 'comment_count' => 1, 'is_private' => 0],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
                ['discussion_id' => 3, 'tag_id' => 2],
                ['discussion_id' => 5, 'tag_id' => 2],
                ['discussion_id' => 5, 'tag_id' => 3],
                ['discussion_id' => 6, 'tag_id' => 2],
                ['discussion_id' => 6, 'tag_id' => 4],
                ['discussion_id' => 7, 'tag_id' => 2],
                ['discussion_id' => 7, 'tag_id' => 3],
                ['discussion_id' => 7, 'tag_id' => 4],
            ],
            'posts' => [
                ['id' => 2, 'discussion_id' => 2, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->subMinutes(5)->toDateTimeString()],
                ['id' => 3, 'discussion_id' => 3, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->subMinutes(5)->toDateTimeString()],
                ['id' => 4, 'discussion_id' => 4, 'user_id' => 4, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->subMinutes(5)->toDateTimeString()],
                ['id' => 5, 'discussion_id' => 5, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->subMinutes(5)->toDateTimeString()],
                ['id' => 6, 'discussion_id' => 6, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->subMinutes(5)->toDateTimeString()],
                ['id' => 7, 'discussion_id' => 7, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->subMinutes(5)->toDateTimeString()],
            ],
            'recipients' => [
                ['id' => 1, 'discussion_id' => 2, 'user_id' => 3, 'group_id' => null],
                ['id' => 2, 'discussion_id' => 4, 'user_id' => 2, 'group_id' => null],
            ],
            'filter_rulesets' => [
                [
                    'id' => 1,
                    'name' => 'Private Only Ruleset',
                    'priority' => 0,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['secret']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'private_post',
                    'message' => 'Blocked by Private',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 2,
                    'name' => 'Normal Only Ruleset',
                    'priority' => 1,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['publicword']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'normal_post',
                    'message' => 'Blocked by Normal',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 3,
                    'name' => 'Tag Scoped Ruleset',
                    'priority' => 2,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['gameword']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'tag',
                    'scope_tag_ids' => json_encode(['2']), // Tag ID 2 (Gaming)
                    'message' => 'Blocked by Tag',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 4,
                    'name' => 'Discussion Start Only Ruleset',
                    'priority' => 3,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['novpn']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'global',
                    'post_context' => 'discussion_start',
                    'message' => 'Blocked by Discussion Start',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 5,
                    'name' => 'Reply Only Ruleset',
                    'priority' => 4,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['noreplyword']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'global',
                    'post_context' => 'reply',
                    'message' => 'Blocked by Reply',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 6,
                    'name' => 'Gaming Except Trading Ruleset',
                    'priority' => 5,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['parentexcludeword']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'tag',
                    'scope_tag_ids' => json_encode([2]), // Gaming
                    'scope_exclude_tag_ids' => json_encode([4]), // Trading
                    'message' => 'Blocked by Parent Include Child Exclude',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 7,
                    'name' => 'All Except Trading Ruleset',
                    'priority' => 6,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['excludeonlyword']]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'tag',
                    'scope_tag_ids' => null,
                    'scope_exclude_tag_ids' => json_encode([4]), // Trading
                    'message' => 'Blocked by Exclude Only',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ]
            ]
        ]);
    }

    /**
     * @test
     */
    public function private_ruleset_only_triggers_on_private_discussions()
    {
        // Normal discussion (ID 1) bypasses private rule
        $response = $this->submitReply('This has secret word.', 2, 1);
        $this->assertEquals(201, $response->getStatusCode());

        // Private discussion (ID 2) gets blocked
        $response = $this->submitReply('This has secret word.', 3, 2);
        $this->assertEquals(422, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $this->assertEquals('Blocked by Private', $body['errors'][0]['detail']);
    }

    /**
     * @test
     */
    public function normal_ruleset_only_triggers_on_normal_discussions()
    {
        // Private discussion (ID 4) bypasses normal rule
        $response = $this->submitReply('This has publicword.', 2, 4);
        $this->assertEquals(201, $response->getStatusCode());

        // Normal discussion (ID 1) gets blocked
        $response = $this->submitReply('This has publicword.', 3, 1);
        $this->assertEquals(422, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $this->assertEquals('Blocked by Normal', $body['errors'][0]['detail']);
    }

    /**
     * @test
     */
    public function tag_ruleset_only_triggers_on_specific_tags()
    {
        // Discussion 1 (General tag) bypasses Gaming tag rule
        $response = $this->submitReply('This has gameword.', 2, 1);
        $this->assertEquals(201, $response->getStatusCode());

        // Discussion 3 (Gaming tag) gets blocked
        $response = $this->submitReply('This has gameword.', 3, 3);
        $this->assertEquals(422, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $this->assertEquals('Blocked by Tag', $body['errors'][0]['detail']);
    }

    /**
     * @test
     */
    public function discussion_start_ruleset_blocks_new_discussions_but_allows_replies()
    {
        // 1. Starting a new discussion with "novpn" gets blocked
        $response = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => 7,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'title' => 'New Discussion About VPN',
                            'content' => 'This discussion has novpn keyword.'
                        ],
                        'relationships' => [
                            'tags' => ['data' => [['type' => 'tags', 'id' => '1']]]
                        ]
                    ]
                ]
            ])
        );
        $this->assertEquals(422, $response->getStatusCode());
        $body = json_decode($response->getBody()->getContents(), true);
        $this->assertEquals('Blocked by Discussion Start', $body['errors'][0]['detail']);

        // 2. Submitting a reply in an existing discussion with "novpn" is permitted
        $replyResponse = $this->submitReply('This reply mentions novpn normally.', 8, 1);
        $this->assertEquals(201, $replyResponse->getStatusCode());
    }

    /**
     * @test
     */
    public function reply_ruleset_blocks_replies_but_allows_new_discussions()
    {
        // 1. Starting a new discussion with "noreplyword" is permitted
        $response = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => 5,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'title' => 'Allowed Discussion Title',
                            'content' => 'This discussion has noreplyword content.'
                        ],
                        'relationships' => [
                            'tags' => ['data' => [['type' => 'tags', 'id' => '1']]]
                        ]
                    ]
                ]
            ])
        );
        $this->assertEquals(201, $response->getStatusCode());

        // 2. Submitting a reply in an existing discussion with "noreplyword" gets blocked
        $replyResponse = $this->submitReply('This reply has noreplyword.', 6, 1);
        $this->assertEquals(422, $replyResponse->getStatusCode());
        $body = json_decode($replyResponse->getBody()->getContents(), true);
        $this->assertEquals('Blocked by Reply', $body['errors'][0]['detail']);
    }

    /**
     * @test
     */
    public function parent_include_with_child_exclude_respects_exclusions()
    {
        // Discussion 3 ([Gaming] parent only) -> blocked (prevents parent-only bypass)
        $resParentOnly = $this->submitReply('This has parentexcludeword.', 2, 3);
        $this->assertEquals(422, $resParentOnly->getStatusCode());

        // Discussion 5 ([Gaming, RPG]) -> blocked
        $resRpg = $this->submitReply('This has parentexcludeword.', 3, 5);
        $this->assertEquals(422, $resRpg->getStatusCode());

        // Discussion 6 ([Gaming, Trading]) -> allowed because Trading is excluded
        $resTrading = $this->submitReply('This has parentexcludeword.', 4, 6);
        $this->assertEquals(201, $resTrading->getStatusCode());

        // Discussion 7 ([Gaming, RPG, Trading]) -> allowed because Trading is excluded
        $resMulti = $this->submitReply('This has parentexcludeword.', 5, 7);
        $this->assertEquals(201, $resMulti->getStatusCode());

        // Discussion 1 ([General]) -> allowed because Gaming is not included
        $resGeneral = $this->submitReply('This has parentexcludeword.', 6, 1);
        $this->assertEquals(201, $resGeneral->getStatusCode());
    }

    /**
     * @test
     */
    public function exclude_only_tag_scope_applies_to_normal_discussions_and_skips_private()
    {
        // Discussion 1 ([General]) -> blocked
        $resGeneral = $this->submitReply('This has excludeonlyword.', 2, 1);
        $this->assertEquals(422, $resGeneral->getStatusCode());

        // Discussion 3 ([Gaming]) -> blocked
        $resGaming = $this->submitReply('This has excludeonlyword.', 4, 3);
        $this->assertEquals(422, $resGaming->getStatusCode());

        // Discussion 6 ([Gaming, Trading]) -> allowed
        $resTrading = $this->submitReply('This has excludeonlyword.', 5, 6);
        $this->assertEquals(201, $resTrading->getStatusCode());

        // Discussion 2 (Private discussion) -> allowed (exclude-only does not leak into private discussions)
        $resPrivate = $this->submitReply('This has excludeonlyword.', 3, 2);
        $this->assertEquals(201, $resPrivate->getStatusCode());
    }
}
