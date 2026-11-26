// Shared data and helpers for the end-to-end tests.
const { expect } = require('@playwright/test');

const LANGS = ['kk', 'ru', 'en'];

// Every public page and its menu key.
const PAGES = [
    { path: '/', key: 'home' },
    { path: '/education.php', key: 'education' },
    { path: '/projects.php', key: 'projects' },
    { path: '/interests.php', key: 'interests' },
    { path: '/plans.php', key: 'plans' },
    { path: '/contact.php', key: 'contact' },
    { path: '/privacy.php', key: 'privacy' },
    { path: '/login.php', key: 'login' },
];

// Test accounts created by tools/prepare-test-db.php (local test database only).
const OWNER = { username: 'test-owner', password: 'owner-password-123' };
const REVIEWER = { username: 'test-reviewer', password: 'reviewer-password-123' };

const NAV_LABELS = {
    kk: { home: 'Басты бет', education: 'Білім', contact: 'Байланыс' },
    ru: { home: 'Главная', education: 'Образование', contact: 'Контакты' },
    en: { home: 'Home', education: 'Education', contact: 'Contact' },
};

async function login(page, user, lang = 'en') {
    await page.goto(`/login.php?lang=${lang}`);
    await page.fill('#username', user.username);
    await page.fill('#password', user.password);
    await page.click('form.form button[type=submit]');
    await expect(page).toHaveURL(/\/private\//);
}

module.exports = { LANGS, PAGES, OWNER, REVIEWER, NAV_LABELS, login };
