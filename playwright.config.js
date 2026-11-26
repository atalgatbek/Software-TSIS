// End-to-end tests in a real browser (Chromium) against PHP's built-in server.
// Two servers: a normal one with a fresh SQLite test database, and a "broken"
// one whose database cannot be opened (tests graceful failure, NFR-08).
const { defineConfig } = require('@playwright/test');
const path = require('node:path');

const data = path.join(__dirname, '.data');

module.exports = defineConfig({
    testDir: './tests/e2e',
    // One worker: tests share one database and rate-limit counters.
    workers: 1,
    fullyParallel: false,
    retries: 0,
    reporter: [['list'], ['json', { outputFile: 'test-results/e2e-results.json' }]],
    use: {
        baseURL: 'http://127.0.0.1:8091',
        reducedMotion: 'reduce',
        trace: 'off',
    },
    projects: [{ name: 'chromium', use: { browserName: 'chromium' } }],
    webServer: [
        {
            command: 'php tools/prepare-test-db.php && php -S 127.0.0.1:8091 -t public tools/router.php',
            url: 'http://127.0.0.1:8091/',
            env: { SITE_CONFIG: path.join(data, 'test-config.php') },
            reuseExistingServer: false,
            stdout: 'ignore',
            stderr: 'ignore',
        },
        {
            command: 'php tools/prepare-test-db.php --broken-only && php -S 127.0.0.1:8092 -t public tools/router.php',
            url: 'http://127.0.0.1:8092/',
            env: { SITE_CONFIG: path.join(data, 'broken-config.php') },
            reuseExistingServer: false,
            stdout: 'ignore',
            stderr: 'ignore',
        },
    ],
});
