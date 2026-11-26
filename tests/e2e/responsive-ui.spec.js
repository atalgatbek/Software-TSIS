// Responsive layout, mobile menu, theme switcher, no-JavaScript mode, page weight.
const { test, expect } = require('@playwright/test');
const { LANGS, PAGES } = require('./helpers');

const WIDTHS = [320, 375, 768, 1024, 1280];

test('T-09 no horizontal scrolling on any page at 320–1280 px in all languages (AC-11.1, NFR-01)', async ({ page }) => {
    for (const width of WIDTHS) {
        await page.setViewportSize({ width, height: 800 });
        for (const { path } of PAGES) {
            for (const lang of LANGS) {
                await page.goto(`${path}?lang=${lang}`);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                expect(overflow, `${path}?lang=${lang} at ${width}px`).toBeLessThanOrEqual(0);
            }
        }
    }
});

test('T-10 language selector is visible without scrolling on mobile and desktop (AC-01.2)', async ({ page }) => {
    for (const width of [320, 1280]) {
        await page.setViewportSize({ width, height: 640 });
        await page.goto('/?lang=en');
        const box = await page.locator('.lang-switch').boundingBox();
        expect(box).not.toBeNull();
        expect(box.y + box.height).toBeLessThan(640);
    }
});

test('T-11 mobile menu opens, closes with Escape and has correct aria-expanded (NFR-01, NFR-03)', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 800 });
    await page.goto('/?lang=ru');
    const button = page.locator('.menu-toggle');
    const nav = page.locator('#site-nav');
    await expect(button).toBeVisible();
    await expect(nav).toBeHidden();
    await expect(button).toHaveAttribute('aria-expanded', 'false');
    await expect(button).toHaveAccessibleName('Меню');

    await button.click();
    await expect(nav).toBeVisible();
    await expect(button).toHaveAttribute('aria-expanded', 'true');

    await page.keyboard.press('Escape');
    await expect(nav).toBeHidden();
    await expect(button).toBeFocused();

    await button.click();
    await nav.getByRole('link', { name: 'Контакты' }).click();
    await expect(page).toHaveURL(/contact\.php\?lang=ru/);
});

test('T-12 theme switcher toggles light/dark and remembers the choice (AC-08.1)', async ({ page }) => {
    await page.goto('/?lang=en');
    const html = page.locator('html');
    const button = page.locator('.theme-toggle');
    await expect(html).toHaveAttribute('data-theme', 'light');
    await expect(button).toHaveAccessibleName('Switch to dark theme');
    const lightBg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);

    await button.click();
    await expect(html).toHaveAttribute('data-theme', 'dark');
    await expect(button).toHaveAccessibleName('Switch to light theme');
    const darkBg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
    expect(darkBg).not.toBe(lightBg);

    await page.goto('/education.php');
    await expect(html).toHaveAttribute('data-theme', 'dark');
    await page.reload();
    await expect(html).toHaveAttribute('data-theme', 'dark');
});

test('T-13 system dark mode is used by default (FR-10)', async ({ browser }) => {
    const context = await browser.newContext({ colorScheme: 'dark' });
    const page = await context.newPage();
    await page.goto('/?lang=en');
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    await context.close();
});

test('T-14 public pages and the contact form work without JavaScript (NFR-08)', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 375, height: 800 } });
    const page = await context.newPage();
    await page.goto('/?lang=en');
    await expect(page.locator('#site-nav')).toBeVisible(); // menu is simply shown
    await expect(page.locator('.theme-toggle')).toBeHidden(); // button needs JS, so it is hidden
    await page.locator('#site-nav').getByRole('link', { name: 'Contact' }).click();
    await page.locator('form.form button[type=submit]').click();
    await expect(page.locator('.field-error')).toHaveCount(3); // server-side validation
    await context.close();
});

test('T-15 every page is under 100 KB (HTML + CSS + JS) (NFR-06)', async ({ page }) => {
    for (const { path } of PAGES) {
        let bytes = 0;
        const sizes = [];
        page.on('response', async (response) => {
            const body = await response.body().catch(() => Buffer.alloc(0));
            sizes.push(body.length);
        });
        await page.goto(`${path}?lang=kk`, { waitUntil: 'networkidle' });
        bytes = sizes.reduce((a, b) => a + b, 0);
        page.removeAllListeners('response');
        expect(bytes, `${path} weighs ${bytes} bytes`).toBeLessThan(100 * 1024);
    }
});

test('T-39 every page has space between the header and the first heading (DEF-13)', async ({ page }) => {
    for (const width of [390, 1280]) {
        await page.setViewportSize({ width, height: 900 });
        for (const { path } of PAGES) {
            await page.goto(`${path}?lang=ru`);
            const gap = await page.evaluate(() =>
                document.querySelector('main h1').getBoundingClientRect().top
                - document.querySelector('.site-header').getBoundingClientRect().bottom);
            expect(gap, `${path} at ${width}px`).toBeGreaterThanOrEqual(24);
        }
    }
});
