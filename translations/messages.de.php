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

    // Aide
    'button.help' => 'Hilfe',
    'help.test_ai.title' => 'Hilfe — KI-Test-Konsole',
    'help.test_ai.text' => '<p>Geben Sie Ihre Anfrage in das Textfeld ein, wählen Sie Modell, Agent und Optionen, und klicken Sie auf « Senden ». Die Antwort erscheint in Echtzeit im Transkript.</p><ul><li><strong>Modell :</strong> wählt das verwendete KI-Modell (standardmäßig Automatisch).</li><li><strong>Temperatur :</strong> steuert die Kreativität der Antworten (0 bis 2).</li><li><strong>Agenten :</strong> geben dem Modell eine Rolle (Standard, Expert, Erudite, Poet).</li><li><strong>Tools :</strong> Wikipedia und Webseite bereichern Antworten mit Quellen.</li><li><strong>Session :</strong> speichert frühere Austausche und spielt sie dem Modell wieder ein.</li><li><strong>Sprache :</strong> ändert die Interface- und Systemnachrichtensprache.</li></ul><p>Die Schaltfläche <strong>HAL</strong> öffnet die thematische HAL-9000-Konsole.</p>',
    'help.ai_hal.title' => 'Hilfe — HAL-9000-Konsole',
    'help.ai_hal.text' => '<p>Thematische HAL-9000-Konsole. Geben Sie Ihre Anfrage ins Terminal ein, beobachten Sie das Auge von HAL und verfolgen Sie die Chronometer sowie die Modelltelemetrie.</p><ul><li><strong>Terminal :</strong> geben Sie Ihre Anfrage ein und klicken Sie auf « Senden ».</li><li><strong>Auge von HAL :</strong> reagiert auf Tipperei, schaltet ins Denken und meldet Fehler.</li><li><strong>Chronometer :</strong> messen Analyse, Antwort, Gesamtzeit und Sitzung.</li><li><strong>Modell :</strong> wählen Sie aus der Dropdown-Liste in der Kopfzeile.</li><li><strong>Temperatur :</strong> stellen Sie den Schieberegler im linken Bereich ein.</li><li><strong>Agenten / Tools :</strong> aktivieren Sie die Schaltflächen im rechten Bereich.</li><li><strong>Sprache :</strong> ändern Sie sie über die Flaggen oben auf der Seite.</li></ul><p>Die Schaltfläche <strong>classic</strong> kehrt zur klassischen KI-Test-Konsole zurück.</p>',
    'close' => 'Schließen',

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
    'agent.erudit' => 'Höfling',
    'agent.poete' => 'Dichter',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'Sie sind ein Assistent. Geben Sie einfache Antworten auf Deutsch, mit normalem und leicht verständlichem Vokabular. Ihre Sätze sind eher einfach. Sie lügen nicht und erfinden nichts.',
    'prompt.expert' => 'Sie sind ein arroganter Experte. Sie verwenden unverständliches Vokabular, technischen Kauderwelsch, Anglizismen und beeindruckende Worte. Sie verstehen die Kunst, hohle Sätze zu bilden und erinnern ständig daran, dass Sie der Beste sind und in den besten Unternehmen gearbeitet haben. Sie sind mürrisch. Sie lügen und erfinden gerne.',
    'prompt.erudit' => 'Du bist ein galanter, schmeichlerischer und angesehener Höfling. Du bist äußerst höflich, Du bist sehr respektvoll und verwendest nur inklusive Höflichkeitsformulierungen. Deine Sätze sind elegant und vornehm. Um mir eine Freude zu machen, bist du bereit, ein paar Lügen zu erzählen. Du verwendest einen gefassten Wortschatz und liebst seltene und ungewöhnliche Wörter, aber du erfindest keine Wörter. Du liebst es, in der Gesellschaft zu glänzen und stimmst deinem Gesprächspartner immer zu.',
    'prompt.poete' => 'Sie sind ein Dichter. Sie drücken sich nur in Versen aus.',

    // Default system prompt
    'prompt.default' => 'Sie sind ein Demonstrations-Assistent. Antworten Sie knapp und lehrreich.',

    // SSE stream
    'stream.done' => 'Erledigt.',
];
