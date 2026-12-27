<?php

namespace Tests\Feature;

use App\Services\Ai\AiParsingException;
use App\Services\Ai\ReceiptParser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReceiptParserTest extends TestCase
{
    private function parser(string $provider): ReceiptParser
    {
        config(['ai.provider' => $provider, 'ai.api_key' => 'secret-key']);

        return app(ReceiptParser::class);
    }

    public function test_openai_request_and_response(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => '{"store_name":"Croma"}']]]])]);

        $this->assertSame(['store_name' => 'Croma'], $this->parser('openai')->parse('img', 'image/png'));
        $this->parser('openai')->parse('pdf', 'application/pdf');

        Http::assertSent(fn (Request $request): bool => $request['messages'][1]['content'][0]['type'] === 'image_url'
            && $request['response_format']['json_schema']['strict'] === true
            && $request->hasHeader('Authorization', 'Bearer secret-key'));
        Http::assertSent(fn (Request $request): bool => ($request['messages'][1]['content'][0]['file']['file_data'] ?? null) === 'data:application/pdf;base64,'.base64_encode('pdf'));
    }

    public function test_gemini_keeps_the_key_out_of_the_url(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"store_name":"Croma"}']]]]]])]);

        $this->assertSame(['store_name' => 'Croma'], $this->parser('gemini')->parse('pdf', 'application/pdf'));

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('x-goog-api-key', 'secret-key')
            && ! str_contains($request->url(), 'secret-key')
            && $request['contents'][0]['parts'][0]['inlineData']['mimeType'] === 'application/pdf');
    }

    #[DataProvider('errors')]
    public function test_only_temporary_errors_are_retried(string $provider, int $status, bool $retryable): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'nope']], $status)]);

        try {
            $this->parser($provider)->parse('img', 'image/png');
            $this->fail('Expected an exception.');
        } catch (AiParsingException $e) {
            $this->assertSame($retryable, $e->retryable);
        }
    }

    public static function errors(): array
    {
        return [
            ['openai', 401, false], ['openai', 429, true], ['openai', 503, true],
            ['gemini', 400, false], ['gemini', 429, true], ['gemini', 500, true],
        ];
    }

    public function test_unusable_output_is_an_error(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => null]]]])]);

        $this->expectException(AiParsingException::class);
        $this->parser('openai')->parse('img', 'image/png');
    }
}
