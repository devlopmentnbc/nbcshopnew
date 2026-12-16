<?php

return [
    'ai' => env('CHATBOT_AI_ENABLED', false),
    'key' => env('OPENAI_API_KEY'),
    'model' => env('OPENAI_MODEL'),
    'enabled' => env('CHATBOT_ENABLED', env('APP_ENV') === 'local'),
    'max_message_length' => 1000,
    'support_email' => env('CHATBOT_SUPPORT_EMAIL'),
    // Only enter store-approved answers. Empty entries produce an honest fallback.
    'faqs' => [
        'general' => ['en' => null, 'si' => null],
        'delivery' => ['en' => null, 'si' => null],
        'returns' => ['en' => null, 'si' => null],
        'payment' => ['en' => null, 'si' => null],
    ],
];
