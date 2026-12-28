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

use Huoxin\FilterRuleManager\Model\Ruleset;

class CreateRulesetTest extends FilterTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    /** @test */
    public function can_create_valid_ruleset_and_compiles_ast()
    {
        $response = $this->send(
            $this->request('POST', '/api/filter-rule-rulesets', [
                'authenticatedAs' => 1, // Admin
                'json' => [
                    'data' => [
                        'type' => 'filter-rule-rulesets',
                        'attributes' => [
                            'name' => 'Test API Ruleset',
                            'expression' => 'builtin.contains_word eq {"words": ["aaa"]}',
                            'interventionType' => 'info',
                            'displayMode' => 'banner',
                            'message' => 'Matched {{matched_word}}',
                            'flagMessage' => '',
                            'evaluateAllRules' => false,
                            'isActive' => true,
                            'scopeType' => 'global'
                        ]
                    ]
                ]
            ])
        );

        $this->assertEquals(201, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);

        $this->assertArrayHasKey('data', $body);
        $this->assertEquals('Test API Ruleset', $body['data']['attributes']['name']);

        $rulesetId = $body['data']['id'];

        $ruleset = Ruleset::find($rulesetId);
        $this->assertNotNull($ruleset);
        $this->assertEquals('builtin.contains_word eq {"words": ["aaa"]}', $ruleset->expression);
        $this->assertIsArray($ruleset->compiled_ast);
        $this->assertNotEmpty($ruleset->compiled_ast);

        // Assert priority is incremented correctly
        $this->assertEquals(10, $ruleset->priority);
    }

    /** @test */
    public function invalid_expression_syntax_returns_422()
    {
        $response = $this->send(
            $this->request('POST', '/api/filter-rule-rulesets', [
                'authenticatedAs' => 1, // Admin
                'json' => [
                    'data' => [
                        'type' => 'filter-rule-rulesets',
                        'attributes' => [
                            'name' => 'Bad Syntax Ruleset',
                            'expression' => 'builtin.contains_word eq {', // Missing closing bracket!
                            'interventionType' => 'info',
                            'displayMode' => 'banner',
                            'isActive' => true,
                            'scopeType' => 'global'
                        ]
                    ]
                ]
            ])
        );

        // Flarum global exception handler converts ValidationException to 422
        $this->assertEquals(422, $response->getStatusCode());

        $body = json_decode($response->getBody()->getContents(), true);
        $this->assertArrayHasKey('errors', $body);

        // Assert the error points to the expression field
        $error = $body['errors'][0];
        $this->assertEquals('422', $error['status']);
        $this->assertStringContainsString('expression', $error['source']['pointer']);
    }

    /** @test */
    public function normal_users_cannot_create_rulesets()
    {
        $response = $this->send(
            $this->request('POST', '/api/filter-rule-rulesets', [
                'authenticatedAs' => 2, // Normal User
                'json' => [
                    'data' => [
                        'type' => 'filter-rule-rulesets',
                        'attributes' => [
                            'name' => 'Sneaky Ruleset',
                            'expression' => 'builtin.contains_word eq {"words": ["aaa"]}',
                            'interventionType' => 'info',
                            'displayMode' => 'banner',
                            'isActive' => true,
                            'scopeType' => 'global'
                        ]
                    ]
                ]
            ])
        );

        // Should be forbidden or unauthorized depending on how Flarum returns it (usually 403)
        $this->assertEquals(403, $response->getStatusCode());
    }

    /** @test */
    public function can_create_and_update_tag_ruleset_with_excluded_tags()
    {
        $createResponse = $this->send(
            $this->request('POST', '/api/filter-rule-rulesets', [
                'authenticatedAs' => 1,
                'json' => [
                    'data' => [
                        'type' => 'filter-rule-rulesets',
                        'attributes' => [
                            'name' => 'Tag Exclude Ruleset',
                            'expression' => 'builtin.contains_word eq {"words": ["trade"]}',
                            'interventionType' => 'warning',
                            'displayMode' => 'banner',
                            'message' => 'No trading',
                            'isActive' => true,
                            'scopeType' => 'tag',
                            'scopeTagIds' => [1],
                            'scopeExcludeTagIds' => [2],
                        ]
                    ]
                ]
            ])
        );

        $this->assertEquals(201, $createResponse->getStatusCode());
        $createdBody = json_decode($createResponse->getBody()->getContents(), true);
        $rulesetId = $createdBody['data']['id'];

        $this->assertEquals([1], $createdBody['data']['attributes']['scopeTagIds']);
        $this->assertEquals([2], $createdBody['data']['attributes']['scopeExcludeTagIds']);

        $updateResponse = $this->send(
            $this->request('PATCH', "/api/filter-rule-rulesets/{$rulesetId}", [
                'authenticatedAs' => 1,
                'json' => [
                    'data' => [
                        'type' => 'filter-rule-rulesets',
                        'id' => $rulesetId,
                        'attributes' => [
                            'scopeTagIds' => [],
                            'scopeExcludeTagIds' => [2],
                        ]
                    ]
                ]
            ])
        );

        $this->assertEquals(200, $updateResponse->getStatusCode());
        $updatedBody = json_decode($updateResponse->getBody()->getContents(), true);

        $this->assertEquals([], $updatedBody['data']['attributes']['scopeTagIds']);
        $this->assertEquals([2], $updatedBody['data']['attributes']['scopeExcludeTagIds']);

        $ruleset = Ruleset::find($rulesetId);
        $this->assertNull($ruleset->scope_tag_ids);
        $this->assertEquals([2], $ruleset->scope_exclude_tag_ids);
    }
}
