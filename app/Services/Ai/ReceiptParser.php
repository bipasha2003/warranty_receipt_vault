<?php

namespace App\Services\Ai;

/**
 * Reads a receipt file. One implementation per AI provider.
 */
interface ReceiptParser
{
    /**
     * @return array<string, mixed> Raw data following ReceiptSchema::schema()
     */
    public function parse(string $contents, string $mimeType): array;
}
