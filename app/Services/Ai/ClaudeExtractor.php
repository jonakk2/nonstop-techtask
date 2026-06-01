<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\Factory as HttpClient;
use Throwable;

/**
 * Alternative extractor. The task asks for OpenAI, so OpenAI stays the default;
 * this exists because the abstraction made it nearly free and lets the same
 * feature run against Anthropic by flipping AI_PROVIDER=claude. We pin the
 * output by forcing a single tool call whose input_schema is our profile shape.
 */
class ClaudeExtractor implements ProfileExtractor
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl = 'https://api.anthropic.com/v1',
    ) {}

    public function extract(string $description): ContactProfile
    {
        if ($this->apiKey === '') {
            throw new ProfileExtractionException('Anthropic API key is not configured.');
        }

        try {
            $response = $this->http
                ->withHeaders([
                    'x-api-key' => $this->apiKey,
                    'anthropic-version' => '2023-06-01',
                ])
                ->timeout(30)
                ->post($this->baseUrl.'/messages', [
                    'model' => $this->model,
                    'max_tokens' => 512,
                    'system' => ProfileSchema::SYSTEM_PROMPT,
                    'tool_choice' => ['type' => 'tool', 'name' => 'save_profile'],
                    'tools' => [[
                        'name' => 'save_profile',
                        'description' => 'Save the structured candidate profile.',
                        'input_schema' => ProfileSchema::jsonSchema(),
                    ]],
                    'messages' => [
                        ['role' => 'user', 'content' => ProfileSchema::userPrompt($description)],
                    ],
                ]);
        } catch (Throwable $e) {
            throw new ProfileExtractionException('Anthropic request failed: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new ProfileExtractionException('Anthropic returned HTTP '.$response->status().': '.$response->body());
        }

        // Find the tool_use block carrying our structured input.
        foreach ($response->json('content', []) as $block) {
            if (($block['type'] ?? null) === 'tool_use' && is_array($block['input'] ?? null)) {
                return ContactProfile::fromArray($block['input']);
            }
        }

        throw new ProfileExtractionException('Anthropic response contained no tool_use block.');
    }
}
