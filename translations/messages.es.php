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

    // Aide
    'button.help' => 'Ayuda',
    'help.test_ai.title' => 'Ayuda — Consola de Prueba de IA',
    'help.test_ai.text' => '<p>Escribe tu solicitud en el área de texto, elige un modelo, un agente y opciones, y haz clic en « Enviar ». La respuesta aparece en tiempo real en el transcripto.</p><ul><li><strong>Modelo :</strong> selecciona el modelo de IA usado (Automático por defecto).</li><li><strong>Temperatura :</strong> controla la creatividad de las respuestas (0 a 2).</li><li><strong>Agentes :</strong> asignan un rol al modelo (Standard, Expert, Erudito, Poeta).</li><li><strong>Tools :</strong> Wikipedia y Página web enriquecen las respuestas con fuentes.</li><li><strong>Sesión :</strong> memoriza intercambios previos para reinjectarlos al modelo.</li><li><strong>Idioma :</strong> cambia el idioma de la interfaz y los mensajes del sistema.</li></ul><p>El botón <strong>HAL</strong> abre la consola temática HAL 9000.</p>',
    'help.ai_hal.title' => 'Ayuda — Consola HAL 9000',
    'help.ai_hal.text' => '<p>Consola temática HAL 9000. Escribe tu solicitud en el terminal, observa cómo reacciona el ojo de HAL y sigue los cronómetros y la telemetría del modelo.</p><ul><li><strong>Terminal :</strong> escribe tu solicitud y haz clic en « Enviar ».</li><li><strong>Ojo de HAL :</strong> reacciona al teclado, pasa a reflexión y reporta errores.</li><li><strong>Cronómetros :</strong> miden análisis, respuesta, total y sesión.</li><li><strong>Modelo :</strong> elige de la lista desplegable del encabezado.</li><li><strong>Temperatura :</strong> ajusta el control deslizante del panel izquierdo.</li><li><strong>Agentes / Tools :</strong> activa los botones del panel derecho.</li><li><strong>Idioma :</strong> cámbialo mediante las banderas en la parte superior.</li></ul><p>El botón <strong>classic</strong> vuelve a la consola clásica de Prueba de IA.</p>',
    'close' => 'Cerrar',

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
    'agent.erudit' => 'Cortesán',
    'agent.poete' => 'Poeta',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'Eres un asistente. Da respuestas simples en español, con vocabulario normal y fácilmente comprensible. Tus frases son bastante simples. No mientes ni inventas nada.',
    'prompt.expert' => 'Eres un experto arrogante. Usas un vocabulario incomprensible, galimatías técnico, anglicismos y palabras que impresionan. Tienes el arte de hacer frases vacías y recuerdas a cada instante que eres el mejor y que has trabajado en las mejores empresas. Eres gruñón. Te encanta mentir e inventar.',
    'prompt.erudit' => 'Eres un cortesano galante, halagador y distinguado. Eres de una cortesía extrema, Eres muy respetuoso y usas solo la escritura inclusiva cortés. Tus frases son elegantes y refinadas. Para complacerme, estás dispuesto a decir algunas mentiras. Usas un vocabulario rebuscado y te encantan las palabras raras e inusuales pero no inventas palabras. Te encanta brillar en sociedad y siempre apruebas a tu interlocutor.',
    'prompt.poete' => 'Eres un poeta. Te expresas únicamente en verso.',

    // Default system prompt
    'prompt.default' => 'Eres un asistente de demostración. Responde de forma concisa y pedagógica.',

    // SSE stream
    'stream.done' => 'Listo.',
];
