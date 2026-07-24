<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Provider
    |--------------------------------------------------------------------------
    |
    | The AI provider to use for receipt parsing. Supported: "openai", "gemini".
    | Both use vision APIs to extract structured receipt data from images.
    |
    */
    'provider' => env('AI_PROVIDER', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | API Key
    |--------------------------------------------------------------------------
    */
    'api_key' => env('AI_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Model Configuration
    |--------------------------------------------------------------------------
    */
    'models' => [
        'openai' => env('AI_OPENAI_MODEL', 'gpt-4o-mini'),
        'gemini' => env('AI_GEMINI_MODEL', 'gemini-2.0-flash'),
    ],

    /*
    |--------------------------------------------------------------------------
    | OpenAI Base URL
    |--------------------------------------------------------------------------
    */
    'openai_base_url' => env('AI_OPENAI_BASE_URL', 'https://api.openai.com/v1'),

    /*
    |--------------------------------------------------------------------------
    | Gemini Base URL
    |--------------------------------------------------------------------------
    */
    'gemini_base_url' => env('AI_GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),

    /*
    |--------------------------------------------------------------------------
    | Parsing Prompt
    |--------------------------------------------------------------------------
    |
    | The system prompt sent to the AI for receipt parsing. This instructs the
    | model to return structured JSON with the receipt data we need.
    |
    */
    'prompt' => <<<'PROMPT'
You are a receipt data extraction assistant. Analyze the receipt image and extract the following information. Return ONLY a valid JSON object with these exact keys:

{
  "store_name": "The store or retailer name",
  "item_name": "The primary/most expensive item purchased (or a summary if multiple items)",
  "price": 0.00,
  "purchase_date": "YYYY-MM-DD",
  "warranty_months": 12
}

Rules:
- "price" should be the total amount paid as a decimal number (no currency symbols).
- "purchase_date" must be in YYYY-MM-DD format. If the date is unclear, make your best estimate.
- "warranty_months" should be your best estimate based on the product type:
  - Electronics: 12-24 months
  - Appliances: 12-24 months
  - Clothing/shoes: 3-6 months
  - General merchandise: 12 months
  - Food/consumables: 0 months
- If a field cannot be determined, set it to null.
- Return ONLY the JSON object, no markdown, no explanation.
PROMPT,
];
