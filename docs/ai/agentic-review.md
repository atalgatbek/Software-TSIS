# Agentic code review — exact prompt and complete response

- Date: 2026-11-26
- Tool: Claude Code, sub-agent of type "general-purpose" started by the main coding session
- Model: Claude Opus 5.5 (inherited from the session)
- The reviewer had only the repository and the documents named in the prompt (fresh context,
  no memory of how the code was written). It was told not to change files.

## Exact prompt

```text
You are an independent code reviewer for a university assignment ("Vibe-Coded Personal Website", Software Engineering course, KBTU). Review the repository at /home/user/AI-Driven-Software-Engineering/tsis01-personal-website . Do NOT modify any files — report only.

Context (context engineering — read these first):
- Requirements with IDs and acceptance criteria: docs/01-requirements.md
- Privacy/content rules: docs/02-content-privacy-ethics.md
- Architecture and design decisions: docs/03-design.md
- Code: public/ (deployed to InfinityFree shared hosting: Apache + PHP 8 + MySQL, no SSH). Entry points: public/*.php, public/private/index.php; shared code in public/app/ (bootstrap.php, lib/*.php, templates/, lang/{kk,ru,en}.php). CSS in public/assets/css/main.css, JS in public/assets/js/.
- Tests: tests/php/run.php (unit), tests/e2e/*.spec.js (Playwright). Local dev router: tools/router.php.
- Constraints: plain PHP, no framework, hosting is InfinityFree free plan (Apache .htaccess, possibly behind a proxy), repository will be PUBLIC on GitHub; config.php and private-content.php are git-ignored.

Review the code against four areas and find real, specific issues:
1. Requirements: does the code satisfy the FR/NFR/AC in docs/01-requirements.md? Anything missing or wrong?
2. Security: authentication, sessions, CSRF, rate limiting (including how the client IP is obtained on shared hosting), SQL injection, XSS, headers/CSP, setup.php safety, information leaks, open redirects, cookie flags, .htaccess rules.
3. Accessibility: WCAG 2.1 AA issues in templates/CSS/JS (focus management, labels, landmarks, aria usage, contrast, motion, language of parts).
4. Maintainability: duplication, unclear code, dead code, naming, separation of content and presentation, test gaps.

You may run commands to verify findings (php -l, php tests/php/run.php, starting `php -S 127.0.0.1:8095 -t public tools/router.php` and using curl; kill the server afterwards). Do not run `npx playwright install`.

Output format — a numbered list of findings, most important first, maximum 12. For each finding give:
- ID (R1, R2, ...), area (requirements/security/accessibility/maintainability), severity (high/medium/low)
- file:line
- the problem and a concrete scenario showing why it matters
- a concrete suggested fix (code-level)
Only report issues you are reasonably confident about; say "uncertain" if you are not sure. Be concise. Finally, one short paragraph with the overall assessment.
```

## Complete response (verbatim, as returned by the reviewer agent)

I reviewed the code at /home/user/AI-Driven-Software-Engineering/tsis01-personal-website and changed no repository files. The unit tests pass (20/20) and `php -l` finds no errors. I ran two local servers (ports 8095 and 8096) against a copy of the test database in my scratch folder, then stopped them. I could not run Playwright, but I did use the installed `/usr/bin/google-chrome` through Playwright's library to take one screenshot.

## Findings (most important first)

**R1. Security, high: the login rate limit can be bypassed on MySQL with accented usernames**
- Where: `public/login.php:19,31-37` and `public/app/sql/schema.mysql.sql:6` (`username VARCHAR(40) ... utf8mb4_unicode_ci`).
- Problem: the rate-limit key is `mb_strtolower($username)`, but the user lookup `WHERE username = ?` uses a collation that ignores case and accents. So `ówner`, `öwner`, `owné r`-style variants (without the space) all find the same account, yet each variant gets its own counter.
- Scenario: an attacker cycles through accented spellings of `reviewer` (e/é/è/ê/ë, i/í/î…) and gets 5 guesses per IP and 20 per user for every spelling, which is close to unlimited guessing.
- The tests use SQLite, which compares exactly, so they cannot catch this. I did not run it on MySQL; this follows from how the collation is documented to work.
- Fix: in login.php, reject any username that does not match `/^[a-z0-9._-]{3,40}$/` (the same rule setup.php uses) before querying or counting:
  ```php
  if (!preg_match('/^[a-z0-9._-]{3,40}$/', $userKey)) { $perIp->hit(...); $error = generic; }
  ```
  Also define the column as `username VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin`.

