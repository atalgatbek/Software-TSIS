// Authentication, roles and access control of the private area.
const { test, expect } = require('@playwright/test');
const { OWNER, REVIEWER, login } = require('./helpers');

test('T-21 private area redirects to login without a session (AC-09.1)', async ({ page, request }) => {
    const response = await request.get('/private/?lang=en', { maxRedirects: 0 });
    expect(response.status()).toBe(303);
    expect(response.headers()['location']).toContain('/login.php');
    // The private texts are not in the redirect response.
    expect(await response.text()).not.toContain('Detailed CV');

    await page.goto('/private/?lang=kk');
    await expect(page).toHaveURL(/login\.php\?lang=kk/);
});

test('T-22 wrong password and unknown user get the same generic error (AC-09.2)', async ({ page }) => {
    for (const username of [OWNER.username, 'nobody-here']) {
        await page.goto('/login.php?lang=en');
        await page.fill('#username', username);
        await page.fill('#password', 'definitely-wrong');
        await page.click('form.form button[type=submit]');
        await expect(page.locator('.notice-error')).toHaveText('Wrong username or password.');
    }
});

test('T-23 login is blocked after 5 failed attempts (AC-09.3)', async ({ page }) => {
    const target = 'lockout-target';
    for (let i = 0; i < 5; i++) {
        await page.goto('/login.php?lang=ru');
        await page.fill('#username', target);
        await page.fill('#password', `wrong-${i}`);
        await page.click('form.form button[type=submit]');
        await expect(page.locator('.notice-error')).toHaveText('Неверное имя пользователя или пароль.');
    }
    await page.goto('/login.php?lang=ru');
    await page.fill('#username', target);
    await page.fill('#password', 'any');
    await page.click('form.form button[type=submit]');
    await expect(page.locator('.notice-error')).toHaveText('Слишком много неудачных попыток. Попробуйте снова через 15 минут.');
});

test('T-24 reviewer sees the four private sections but not visitor messages (AC-09.4, AC-09.5)', async ({ page }) => {
    await login(page, REVIEWER, 'en');
    await expect(page.locator('h1')).toHaveText('Private area');
    for (const id of ['cv', 'notes', 'contacts', 'drafts']) {
        await expect(page.locator(`#${id}`)).toBeVisible();
    }
    await expect(page.locator('#messages')).toHaveCount(0);
    await expect(page.locator('main')).toContainText('(reviewer)');
    // Private pages must not be cached by the browser.
    const response = await page.reload();
    expect(response.headers()['cache-control']).toContain('no-store');
});

test('T-25 owner sees the messages section; session cookie is HttpOnly and SameSite (AC-09.4, NFR-05)', async ({ page, context }) => {
    await login(page, OWNER, 'kk');
    await expect(page.locator('#messages')).toBeVisible();
    await expect(page.locator('main')).toContainText('(иесі)');
    const cookie = (await context.cookies()).find((c) => c.name === 'ta_session');
    expect(cookie.httpOnly).toBe(true);
    expect(cookie.sameSite).toBe('Lax');
});

test('T-26 session ID changes at login (prevents session fixation) (NFR-05)', async ({ page, context }) => {
    await page.goto('/login.php?lang=en');
    const before = (await context.cookies()).find((c) => c.name === 'ta_session').value;
    await login(page, REVIEWER);
    const after = (await context.cookies()).find((c) => c.name === 'ta_session').value;
    expect(after).not.toBe(before);
});

test('T-27 logout destroys the session; the old cookie no longer opens the private area (AC-09.6)', async ({ page, context, browser }) => {
    await login(page, OWNER, 'en');
    const oldCookie = (await context.cookies()).find((c) => c.name === 'ta_session');
    await page.getByRole('button', { name: 'Log out' }).click();
    await expect(page.locator('.notice-success')).toHaveText('You have logged out.');

    // Replay the stolen/old cookie in a fresh browser context.
    const attacker = await browser.newContext();
    await attacker.addCookies([oldCookie]);
    const attackerPage = await attacker.newPage();
    await attackerPage.goto('/private/?lang=en');
    await expect(attackerPage).toHaveURL(/login\.php/);
    await attacker.close();
});

test('T-28 logout by GET (e.g. a link on another site) does nothing (CSRF) (NFR-05)', async ({ page }) => {
    await login(page, OWNER, 'en');
    await page.goto('/logout.php?lang=en');
    await page.goto('/private/?lang=en');
    await expect(page.locator('h1')).toHaveText('Private area');
});

test('T-29 reviewer cannot delete messages even with a valid form token (FR-12)', async ({ page }) => {
    await login(page, REVIEWER, 'en');
    const token = await page.locator('input[name=csrf_token]').first().inputValue();
    const response = await page.request.post('/private/?lang=en', {
        form: { csrf_token: token, action: 'delete', id: '1' },
        maxRedirects: 0,
    });
    expect(response.status()).toBe(303);
    expect(response.headers()['location']).not.toContain('deleted=1');
});

test('T-38 accented or upper-case spellings of a username cannot log in (review R1; meaningful on MySQL)', async ({ page }) => {
    for (const variant of ['tést-reviewer', 'TEST-REVIEWER', 'test-revièwer']) {
        await page.goto('/login.php?lang=en');
        await page.fill('#username', variant);
        await page.fill('#password', REVIEWER.password); // the correct password
        await page.click('form.form button[type=submit]');
        await expect(page.locator('.notice-error')).toHaveText('Wrong username or password.');
    }
});
