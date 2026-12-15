import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import net from 'node:net';
import AxeBuilder from '@axe-core/playwright';
import { chromium } from 'playwright';

async function findAvailablePort() {
    const server = net.createServer();

    await new Promise((resolve, reject) => {
        server.once('error', reject);
        server.listen(0, '127.0.0.1', resolve);
    });

    const { port } = server.address();
    await new Promise((resolve, reject) =>
        server.close((error) => (error ? reject(error) : resolve())),
    );

    return port;
}

const port = await findAvailablePort();
const baseUrl = process.env.SMOKE_BASE_URL ?? `http://127.0.0.1:${port}/`;
const server = process.env.SMOKE_BASE_URL
    ? null
    : spawn(
          'php',
          [
              '-S',
              `127.0.0.1:${port}`,
              '-t',
              'public',
              'tests/browser/router.php',
          ],
          {
              env: { ...process.env, APP_ENV: 'test', APP_DEBUG: '0' },
              stdio: 'ignore',
          },
      );
let browser;

async function waitForServer() {
    for (let attempt = 0; attempt < 40; attempt += 1) {
        try {
            await fetch(baseUrl);

            return;
        } catch {
            await new Promise((resolve) => setTimeout(resolve, 250));
        }
    }

    throw new Error(`Le serveur Symfony n'a pas démarré : ${baseUrl}`);
}

function collectPageErrors(page) {
    const errors = [];

    page.on('pageerror', (error) => errors.push(`pageerror: ${error.message}`));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('requestfailed', (request) => {
        errors.push(
            `requestfailed: ${request.method()} ${request.url()} (${request.failure()?.errorText ?? 'n/a'})`,
        );
    });

    return errors;
}

