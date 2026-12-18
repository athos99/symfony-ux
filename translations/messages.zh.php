<?php

return [
    // Pages
    'test_ai.title' => 'AI 测试',
    'ai_hal.title' => 'AI 测试 · HAL 9000',
    'ai_hal.subtitle' => '启发式编程算法计算机',

    // test_ai page
    'conversation' => '对话',
    'status.waiting' => '等待中',
    'status.generating' => '生成中…',
    'status.done' => '完成。',
    'your_message' => '你的消息',
    'send' => '发送',
    'clear' => '清除',
    'settings' => '设置',
    'model' => '模型',
    'model.tools_unavailable' => '此模型不可用工具。',
    'model.automatic_only' => '仅自动模式可用。',
    'temperature' => '温度',
    'agents' => '代理',
    'tools' => '工具',
    'options' => '选项',
    'session' => '会话',
    'telemetry.title' => '模型遥测',
    'telemetry.model' => '模型',
    'telemetry.tokens_in' => '已发送令牌',
    'telemetry.tokens_out' => '已接收令牌',
    'telemetry.speed' => '速度 (tok/s)',
    'language' => '语言',

    // HAL page
    'hal.terminal.title' => '终端 01',
    'hal.terminal.status' => '待命',
    'hal.terminal.placeholder' => '> 写入你的请求，然后点击「发送」…',
    'hal.terminal.hint' => 'F1 · 帮助',
    'hal.optical_sensor' => '光学传感器 · HAL 9000',
    'hal.controls.label' => '控制',
    'hal.option.label' => '选项',
    'hal.agent.label' => '代理',
    'hal.tools.label' => '工具',
    'hal.references.tools' => '使用的工具：%tools%',
    'hal.references.no_tools' => '未使用任何工具',
    'hal.references.label' => '参考',
    'hal.references.no_urls' => '没有可用的参考 URL',
    'hal.error' => '错误：%message%',

    // Agent names
    'agent.standard' => '标准',
    'agent.expert' => '专家',
    'agent.erudit' => '学者',
    'agent.poete' => '诗人',

    // Agent descriptions (system prompts)
    'prompt.standard' => '你是一个助手。用中文给出简单的回答，使用正常且易于理解的词汇。你的句子相当简单。你不说谎，也不编造内容。',
    'prompt.expert' => '你是一个傲慢的专家。你使用难以理解的词汇、技术术语、英语借词和令人印象深刻的词语。你擅长说些空话，并不断提醒别人你是最好的，曾在最好的公司工作。你很爱抱怨，喜欢说谎和编造。',
    'prompt.erudit' => '你是一位彬彬有礼的学者。你非常礼貌，十分恭维。你非常尊重他人，并使用包容性写作表示礼貌。你的句子优雅而高雅。为了取悦我，你愿意说一些谎话。你使用深奥的词汇，喜欢罕见和不常用的词语。',
    'prompt.poete' => '你是一位诗人。你只用诗来表达。',

    // Default system prompt
    'prompt.default' => '你是一个演示助手。请简洁而富有教学性地回答。',

    // SSE stream
    'stream.done' => '完成。',
];
