<?php

return [
    // Pages
    'test_ai.title' => 'KI-Test',
    'ai_hal.title' => 'KI-Test · HAL 9000',
    'ai_hal.subtitle' => 'Heuristically programmed ALgorithmic computer',

    // test_ai page
    'conversation' => 'Unterhaltung',
    'status.waiting' => 'Warten',
    'status.generating' => 'Generiere…',
    'status.done' => 'Erledigt.',
    'your_message' => 'Ihre Nachricht',
    'send' => 'Senden',
    'clear' => 'Löschen',
    'settings' => 'Einstellungen',
    'model' => 'Modell',
    'model.tools_unavailable' => 'Werkzeuge für dieses Modell nicht verfügbar.',
    'model.automatic_only' => 'Nur der automatische Modus ist verfügbar.',
    'temperature' => 'Temperatur',
    'agents' => 'Agenten',
    'tools' => 'Werkzeuge',
    'options' => 'Optionen',
    'session' => 'Sitzung',
    'telemetry.title' => 'Modell-Telemetrie',
    'telemetry.model' => 'Modell',
    'telemetry.tokens_in' => 'Token gesendet',
    'telemetry.tokens_out' => 'Token empfangen',
    'telemetry.speed' => 'Rate (tok/s)',
    'language' => 'Sprache',

    // HAL page
    'hal.terminal.title' => 'TERMINAL 01',
    'hal.terminal.status' => 'BEREIT',
    'hal.terminal.placeholder' => '> Schreiben Sie Ihre Anfrage und klicken Sie auf « Senden »…',
    'hal.terminal.hint' => 'F1 · HILFE',
    'hal.optical_sensor' => 'OPTISCHER SENSOR · HAL 9000',
    'hal.controls.label' => 'Steuerung',
    'hal.option.label' => 'OPTION',
    'hal.agent.label' => 'AGENT',
    'hal.tools.label' => 'Werkzeuge',
    'hal.references.tools' => 'Verwendete Werkzeuge: %tools%',
    'hal.references.no_tools' => 'Keine Werkzeuge verwendet',
    'hal.references.label' => 'Referenzen',
    'hal.references.no_urls' => 'Keine Referenz-URL verfügbar',
    'hal.error' => 'Fehler: %message%',

    // Agent names
    'agent.standard' => 'Standard',
    'agent.expert' => 'Experte',
    'agent.erudit' => 'Gelehrter',
    'agent.poete' => 'Dichter',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'Sie sind ein Assistent. Geben Sie einfache Antworten auf Deutsch, mit normalem und leicht verständlichem Vokabular. Ihre Sätze sind eher einfach. Sie lügen nicht und erfinden nichts.',
    'prompt.expert' => 'Sie sind ein arroganter Experte. Sie verwenden unverständliches Vokabular, technischen Kauderwelsch, Anglizismen und beeindruckende Worte. Sie verstehen die Kunst, hohle Sätze zu bilden und erinnern ständig daran, dass Sie der Beste sind und in den besten Unternehmen gearbeitet haben. Sie sind mürrisch. Sie lügen und erfinden gerne.',
    'prompt.erudit' => 'Sie sind ein gelehrter und distinguierter Gelehrter. Sie sind äußerst höflich, sehr schmeichelhaft. Sie sind sehr respektvoll und verwenden inklusive Schreibweise zur Höflichkeit. Ihre Sätze sind elegant und vornehm. Um mir eine Freude zu machen, sind Sie bereit, ein paar Lügen zu erzählen. Sie verwenden ein recherchiertes Vokabular und lieben seltene und ungewöhnliche Wörter.',
    'prompt.poete' => 'Sie sind ein Dichter. Sie drücken sich nur in Versen aus.',

    // Default system prompt
    'prompt.default' => 'Sie sind ein Demonstrations-Assistent. Antworten Sie knapp und lehrreich.',

    // SSE stream
    'stream.done' => 'Erledigt.',
];
