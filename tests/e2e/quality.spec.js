// Accessibility (axe-core), security headers, links, structure, graceful failure.
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { LANGS, PAGES, REVIEWER, login } = require('./helpers');

async function axeScan(page, label) {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'best-practice'])
        .analyze();
    const serious = results.violations.filter((v) => ['serious', 'critical'].includes(v.impact));
    const summary = serious.map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
    expect(serious, `${label}\n${summary.join('\n')}`).toEqual([]);
    return results.violations.length;
}

test('T-30 axe-core: 0 serious/critical violations on every page, 3 languages, light theme (AC-11.2, NFR-03)', async ({ page }) => {
    for (const { path } of [...PAGES, { path: '/no-such-page' }]) {
        for (const lang of LANGS) {
            await page.goto(`${path}?lang=${lang}`);
            await axeScan(page, `${path}?lang=${lang}`);
        }
    }
});

test('T-31 axe-core: dark theme, mobile menu open, form errors and private area (AC-11.2, NFR-03)', async ({ browser }) => {
    const context = await browser.newContext({ colorScheme: 'dark', reducedMotion: 'reduce', viewport: { width: 375, height: 800 } });
    const page = await context.newPage();
    for (const { path } of PAGES) {
        await page.goto(`${path}?lang=kk`);
        await axeScan(page, `dark ${path}`);
    }
    await page.goto('/?lang=en');
    await page.locator('.menu-toggle').click();
    await axeScan(page, 'mobile menu open');

    await page.goto('/contact.php?lang=ru');
    await page.click('form.form button[type=submit]');
    await axeScan(page, 'contact form with errors');

    await login(page, REVIEWER, 'en');
    await axeScan(page, 'private area');
    await context.close();
});

test('T-32 page structure: one h1, unique titles, skip link, lang attributes on switcher (NFR-03)', async ({ page }) => {
    const titles = new Set();
    for (const { path } of PAGES) {
        await page.goto(`${path}?lang=en`);
        expect(await page.locator('h1').count(), path).toBe(1);
        titles.add(await page.title());
        await expect(page.locator('meta[name=description]')).toHaveAttribute('content', /.{20,}/);
        await expect(page.locator('link[rel=alternate][hreflang]')).toHaveCount(3);
    }
    expect(titles.size).toBe(PAGES.length);

    await page.goto('/?lang=en');
    await page.keyboard.press('Tab');
    const skip = page.locator('.skip-link');
    await expect(skip).toBeFocused();
    await expect(skip).toBeInViewport();
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/#main$/);
    await expect(page.locator('.lang-switch a[hreflang=kk]')).toHaveAttribute('lang', 'kk');
});

test('T-33 keyboard only: the contact form can be filled and sent with Tab and Enter (NFR-03)', async ({ page }) => {
    await page.goto('/contact.php?lang=en');
    await page.locator('#name').focus();
    await page.keyboard.type('Keyboard User');
    await page.keyboard.press('Tab');
    await expect(page.locator('#email')).toBeFocused();
    await page.keyboard.type('keyboard@example.com');
    await page.keyboard.press('Tab');
    await expect(page.locator('#message')).toBeFocused();
    await page.keyboard.type('Sent only with the keyboard.');
    await page.keyboard.press('Tab'); // skips the hidden honeypot field
    await expect(page.getByRole('link', { name: 'Read the privacy statement' })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.locator('form.form button[type=submit]')).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('.notice-success')).toBeVisible();
});

test('T-34 security headers are sent and /app/ is not reachable (AC-11.3, NFR-05)', async ({ request }) => {
    const response = await request.get('/?lang=en');
    const headers = response.headers();
    expect(headers['content-security-policy']).toContain("default-src 'self'");
    expect(headers['content-security-policy']).toContain("frame-ancestors 'none'");
    expect(headers['x-content-type-options']).toBe('nosniff');
    expect(headers['x-frame-options']).toBe('DENY');
    expect(headers['referrer-policy']).toBe('strict-origin-when-cross-origin');

    for (const path of ['/app/config.example.php', '/app/lang/en.php', '/app/sql/schema.mysql.sql', '/app/private-content.example.php', '/app/bootstrap.php']) {
        const r = await request.get(path);
        expect(r.status(), path).toBe(403);
    }
    // setup.php is disabled when no setup token is configured.
    expect((await request.get('/setup.php')).status()).toBe(404);
});

test('T-35 all internal links on all pages work (AC-11.4)', async ({ page, request }) => {
    const seen = new Set();
    for (const { path } of PAGES) {
        for (const lang of LANGS) {
            await page.goto(`${path}?lang=${lang}`);
            const hrefs = await page.locator('a[href]').evaluateAll((links) => links.map((a) => a.getAttribute('href')));
            hrefs.filter((h) => h.startsWith('/')).forEach((h) => seen.add(h.split('#')[0]));
        }
    }
    for (const href of seen) {
        const response = await request.get(href);
        expect(response.status(), href).toBe(200);
    }
    for (const asset of ['/assets/css/main.css?v=1', '/assets/js/main.js?v=1', '/assets/js/theme-init.js?v=1', '/assets/img/favicon.svg']) {
        expect((await request.get(asset)).status(), asset).toBe(200);
    }
    expect(seen.size).toBeGreaterThan(20);
});

test('T-36 external links point to the owner\'s real profiles (AC-03.1)', async ({ page }) => {
    await page.goto('/contact.php?lang=en');
    await expect(page.locator('main a[href="https://github.com/atalgatbek"]')).toBeVisible();
    await expect(page.locator('main a[href="https://www.linkedin.com/in/abilkhaiyr-talgatbek-7921103a2/"]')).toBeVisible();
    // No phone number or e-mail address is published (NFR-04).
    for (const { path } of PAGES) {
        const html = await (await page.request.get(`${path}?lang=en`)).text();
        expect(html, path).not.toMatch(/mailto:|tel:|\+7\s?\(?7\d\d/);
    }
});

test('T-37 graceful failure: database down → public pages work, form and login show a friendly message (NFR-08)', async ({ page }) => {
    const broken = 'http://127.0.0.1:8092';
    const home = await page.goto(`${broken}/?lang=en`);
    expect(home.status()).toBe(200);

    await page.goto(`${broken}/contact.php?lang=en`);
    await page.fill('#name', 'Visitor');
    await page.fill('#email', 'visitor@example.com');
    await page.fill('#message', 'Is the database available?');
    await page.click('form.form button[type=submit]');
    await expect(page.locator('.notice-error')).toHaveText('Sorry, sending messages is temporarily unavailable. Please contact me on LinkedIn.');

    await page.goto(`${broken}/login.php?lang=kk`);
    await page.fill('#username', 'someone');
    await page.fill('#password', 'something');
    await page.click('form.form button[type=submit]');
    await expect(page.locator('.notice-error')).toHaveText('Кіру уақытша қолжетімсіз. Кейінірек қайталап көріңіз.');
    // No technical details leak to the visitor.
    await expect(page.locator('body')).not.toContainText(/SQLSTATE|PDO|sqlite|Stack trace/i);
});
