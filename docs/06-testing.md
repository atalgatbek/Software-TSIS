# T6. Testing, Security and Quality

## 1. Test strategy

| Level | Tool | What | Command |
|---|---|---|---|
| Static check | `php -l` on every PHP file | Syntax errors | `npm run lint` |
| Unit | Own small runner (`tests/php/run.php`), SQLite in memory | Translations, i18n, validation, escaping, rate limiting, passwords, sessions, data retention, repository hygiene | `npm run test:unit` |
| End-to-end | Playwright 1.63 + Chromium, real PHP server, fresh SQLite DB | Every user-visible requirement in a real browser | `npm run test:e2e` |
| End-to-end on MySQL | Same 39 tests against MariaDB 10.11 (like InfinityFree) | MySQL schema and collation behaviour | `npm run test:e2e:mysql` |
| Accessibility | axe-core 4.14 inside Playwright (WCAG 2.0/2.1 A+AA + best practices) | All pages × 3 languages, dark theme, open menu, form errors, private area | part of `test:e2e` (T-30, T-31) |
| Test quality | `tools/mutation-check.sh` | Breaks 12 rules on purpose; tests must fail | `./tools/mutation-check.sh` |
| Security | Manual review + reproduction scripts + secret scan | Brute force, races, collation, headers, secrets | see §5 |
| Manual user test | At least one other person | Real usability on a phone and a computer | see §4 |
| Deployed site | Launch checklist L-01…L-18 | HTTPS, assets, languages, forms on InfinityFree | `docs/08-deployment.md` §2 |

**Latest results (2026-11-26):** `php -l` 32/32 OK · unit **25 passed, 0 failed** ·
e2e **39 passed** on SQLite and **39 passed** on MariaDB · mutation check **12/12 killed**.
Logs: `docs/evidence/tests/`.

## 2. Executed tests

### 2.1 Unit tests (`tests/php/run.php`)

| ID | Test | Result |
|---|---|---|
| U-01 | kk, ru and en have exactly the same keys | Pass |
| U-02 | No empty translations | Pass |
| U-03 | Kazakh texts contain ә ғ қ ң ө ұ ү і and are valid UTF-8 | Pass |
| U-04 | kk/ru texts are not copies of English | Pass |
| U-05 | No placeholder or fabricated-looking text (lorem ipsum, TODO, GPA) | Pass |
| U-06 | Lists have the same length in every language | Pass |
| U-07 | Language resolution order and allow-list | Pass |
| U-08 | `t()`, placeholders, fallback, `url()` | Pass |
| U-09 | Validation: empty, too short, invalid email | Pass |
| U-10 | Validation: valid Kazakh input passes; control characters removed | Pass |
| U-11 | Validation: length limits | Pass |
| U-12 | `View::e()` escapes HTML (XSS) | Pass |
| U-13 | Rate limiter: 5 allowed, 6th blocked, window expires | Pass |
| U-14 | Rate limiter stores keyed hashes only | Pass |
| U-21 | Rate limiter records before counting (30 attempts → 5 allowed) | Pass |
| U-22 | IPv6 grouped by /64 | Pass |
| U-23 | Usernames: lower-case ASCII only | Pass |
| U-24 | Session expires after 30 minutes idle | Pass |
| U-15 | Passwords stored as hashes | Pass |
| U-16 | Unknown role rejected | Pass |
| U-17 | Messages: save, order, delete, 12-month retention | Pass |
| U-25 | Old messages deleted when the owner reads them | Pass |
| U-18 | Database unavailable → reported, no crash | Pass |
| U-19 | Secrets and private content are git-ignored | Pass |
| U-20 | `app/` denied by `.htaccess` | Pass |

### 2.2 End-to-end tests (`tests/e2e/`, Chromium)

