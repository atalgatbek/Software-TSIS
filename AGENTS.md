# AGENTS.md — instructions for AI coding agents (and humans)

This file tells an AI coding assistant how to work in this repository. Read it before
changing anything. Claude Code also reads it through `CLAUDE.md`.

## Scope

Personal website of **Talgatbek Abilkhaiyr** (KBTU, SITE, Information Systems, 2024–2028)
for the Software Engineering course, TSIS #01.

- In scope: the public pages, three languages (kk, ru, en), light/dark theme, contact form,
  login with owner/reviewer roles and a private area, tests and documentation.
- Out of scope: blog, CMS, registration, password reset by email, analytics, photos,
  any third-party runtime library or CDN. See `docs/01-requirements.md` §5.
- Hosting: **InfinityFree** free plan — Apache + PHP 8 + MySQL, `.htaccess`, no SSH,
  no Node.js on the server. Everything in `public/` must run there as plain files.

## Repository map

```
public/                  deployed to htdocs (everything the server needs)
  *.php                  one file per page (thin: set $pageKey, print texts, include templates)
  private/index.php      private area (requires login)
  app/                   denied from the web by app/.htaccess
    bootstrap.php        config, headers, language, DB, session helpers
    lib/                 I18n, Db, Csrf, Auth, RateLimiter, Validator, MessageRepository, View
    lang/{kk,ru,en}.php  ALL visible texts
    templates/           header.php, footer.php
    sql/                 schema.mysql.sql (server), schema.sqlite.sql (tests)
    config.example.php   copy to config.php (git-ignored)
    private-content.example.php  copy to private-content.php (git-ignored)
  assets/                css/main.css, js/theme-init.js, js/main.js, img/favicon.svg
tests/php/run.php        unit tests (no framework)
tests/e2e/*.spec.js      Playwright browser tests
tools/                   router.php (dev server), prepare-test-db.php, lint-php.mjs,
                         mutation-check.sh, build-report.mjs
docs/                    T1–T8 documentation, diagrams (Mermaid), evidence
```

## Commands

| Command | What it does |
|---|---|
| `npm install` | Dev tools only (Playwright, axe-core, marked, mermaid). Uses the Chromium already installed. |
| `npm start` | Local preview at http://127.0.0.1:8080 (public pages; DB features need a config). |
| `npm run lint` | `php -l` on every PHP file. |
| `npm run test:unit` | 25 PHP unit tests. |
| `npm run test:e2e` | 39 browser tests (starts two PHP servers with a fresh SQLite DB). |
| `npm run test:e2e:mysql` | The same browser tests against a local MariaDB (database `sitetest`, user `site`), like on InfinityFree. |
| `npm test` | All of the above. Must pass before every commit. |
| `./tools/mutation-check.sh` | Breaks 8 rules on purpose and checks that tests fail. |
| `npm run report` | Builds `dist/01_Report.pdf` and `dist/03_AI_Evidence.pdf` from `docs/`. |

## Conventions

- **Texts:** never hard-code visible text in PHP/HTML. Add the key to **all three**
  `app/lang/*.php` files (same structure). Test U-01 fails otherwise. Kazakh text must be
  reviewed by the owner.
- **Facts:** never invent personal facts (awards, grades, roles, dates). Every fact must be
  in the content inventory (`docs/02-content-privacy-ethics.md`). Never publish phone,
  address, IDs, grades, documents, or teammates' names.
- **Escaping:** every dynamic value goes through `View::e()`. No raw `echo $_GET/$_POST`.
- **SQL:** prepared statements only. Timestamps are Unix seconds (INT) so MySQL and SQLite
  share the same queries.
- **Forms:** every POST form has `csrf_token`; every POST handler calls `Csrf::verify()`.
  Use Post/Redirect/Get after success.
- **Security:** keep CSP `'self'` only — no inline `<script>`/`style=""`, no CDNs.
  Private pages call `no_store()`. Never commit `config.php` or `private-content.php`.
- **CSS:** use the tokens in `:root`; dark theme changes tokens only. Mobile first;
  desktop breakpoint is 1024 px. Interactive targets ≥ 44 px.
- **JS:** progressive enhancement only — the site must work with JavaScript disabled.
- **PHP style:** `declare(strict_types=1);`, `final` classes, small functions, comments
  explain *why*.
- **Commits:** Conventional Commits with the task number, e.g. `feat(T4): …`,
  `fix(T7): …`, `docs(T6): …`. One logical change per commit.

## Acceptance criteria (definition of done)

A change is done when:
1. `npm test` passes (lint + unit + e2e, including axe-core with 0 serious/critical issues).
2. The text exists in kk, ru and en, and the page has a unique `<title>` and description.
3. The page has no horizontal scroll from 320 px to 1920 px and works without JavaScript.
4. The related requirement and test are updated in `docs/06-testing.md` (traceability).
5. No secret, private content or personal data outside the inventory is added.

The full list of requirements and acceptance criteria (FR-01…FR-14, NFR-01…NFR-09,
AC-01.1…AC-11.4) is in `docs/01-requirements.md`.