**R2. Security, medium: parallel requests get past the rate limit (verified)**
- Where: `public/login.php:37-48`, `public/app/lib/RateLimiter.php:15-33`.
- Problem: the code counts attempts, then checks the password (slow by design), and only then records the failure. Requests sent at the same time all pass the count check.
- Scenario: I sent 30 parallel wrong-password POSTs from one IP (30 sessions, `PHP_CLI_SERVER_WORKERS=16`). Results: 21 × 401 (password actually checked) and 9 × 429. The limits are 5 per user+IP and 20 per user. Apache/MySQL will run more requests in parallel than this.
- Related: the window slides, so a user is blocked until 15 minutes after the first of the 5 failures, not 15 minutes after the 5th. AC-09.3 says "blocked for 15 minutes".
- Fix: record the attempt before checking the password, and clear it on success:
  ```php
  $perIp->hit($k); $perUser->hit($userKey);
  if ($perIp->tooManyAttempts($k)) { 429 }
  elseif ($auth->attempt(...)) { $perIp->clear($k); ... }
  ```
  For a true 15-minute block, store a `locked_until` value.

**R3. Security, medium: client IP handling and account lockout on shared hosting**
- Where: `public/login.php:30,35`, `public/contact.php:32`, `public/app/bootstrap.php:40`.
- Only `REMOTE_ADDR` is used for the IP.
  - Behind Cloudflare or another proxy, every visitor gets the proxy's IP. The contact form then allows only 3 messages per 10 minutes for the whole site, and the per-IP login limit stops being per visitor.
  - `is_https()` already trusts `X-Forwarded-Proto`, which is inconsistent with ignoring forwarded IPs.
  - IPv6 addresses are not grouped, so one attacker can rotate addresses inside their /64 block and bypass the contact limit completely.
- The per-user limit (20 failures in 15 minutes from any IP) also means anyone can lock out the owner or the teacher's reviewer account during grading.
- Fix: add a `client_ip(array $config)` helper.
  - Trust `CF-Connecting-IP` or the right-most `X-Forwarded-For` value only when `REMOTE_ADDR` is in `$config['trusted_proxies']`.
  - Shorten IPv6 addresses to their /64 (`inet_pton`, keep 8 bytes).
  - Make the per-user limit add a delay rather than a hard block, or raise it (for example 100 per hour). Document the trade-off. (Uncertain how InfinityFree sets `REMOTE_ADDR`.)

**R4. Requirements, medium: messages are not reliably deleted after 12 months (NFR-04)**
- Where: `public/app/lib/MessageRepository.php:19`, `public/private/index.php:46`.
- Problem: `deleteOlderThan()` runs only inside `save()`. If nobody sends a new message, old messages stay forever and are still shown to the owner. That contradicts the Privacy page ("deleted after 12 months at the latest").
- Also: `login_attempts` stores unsalted SHA-256 hashes of IP addresses. With only 2^32 IPv4 addresses, these can be reversed by brute force, and the Privacy page does not mention them.
- Fix:
  - Call `$repo->deleteOlderThan(MessageRepository::RETENTION_DAYS)` in `latest()` or at the top of the private page.
  - Use an HMAC with a secret from config: `hash_hmac('sha256', $key, $config['app_secret'])`.
  - Add a sentence to `privacy.sections` about the IP hashes kept for up to 24 hours.

**R5. Accessibility, medium: the focus ring on the language switcher is clipped (WCAG 2.4.7, verified by screenshot)**
- Where: `public/assets/css/main.css:252-257` (`.lang-switch ul { overflow:hidden; border-radius:999px }`) together with `:focus-visible { outline-offset:2px }` at 135-139.
- Scenario: when a keyboard user focuses "РУС", only a thin left bar is visible. The top, bottom and right edges are clipped, and the right edge would be the same colour as the selected "ENG" background anyway.
- Fix:
  ```css
  .lang-switch a:focus-visible { outline-offset:-3px; outline-color: var(--text); }
  ```
  Or remove `overflow:hidden` and round the first and last links instead.

**R6. Accessibility, low/medium: the email hint is not linked to its field (1.3.1 / 3.3.2)**
- Where: `public/contact.php:111-114`, `contact.php:49-55`.
- Problem: `#email-hint` is never referenced, so screen readers do not read it. When there is an error, `aria-describedby` points only to the error message.
- Fix: let `$fieldAttrs` take extra ids, so that `$fieldAttrs('email', ['email-hint'])` produces `aria-describedby="email-hint email-error"` (or just `email-hint` when there is no error). Also move the hint below the input.

**R7. Accessibility, low: keyboard order does not match visual order on desktop (2.4.3 / 1.3.2)**
- Where: `public/app/templates/header.php:66` vs `:104`; `main.css:861,866` (`order:2/3`).
- Problem: at 1024 px and wider the menu appears before the language and theme controls, but Tab goes brand → ҚАЗ/РУС/ENG → theme → menu (I confirmed the sequence in Chrome).
- Fix: put `<nav class="site-nav">` before `.header-tools` in the HTML and use `order` only in the mobile layout.