try {
    if (server) {
        await waitForServer();
    }

    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    const page = await context.newPage();
    const pageErrors = collectPageErrors(page);

    const response = await page.goto(baseUrl, { waitUntil: 'networkidle' });

    assert.equal(
        response?.status(),
        200,
        `La page d'accueil doit répondre 200 (${baseUrl}).`,
    );
    await assert.doesNotReject(() =>
        page.getByRole('link', { name: 'Test Stimulus' }).waitFor(),
    );
    await assert.doesNotReject(() =>
        page.getByRole('link', { name: 'Test Tailwind & DaisyUI' }).waitFor(),
    );
    assert.match(
        await page.title(),
        /symfony base/,
        'Le titre de la page doit contenir « symfony base ».',
    );
    assert.equal(
        await page.locator('link[rel="icon"]').count(),
        1,
        'La page doit déclarer un favicon (link[rel="icon"]).',
    );

    for (const path of ['test_stimulus', 'test_tailwind', 'ai_hal']) {
        const routeResponse = await page.goto(new URL(path, baseUrl).href, {
            waitUntil: 'networkidle',
        });

        assert.equal(
            routeResponse?.status(),
            200,
            `La route /${path} doit répondre 200.`,
        );
        assert.equal(
            await page.locator('body').isVisible(),
            true,
            `Le contenu de /${path} doit être visible.`,
        );
        assert.match(
            await page.title(),
            /symfony base/,
            `Le titre de /${path} doit contenir « symfony base ».`,
        );
    }

    // Comportement Stimulus : la sortie doit se remplir progressivement.
    await page.goto(new URL('test_stimulus', baseUrl).href, {
        waitUntil: 'networkidle',
    });
    const output = page.locator('[data-stimulus-target="output"]');
    await page.waitForFunction(
        () =>
            (document.querySelector('[data-stimulus-target="output"]')
                ?.textContent?.length ?? 0) > 0,
        { timeout: 5000 },
    );
    assert.ok(
        (await output.textContent())?.length > 0,
        'Le contrôleur Stimulus doit animer la sortie (text non vide).',
    );

    // Navigation Turbo : le clic sur un lien doit changer l'URL sans rechargement complet.
    await page.goto(baseUrl, { waitUntil: 'networkidle' });
    await Promise.all([
        page.waitForURL('**/test_stimulus', { timeout: 5000 }),
        page.getByRole('link', { name: 'Test Stimulus' }).click(),
    ]);
    assert.ok(
        page.url().endsWith('/test_stimulus'),
        `La navigation Turbo doit atteindre /test_stimulus (URL courante : ${page.url()}).`,
    );

    await page.goto(new URL('test_ai', baseUrl).href, {
        waitUntil: 'networkidle',
    });
    assert.equal(
        await page
            .locator('meta[name="turbo-cache-control"]')
            .getAttribute('content'),
        'no-cache',
    );
    const controlsPanel = page.getByRole('complementary', { name: 'Réglages' });
    const model = controlsPanel.getByRole('combobox', {
        name: 'Modèle',
        exact: true,
    });
    assert.equal(await model.inputValue(), 'openrouter/auto');
    await model.selectOption('demo/vega:free');
    assert.equal(await model.inputValue(), 'demo/vega:free');
    const toolsNotice = controlsPanel.getByText(
        'Outils indisponibles pour ce modèle.',
    );
    await toolsNotice.waitFor();
    await model.selectOption('demo/aster');
    await toolsNotice.waitFor({ state: 'hidden' });

    const conversationPanel = page.getByRole('region', {
        name: 'Conversation',
    });
    const status = conversationPanel.getByRole('status');
    await status.getByText('En attente', { exact: true }).waitFor();
    const conversationBounds = await conversationPanel.boundingBox();
    const controlsBounds = await controlsPanel.boundingBox();
    assert.ok(conversationBounds && controlsBounds);
    assert.ok(
        conversationBounds.x + conversationBounds.width <= controlsBounds.x,
    );
    assert.ok(conversationBounds.width > controlsBounds.width);
    assert.equal(controlsBounds.y, conversationBounds.y);

    const agent = controlsPanel
        .getByRole('group', { name: 'Agents' })
        .getByRole('button', { name: 'Standard' });
    const session = controlsPanel
        .getByRole('group', { name: 'Options' })
        .getByRole('button', { name: 'Session' });
    for (const button of [agent, session]) {
        assert.equal(await button.getAttribute('aria-pressed'), 'false');
        await button.press('Enter');
        assert.equal(await button.getAttribute('aria-pressed'), 'true');
    }

    const temperature = controlsPanel.getByRole('slider', {
        name: 'Température',
    });
    const temperatureValue = controlsPanel.locator('output');
    assert.equal(await temperatureValue.textContent(), '0.7');
    await temperature.press('ArrowRight');
    assert.equal(await temperatureValue.textContent(), '0.8');

    const tools = controlsPanel.getByRole('group', { name: 'Tools' });
    const wikipedia = tools.getByRole('button', { name: 'Wikipédia' });
    const webPage = tools.getByRole('button', { name: 'Page web' });
    assert.equal(await wikipedia.getAttribute('aria-pressed'), 'false');
    assert.equal(await webPage.getAttribute('aria-pressed'), 'false');

    await wikipedia.click();
    await webPage.click();
    assert.equal(await wikipedia.getAttribute('aria-pressed'), 'true');
    assert.equal(await webPage.getAttribute('aria-pressed'), 'true');

    const prompt = page.getByRole('textbox', { name: 'Votre demande' });
    const send = page.getByRole('button', { name: 'Envoyer' });
    const conversation = page.getByRole('log', { name: 'Conversation' });
    await prompt.fill('Bonjour');
    const [firstTurn] = await Promise.all([
        page.waitForRequest((request) =>
            request.url().endsWith('/test_ai/stream'),
        ),
        send.click(),
    ]);
    assert.equal(firstTurn.postDataJSON().model, 'demo/aster');
    assert.equal(firstTurn.postDataJSON().agent, 'standard');
    assert.equal(firstTurn.postDataJSON().session, true);
    assert.equal(firstTurn.postDataJSON().temperature, 0.8);
    assert.deepEqual(firstTurn.postDataJSON().tools, ['wikipedia', 'web_page']);
    await conversation.getByText('Bonjour, monde !', { exact: true }).waitFor();
    await status.getByText('Terminé.', { exact: true }).waitFor();
    await conversationPanel.locator('textarea:focus').waitFor();
    const answers = conversation.locator('[data-message-role="ai"]');
    const firstAnswer = answers.nth(0);
    await firstAnswer
        .getByText('Outils utilisés : Wikipédia, Page web', { exact: true })
        .waitFor();
    const telemetry = controlsPanel.getByRole('region', {
        name: 'Télémétrie du modèle',
    });
    assert.equal(
        await telemetry.locator('[data-test-ai-target="model"]').textContent(),
        'demo/aster',
    );
    assert.equal(
        await telemetry
            .locator('[data-test-ai-target="tokensIn"]')
            .textContent(),
        '12',
    );
    assert.equal(
        await telemetry
            .locator('[data-test-ai-target="tokensOut"]')
            .textContent(),
        '34',
    );
    assert.match(
        await telemetry.locator('[data-test-ai-target="speed"]').textContent(),
        /^\d+\.\d$/,
    );
    for (const url of [
        'https://fr.wikipedia.org/wiki/Berne',
        'https://example.org/',
    ]) {
        const link = firstAnswer.getByRole('link', { name: url, exact: true });
        assert.equal(await link.getAttribute('href'), url);
    }

    await wikipedia.click();
    await session.click();
    assert.equal(await wikipedia.getAttribute('aria-pressed'), 'false');
    assert.equal(await webPage.getAttribute('aria-pressed'), 'true');
    await model.selectOption('openrouter/auto');

    // Le serveur de test n'affiche pas la barre de débogage.
    await page.evaluate(() => {
        const toolbar = document.createElement('div');
        toolbar.className = 'sf-toolbar';
        toolbar.innerHTML = '<div id="sfwdtpage-token"></div>';
        document.body.append(toolbar);
        window.Sfjs = {
            loadToolbar(currentToken, token) {
                const container = document.getElementById(
                    `sfwdt${currentToken}`,
                );
                container.dataset.status =
                    document.getElementById('ai-status').textContent;
                container.id = `sfwdt${token}`;
            },
        };
    });
    await page.route(
        '**/test_ai/stream',
        async (route) => {
            const response = await route.fetch();
            await route.fulfill({
                response,
                headers: {
                    ...response.headers(),
                    'x-debug-token': 'stream-token',
                },
            });
        },
        { times: 1 },
    );

    await prompt.fill('Une autre demande');
    const [secondTurn] = await Promise.all([
        page.waitForRequest((request) =>
            request.url().endsWith('/test_ai/stream'),
        ),
        send.click(),
    ]);
    assert.equal(secondTurn.postDataJSON().model, 'openrouter/auto');
    assert.equal(secondTurn.postDataJSON().session, false);
    assert.deepEqual(secondTurn.postDataJSON().tools, ['web_page']);
    await conversation
        .getByText('Bonjour, monde !', { exact: true })
        .nth(1)
        .waitFor();
    const secondAnswer = answers.nth(1);
    await secondAnswer
        .getByText('Aucun outil utilisé', { exact: true })
        .waitFor();
    assert.equal(await secondAnswer.getByRole('link').count(), 0);
    assert.equal(await firstAnswer.getByRole('link').count(), 2);
    await status.getByText('Terminé.', { exact: true }).waitFor();
    const toolbarProfile = page.locator('.sf-toolbar > #sfwdtstream-token');
    await toolbarProfile.waitFor({ state: 'attached', timeout: 5000 });
    assert.equal(await toolbarProfile.getAttribute('data-status'), 'Terminé.');
    assert.equal(
        await page.locator('[class^="hal-"], [class*=" hal-"]').count(),
        0,
    );

    await page.setViewportSize({ width: 375, height: 800 });
    await model.selectOption('demo/vega:free');
    assert.equal(await model.inputValue(), 'demo/vega:free');
    const mobileControlsBounds = await controlsPanel.boundingBox();
    const mobileConversationBounds = await conversationPanel.boundingBox();
    assert.ok(mobileControlsBounds && mobileConversationBounds);
    assert.equal(mobileControlsBounds.x, mobileConversationBounds.x);
    assert.equal(mobileControlsBounds.width, mobileConversationBounds.width);
    assert.ok(
        mobileConversationBounds.y + mobileConversationBounds.height <=
            mobileControlsBounds.y,
    );
    assert.equal(
        await page.evaluate(() => document.documentElement.scrollWidth),
        375,
    );
    await conversationPanel.getByRole('button', { name: 'Effacer' }).click();
    await status.getByText('En attente', { exact: true }).waitFor();
    assert.equal(await answers.count(), 0);
    assert.equal(
        await telemetry.locator('[data-test-ai-target="model"]').textContent(),
        '—',
    );
    assert.equal(await model.inputValue(), 'demo/vega:free');
    assert.equal(await temperatureValue.textContent(), '0.8');

    // Sélecteur de langue : /test_ai affiche un <select> avec drapeau par langue.
    await page.goto(new URL('test_ai', baseUrl).href, {
        waitUntil: 'networkidle',
    });
    const languageSelect = page.locator(
        'select[data-test-ai-target="languageSelect"]',
    );
    await languageSelect.waitFor();

    // Six options avec drapeaux (drapeau visible, pas de code de langue).
    const expectedFlags = [
        ['fr', '🇫🇷'],
        ['en', '🇬🇧'],
        ['de', '🇩🇪'],
        ['es', '🇪🇸'],
        ['pt', '🇵🇹'],
        ['zh', '🇨🇳'],
    ];
    for (const [code, flag] of expectedFlags) {
        const option = languageSelect.locator(`option[value="${code}"]`);
        await option.waitFor();
        assert.equal(
            (await option.textContent()).trim(),
            flag,
            `Le drapeau de ${code} doit s’afficher.`,
        );
    }

    // Par défaut, le français est sélectionné.
    assert.equal(await languageSelect.inputValue(), 'fr');

    // Changer de langue recharge la page et traduit les textes.
    await languageSelect.selectOption('en');
    await page.waitForURL('**/test_ai**?lang=en', { timeout: 5000 });
    assert.match(
        await page.title(),
        /AI Test/,
        'Le titre doit être traduit en anglais.',
    );
    assert.equal(
        await page
            .getByRole('combobox', { name: 'Modèle', exact: true })
            .locator('..')
            .locator('label')
            .textContent(),
        'Model',
        'Le label du modèle doit être traduit en anglais.',
    );
    assert.equal(
        await page.getByRole('status').textContent(),
        'Waiting',
        'Le statut doit être traduit en anglais.',
    );

    // Revenir en français.
    await languageSelect.selectOption('fr');
    await page.waitForURL('**/test_ai**?lang=fr', { timeout: 5000 });
    assert.match(
        await page.title(),
        /Test IA/,
        'Le titre doit revenir en français.',
    );
    assert.equal(
        await page.getByRole('status').textContent(),
        'En attente',
        'Le statut doit revenir en français.',
    );

    // Sélecteur de langue sur /ai_hal : boutons avec drapeaux uniquement.
    await page.goto(new URL('ai_hal', baseUrl).href, {
        waitUntil: 'networkidle',
    });
    const halLanguagePicker = page.locator('.hal-language-picker');
    await halLanguagePicker.waitFor();
    assert.equal(
        await halLanguagePicker.locator('button.hal-language-btn').count(),
        6,
        'Le sélecteur HAL doit proposer 6 boutons de langue.',
    );
    for (const [code, flag] of expectedFlags) {
        const btn = halLanguagePicker.locator(
            `button.hal-language-btn[data-lang="${code}"]`,
        );
        await btn.waitFor();
        assert.equal(
            (await btn.textContent()).trim(),
            flag,
            `Le bouton ${code} de HAL doit afficher uniquement le drapeau.`,
        );
    }

    // Par défaut, le français est sélectionné sur HAL.
    assert.equal(
        await halLanguagePicker
            .locator('button.hal-language-btn[data-lang="fr"]')
            .getAttribute('aria-pressed'),
        'true',
    );
    assert.equal(
        await halLanguagePicker
            .locator('button.hal-language-btn[data-lang="en"]')
            .getAttribute('aria-pressed'),
        'false',
    );

    // Cliquer sur le drapeau anglais sur HAL recharge la page et traduit.
    await halLanguagePicker
        .locator('button.hal-language-btn[data-lang="en"]')
        .click();
    await page.waitForURL('**/ai_hal**?lang=en', { timeout: 5000 });
    assert.match(
        await page.title(),
        /AI Test · symfony base/,
        'Le titre HAL doit être traduit.',
    );
    assert.equal(
        await page
            .getByRole('status', { name: /STANDBY/ })
            .first()
            .textContent(),
        'STANDBY',
        'Le statut HAL doit être traduit en anglais.',
    );

    // Accessibilité : aucune violation axe bloquante (critical/serious).
    await page.goto(baseUrl, { waitUntil: 'networkidle' });
    const axeResults = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    const blockingViolations = axeResults.violations.filter((violation) =>
        ['critical', 'serious'].includes(violation.impact),
    );
    assert.deepEqual(
        blockingViolations.map((violation) => ({
            id: violation.id,
            impact: violation.impact,
            nodes: violation.nodes.length,
        })),
        [],
        `Violations d'accessibilité bloquantes : ${blockingViolations
            .map((violation) => violation.id)
            .join(', ')}`,
    );

    assert.deepEqual(
        pageErrors,
        [],
        `Erreurs JavaScript/réseau dans le navigateur : ${pageErrors.join('; ')}`,
    );
    console.log(`Smoke test Playwright réussi : ${baseUrl}`);
} finally {
    await browser?.close();
    server?.kill('SIGTERM');
}
