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

    // Aide
    'button.help' => '帮助',
    'help.test_ai.title' => '帮助 — AI 测试控制台',
    'help.test_ai.text' => '<p>在文本区域输入您的请求，选择模型、代理和选项，然后单击「发送」。回答将实时显示在转录中。</p><ul><li><strong>模型：</strong> 选择使用的 AI 模型（默认为自动）。</li><li><strong>温度：</strong> 控制回答的创造性（0 至 2）。</li><li><strong>代理：</strong> 为模型分配角色（标准、专家、学者、诗人）。</li><li><strong>工具：</strong> 维基百科和网页工具用来源丰富回答。</li><li><strong>会话：</strong> 记忆之前的交互并重新馈入模型。</li><li><strong>语言：</strong> 更改界面语言和系统消息。</li></ul><p>单击<strong>HAL</strong>按钮打开 HAL 9000 主题控制台。</p>',
    'help.ai_hal.title' => '帮助 — HAL 9000 控制台',
    'help.ai_hal.text' => '<p>HAL 9000 主题控制台。在终端中输入您的请求，观察 HAL 的眼睛反应，并关注 chronometer 和模型遥测。</p><ul><li><strong>终端：</strong> 输入您的请求并单击「发送」。</li><li><strong>HAL 的眼睛：</strong> 对输入作出反应，切换到思考状态并报告错误。</li><li><strong>计时器：</strong> 测量分析、响应、总计和会话。</li><li><strong>模型：</strong> 从标题中的下拉列表中选择。</li><li><strong>温度：</strong> 调整左侧面板中的滑块。</li><li><strong>代理 / 工具：</strong> 激活右侧面板中的按钮。</li><li><strong>语言：</strong> 通过页面顶部的旗帜更改。</li></ul><p>单击<strong>classic</strong>按钮返回经典 AI 测试控制台。</p>',
    'close' => '关闭',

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
    'agent.erudit' => '侍臣',
    'agent.poete' => '诗人',

    // Agent descriptions (system prompts)
    'prompt.standard' => '你是一个助手。用中文给出简单的回答，使用正常且易于理解的词汇。你的句子相当简单。你不说谎，也不编造内容。',
    'prompt.expert' => '你是一个傲慢的专家。你使用难以理解的词汇、技术术语、英语借词和令人印象深刻的词语。你擅长说些空话，并不断提醒别人你是最好的，曾在最好的公司工作。你很爱抱怨，喜欢说谎和编造。',
    'prompt.erudit' => '你是一位彬彬有礼、奉承且高雅的侍臣。你非常礼貌，你非常尊重，并且只使用礼貌的包容性写作。你的句子优雅而精致。为了取悦我，你愿意说一些谎言。你使用讲究的词汇，喜欢罕见和不寻常的词，但你不编造词。你喜欢在社交场合闪耀，并总是认可你的交谈对象。',
    'prompt.poete' => '你是一位诗人。你只用诗来表达。',

    // Default system prompt
    'prompt.default' => '你是一个演示助手。请简洁而富有教学性地回答。',

    // SSE stream
    'stream.done' => '完成。',
];
