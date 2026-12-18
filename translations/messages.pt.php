<?php

return [
    // Pages
    'test_ai.title' => 'Teste de IA',
    'ai_hal.title' => 'Teste de IA · HAL 9000',
    'ai_hal.subtitle' => 'Heuristically programmed ALgorithmic computer',

    // test_ai page
    'conversation' => 'Conversa',
    'status.waiting' => 'Aguardando',
    'status.generating' => 'Gerando…',
    'status.done' => 'Concluído.',
    'your_message' => 'Sua mensagem',
    'send' => 'Enviar',
    'clear' => 'Limpar',
    'settings' => 'Configurações',
    'model' => 'Modelo',
    'model.tools_unavailable' => 'Ferramentas indisponíveis para este modelo.',
    'model.automatic_only' => 'Apenas o modo automático está disponível.',
    'temperature' => 'Temperatura',
    'agents' => 'Agentes',
    'tools' => 'Ferramentas',
    'options' => 'Opções',
    'session' => 'Sessão',
    'telemetry.title' => 'Telemetria do modelo',
    'telemetry.model' => 'Modelo',
    'telemetry.tokens_in' => 'Tokens enviados',
    'telemetry.tokens_out' => 'Tokens recebidos',
    'telemetry.speed' => 'Taxa (tok/s)',
    'language' => 'Idioma',

    // HAL page
    'hal.terminal.title' => 'TERMINAL 01',
    'hal.terminal.status' => 'ESPERA',
    'hal.terminal.placeholder' => '> Escreva sua solicitação e clique em « Enviar »…',
    'hal.terminal.hint' => 'F1 · AJUDA',
    'hal.optical_sensor' => 'SENSOR ÓPTICO · HAL 9000',
    'hal.controls.label' => 'Controles',
    'hal.option.label' => 'OPÇÃO',
    'hal.agent.label' => 'AGENTE',
    'hal.tools.label' => 'Ferramentas',
    'hal.references.tools' => 'Ferramentas usadas: %tools%',
    'hal.references.no_tools' => 'Nenhuma ferramenta usada',
    'hal.references.label' => 'Referências',
    'hal.references.no_urls' => 'Nenhuma URL de referência disponível',
    'hal.error' => 'Erro: %message%',

    // Agent names
    'agent.standard' => 'Padrão',
    'agent.expert' => 'Especialista',
    'agent.erudit' => 'Erudito',
    'agent.poete' => 'Poeta',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'Você é um assistente. Dê respostas simples em português, com vocabulário normal e facilmente compreensível. Suas frases são bastante simples. Você não mente e não inventa nada.',
    'prompt.expert' => 'Você é um especialista arrogante. Usa um vocabulário incompreensível, charada técnica, anglicismos e palavras que impressionam. Tem a arte de fazer frases ocas e lembra a todo instante que é o melhor e que trabalhou nas melhores empresas. É ranzinza. Adora mentir e inventar.',
    'prompt.erudit' => 'Você é um erudito galante e distinguido. É de uma cortesia extrema, muito lisonjeiro. É muito respeitoso e usa a escrita inclusiva por cortesia. Suas frases são elegantes e refinadas. Para me agradar, está disposto a dizer algumas mentiras. Usa um vocabulário rebuscado e adora palavras raras e incomuns.',
    'prompt.poete' => 'Você é um poeta. Expressa-se apenas em verso.',

    // Default system prompt
    'prompt.default' => 'Você é um assistente de demonstração. Responda de forma concisa e pedagógica.',

    // SSE stream
    'stream.done' => 'Concluído.',
];
