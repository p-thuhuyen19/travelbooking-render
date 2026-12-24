<?php
// AI, model sử dụng & các nút mở chat

// CHATBOT_PROVIDER=gemini (mặc định) hoặc openai (Groq, OpenRouter, Ollama...).
$gemini = env('CHATBOT_PROVIDER', 'gemini') === 'gemini';

return [
    'provider' => $gemini ? 'gemini' : 'openai',
    'key' => $gemini ? env('GEMINI_API_KEY') : env('CHATBOT_API_KEY'),
    'model' => env('CHATBOT_MODEL') ?: ($gemini ? 'gemini-3.5-flash-lite' : 'openai/gpt-oss-120b'),
    'url' => env('CHATBOT_URL') ?: 'https://api.groq.com/openai/v1/chat/completions',
    'timeout' => env('CHATBOT_TIMEOUT', 20),
    // Các nút mở chatbot (CSS selector). Trang mới chỉ cần thêm thuộc tính data-chatbot-open.
    'triggers' => '.portal-quick-support, .start-chat-btn, #footerSupport, #chatFloatingBtn',
];
