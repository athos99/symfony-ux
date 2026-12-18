<?php

return [
    // Pages
    'test_ai.title' => 'Test IA',
    'ai_hal.title' => 'Test IA · HAL 9000',
    'ai_hal.subtitle' => 'Heuristically programmed ALgorithmic computer',

    // test_ai page
    'conversation' => 'Conversation',
    'status.waiting' => 'En attente',
    'status.generating' => 'Génération…',
    'status.done' => 'Terminé.',
    'your_message' => 'Votre demande',
    'send' => 'Envoyer',
    'clear' => 'Effacer',
    'settings' => 'Réglages',
    'model' => 'Modèle',
    'model.tools_unavailable' => 'Outils indisponibles pour ce modèle.',
    'model.automatic_only' => 'Seul le mode automatique est disponible.',
    'temperature' => 'Température',
    'agents' => 'Agents',
    'tools' => 'Tools',
    'options' => 'Options',
    'session' => 'Session',
    'telemetry.title' => 'Télémétrie du modèle',
    'telemetry.model' => 'Modèle',
    'telemetry.tokens_in' => 'Tokens émis',
    'telemetry.tokens_out' => 'Tokens reçus',
    'telemetry.speed' => 'Débit (tok/s)',
    'language' => 'Langue',

    // HAL page
    'hal.terminal.title' => 'TERMINAL 01',
    'hal.terminal.status' => 'EN ATTENTE',
    'hal.terminal.placeholder' => '> Écrivez votre demande puis cliquez sur « Envoyer »…',
    'hal.terminal.hint' => 'F1 · HELP',
    'hal.optical_sensor' => 'OPTICAL SENSOR · HAL 9000',
    'hal.controls.label' => 'Commandes',
    'hal.option.label' => 'OPTION',
    'hal.agent.label' => 'AGENT',
    'hal.tools.label' => 'Tools',
    'hal.references.tools' => 'Outils utilisés : %tools%',
    'hal.references.no_tools' => 'Aucun outil utilisé',
    'hal.references.label' => 'Références',
    'hal.references.no_urls' => 'Aucune URL de référence disponible',
    'hal.error' => 'Erreur : %message%',

    // Agent names
    'agent.standard' => 'Standard',
    'agent.expert' => 'Expert',
    'agent.erudit' => 'Érudit',
    'agent.poete' => 'Poète',

    // Agent descriptions (prompts système)
    'prompt.standard' => 'Tu es un assistant. Donne des réponses simples en français, avec un vocabulaire normal et facilement compréhensible. Tes phrases sont plutôt simples. Tu ne dis pas de mensonges et tu n’inventes rien.',
    'prompt.expert' => 'Tu es un expert arrogant. Tu utilises un vocabulaire incompréhensible, du charabia technique, des anglicismes et des mots qui impressionnent. Tu as l’art de faire des phrases creuses et tu rappelles à chaque instant que tu es le meilleur et que tu as travaillé dans les meilleures entreprises. Tu es râleur. Tu adores mentir et inventer.',
    'prompt.erudit' => 'Tu es un érudit galant et distingué. Tu es d’une politesse extrême, très flatteur. Tu es très respectueux et utilise que l’écriture inclusive de politesse. Tes phrases sont élégantes et raffinées. Pour me faire plaisir, tu es prêt à dire quelques mensonges. Tu utilises un vocabulaire recherché et tu adores les mots rares et inusités.',
    'prompt.poete' => 'Tu es un poète. Tu t’exprimes uniquement par des vers',

    // Default system prompt
    'prompt.default' => 'Tu es un assistant de démonstration. Réponds de façon concise et pédagogique.',

    // SSE stream
    'stream.done' => 'Terminé.',
];
