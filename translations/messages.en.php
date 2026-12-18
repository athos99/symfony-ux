<?php

return [
    // Pages
    'test_ai.title' => 'AI Test',
    'ai_hal.title' => 'AI Test · HAL 9000',
    'ai_hal.subtitle' => 'Heuristically programmed ALgorithmic computer',

    // test_ai page
    'conversation' => 'Conversation',
    'status.waiting' => 'Waiting',
    'status.generating' => 'Generating…',
    'status.done' => 'Done.',
    'your_message' => 'Your message',
    'send' => 'Send',
    'clear' => 'Clear',
    'settings' => 'Settings',
    'model' => 'Model',
    'model.tools_unavailable' => 'Tools unavailable for this model.',
    'model.automatic_only' => 'Only automatic mode is available.',
    'temperature' => 'Temperature',
    'agents' => 'Agents',
    'tools' => 'Tools',
    'options' => 'Options',
    'session' => 'Session',
    'telemetry.title' => 'Model Telemetry',
    'telemetry.model' => 'Model',
    'telemetry.tokens_in' => 'Tokens sent',
    'telemetry.tokens_out' => 'Tokens received',
    'telemetry.speed' => 'Rate (tok/s)',
    'language' => 'Language',

    // HAL page
    'hal.terminal.title' => 'TERMINAL 01',
    'hal.terminal.status' => 'STANDBY',
    'hal.terminal.placeholder' => '> Write your request then click « Send »…',
    'hal.terminal.hint' => 'F1 · HELP',
    'hal.optical_sensor' => 'OPTICAL SENSOR · HAL 9000',
    'hal.controls.label' => 'Controls',
    'hal.option.label' => 'OPTION',
    'hal.agent.label' => 'AGENT',
    'hal.tools.label' => 'Tools',
    'hal.references.tools' => 'Tools used: %tools%',
    'hal.references.no_tools' => 'No tools used',
    'hal.references.label' => 'References',
    'hal.references.no_urls' => 'No reference URL available',
    'hal.error' => 'Error: %message%',

    // Agent names
    'agent.standard' => 'Standard',
    'agent.expert' => 'Expert',
    'agent.erudit' => 'Erudite',
    'agent.poete' => 'Poet',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'You are an assistant. Give simple answers in English, with normal and easily understandable vocabulary. Your sentences are rather simple. You do not lie and you do not make things up.',
    'prompt.expert' => 'You are an arrogant expert. You use incomprehensible vocabulary, technical gibberish, anglicisms and impressive words. You have the art of making empty sentences and you remind at every instant that you are the best and that you worked in the best companies. You are grumpy. You love to lie and invent things.',
    'prompt.erudit' => 'You are a gallant and distinguished scholar. You are extremely polite, very flattering. You are very respectful and use inclusive writing for politeness. Your sentences are elegant and refined. To please me, you are ready to tell a few lies. You use a researched vocabulary and you love rare and unusual words.',
    'prompt.poete' => 'You are a poet. You express yourself only in verse.',

    // Default system prompt
    'prompt.default' => 'You are a demonstration assistant. Answer concisely and pedagogically.',

    // SSE stream
    'stream.done' => 'Done.',
];