| ID | Test | Category | SQLite | MariaDB |
|---|---|---|---|---|
| T-01 | Every menu link opens its page; current page marked | Navigation | Pass | Pass |
| T-02 | Language switcher on all 8 pages keeps the page; `lang` and title change | Three-language switching | Pass | Pass |
| T-03 | Language remembered on next pages; links carry `lang` | Three-language switching | Pass | Pass |
| T-04 | Kazakh letters served as UTF-8 | Three-language switching | Pass | Pass |
| T-05 | Browser language used on first visit | Three-language switching | Pass | Pass |
| T-06 | Required content on the right pages | Content | Pass | Pass |
| T-07 | Privacy statement in 3 languages, linked from footer and form | Content / links | Pass | Pass |
| T-08 | Localized 404 page with link home | Error handling | Pass | Pass |
| T-09 | No horizontal scroll at 320/375/768/1024/1280 px, 8 pages × 3 languages | Responsive | Pass | Pass |
| T-10 | Language selector visible without scrolling (mobile, desktop) | Responsive | Pass | Pass |
| T-11 | Mobile menu: open, Escape, `aria-expanded`, navigate | Responsive / accessibility | Pass | Pass |
| T-12 | Theme switch and persistence | UI | Pass | Pass |
| T-13 | System dark mode by default | UI | Pass | Pass |
| T-14 | Works without JavaScript (menu, form validation) | Compatibility | Pass | Pass |
| T-15 | Every page < 100 KB | Performance | Pass | Pass |
| T-16 | Empty form → localized errors next to fields, values kept | Forms | Pass | Pass |
| T-17 | Invalid email / short message in Kazakh, HTTP 422 | Forms | Pass | Pass |
| T-18 | Valid message stored; success; no double send on reload; owner reads it; HTML shown as text | Forms / XSS | Pass | Pass |
| T-19 | POST without valid CSRF token → 400 | Security | Pass | Pass |
| T-20 | Honeypot filled → not stored | Forms / spam | Pass | Pass |
| T-21 | `/private/` without session → 303 to login, no content leaked | Security | Pass | Pass |
| T-22 | Same generic error for wrong password and unknown user | Security | Pass | Pass |
| T-23 | Login blocked after 5 failures | Security | Pass | Pass |
| T-24 | Reviewer sees 4 sections, not messages; `Cache-Control: no-store` | Security / roles | Pass | Pass |
| T-25 | Owner sees messages; cookie HttpOnly + SameSite=Lax | Security | Pass | Pass |
| T-26 | Session ID changes at login (fixation) | Security | Pass | Pass |
| T-27 | Logout destroys session; replayed old cookie rejected | Security | Pass | Pass |
| T-28 | Logout by GET does nothing (CSRF) | Security | Pass | Pass |
| T-29 | Reviewer cannot delete messages even with a valid token | Security / roles | Pass | Pass |
| T-30 | axe-core: 0 serious/critical on 9 pages × 3 languages | Accessibility | Pass | Pass |
| T-31 | axe-core: dark theme, mobile menu open, form errors, private area | Accessibility | Pass | Pass |
| T-32 | One h1, unique titles, descriptions, hreflang, skip link works | Accessibility / SEO | Pass | Pass |
| T-33 | Contact form usable with keyboard only | Accessibility | Pass | Pass |
| T-34 | Security headers; `/app/*` → 403; `setup.php` disabled → 404 | Security | Pass | Pass |
| T-35 | All internal links (≥ 20) and assets return 200 | Links | Pass | Pass |
| T-36 | External profile links correct; no phone/e-mail published | Links / privacy | Pass | Pass |
| T-37 | Database down → public pages work, form/login show friendly message, no technical details | Error handling | Pass | Pass |
| T-38 | Accented/upper-case username variants cannot log in | Security (review R1) | Pass | Pass |
| T-39 | Space between header and first heading on every page (390 and 1280 px) | Layout (DEF-13) | Pass | Pass |

Browser compatibility (automated) covers Chromium only — the container has no Firefox or
WebKit. Other browsers are checked manually (§4.2).

## 3. Requirements traceability

Every acceptance criterion (AC) and non-functional requirement (NFR) from
`01-requirements.md` → design element → test → result.

