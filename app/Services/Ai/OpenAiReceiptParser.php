<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OpenAiReceiptParser implements ReceiptParser
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly string $prompt,
    ) {}

    public function parse(string $contents, string $mimeType): array
    {
        $dataUrl = "data:{$mimeType};base64,".base64_encode($contents);

        $file = $mimeType === 'application/pdf'
            ? ['type' => 'file', 'file' => ['filename' => 'receipt.pdf', 'file_data' => $dataUrl]]
            : ['type' => 'image_url', 'image_url' => ['url' => $dataUrl, 'detail' => 'high']];

        $response = Http::withToken($this->apiKey)
            ->timeout(60)
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $this->prompt],
                    ['role' => 'user', 'content' => [$file]],
                ],
                'max_completion_tokens' => 8000,
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => ReceiptSchema::schema()],
                ],
            ]);

        if ($response->failed()) {
            throw new AiParsingException(
                "OpenAI request failed with status {$response->status()}: ".Str::limit((string) $response->json('error.message'), 200),
                retryable: $response->serverError() || $response->tooManyRequests(),
            );
        }

        $data = json_decode((string) $response->json('choices.0.message.content'), true);

        return is_array($data) ? $data : throw new AiParsingException('OpenAI returned no usable data.');
    }
}
