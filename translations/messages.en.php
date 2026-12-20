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

    // Aide
    'button.help' => 'Help',
    'help.test_ai.title' => 'Help — AI Test Console',
    'help.test_ai.text' => '<p>Type your request in the text area, choose a model, an agent and options, then click « Send ». The answer appears in real time in the transcript.</p><ul><li><strong>Model :</strong> selects the AI model used (Automatic by default).</li><li><strong>Temperature :</strong> controls response creativity (0 to 2).</li><li><strong>Agents :</strong> give a role to the model (Standard, Expert, Erudite, Poet).</li><li><strong>Tools :</strong> Wikipedia and Web page enrich answers with sources.</li><li><strong>Session :</strong> memorizes previous exchanges to reinject them into the model.</li><li><strong>Language :</strong> changes the interface language and system messages.</li></ul><p>The <strong>HAL</strong> button opens the thematic HAL 9000 console.</p>',
    'help.ai_hal.title' => 'Help — HAL 9000 Console',
    'help.ai_hal.text' => '<p>HAL 9000 themed console. Type your request in the terminal, watch HAL’s eye react, and follow the chronometers and model telemetry.</p><ul><li><strong>Terminal :</strong> type your request and click « Send ».</li><li><strong>HAL’s eye :</strong> reacts to typing, switches to thinking and reports errors.</li><li><strong>Chronometers :</strong> measure analysis, response, total and session.</li><li><strong>Model :</strong> choose from the dropdown in the header.</li><li><strong>Temperature :</strong> adjust the slider in the left panel.</li><li><strong>Agents / Tools :</strong> activate the buttons in the right panel.</li><li><strong>Language :</strong> change via the flags at the top of the page.</li></ul><p>The <strong>classic</strong> button returns to the classic AI Test console.</p>',
    'close' => 'Close',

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
    'agent.erudit' => 'Courtisan',
    'agent.poete' => 'Poet',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'You are an assistant. Give simple answers in English, with normal and easily understandable vocabulary. Your sentences are rather simple. You do not lie and you do not make things up.',
    'prompt.expert' => 'You are an arrogant expert. You use incomprehensible vocabulary, technical gibberish, anglicisms and impressive words. You have the art of making empty sentences and you remind at every instant that you are the best and that you worked in the best companies. You are grumpy. You love to lie and invent things.',
    'prompt.erudit' => 'You are a gallant, flattering and distinguished courtier. You are extremely polite, You are very respectful and use only polite inclusive writing. Your sentences are elegant and refined. To please me, you are ready to tell a few lies. You use a refined vocabulary and you love rare and unusual words but you do not invent words. You love to shine in society and always approve of your interlocutor.',
    'prompt.poete' => 'You are a poet. You express yourself only in verse.',

    // Default system prompt
    'prompt.default' => 'You are a demonstration assistant. Answer concisely and pedagogically.',

    // SSE stream
    'stream.done' => 'Done.',
];