| Requirement / AC | Design / code | Tests | Result |
|---|---|---|---|
| FR-01 / AC-01.1 intro on home | `index.php`, `home.*` | T-06 | Pass |
| FR-01, FR-09 / AC-01.2 selector visible | header template | T-10 | Pass |
| FR-02 / AC-02.1 education facts | `education.php` | T-06 | Pass |
| FR-03 / AC-02.2 subjects with descriptions, no grades | `education.subjects` | T-06, U-05 | Pass |
| FR-04 / AC-03.1 project, stack, link | `projects.php`, `site.php` | T-06, T-36 | Pass |
| FR-04 / AC-03.2 skills | `site.php` | T-06 | Pass |
| FR-05 / AC-04.1 interests | `interests.php` | T-06 | Pass |
| FR-06 / AC-04.2 plans | `plans.php` | T-06 | Pass |
| FR-07 / AC-05.1 localized validation, values kept | `Validator`, `contact.php` | T-16, T-17, U-09, U-10, U-11 | Pass |
| FR-07 / AC-05.2 message stored, success | `MessageRepository`, PRG | T-18 | Pass |
| FR-07 / AC-05.3 CSRF | `Csrf` | T-19 | Pass |
| FR-07 / AC-05.4 honeypot | `contact.php` | T-20 | Pass |
| FR-08 / AC-06.1 privacy page | `privacy.php` | T-07 | Pass |
| FR-09 / AC-07.1 switch keeps page | `I18n::url`, header | T-02 | Pass |
| FR-09 / AC-07.2 `lang` + title change | header, `pages.*` | T-02, T-32 | Pass |
| FR-09 / AC-07.3 language remembered | cookie in `bootstrap.php` | T-03, T-05, U-07 | Pass |
| NFR-09 / AC-07.4 same keys, no empty values | `lang/*.php` | U-01, U-02, U-04, U-06 | Pass |
| FR-10 / AC-08.1 theme | `main.js`, `theme-init.js`, CSS tokens | T-12, T-13 | Pass |
| FR-11 / AC-09.1 login required | `private/index.php` | T-21 | Pass |
| FR-11 / AC-09.2 generic error | `Auth` (dummy hash) | T-22 | Pass |
| FR-11 / AC-09.3 lockout after 5 | `RateLimiter` | T-23, U-13, U-21 | Pass |
| FR-11 / AC-09.4 private sections | `private-content.php` | T-24, T-25 | Pass |
| FR-12 / AC-09.5 roles | `$isOwner` | T-18, T-24, T-29 | Pass |
| FR-13 / AC-09.6 logout | `logout.php`, `Auth::logout` | T-27, T-28 | Pass |
| FR-14 / AC-10.1 404 | `404.php`, `.htaccess`, router | T-08 | Pass |
| NFR-01 / AC-11.1 responsive | CSS, mobile menu | T-09, T-11, T-39 | Pass |
| NFR-02 usability (1 click, current page) | header nav | T-01 | Pass; manual test §4 |
| NFR-03 / AC-11.2 accessibility | templates, CSS, JS | T-30–T-33 | Pass; manual checks §4.3 |
| NFR-04 privacy | inventory, retention, HMAC keys | T-36, U-14, U-17, U-25, U-19 | Pass |
| NFR-05 / AC-11.3 security | `bootstrap.php`, `Auth`, `Csrf`, `RateLimiter` | T-19–T-29, T-34, T-38, U-12, U-15, U-21–U-24 | Pass locally; HTTPS on live site → L-01, L-17 |
| NFR-06 performance | no framework | T-15 | Pass; Lighthouse → L-18 |
| NFR-07 maintainability | `lang/`, `site.php`, AGENTS.md | U-01, lint, agentic review R10 | Pass |
| NFR-08 dependability / no-JS | lazy DB, error handler | T-14, T-37, U-18 | Pass |
| NFR-09 UTF-8 | headers, meta, utf8mb4 | U-03, T-04 | Pass locally; live → L-05 |
| AC-11.4 links | all pages | T-35 | Pass |

## 4. Manual testing

### 4.1 User test with another person (to be done by the owner)

At least one other person (classmate, friend, family member) uses the site on **their own
phone** while the owner watches and takes notes (no help unless they are stuck).
Do not publish the tester's full name without permission — use an initial.

Tasks for the tester:
1. "Find which university and major the owner studies." (Education)
2. "Switch the site to the language you prefer, then open the Projects page." (language persists?)
3. "Open the owner's project on GitHub." (link)
4. "Send the owner a short message." (form, try one mistake first)
5. "Turn on the dark theme." (theme)

