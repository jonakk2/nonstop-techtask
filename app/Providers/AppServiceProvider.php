<?php

namespace App\Providers;

use App\Services\Ai\ClaudeExtractor;
use App\Services\Ai\OpenAiExtractor;
use App\Services\Ai\ProfileExtractor;
use Illuminate\Http\Client\Factory as HttpClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Resolve the ProfileExtractor implementation from config('ai.provider').
        $this->app->bind(ProfileExtractor::class, function ($app) {
            $http = $app->make(HttpClient::class);
            $provider = config('ai.provider');

            return match ($provider) {
                'claude' => new ClaudeExtractor(
                    $http,
                    (string) config('ai.claude.key'),
                    (string) config('ai.claude.model'),
                    (string) config('ai.claude.base_url'),
                ),
                'openai' => new OpenAiExtractor(
                    $http,
                    (string) config('ai.openai.key'),
                    (string) config('ai.openai.model'),
                    (string) config('ai.openai.base_url'),
                ),
                default => throw new \InvalidArgumentException("Unknown AI provider [{$provider}]."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
