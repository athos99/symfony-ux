<?php

return [
    // Pages
    'test_ai.title' => 'Prueba IA',
    'ai_hal.title' => 'Prueba IA · HAL 9000',
    'ai_hal.subtitle' => 'Heuristically programmed ALgorithmic computer',

    // test_ai page
    'conversation' => 'Conversación',
    'status.waiting' => 'Esperando',
    'status.generating' => 'Generando…',
    'status.done' => 'Listo.',
    'your_message' => 'Tu mensaje',
    'send' => 'Enviar',
    'clear' => 'Borrar',
    'settings' => 'Ajustes',
    'model' => 'Modelo',
    'model.tools_unavailable' => 'Herramientas no disponibles para este modelo.',
    'model.automatic_only' => 'Solo está disponible el modo automático.',
    'temperature' => 'Temperatura',
    'agents' => 'Agentes',
    'tools' => 'Herramientas',
    'options' => 'Opciones',
    'session' => 'Sesión',
    'telemetry.title' => 'Telemetría del modelo',
    'telemetry.model' => 'Modelo',
    'telemetry.tokens_in' => 'Tokens enviados',
    'telemetry.tokens_out' => 'Tokens recibidos',
    'telemetry.speed' => 'Tasa (tok/s)',
    'language' => 'Idioma',

    // HAL page
    'hal.terminal.title' => 'TERMINAL 01',
    'hal.terminal.status' => 'ESPERA',
    'hal.terminal.placeholder' => '> Escribe tu solicitud y luego haz clic en « Enviar »…',
    'hal.terminal.hint' => 'F1 · AYUDA',
    'hal.optical_sensor' => 'SENSOR ÓPTICO · HAL 9000',
    'hal.controls.label' => 'Controles',
    'hal.option.label' => 'OPCIÓN',
    'hal.agent.label' => 'AGENTE',
    'hal.tools.label' => 'Herramientas',
    'hal.references.tools' => 'Herramientas utilizadas: %tools%',
    'hal.references.no_tools' => 'Ninguna herramienta utilizada',
    'hal.references.label' => 'Referencias',
    'hal.references.no_urls' => 'No hay URL de referencia disponible',
    'hal.error' => 'Error: %message%',

    // Agent names
    'agent.standard' => 'Estándar',
    'agent.expert' => 'Experto',
    'agent.erudit' => 'Erudito',
    'agent.poete' => 'Poeta',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'Eres un asistente. Da respuestas simples en español, con vocabulario normal y fácilmente comprensible. Tus frases son bastante simples. No mientes ni inventas nada.',
    'prompt.expert' => 'Eres un experto arrogante. Usas un vocabulario incomprensible, galimatías técnico, anglicismos y palabras que impresionan. Tienes el arte de hacer frases vacías y recuerdas a cada instante que eres el mejor y que has trabajado en las mejores empresas. Eres gruñón. Te encanta mentir e inventar.',
    'prompt.erudit' => 'Eres un erudito galante y distinguido. Eres de una cortesía extrema, muy halagador. Eres muy respetuoso y usas la escritura inclusiva por cortesía. Tus frases son elegantes y refinadas. Para complacerme, estás dispuesto a decir algunas mentiras. Usas un vocabulario rebuscado y te encantan las palabras raras e inusuales.',
    'prompt.poete' => 'Eres un poeta. Te expresas únicamente en verso.',

    // Default system prompt
    'prompt.default' => 'Eres un asistente de demostración. Responde de forma concisa y pedagógica.',

    // SSE stream
    'stream.done' => 'Listo.',
];
