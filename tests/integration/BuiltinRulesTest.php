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

class BuiltinRulesTest extends FilterTestCase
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
                ['id' => 2, 'title' => 'Gaming RPG Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 1, 'first_post_id' => 2, 'comment_count' => 1, 'is_approved' => 1],
                ['id' => 3, 'title' => 'Gaming Trading Discussion', 'created_at' => Carbon::now()->toDateTimeString(), 'user_id' => 1, 'first_post_id' => 3, 'comment_count' => 1, 'is_approved' => 1],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
                ['discussion_id' => 2, 'tag_id' => 2],
                ['discussion_id' => 2, 'tag_id' => 3],
                ['discussion_id' => 3, 'tag_id' => 2],
                ['discussion_id' => 3, 'tag_id' => 4],
            ],
            'posts' => [
                ['id' => 2, 'discussion_id' => 2, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->toDateTimeString()],
                ['id' => 3, 'discussion_id' => 3, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>First post</p></t>', 'is_approved' => 1, 'number' => 1, 'created_at' => Carbon::now()->toDateTimeString()],
            ],
            'filter_rulesets' => [
                [
                    'id' => 1,
                    'name' => 'Word Count Max 5',
                    'priority' => 0,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'word_count', 'operator' => 'EQUALS', 'value' => ['max' => 5]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'global',
                    'message' => 'Post exceeds max word count of 5',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 2,
                    'name' => 'Group 4 Only Block',
                    'priority' => 1,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'group', 'operator' => 'EQUALS', 'value' => ['groupIds' => [4]]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'global',
                    'message' => 'Blocked for Moderators only',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 3,
                    'name' => 'Positive Tag AST Block',
                    'priority' => 2,
                    'compiled_ast' => json_encode([
                        'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'tag', 'operator' => 'EQUALS', 'value' => ['tagIds' => [3]]
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'global',
                    'message' => 'Blocked by tag: {{matched_tag}}',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ],
                [
                    'id' => 4,
                    'name' => 'No Trading Outside Trading Tag',
                    'priority' => 3,
                    'compiled_ast' => json_encode([
                        'type' => 'logical',
                        'operator' => 'AND',
                        'left' => [
                            'type' => 'not',
                            'node' => [
                                'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'tag', 'operator' => 'EQUALS', 'value' => ['tagIds' => [4]]
                            ],
                        ],
                        'right' => [
                            'type' => 'rule', 'provider' => 'builtin', 'ruleType' => 'contains_word', 'operator' => 'EQUALS', 'value' => ['words' => ['wtsitem']]
                        ],
                    ]),
                    'intervention_type' => 'block',
                    'display_mode' => 'banner',
                    'scope_type' => 'global',
                    'message' => 'Trading is only allowed in Trading tag',
                    'is_active' => 1,
                    'auto_flag' => 0,
                    'require_approval' => 0,
                    'created_at' => Carbon::now()->toDateTimeString(),
                    'updated_at' => Carbon::now()->toDateTimeString()
                ]
            ],
            'group_user' => [
                ['user_id' => 3, 'group_id' => 4] // Make User 3 a Moderator (Group 4)
            ]
        ]);
    }

    /** @test */
    public function word_count_blocks_posts_correctly()
    {
        // 5 words -> Should pass
        $response = $this->submitReply('One two three four five.', 2);
        $this->assertEquals(201, $response->getStatusCode(), 'Should allow post with 5 words');

        // 6 words -> Should block
        // Use user 5 to avoid Flarum's floodgate rate limiting (429) for consecutive posts
        $response2 = $this->submitReply('One two three four five six.', 5);
        $this->assertEquals(422, $response2->getStatusCode(), 'Should block post with 6 words');

        $body = json_decode($response2->getBody()->getContents(), true);
        $this->assertEquals('Post exceeds max word count of 5', $body['errors'][0]['detail']);
    }

    /** @test */
    public function group_blocks_posts_correctly()
    {
        // Normal user (ID: 2) -> Not in group 4, should pass
        $response = $this->submitReply('This is a test post.', 2);
        $this->assertEquals(201, $response->getStatusCode(), 'Should allow post for normal user');

        // Moderator (ID: 3) -> Is in group 4, should block
        $response2 = $this->submitReply('This is a test post.', 3);
        $this->assertEquals(422, $response2->getStatusCode(), 'Should block post for moderator');

        $body = json_decode($response2->getBody()->getContents(), true);
        $this->assertEquals('Blocked for Moderators only', $body['errors'][0]['detail']);
    }

    /** @test */
    public function tag_rule_blocks_matching_tags_and_supports_not_combination()
    {
        // Positive builtin.tag: Discussion 2 (RPG) blocked with matched_tag interpolated
        $responseRpg = $this->submitReply('Hello RPG!', 2, 2);
        $this->assertEquals(422, $responseRpg->getStatusCode());
        $bodyRpg = json_decode($responseRpg->getBody()->getContents(), true);
        $this->assertEquals('Blocked by tag: RPG', $bodyRpg['errors'][0]['detail']);

        // Discussion 1 (General) with wtsitem -> NOT builtin.tag([4]) AND contains_word(['wtsitem']) -> blocked
        $responseGeneralTrade = $this->submitReply('Trying wtsitem in General.', 4, 1);
        $this->assertEquals(422, $responseGeneralTrade->getStatusCode());
        $bodyGeneral = json_decode($responseGeneralTrade->getBody()->getContents(), true);
        $this->assertEquals('Trading is only allowed in Trading tag', $bodyGeneral['errors'][0]['detail']);

        // Discussion 3 (Gaming + Trading) with wtsitem -> allowed because it has Trading tag (4)
        $responseTrading = $this->submitReply('Valid wtsitem in Trading.', 5, 3);
        $this->assertEquals(201, $responseTrading->getStatusCode());
    }
}
