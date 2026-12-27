<?php

namespace App\Providers;

use App\Services\Ai\AiParsingException;
use App\Services\Ai\GeminiReceiptParser;
use App\Services\Ai\OpenAiReceiptParser;
use App\Services\Ai\ReceiptParser;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReceiptParser::class, function (): ReceiptParser {
            $provider = config('ai.provider');

            $class = match ($provider) {
                'openai' => OpenAiReceiptParser::class,
                'gemini' => GeminiReceiptParser::class,
                default => throw new AiParsingException("Unsupported AI provider: {$provider}", retryable: false),
            };

            return new $class(
                apiKey: (string) config('ai.api_key'),
                model: config("ai.models.{$provider}"),
                baseUrl: config("ai.{$provider}_base_url"),
                prompt: config('ai.prompt'),
            );
        });
    }

    public function boot(): void
    {
        // Surface N+1 queries and typos while developing, never in production.
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('uploads', fn (Request $request) => [
            Limit::perMinute(10)->by("minute:{$request->user()->id}"),
            Limit::perDay(config('ai.daily_upload_limit'))->by("day:{$request->user()->id}"),
        ]);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()->id ?? $request->ip()));
        RateLimiter::for('tokens', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
