// Navigation, three-language switching and required content.
const { test, expect } = require('@playwright/test');
const { LANGS, PAGES, NAV_LABELS } = require('./helpers');

test('T-01 navigation: every menu link opens its page and marks it as current (FR-09, NFR-02)', async ({ page }) => {
    await page.goto('/?lang=en');
    const nav = page.locator('#site-nav');
    for (const label of ['Education', 'Projects', 'Interests', 'Plans', 'Contact', 'Home']) {
        await nav.getByRole('link', { name: label, exact: true }).click();
        await expect(nav.getByRole('link', { name: label, exact: true })).toHaveAttribute('aria-current', 'page');
        await expect(page.locator('h1')).toBeVisible();
    }
});

test('T-02 language switcher on every page keeps the page and changes lang + title (AC-07.1, AC-07.2)', async ({ page }) => {
    for (const { path } of PAGES) {
        const titles = new Set();
        for (const lang of LANGS) {
            await page.goto(`${path}?lang=en`);
            await page.locator(`.lang-switch a[hreflang="${lang}"]`).click();
            const url = new URL(page.url());
            expect(url.pathname).toBe(path);
            expect(url.searchParams.get('lang')).toBe(lang);
            await expect(page.locator('html')).toHaveAttribute('lang', lang);
            await expect(page.locator(`.lang-switch a[hreflang="${lang}"]`)).toHaveAttribute('aria-current', 'true');
            titles.add(await page.title());
        }
        expect(titles.size, `${path} must have a different title in each language`).toBe(3);
    }
});

test('T-03 chosen language is remembered on the next pages (AC-07.3)', async ({ page }) => {
    await page.goto('/?lang=kk');
    await page.goto('/education.php'); // no ?lang= in the URL
    await expect(page.locator('html')).toHaveAttribute('lang', 'kk');
    await expect(page.locator('#site-nav')).toContainText(NAV_LABELS.kk.education);
    // Internal links also carry the language.
    const href = await page.locator('#site-nav a').first().getAttribute('href');
    expect(href).toContain('lang=kk');
});

test('T-04 Kazakh and Cyrillic characters are served as UTF-8 (NFR-09)', async ({ page, request }) => {
    const response = await request.get('/?lang=kk');
    expect(response.headers()['content-type']).toContain('charset=UTF-8');
    const html = await response.text();
    for (const letter of ['ә', 'ғ', 'қ', 'ң', 'ө', 'ұ', 'ү', 'і']) {
        expect(html).toContain(letter);
    }
    await page.goto('/?lang=kk');
    await expect(page.locator('h1')).toHaveText('Сәлем, мен Әбілхайырмын');
    const charset = await page.evaluate(() => document.characterSet);
    expect(charset).toBe('UTF-8');
});

test('T-05 browser language is used on the first visit (FR-09)', async ({ browser }) => {
    const context = await browser.newContext({ locale: 'ru-RU' });
    const page = await context.newPage();
    await page.goto('/');
    await expect(page.locator('html')).toHaveAttribute('lang', 'ru');
    await context.close();
});

test('T-06 required content is present on the right pages (AC-01.1, AC-02.1, AC-02.2, AC-03.1, AC-03.2, AC-04.1, AC-04.2)', async ({ page }) => {
    await page.goto('/?lang=en');
    await expect(page.locator('main')).toContainText('Information Systems');
    await expect(page.locator('.lang-switch')).toBeVisible();

    await page.goto('/education.php?lang=en');
    const education = page.locator('main');
    for (const text of ['Kazakh-British Technical University', 'School of Information Technology and Engineering', 'Information Systems', '2024 – 2028', 'School No. 32, Astana', 'Zialy Urpaq']) {
        await expect(education).toContainText(text);
    }
    expect(await page.locator('.subject-list li').count()).toBe(6);
    for (const item of await page.locator('.subject-list li p').allTextContents()) {
        expect(item.trim().length).toBeGreaterThan(20); // each subject has a description
    }
    await expect(education).not.toContainText(/GPA|grade point|\b[A-F][+-]?\s*\(\d/);

    await page.goto('/projects.php?lang=en');
    await expect(page.locator('main')).toContainText('Family Budget Tracker');
    await expect(page.getByRole('link', { name: /Source code on GitHub/ })).toHaveAttribute('href', 'https://github.com/atalgatbek/Family-Budget-Tracker');
    for (const skill of ['SQL', 'Python', 'C++', 'Java', 'JavaScript']) {
        await expect(page.locator('.tags').first()).toContainText(skill);
    }

    await page.goto('/interests.php?lang=en');
    for (const text of ['Basketball', 'Golden State Warriors', 'FC Barcelona', 'Counter-Strike 2', 'FURIA']) {
        await expect(page.locator('main')).toContainText(text);
    }

    await page.goto('/plans.php?lang=en');
    for (const text of ['Master', 'Astana', 'Europe', 'job']) {
        await expect(page.locator('main')).toContainText(text);
    }
});

test('T-07 privacy statement exists in all languages and is linked from footer and form (AC-06.1)', async ({ page }) => {
    for (const lang of LANGS) {
        await page.goto(`/contact.php?lang=${lang}`);
        await expect(page.locator('.form-note a[href*="privacy.php"]')).toBeVisible();
        await page.locator('footer a[href*="privacy.php"]').click();
        await expect(page.locator('html')).toHaveAttribute('lang', lang);
        expect(await page.locator('.prose section').count()).toBe(6);
    }
});

test('T-08 unknown URL returns a localized 404 page with a link home (AC-10.1)', async ({ page }) => {
    for (const lang of LANGS) {
        const response = await page.goto(`/no-such-page?lang=${lang}`);
        expect(response.status()).toBe(404);
        await expect(page.locator('html')).toHaveAttribute('lang', lang);
        await page.locator('main a.button').click();
        await expect(page.locator('html')).toHaveAttribute('lang', lang);
        expect(new URL(page.url()).pathname).toBe('/');
    }
});
