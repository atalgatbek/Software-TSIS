# Talgatbek Abilkhaiyr — Personal Website

Personal website of an Information Systems student at **Kazakh-British Technical University
(KBTU), School of Information Technology and Engineering (SITE)**, built through a documented
vibe-coding workflow for the Software Engineering course (TSIS #01).

- **Live site:** `https://<your-subdomain>.freedev.app` *(fill in after deployment)*
- **Repository:** https://github.com/atalgatbek/software-tsis
- **Languages:** Қазақша · Русский · English
- **Stack:** plain PHP 8, MySQL, hand-written CSS, a little vanilla JavaScript. No framework,
  no CDN, no third-party runtime code.
- **Hosting:** InfinityFree (free plan, free subdomain, HTTPS).

## Features

- Pages: Home (intro + timeline), Education (KBTU, schools, completed subjects), Projects &
  Skills (Family Budget Tracker), Interests, Plans, Contact, Privacy, 404.
- Language switcher on every page that keeps you on the same page; language remembered in a cookie.
- Light / dark theme (follows the system, remembered in the browser).
- Responsive from 320 px; works without JavaScript; accessible (WCAG 2.1 AA target, axe-core tested).
- Contact form with server-side validation in three languages, CSRF token, honeypot and rate limit;
  messages are stored in MySQL and read by the owner in the private area.
- Real login (sessions, `password_hash`, rate limiting, session regeneration, 30-min idle
  timeout) with two roles: **owner** and **reviewer**. Private area: detailed CV, notes and
  plans, private contacts, project drafts, visitor messages (owner only).

## Quick start (local)

Requirements: PHP 8.1+ with `pdo_sqlite` (local tests) / `pdo_mysql` (server), Node.js 20+ for tests.

```bash
npm install          # dev tools only
npm start            # http://127.0.0.1:8080  (public pages)
npm test             # lint + 25 unit tests + 39 browser tests
```

To try the form and login locally, create a test database and start the server with it:

```bash
php tools/prepare-test-db.php
SITE_CONFIG=.data/test-config.php npm start
# log in with test-owner / owner-password-123 (local test database only)
```

## Deployment

Step-by-step guide for InfinityFree: [`docs/08-deployment.md`](docs/08-deployment.md).
In short: upload the **contents** of `public/` into `htdocs/`, create `app/config.php` from
`app/config.example.php`, open `/setup.php` once to create tables and accounts, then disable it.

## Documentation (assessed tasks)

| Task | Document |
|---|---|
| T1 Requirements baseline and Agile plan | [docs/01-requirements.md](docs/01-requirements.md) |
| T2 Content, privacy and ethics | [docs/02-content-privacy-ethics.md](docs/02-content-privacy-ethics.md) |
| T3 Software design and UML | [docs/03-design.md](docs/03-design.md), sources in [docs/diagrams/](docs/diagrams/) |
| T4 Vibe-coded implementation | [docs/04-implementation.md](docs/04-implementation.md) |
| T5 Multilingual and accessible experience | [docs/05-multilingual-accessibility.md](docs/05-multilingual-accessibility.md) |
| T6 Testing, security and quality | [docs/06-testing.md](docs/06-testing.md) |
| T7 AI workflow and agentic code review | [docs/07-ai-workflow.md](docs/07-ai-workflow.md) |
| T8 Deployment, launch evidence and reflection | [docs/08-deployment.md](docs/08-deployment.md), [docs/09-reflection.md](docs/09-reflection.md) |

Instructions for AI agents: [AGENTS.md](AGENTS.md). Licences: [LICENSE](LICENSE) (MIT) and
[LICENSES.md](LICENSES.md).

## Project structure

```
public/        everything that is uploaded to the server (htdocs)
  app/         code, texts, templates, SQL — blocked from the web
  assets/      CSS, JS, favicon
tests/         PHP unit tests and Playwright end-to-end tests
tools/         dev server router, test DB, lint, mutation check, report builder
docs/          documentation for tasks T1–T8, diagrams, evidence
submission/    04_Demo.txt template and submission checklist
```

## Releases

| Tag | Meaning |
|---|---|
| `v0.1-first-output` (commit `913fcee`) | First usable output of the AI coding assistant (T4 evidence) |
| `v1.0.0` | Submitted release (after review, testing and deployment) |
