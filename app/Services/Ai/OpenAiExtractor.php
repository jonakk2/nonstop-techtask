<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\Factory as HttpClient;
use Throwable;

/**
 * Primary extractor (per task spec). Uses OpenAI Chat Completions with
 * Structured Outputs (response_format json_schema) so the model is forced to
 * return our exact shape instead of free-form text we'd have to defend against.
 */
class OpenAiExtractor implements ProfileExtractor
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl = 'https://api.openai.com/v1',
    ) {}

    public function extract(string $description): ContactProfile
    {
        if ($this->apiKey === '') {
            throw new ProfileExtractionException('OpenAI API key is not configured.');
        }

        try {
            $response = $this->http
                ->withToken($this->apiKey)
                ->timeout(30)
                ->post($this->baseUrl.'/chat/completions', [
                    'model' => $this->model,
                    'messages' => [
                        ['role' => 'system', 'content' => ProfileSchema::SYSTEM_PROMPT],
                        ['role' => 'user', 'content' => ProfileSchema::userPrompt($description)],
                    ],
                    'response_format' => [
                        'type' => 'json_schema',
                        'json_schema' => [
                            'name' => 'contact_profile',
                            'strict' => true,
                            'schema' => ProfileSchema::jsonSchema(),
                        ],
                    ],
                ]);
        } catch (Throwable $e) {
            throw new ProfileExtractionException('OpenAI request failed: '.$e->getMessage(), previous: $e);
        }

        if ($response->failed()) {
            throw new ProfileExtractionException('OpenAI returned HTTP '.$response->status().': '.$response->body());
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content)) {
            throw new ProfileExtractionException('OpenAI response had no message content.');
        }

        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw new ProfileExtractionException('OpenAI response content was not valid JSON.');
        }

        return ContactProfile::fromArray($decoded);
    }
}
