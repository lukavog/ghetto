<?php
/**
 * ChatBot Configuration
 * Part of params.php - see main file for DB override legend
 *
 * AI-powered chatbot system with multiple display modes, role-based access,
 * content awareness, and streaming responses. Supports OpenAI and Anthropic.
 *
 * INTEGRATION POINTS:
 *   - Helper: ChatBotHelper::isEnabled(), getForCurrentPage(), sendMessage(), streamResponse()
 *   - Models: ChatBot, ChatBotAnalytics
 *   - Controllers: ChatBotController (public API), admin/ChatBotsController (CRUD)
 *   - Widget: ChatBotWidget (renders based on display_type)
 *   - Database: chatbot, chatbot_analytics tables
 *
 * FEATURES:
 *   - Multiple display modes: floating widget, embedded panel, full-page chat
 *   - URL pattern matching: different bots for different page sections
 *   - Role-based access: public bots or restrict to logged-in users/roles
 *   - Content awareness: bot can reference site content (blog, events)
 *   - Streaming responses: real-time word-by-word display via SSE
 *   - Rate limiting: per-session/user limits to control costs
 *   - Usage analytics: track messages, tokens, costs per day
 *
 * PERMISSIONS (RBAC):
 *   - manageChatBots: Create, edit, delete chatbots
 *   - viewChatBotAnalytics: View usage statistics
 *
 * PROVIDERS:
 *   Uses existing openai and anthropic config sections for API keys.
 *   Model can be overridden per chatbot or uses defaults.
 */

return [
    'enabled' => true,

    // Default provider settings (can be overridden per chatbot)
    'defaults' => [
        'provider' => 'openai',             // 'openai' or 'anthropic'
        'model' => null,                    // null = use provider default from params
        'temperature' => 0.7,               // Response creativity (0.0-2.0)
        'maxTokensResponse' => 500,         // Max tokens per response
        'maxTokensConversation' => 4000,    // Max tokens per conversation context
    ],

    // Rate limiting defaults (protects against abuse and runaway costs)
    'rateLimits' => [
        'messagesPerHour' => 30,            // Per user/session per hour
        'messagesPerDay' => 100,            // Per user/session per day
        'cooldownSeconds' => 3,             // Minimum time between messages
    ],

    // Streaming configuration (Server-Sent Events)
    'streaming' => [
        'enabled' => true,                  // Enable real-time streaming
        'chunkSize' => 5,                   // Words per chunk (for smoother display)
        'timeout' => 60,                    // SSE connection timeout seconds
    ],

    // Content awareness (inject site content into prompts)
    'contentAwareness' => [
        'enabled' => true,                  // Allow bots to reference site content
        'maxContextItems' => 5,             // Max content items to include
        'includeTypes' => ['blog', 'event', 'page'], // Content types to include
    ],

    // Widget appearance defaults (can be overridden per chatbot)
    'widget' => [
        'floating' => [
            'position' => 'bottom-right',   // Position on screen
            'size' => 'medium',             // 'small', 'medium', 'large'
            'buttonIcon' => 'fas fa-comments',
            'buttonText' => '',             // Empty = icon only
            'zIndex' => 9999,
        ],
        'embedded' => [
            'minHeight' => '400px',
            'maxHeight' => '600px',
        ],
        'fullpage' => [
            'showHeader' => true,
            'showSidebar' => false,
        ],
    ],

    // Analytics settings
    'analytics' => [
        'enabled' => true,                  // Track usage statistics
        'trackCosts' => true,               // Calculate estimated costs
        'retentionDays' => 90,              // Days to keep analytics data
    ],

    // Cost estimation (USD per 1M tokens) - update as pricing changes
    'costs' => [
        'openai' => [
            'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60],
            'gpt-4o' => ['input' => 5.00, 'output' => 15.00],
        ],
        'anthropic' => [
            'claude-haiku-3-5-20250219' => ['input' => 0.25, 'output' => 1.25],
            'claude-sonnet-4-5' => ['input' => 3.00, 'output' => 15.00],
        ],
    ],
];
