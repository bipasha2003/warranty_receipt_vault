<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GeminiReceiptParser implements ReceiptParser
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly string $prompt,
    ) {}

    public function parse(string $contents, string $mimeType): array
    {
        // The key goes in a header: a key in the URL ends up in logs.
        $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
            ->timeout(60)
            ->post("{$this->baseUrl}/models/{$this->model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $this->prompt]]],
                'contents' => [[
                    'role' => 'user',
                    'parts' => [['inlineData' => ['mimeType' => $mimeType, 'data' => base64_encode($contents)]]],
                ]],
                'generationConfig' => [
                    'maxOutputTokens' => 8000,
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => ReceiptSchema::schema(),
                ],
            ]);

        if ($response->failed()) {
            throw new AiParsingException(
                "Gemini request failed with status {$response->status()}: ".Str::limit((string) $response->json('error.message'), 200),
                retryable: $response->serverError() || $response->tooManyRequests(),
            );
        }

        $data = json_decode((string) $response->json('candidates.0.content.parts.0.text'), true);

        return is_array($data) ? $data : throw new AiParsingException('Gemini returned no usable data.');
    }
}
