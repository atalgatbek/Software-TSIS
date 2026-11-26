// Contact form: validation, storage, CSRF and honeypot.
const { test, expect } = require('@playwright/test');
const { OWNER, login } = require('./helpers');

test('T-16 empty form shows localized errors next to each field and keeps values (AC-05.1)', async ({ page }) => {
    await page.goto('/contact.php?lang=ru');
    await page.fill('#name', 'Айгерим');
    await page.click('form.form button[type=submit]');

    await expect(page.locator('.notice-error')).toContainText('Пожалуйста, исправьте ошибки ниже.');
    await expect(page.locator('#email-error')).toHaveText('Пожалуйста, введите адрес электронной почты.');
    await expect(page.locator('#message-error')).toHaveText('Пожалуйста, напишите сообщение.');
    await expect(page.locator('#name-error')).toHaveCount(0);
    await expect(page.locator('#email')).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#email')).toHaveAttribute('aria-describedby', 'email-hint email-error'); // hint + error (review R6)
    await expect(page.locator('#name')).toHaveValue('Айгерим');
});

test('T-17 invalid email and too short message are rejected in Kazakh (AC-05.1)', async ({ page }) => {
    await page.goto('/contact.php?lang=kk');
    await page.fill('#name', 'Дәулет');
    await page.fill('#email', 'daulet@');
    await page.fill('#message', 'Сәлем');
    const response = await Promise.all([
        page.waitForResponse((r) => r.request().method() === 'POST'),
        page.click('form.form button[type=submit]'),
    ]).then(([r]) => r);
    expect(response.status()).toBe(422);
    await expect(page.locator('#email-error')).toContainText('Дұрыс электрондық пошта мекенжайын енгізіңіз');
    await expect(page.locator('#message-error')).toContainText('10 таңбадан 2000 таңбаға дейін');
    await expect(page.locator('#message')).toHaveValue('Сәлем');
});

test('T-18 valid message is stored, success is shown, owner can read it (AC-05.2, AC-09.5)', async ({ page }) => {
    await page.goto('/contact.php?lang=en');
    await page.fill('#name', 'Test Visitor');
    await page.fill('#email', 'visitor@example.com');
    await page.fill('#message', 'Hello! <b>This</b> is an automated test message.');
    await page.click('form.form button[type=submit]');
    await expect(page).toHaveURL(/sent=1/);
    await expect(page.locator('.notice-success')).toHaveText('Thank you! Your message has been sent.');

    // Reloading the success page must not send the message again (Post/Redirect/Get).
    await page.reload();

    await login(page, OWNER);
    const messages = page.locator('#messages .message');
    await expect(messages.filter({ hasText: 'Test Visitor' })).toHaveCount(1);
    // HTML from visitors is shown as text, not executed (XSS).
    await expect(messages.first().locator('.message-body')).toContainText('<b>This</b>');
});

test('T-19 request without a valid CSRF token is rejected (AC-05.3)', async ({ request }) => {
    const response = await request.post('/contact.php?lang=en', {
        form: { name: 'Bot', email: 'bot@example.com', message: 'Message without a token', csrf_token: 'forged' },
    });
    expect(response.status()).toBe(400);
    expect(await response.text()).toContain('Your session has expired');
});

test('T-20 honeypot: a bot that fills the hidden field is not stored (AC-05.4)', async ({ page }) => {
    await page.goto('/contact.php?lang=en');
    await expect(page.locator('#website')).not.toBeInViewport();
    await page.fill('#name', 'Spam Bot');
    await page.fill('#email', 'spam@example.com');
    await page.fill('#message', 'Buy cheap things now, best offer!');
    await page.locator('#website').fill('http://spam.example', { force: true });
    await page.click('form.form button[type=submit]');
    await expect(page.locator('.notice-success')).toBeVisible(); // bot sees "success"

    await login(page, OWNER);
    await expect(page.locator('#messages')).not.toContainText('Spam Bot');
});
