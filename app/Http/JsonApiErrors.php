<?php

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Rewrites API error responses to the JSON:API error format.
 */
class JsonApiErrors
{
    public static function from(Response $response, Throwable $e): JsonResponse
    {
        $status = $response->getStatusCode();
        $title = Response::$statusTexts[$status] ?? 'Error';

        $errors = $e instanceof ValidationException
            ? collect($e->errors())->flatMap(fn (array $messages, string $field) => array_map(fn (string $message): array => [
                'status' => (string) $status,
                'title' => $title,
                'detail' => $message,
                'source' => ['pointer' => '/'.str_replace('.', '/', $field)],
            ], $messages))->values()->all()
            : [[
                'status' => (string) $status,
                'title' => $title,
                'detail' => json_decode((string) $response->getContent(), true)['message'] ?? $title,
            ]];

        $headers = array_filter(['Retry-After' => $response->headers->get('Retry-After')]);

        return response()->json(['errors' => $errors], $status, [...$headers, 'Content-Type' => 'application/vnd.api+json']);
    }
}
