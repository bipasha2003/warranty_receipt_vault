<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AiParsingService
{
    /**
     * Parse a receipt image and return structured data.
     *
     * @return array{store_name: ?string, item_name: ?string, price: ?float, purchase_date: ?string, warranty_months: ?int}
     * @throws \RuntimeException
     */
    public function parseReceipt(string $imagePath): array
    {
        $provider = config('ai.provider');
        $apiKey = config('ai.api_key');

        if (empty($apiKey)) {
            throw new \RuntimeException('AI API key is not configured. Set AI_API_KEY in your .env file.');
        }

        // Read image from storage and encode as base64
        $imageData = Storage::disk('local')->get($imagePath);
        if (! $imageData) {
            throw new \RuntimeException("Receipt image not found at path: {$imagePath}");
        }

        $base64Image = base64_encode($imageData);
        $mimeType = $this->detectMimeType($imagePath);

        return match ($provider) {
            'openai' => $this->parseWithOpenAi($base64Image, $mimeType, $apiKey),
            'gemini' => $this->parseWithGemini($base64Image, $mimeType, $apiKey),
            default => throw new \RuntimeException("Unsupported AI provider: {$provider}"),
        };
    }

    /**
     * Parse receipt using OpenAI's Vision API (GPT-4o).
     */
    private function parseWithOpenAi(string $base64Image, string $mimeType, string $apiKey): array
    {
        $model = config('ai.models.openai');
        $baseUrl = config('ai.openai_base_url');
        $prompt = config('ai.prompt');

        $response = Http::withToken($apiKey)
            ->timeout(60)
            ->post("{$baseUrl}/chat/completions", [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $prompt,
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mimeType};base64,{$base64Image}",
                                    'detail' => 'high',
                                ],
                            ],
                        ],
                    ],
                ],
                'max_tokens' => 500,
                'temperature' => 0.1,
            ]);

        if ($response->failed()) {
            Log::error('OpenAI API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('OpenAI API request failed: ' . $response->body());
        }

        $content = $response->json('choices.0.message.content');

        return $this->parseJsonResponse($content);
    }

    /**
     * Parse receipt using Google Gemini's Vision API.
     */
    private function parseWithGemini(string $base64Image, string $mimeType, string $apiKey): array
    {
        $model = config('ai.models.gemini');
        $baseUrl = config('ai.gemini_base_url');
        $prompt = config('ai.prompt');

        $response = Http::timeout(60)
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mimeType,
                                    'data' => $base64Image,
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'maxOutputTokens' => 500,
                ],
            ]);

        if ($response->failed()) {
            Log::error('Gemini API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException('Gemini API request failed: ' . $response->body());
        }

        $content = $response->json('candidates.0.content.parts.0.text');

        return $this->parseJsonResponse($content);
    }

    /**
     * Extract valid JSON from the AI response (handles markdown code fences).
     */
    private function parseJsonResponse(?string $content): array
    {
        if (empty($content)) {
            throw new \RuntimeException('AI returned an empty response.');
        }

        // Strip markdown code fences if present
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/i', '', $content);
        $content = preg_replace('/\s*```$/', '', $content);
        $content = trim($content);

        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('AI returned invalid JSON', ['content' => $content]);
            throw new \RuntimeException('AI response was not valid JSON: ' . json_last_error_msg());
        }

        // Normalize and validate the parsed data
        return [
            'store_name' => $this->sanitizeString($data['store_name'] ?? null),
            'item_name' => $this->sanitizeString($data['item_name'] ?? null),
            'price' => $this->sanitizePrice($data['price'] ?? null),
            'purchase_date' => $this->sanitizeDate($data['purchase_date'] ?? null),
            'warranty_months' => $this->sanitizeInt($data['warranty_months'] ?? null),
        ];
    }

    private function detectMimeType(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'heic' => 'image/heic',
            default => 'image/jpeg',
        };
    }

    private function sanitizeString(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return mb_substr(trim($value), 0, 255);
    }

    private function sanitizePrice(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $price = filter_var($value, FILTER_VALIDATE_FLOAT);

        return $price !== false && $price >= 0 ? round($price, 2) : null;
    }

    private function sanitizeDate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        try {
            $date = \Carbon\Carbon::parse($value);
            return $date->format('Y-m-d');
        } catch (\Exception) {
            return null;
        }
    }

    private function sanitizeInt(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int !== false && $int >= 0 ? $int : null;
    }
}