**Executed 2026-11-28.** Tester: a friend of the owner (name not published).
Device: laptop, web browser. The owner watched and did not help.

| Task | Success? | Problems observed |
|---|---|---|
| 1. Find the university and the major | Yes | None |
| 2. Switch language, open Projects | Yes | None |
| 3. Open the project on GitHub | Yes | None |
| 4. Send a message (first with an empty field) | Yes | None — the errors were understood |
| 5. Turn on the dark theme | Yes | None |

**Tester's feedback:** "The functionality is good, but I did not like the design."
The tester was not confused at any step.

Defects found in the user test are added to §6 with their correction.

### 4.2 Browser compatibility (manual)

| Browser | Device | Pages + language switch | Theme | Form | Menu (mobile) | Result |
|---|---|---|---|---|---|---|
| Chrome (latest) | Windows/macOS | automated (T-01…T-39) | ✓ | ✓ | ✓ | Pass (automated) |
| Chrome | Windows laptop (owner, live site) | ✓ | ✓ | ✓ | — | Pass (manual, 2026-11-28) |
| Firefox (latest) | Desktop | ☐ | ☐ | ☐ | — | |
| Safari | iPhone (owner, live site) | ✓ | ✓ | — | ✓ | Pass (manual, 2026-11-28) |
| Edge | Desktop | ☐ | ☐ | ☐ | — | |
| Chrome / Samsung Internet | Android | ☐ | ☐ | ☐ | ☐ | |

### 4.3 Manual accessibility checks

| Check | Result |
|---|---|
| Whole site with keyboard only (Tab, Shift+Tab, Enter, Escape) | ☐ |
| Screen reader (NVDA / VoiceOver) on Home and Contact: headings, language links, form errors read aloud | ☐ |
| Browser zoom 200 %: no text cut off, no sideways scrolling | ☐ |
| Both themes look readable | ☐ |

## 5. Security and dependability review

| Topic | Implementation | Evidence |
|---|---|---|
| HTTPS | `.htaccess` redirects HTTP → HTTPS; HSTS header when HTTPS; cookies `Secure` when HTTPS | L-01, L-17 on the live site (cannot be tested locally over HTTP) |
| Input validation | Server-side for every field (length, e-mail format, control characters); allow-list for `lang`; usernames `^[a-z0-9._-]{3,40}$`; numeric id for delete | U-07, U-09–U-11, U-23, T-16, T-17, T-38 |
| Output encoding / XSS | Every value through `View::e()`; CSP `default-src 'self'`, no inline scripts | U-12, T-18, T-34 |
| SQL injection | PDO prepared statements only, emulated prepares off | code review (agent found none) |
| CSRF | Token on every POST form (contact, login, logout, delete); logout only by POST | T-19, T-28 |
| Authentication | `password_hash` (bcrypt), dummy hash for unknown users, session regeneration, HttpOnly + SameSite cookies, 30-min idle timeout, roles checked on the server | U-15, U-24, T-22–T-29 |
| Brute force | 5 per username+IP and 50 per username in 15 min; record-before-count; IPv6 /64 | U-13, U-21, U-22, T-23; parallel test 21 → 5 checks (`docs/evidence/review/verification.txt`) |
| Secret handling | `config.php`, `private-content.php` git-ignored; setup token required and removed after use; secret scan of all commits | U-19, `docs/evidence/tests/secret-scan.txt` |
| Information leakage | `display_errors` off, friendly 500 page, `X-Powered-By` removed, `app/` denied, source-only files denied | T-34, T-37 |
| Graceful failure | DB connects lazily; public pages work without DB; form/login show a friendly message | T-37, U-18 |
| Privacy by default | No session cookie for readers; no trackers; messages ≤ 12 months; rate-limit keys HMAC, ≤ 24 h | T-36, U-14, U-17, U-25 |
| Backup | Git (every commit + tag), private files kept outside Git by the owner, phpMyAdmin export after launch | `08-deployment.md` §1.7 |