**R8. Accessibility, low: theme button announcements and Escape behaviour**
- Where: `public/assets/js/main.js:27-28`, `:64-70`.
- The button changes its `aria-label` ("Switch to light theme") and also sets `aria-pressed="true"`. A screen reader then reads "Switch to light theme, pressed", which is contradictory.
- The global Escape handler moves focus to the menu button even when the user is typing in a form field while the menu is open.
- Fix:
  - Use a fixed label ("Dark theme") with `aria-pressed`, or keep the changing label and drop `aria-pressed`.
  - In the keydown handler, act only if `nav.contains(document.activeElement) || document.activeElement === menuButton`.

**R9. Accessibility/robustness, low: page sections can stay invisible**
- Where: `public/assets/css/main.css:811-820`, `public/assets/js/theme-init.js:8`.
- Problem: the class that hides `.reveal` sections (`.js`) is added by `theme-init.js`, but only `main.js` makes them visible again. If `main.js` fails to load or throws an error, the sections stay at opacity 0. Printing has the same effect for any section below the fold that was never scrolled into view.
- Fix: add a `reveal-ready` class in `main.js` just before observing, and change the selector to `.reveal-ready .reveal`. Add:
  ```css
  @media print { .reveal { opacity:1 !important; transform:none !important } }
  ```

**R10. Maintainability, medium/low: content and configuration are duplicated or mixed into templates (NFR-07)**
- Profile URLs are hard-coded in `contact.php:67,71`, `templates/footer.php:9-10` and `projects.php:31`.
- The skills list (`projects.php:6`) and hobbies (`interests.php:6-10`) are defined in the page files, although NFR-07 says content lives in the language files.
- `skills_tools_list` is a single comma-style string rendered as one `<li>` (`projects.php:47-49`).
- The private section list is written twice (`private/index.php:52` and `:86`).
- Security headers are set both in `.htaccess:28-32` (`Header always set`) and in `bootstrap.php:46-51`. This can send each header twice, and CSP/HSTS exist only in PHP. `X-Powered-By: PHP/8.3.6` is exposed locally.
- Fix:
  - Create `app/site.php` returning `['profiles'=>[...], 'skills'=>[...], 'hobbies'=>[...]]`.
  - Make `skills_tools_list` an array.
  - Reuse `$sections` (keep an `$publicSections` variable).
  - Keep headers in one place and add `header_remove('X-Powered-By');`.

**R11. Test gaps, medium**
- The 30-minute idle timeout (NFR-05) is not tested at all, even though `Auth::user(?int $now)` is designed to make it testable.
- The cookie `Secure` flag is never checked.
- T-34 tests `tools/router.php`, not the real `.htaccess` rules; U-20 only checks that the file contains "Require all denied".
- Nothing tests MySQL-specific behaviour (R1) or parallel requests (R2).
- `start_session()` does not set `session.gc_maxlifetime`. The default is 1440 seconds (24 minutes), so on a host with session cleanup enabled, sessions may end before the promised 30 minutes (uncertain for InfinityFree).
- Fix:
  - Add a unit test: `$_SESSION=['user'=>..., 'last_seen'=>$now-1801]; check(Auth::user($now)===null)`.
  - Add `ini_set('session.gc_maxlifetime','1800')` in `start_session()`.
  - Add a deploy smoke script that curls `/app/config.php` (expect 403), `http://` (expect 301) and checks headers on the live site.

**R12. Maintainability, low: the design document no longer matches the code**
- Where: `docs/03-design.md` §3.2 and `docs/diagrams/class-diagram.mmd`.
- The diagram lists:
  - `I18n::urlFor` (the code has `url`)
  - `View::render` (does not exist)
  - `Validator::contact(input)` (the code splits this into `cleanContact` + `contact`)
  - `Auth --> RateLimiter` (the limiter is actually used by `login.php`)
  - `RateLimiter(key)` signatures (the real class also takes a scope)
- The `login_attempts` table also stores contact-form counts, so the name is misleading.
- Fix: regenerate the diagram from the real classes and rename the table to `rate_events`, or document that it is shared.

## Overall assessment
The project is well built for a student assignment:
- Every query is a prepared statement and every output is escaped.
- Server-side access control, roles, CSRF on every POST (including logout), session regeneration, a strict CSP, the `setup.php` token guard and the git-ignored secrets are all done correctly. I found no XSS, SQL injection or open redirect.
- The test suite maps cleanly to the acceptance criteria.

The real weaknesses are in the brute-force protection:
- MySQL's accent-insensitive comparison of usernames (R1) and the race between counting and recording attempts (R2) both undermine the "5 attempts per 15 minutes" requirement.
- IP handling behind proxies and over IPv6 is naive (R3).
- The 12-month deletion promise is only partly enforced (R4).

Fix R1–R4 and R5 before deployment; the rest is polish.
