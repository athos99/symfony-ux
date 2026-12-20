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

    // Aide
    'button.help' => 'Ajuda',
    'help.test_ai.title' => 'Ajuda — Consola de Teste de IA',
    'help.test_ai.text' => '<p>Digite sua solicitação na área de texto, escolha um modelo, um agente e opções, e clique em « Enviar ». A resposta aparece em tempo real na transcrição.</p><ul><li><strong>Modelo :</strong> seleciona o modelo de IA usado (Automático por padrão).</li><li><strong>Temperatura :</strong> controla a criatividade das respostas (0 a 2).</li><li><strong>Agentes :</strong> atribuem um papel ao modelo (Standard, Expert, Erudito, Poeta).</li><li><strong>Tools :</strong> Wikipédia e Página web enriquecem as respostas com fontes.</li><li><strong>Sessão :</strong> memoriza intercâmbios anteriores para reinserir ao modelo.</li><li><strong>Idioma :</strong> altera o idioma da interface e das mensagens do sistema.</li></ul><p>O botão <strong>HAL</strong> abre a consola temática HAL 9000.</p>',
    'help.ai_hal.title' => 'Ajuda — Consola HAL 9000',
    'help.ai_hal.text' => '<p>Consola temática HAL 9000. Digite sua solicitação no terminal, observe o olho do HAL reagir e acompanhe os cronômetros e a telemetria do modelo.</p><ul><li><strong>Terminal :</strong> digite sua solicitação e clique em « Enviar ».</li><li><strong>Olho do HAL :</strong> reage à digitação, passa para reflexão e reporta erros.</li><li><strong>Cronômetros :</strong> medem análise, resposta, total e sessão.</li><li><strong>Modelo :</strong> escolha na lista suspensa do cabeçalho.</li><li><strong>Temperatura :</strong> ajuste o controle deslizante no painel esquerdo.</li><li><strong>Agentes / Tools :</strong> ative os botões no painel direito.</li><li><strong>Idioma :</strong> altere pelas bandeiras no topo da página.</li></ul><p>O botão <strong>classic</strong> retorna à consola clássica de Teste de IA.</p>',
    'close' => 'Fechar',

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
    'agent.erudit' => 'Cortesão',
    'agent.poete' => 'Poeta',

    // Agent descriptions (system prompts)
    'prompt.standard' => 'Você é um assistente. Dê respostas simples em português, com vocabulário normal e facilmente compreensível. Suas frases são bastante simples. Você não mente e não inventa nada.',
    'prompt.expert' => 'Você é um especialista arrogante. Usa um vocabulário incompreensível, charada técnica, anglicismos e palavras que impressionam. Tem a arte de fazer frases ocas e lembra a todo instante que é o melhor e que trabalhou nas melhores empresas. É ranzinza. Adora mentir e inventar.',
    'prompt.erudit' => 'Você é um cortesão galante, lisonjeiro e distinguido. É de uma cortesia extrema, É muito respeitoso e usa apenas a escrita inclusiva cortês. Suas frases são elegantes e refinadas. Para me agradar, está disposto a dizer algumas mentiras. Usa um vocabulário rebuscado e adora palavras raras e incomuns, mas não inventa palavras. Adora brilhar na sociedade e aprova sempre seu interlocutor.',
    'prompt.poete' => 'Você é um poeta. Expressa-se apenas em verso.',

    // Default system prompt
    'prompt.default' => 'Você é um assistente de demonstração. Responda de forma concisa e pedagógica.',

    // SSE stream
    'stream.done' => 'Concluído.',
];
