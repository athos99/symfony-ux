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

async function assertLanguageFlags(picker) {
    const links = picker.getByRole('link');
    assert.equal(await links.count(), 6);
    for (const link of await links.all()) {
        const flag = link.locator('img');
        await flag.waitFor();
        await flag.evaluate((image) => image.decode());
    }
}

try {
    if (server) {
        await waitForServer();
    }

    browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ locale: 'fr-CH' });
    const page = await context.newPage();
    const pageErrors = collectPageErrors(page);

    const response = await page.goto(baseUrl, { waitUntil: 'networkidle' });

    assert.equal(
        response?.status(),
        200,
        `La page d'accueil doit répondre 200 (${baseUrl}).`,
    );
    await assert.doesNotReject(() =>
        page.getByRole('heading', { name: 'HAL 9000' }).waitFor(),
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

    for (const width of [1120, 1280]) {
        await page.setViewportSize({ width, height: 900 });
        const headerLayout = await page
            .locator('.hal-header')
            .evaluate((header) => {
                const boxes = [...header.children].map((child) =>
                    child.getBoundingClientRect(),
                );
                const subtitle = header.querySelector('.hal-header__sub');

                return {
                    sharedRow:
                        Math.max(...boxes.map((box) => box.top)) <
                        Math.min(...boxes.map((box) => box.bottom)),
                    subtitleHeight: subtitle.getBoundingClientRect().height,
                    lineHeight: Number.parseFloat(
                        getComputedStyle(subtitle).lineHeight,
                    ),
                    fits: header.scrollWidth <= header.clientWidth,
                };
            });
        assert.equal(
            headerLayout.sharedRow,
            true,
            `En-tête sur une rangée à ${width}px.`,
        );
        assert.equal(headerLayout.fits, true);
        assert.ok(
            headerLayout.subtitleHeight <= headerLayout.lineHeight * 2 + 1,
        );
    }
    await page.setViewportSize({ width: 375, height: 812 });
    assert.equal(
        await page
            .locator('header')
            .getByRole('link', { name: 'classic', exact: true })
            .isVisible(),
        true,
    );
    assert.equal(
        await page
            .locator('.hal-header')
            .evaluate((header) => header.scrollWidth <= header.clientWidth),
        true,
    );
    await page.setViewportSize({ width: 1280, height: 720 });

    // Navigation Turbo : le clic sur un lien doit changer l'URL sans rechargement complet.
    await page.goto(baseUrl, { waitUntil: 'networkidle' });
    await Promise.all([
        page.waitForURL(new URL('?lang=fr', baseUrl).href, { timeout: 5000 }),
        page.getByRole('link', { name: 'Français' }).click(),
    ]);
    assert.ok(
        page.url() === new URL('?lang=fr', baseUrl).href,
        `La navigation Turbo doit changer la langue de HAL à la racine (URL courante : ${page.url()}).`,
    );

    await Promise.all([
        page.waitForURL(new URL('test_ai', baseUrl).href, { timeout: 5000 }),
        page
            .locator('header')
            .getByRole('link', { name: 'classic', exact: true })
            .click(),
    ]);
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
    const draft = '  Brouillon avant le changement\nDeuxième ligne';
    const terminal = page.locator('#ai-terminal');
    await prompt.fill(draft);
    const testAiLanguages = page.locator('#ai-language-picker');
    const languageSummary = testAiLanguages.locator('summary');
    const currentFlag = languageSummary.locator('img');
    assert.equal(await currentFlag.getAttribute('alt'), 'Français');
    await languageSummary.press('Enter');
    await assertLanguageFlags(testAiLanguages);
    assert.equal(
        await testAiLanguages
            .getByRole('link', { name: 'Français', exact: true })
            .getAttribute('aria-current'),
        'true',
    );

    await testAiLanguages.getByRole('link', { name: 'English' }).press('Enter');
    await page.waitForURL('**/test_ai?lang=en', { timeout: 5000 });
    await page.getByRole('combobox', { name: 'Model', exact: true }).waitFor();
    assert.equal(await currentFlag.getAttribute('alt'), 'English');
    assert.equal(await page.locator('html').getAttribute('lang'), 'en');
    assert.match(
        await page.title(),
        /AI Test/,
        'Le titre doit être traduit en anglais.',
    );
    assert.equal(await terminal.inputValue(), draft);
    assert.equal(
        await page.locator('#ai-model-select').inputValue(),
        'demo/vega:free',
    );
    assert.equal(
        await page
            .locator('[data-test-ai-target="temperatureValue"]')
            .textContent(),
        '0.8',
    );
    for (const [selector, pressed] of [
        ['[data-agent-id="standard"]', 'true'],
        ['[data-tool-id="wikipedia"]', 'false'],
        ['[data-tool-id="web_page"]', 'true'],
        ['[data-test-ai-target="session"]', 'false'],
    ]) {
        assert.equal(
            await page.locator(selector).getAttribute('aria-pressed'),
            pressed,
        );
    }
    assert.deepEqual(
        await conversation
            .locator('[data-message-role="user"]')
            .allTextContents(),
        ['Bonjour', 'Une autre demande'],
    );
    assert.deepEqual(
        await answers
            .locator('p')
            .filter({ hasText: 'Bonjour, monde !' })
            .allTextContents(),
        ['Bonjour, monde !', 'Bonjour, monde !'],
    );
    assert.equal(await firstAnswer.getByRole('link').count(), 2);
    assert.equal(
        await page.locator('[data-test-ai-target="tokensOut"]').textContent(),
        '34',
    );
    assert.equal(await page.locator('#ai-status').textContent(), 'Done.');

    await languageSummary.click();
    await testAiLanguages.getByRole('link', { name: 'Français' }).click();
    await page.waitForURL('**/test_ai?lang=fr', { timeout: 5000 });
    await model.waitFor();
    assert.match(
        await page.title(),
        /Test IA/,
        'Le titre doit revenir en français.',
    );
    assert.equal(await terminal.inputValue(), draft);
    assert.equal(await answers.count(), 2);
    await conversationPanel.getByRole('button', { name: 'Effacer' }).click();
    await status.getByText('En attente', { exact: true }).waitFor();
    assert.equal(await answers.count(), 0);
    assert.equal(await terminal.inputValue(), '');
    assert.equal(
        await telemetry.locator('[data-test-ai-target="model"]').textContent(),
        '—',
    );
    assert.equal(await model.inputValue(), 'demo/vega:free');
    assert.equal(await temperatureValue.textContent(), '0.8');

    await page.goto(baseUrl, {
        waitUntil: 'networkidle',
    });
    const halLanguages = page.locator('.hal-language-picker');
    await assertLanguageFlags(halLanguages);
    assert.equal(
        await halLanguages
            .getByRole('link', { name: 'Français' })
            .getAttribute('aria-current'),
        'true',
    );

    const halConversation = page.getByRole('log', { name: 'Conversation' });
    const halAnswers = halConversation.locator('[data-message-role="ai"]');
    const halStatus = page.locator('#ai-status');
    const halSend = page.locator('[data-test-ai-target="submit"]');
    const halAgent = page.locator('[data-agent-id="expert"]');
    const halTool = page.locator('[data-tool-id="wikipedia"]');
    const halModel = page.locator('#ai-model-select');
    const halTemperature = page.locator('#ai-temperature');
    await halModel.selectOption('demo/aster');
    await halTemperature.press('ArrowRight');
    await halTool.click();
    await halAgent.click();
    await terminal.fill('Premier tour HAL');
    await halSend.click();
    await halStatus.getByText('Terminé.', { exact: true }).waitFor();
    await halAnswers.getByText('Bonjour, monde !', { exact: true }).waitFor();

    const { promise: releaseStream, resolve: resumeStream } =
        Promise.withResolvers();
    await page.route(
        '**/test_ai/stream',
        async (route) => {
            await releaseStream;
            await route.continue();
        },
        { times: 1 },
    );
    await halAgent.click();
    await terminal.fill('Tour HAL en cours');
    await halSend.click();
    await halStatus.getByText('Génération…', { exact: true }).waitFor();
    await terminal.fill('Brouillon HAL');

    const halEnglish = halLanguages.getByRole('link', { name: 'English' });
    try {
        await halEnglish.click();
        await page.waitForURL(new URL('?lang=en', baseUrl).href, {
            timeout: 5000,
        });
        await halLanguages
            .locator('a[hreflang="en"][aria-current="true"]')
            .waitFor();
        assert.equal(await terminal.inputValue(), 'Brouillon HAL');
        assert.equal(await halTool.getAttribute('aria-pressed'), 'true');
        assert.equal(await halAgent.getAttribute('aria-pressed'), 'false');
        assert.equal(await halModel.inputValue(), 'demo/aster');
        assert.equal(await halTemperature.inputValue(), '0.8');
        assert.equal(await halSend.isDisabled(), true);
        assert.equal(await halStatus.textContent(), 'Generating…');
        assert.deepEqual(
            await halConversation
                .locator('[data-message-role="user"]')
                .allTextContents(),
            ['Premier tour HAL', 'Tour HAL en cours'],
        );
        assert.equal(
            await halAnswers
                .getByText('Bonjour, monde !', { exact: true })
                .count(),
            1,
        );
    } finally {
        resumeStream();
    }
    await halStatus.getByText('Done.', { exact: true }).waitFor();
    await halAnswers
        .getByText('Bonjour, monde !', { exact: true })
        .nth(1)
        .waitFor();
    assert.equal(await terminal.inputValue(), 'Brouillon HAL');
    assert.equal(await halEnglish.getAttribute('aria-current'), 'true');
    assert.match(
        await page.title(),
        /^AI Test\b/,
        'Le titre HAL doit être traduit.',
    );
    await page.goto(new URL('test_ai', baseUrl).href);
    assert.equal(await currentFlag.getAttribute('alt'), 'English');
    assert.equal(await terminal.inputValue(), '');
    assert.equal(await answers.count(), 0);

    // Accessibilité : aucune violation axe bloquante (critical/serious).
    await Promise.all([
        page.waitForURL(baseUrl, { timeout: 5000 }),
        page
            .locator('#ai-language-picker + a.btn[href="/"]')
            .getByRole('link', { name: 'HAL', exact: true })
            .click(),
    ]);
    await page.getByRole('heading', { name: 'HAL 9000' }).waitFor();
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

    // Popup d’aide : fermeture à Échap et retour du focus sur le bouton,
    // sur les deux consoles.
    async function testHelpDialog(pageUrl, pageName) {
        await page.goto(new URL(pageUrl, baseUrl).href, {
            waitUntil: 'networkidle',
        });
        const helpButton = page
            .locator('button[data-action="click->help#toggle"]')
            .first();
        await helpButton.waitFor({ state: 'visible' });
        const dialog = page
            .locator('dialog[data-help-target="dialog"]')
            .first();
        await dialog.waitFor({ state: 'attached' });

        // Ouvrir la popup.
        await helpButton.click();
        await page.waitForFunction(
            () =>
                document.querySelector('dialog[data-help-target="dialog"]')
                    ?.open === true,
        );
        assert.ok(
            await dialog.isVisible(),
            `${pageName}: le dialog d’aide est ouvert.`,
        );

        // Fermer à la touche Échap.
        await page.keyboard.press('Escape');
        await page.waitForFunction(
            () =>
                document.querySelector('dialog[data-help-target="dialog"]')
                    ?.open === false,
        );
        assert.ok(
            !(await dialog.isVisible()),
            `${pageName}: le dialog d’aide est fermé après Échap.`,
        );

        // Le focus revient sur le bouton Aide.
        const focused = await page.evaluate(() =>
            document.activeElement.matches(
                'button[data-action="click->help#toggle"]',
            ),
        );
        assert.ok(
            focused,
            `${pageName}: le focus est revenu sur le bouton Aide.`,
        );
    }

    await testHelpDialog('test_ai', '/test_ai');
    await testHelpDialog('/', 'HAL (/)');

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