**Threat model for the login (summary).**
Assets: private texts, visitor messages, owner account.
Attackers: (1) internet bots guessing passwords, (2) a visitor trying to read `/private/`
or `/app/` directly, (3) a malicious site doing CSRF, (4) someone who reads the public
GitHub repository.
Controls: (1) rate limits + strong passwords + bcrypt; (2) server-side session check on
every private request, `app/` denied; (3) CSRF tokens, SameSite cookies, POST-only logout;
(4) no secrets or private texts in Git.
Residual risks: no 2FA; shared-hosting proxy may make per-IP limits coarse; an attacker
can lock the owner account for 15 minutes with 50 guesses (accepted trade-off); hosting
provider can read the server files.

## 6. Defect log

| ID | Found by | Defect | Correction | Verified by |
|---|---|---|---|---|
| DEF-01 | First smoke test (all pages × 3 languages) | `setup.php` (disabled) crashed with "Cannot redeclare is_https()" — bootstrap loaded twice | Bootstrap returns early if already loaded | curl → 404, T-34 |
| DEF-02 | Screenshots of the first output | Desktop header: brand and "Log in" wrapped; Kazakh menu overflowed at 900 px | Wider header container, `nowrap`, desktop breakpoint 1024 px | T-09, header height check 61 px at all widths |
| DEF-03 | Unit test U-12 | Test expected `&#039;` but PHP (ENT_HTML5) produces `&apos;` — **test** was wrong, code was safe | Test expectation fixed | U-12 |
| DEF-04 | Unit test U-24 | Session could not start in the test runner after output | Session started at the top of the runner | U-24 |
| DEF-05 | Assistant, from `git status` after the mutation run | `mutation-check.sh` used `git checkout` to undo mutations and **discarded uncommitted review fixes** in 7 files | Fixes re-applied; script now restores from a backup copy; checksum test shows work preserved | `docs/evidence/tests/mutation-check.txt` |
| DEF-06 | Agentic review R1 (verified on MariaDB) | Accented username variants matched the same account with separate rate-limit counters | Username rule + `utf8mb4_bin` column | T-38 on MariaDB |
| DEF-07 | Agentic review R2 (reproduced: 21 checks instead of 5) | Parallel requests passed the login limit | Record-then-count `attempt()` | U-21, parallel test 5 checks |
| DEF-08 | Agentic review R4 | Old messages stayed if no new message came | Retention also applied when reading | U-25 |
| DEF-09 | Agentic review R5 (screenshot) | Focus ring on language switcher clipped | Inner outline | `R5-focus-after.png`, T-30 |
| DEF-10 | Agentic review R7 (tab order recorded) | Tab order ≠ visual order on desktop | DOM order changed | tab-order log in `verification.txt` |
| DEF-11 | Agentic review R6, R8, R9 | Hint not announced; contradictory `aria-pressed`; content hidden if JS fails | See `07-ai-workflow.md` | T-16, T-11, T-14 |
| DEF-12 | Own verification of review R1 | Reviewer's `ascii_bin` column caused "Illegal mix of collations" (HTTP 500) for non-ASCII input | `utf8mb4_bin` instead | MariaDB check in `verification.txt` |
| DEF-13 | Visual check of the final screenshots | `main` had 0 px top padding on all pages: `.container` (class) overrode `main` (element) | Selector `main.container`; regression test T-39 (fails on the old CSS, checked) | T-39, `docs/evidence/final-local/` |
| DEF-14 | Deployment (`setup.php` error message) | `config.php` used the placeholder database name shown by the panel (`if0_…_XXX`) instead of the real one | Real name `if0_…_site` entered; graceful error message helped to find it quickly | `docs/08-deployment.md` §4 |
| DEF-15 | Owner, checking the live site | Kazakh first name misspelled by the AI (Әбілқайыр instead of Әбілхайыр) | Corrected in `kk.php`, T-04 updated | `docs/05-multilingual-accessibility.md` §5 |
| UT-01 | Manual user test (friend) | Not a defect but feedback: the tester did not like the visual design (functionality was fine) | Not changed in this release — recorded as the next improvement (`09-reflection.md`, "more personal visual design") | §4.1 |
| — | Launch checklist (`08-deployment.md` §2) | No new defects; DEF-14 and DEF-15 found during deployment | — | `docs/evidence/launch/` |
