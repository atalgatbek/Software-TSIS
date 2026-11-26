# T3. Software Design and UML

Editable diagram sources (Mermaid) are in `docs/diagrams/`. They render on GitHub and in the
report build (`npm run report`).

## 1. Sitemap

Source: `docs/diagrams/sitemap.mmd`

```mermaid
flowchart TD
    H["Home<br/>index.php"]
    H --> E["Education<br/>education.php"]
    H --> P["Projects & Skills<br/>projects.php"]
    H --> I["Interests<br/>interests.php"]
    H --> PL["Plans<br/>plans.php"]
    H --> C["Contact<br/>contact.php"]
    H --> PR["Privacy<br/>privacy.php"]
    H --> L["Login<br/>login.php"]
    L -->|authenticated| D["Private area<br/>private/index.php"]
    D --> CV["Detailed CV"]
    D --> N["Notes & plans"]
    D --> PC["Private contacts"]
    D --> DR["Project drafts"]
    D --> M["Visitor messages<br/>(owner only)"]
    D -->|POST| LO["Logout<br/>logout.php"]
    X["Any unknown URL"] --> NF["404.php"]
```

Every page is available in three languages through `?lang=kk|ru|en`. The header navigation
is the same on every public page, so any public page is one click away (NFR-02).

## 2. Low-fidelity wireframes

### Desktop (≥ 1024 px)

```
+--------------------------------------------------------------------------+
| [TA] Talgatbek Abilkhaiyr      Home Education Projects Interests Plans   |
|                                Contact      [ҚАЗ|РУС|ENG]  [☾]  [Login]  |
+--------------------------------------------------------------------------+
|                                                                          |
|   Hi, I am Abilkhaiyr                                                    |
|   Information Systems student at KBTU (SITE), 3rd year                   |
|   2–3 sentence introduction ......................................       |
|   [ See my project → ]   [ Contact me ]                                  |
|                                                                          |
|   MY PATH (timeline)                                                     |
|   2024–2028  ●  KBTU — Information Systems                               |
|              |                                                           |
|   2024       ●  Graduated from Zialy Urpaq school                        |
|              |                                                           |
|   …–2023     ●  School No. 32, Astana                                    |
|                                                                          |
|   [card] Education   [card] Projects   [card] Interests   [card] Plans   |
|                                                                          |
+--------------------------------------------------------------------------+
| GitHub · LinkedIn · Privacy                 © 2026 Talgatbek Abilkhaiyr  |
+--------------------------------------------------------------------------+
```

### Mobile and tablet (< 1024 px)

```
+----------------------------+
| [TA] Abilkhaiyr   [☾] [≡]  |
| [ҚАЗ | РУС | ENG]          |
+----------------------------+
| (menu opens as a list)     |
|  Home                      |
|  Education                 |
|  Projects                  |
|  ...                       |
+----------------------------+
| Hi, I am Abilkhaiyr        |
| Information Systems, KBTU  |
| Intro text ............... |
| [ See my project → ]       |
|                            |
| MY PATH                    |
| ● 2024–2028 KBTU           |
| ● 2024 Zialy Urpaq         |
| ● School No. 32            |
|                            |
| [card Education]           |
| [card Projects]            |
| [card Interests]           |
| [card Plans]               |
+----------------------------+
| GitHub · LinkedIn          |
| Privacy                    |
+----------------------------+
```

### Contact page (both sizes, one column)

```
+------------------------------------------+
| Contact                                  |
| GitHub →     LinkedIn →                  |
|                                          |
| Name     [______________________]        |
|          ! Please enter your name        |  <- localized error under field
| Email    [______________________]        |
| Message  [______________________]        |
|          [______________________]        |
| (hidden honeypot field)                  |
| [ Send ]                                 |
| Your data is used only to reply. Privacy |
+------------------------------------------+
```

### Private area

```
+------------------------------------------------------+
| Private area — logged in as owner        [Log out]   |
| [CV] [Notes & plans] [Contacts] [Drafts] [Messages]  |  <- in-page anchors
| ...section content...                                |
+------------------------------------------------------+
```

## 3. UML

### 3.1 Sequence diagram — login and access to the private area

Source: `docs/diagrams/login-sequence.mmd`

```mermaid
sequenceDiagram
    actor U as User (browser)
    participant A as Apache (.htaccess)
    participant L as login.php
    participant C as Csrf
    participant R as RateLimiter
    participant AU as Auth
    participant DB as MySQL
    participant P as private/index.php

    U->>A: GET /login.php?lang=en (HTTPS)
    A->>L: forward
    L->>C: token()
    C-->>L: random token (stored in session)
    L-->>U: login form + hidden token
    U->>A: POST username, password, token
    A->>L: forward
    L->>C: verify(token)
    alt token invalid
        L-->>U: 400 "Session expired, try again"
    end
    Note over L,R: record FIRST, count second (review R2)
    L->>R: attempt(username|ip) and attempt(username)
    R->>DB: INSERT event (HMAC key), COUNT events in last 15 min
    alt more than 5 per user+IP or 50 per user
        L-->>U: 429 "Too many attempts. Try later"
    end
    L->>AU: validUsername() then attempt(username, password)
    AU->>DB: SELECT id, password_hash, role WHERE username = ? (utf8mb4_bin)
    AU->>AU: password_verify()
    alt wrong credentials or invalid username
        AU-->>L: false
        L-->>U: 401 "Wrong username or password"
    else correct
        AU->>AU: session_regenerate_id(true), store user id + role
        L->>R: clear(username|ip)
        L-->>U: 303 redirect to /private/
        U->>P: GET /private/ (session cookie)
        P->>AU: user() - idle timeout 30 min
        AU-->>P: user (role)
        P-->>U: private content (messages only if role = owner)
    end
```

### 3.2 Class diagram — server-side components

Updated after the agentic review (finding R12): the first version showed methods that did not
exist (`urlFor`, `View::render`) and a wrong dependency (`Auth --> RateLimiter`). The diagram now
matches the code; pages are shown as `<<page>>` because they use the classes directly.

Source: `docs/diagrams/class-diagram.mmd`

```mermaid
classDiagram
    class I18n {
        +SUPPORTED$ = [kk, ru, en]
        +resolve(query, cookie, acceptLanguage)$ string
        +lang() string
        +t(key, params) string
        +list(key) array
        +url(path, lang) string
        +flatten(data)$ array
    }
    class Db {
        +available() bool
        +pdo() PDO
        +driver() string
    }
    class Csrf {
        +token()$ string
        +verify(token)$ bool
        +rotate()$
    }
    class Auth {
        +IDLE_TIMEOUT$ = 1800
        +USERNAME_PATTERN$
        +attempt(username, password) bool
        +user(now)$ array
        +isOwner()$ bool
        +logout()$
        +validUsername(name)$ bool
        +createUser(pdo, name, password, role)$
    }
    class RateLimiter {
        -scope string
        -secret string
        +attempt(key, now) bool
        +clear(key)
        +normalizeIp(ip)$ string
    }
    class Validator {
        +cleanContact(input)$ array
        +contact(data, i18n)$ array
    }
    class MessageRepository {
        +RETENTION_DAYS$ = 365
        +save(name, email, body, lang)
        +latest(limit, now) array
        +delete(id)
        +deleteOlderThan(days, now)
    }
    class View {
        +e(value)$ string
        +redirect(url, status)$
    }
    class LoginPage {
        <<page>>
        login.php
    }
    class ContactPage {
        <<page>>
        contact.php
    }
    class PrivatePage {
        <<page>>
        private/index.php
    }
    LoginPage --> Csrf
    LoginPage --> RateLimiter
    LoginPage --> Auth
    ContactPage --> Csrf
    ContactPage --> Validator
    ContactPage --> RateLimiter
    ContactPage --> MessageRepository
    PrivatePage --> Auth
    PrivatePage --> MessageRepository
    LoginPage ..> Db
    ContactPage ..> Db
    PrivatePage ..> Db
    Validator --> I18n
    Auth ..> Csrf : rotate after login
```

## 4. Architecture

**Style:** server-rendered multi-page website. Plain PHP 8 (no framework) on Apache, MySQL
for dynamic data, one CSS file, two small JavaScript files. This matches the InfinityFree
free plan (constraint C1).

```
public/                 ← uploaded to InfinityFree "htdocs"
├── .htaccess           HTTPS redirect, security headers, 404 handler, deny /app
├── index.php … privacy.php, contact.php, login.php, logout.php, setup.php, 404.php
├── private/index.php   private area (requires login)
├── assets/css/main.css design tokens, layout, light/dark themes
├── assets/js/theme-init.js   sets theme before first paint (no flash)
├── assets/js/main.js   theme toggle, mobile menu, reveal animation
└── app/                NOT reachable from the web (.htaccess "Require all denied")
    ├── bootstrap.php   config, session, headers, I18n, DB
    ├── config.php      secrets (git-ignored); config.example.php is committed
    ├── private-content.php  private area texts (git-ignored); *.example.php committed
    ├── lang/kk.php ru.php en.php   all public texts (content separate from templates)
    ├── site.php        language-independent data: profile links, skills, hobbies
    ├── lib/*.php       I18n, Db, Csrf, Auth, RateLimiter, Validator, MessageRepository, View
    ├── templates/      header.php, footer.php
    └── sql/            schema.mysql.sql, schema.sqlite.sql
```

**Request flow.** Apache applies `.htaccess` (HTTPS redirect, headers) → the page script
includes `app/bootstrap.php` → bootstrap loads config, starts a hardened session, resolves
the language and opens the database lazily → the page reads its texts through `I18n::t()`
and renders the shared header/footer templates → HTML is sent. The database is touched only
by the contact form, login and private area, so public pages keep working if MySQL is down
(NFR-08).

**Page / component structure.** Each public page is a thin PHP file: it sets the page key
(used for title, description and active menu item), includes the header template, prints
its sections from the language file and includes the footer. Shared UI parts (navigation,
language switcher, theme button, footer) exist once in `app/templates/`.

**Navigation.** One `<nav>` list rendered from an array of page keys, so the menu is
identical on every page. The current page has `aria-current="page"`. On narrow screens a
menu button (`aria-expanded`) shows / hides the list; without JavaScript the list is simply
shown.

**Language switching mechanism.**
1. Language resolution order: `?lang=` query parameter → `lang` cookie → browser
   `Accept-Language` header → default `en`. Only `kk`, `ru`, `en` are accepted (allow-list).
2. When `?lang=` is valid, the choice is stored in a cookie for one year (`SameSite=Lax`).
3. The switcher links point to **the same page** with another `?lang=` value, so the visitor
   is never lost (FR-09). Internal links keep the current `lang` parameter.
4. `<html lang="kk|ru|en">`, `<title>`, `<meta name="description">`, Open Graph locale and
   `<link rel="alternate" hreflang>` are produced from the language file.
5. Validation and error messages come from the same language files.

**Storage approach.**

| Data | Where | Why |
|---|---|---|
| Public texts (3 languages) | `app/lang/*.php` (in Git) | Versioned, reviewable, separate from templates. |
| Private-area texts | `app/private-content.php` (git-ignored, uploaded manually) | Never in the public repo. |
| Secrets (DB password, setup token) | `app/config.php` (git-ignored) | Never in the repo. |
| Users (username, password hash, role) | MySQL `users` | Hashes only, server-side. |
| Rate-limit events (login and contact form, HMAC keys only, kept 24 h) | MySQL `login_attempts` | Rate limiting across requests. The table name is historical; renaming was rejected in the review (R12). |
| Contact messages | MySQL `messages` | Owner reads them in the private area. |
| Login state | PHP session (server) + session cookie | Standard, revocable on logout. |
| Language choice | Cookie `lang` | Needed by the server to render the right language. |
| Theme choice | Browser `localStorage` | Pure UI preference; server does not need it. |

## 5. Design decisions and trade-offs

**D1. Server-side translations (PHP arrays) instead of client-side JSON + JavaScript.**
- Chosen because the correct language, `lang` attribute, title and meta description are in
  the first HTML response (better for accessibility, search engines and visitors without
  JavaScript), and form validation messages are produced on the server anyway.
- Trade-off: switching language reloads the page; local preview needs PHP (`php -S`) instead
  of opening the file directly.

**D2. Plain PHP + hand-written CSS instead of a framework (Bootstrap/Tailwind/React).**
- Chosen because pages stay tiny (NFR-06), there are no third-party runtime licences or
  supply-chain risks, nothing needs a build step on InfinityFree, and every line can be
  explained during the demonstration (Definition of Done).
- Trade-off: more CSS written by hand and no ready-made components; responsive behaviour and
  accessibility must be tested by us.

**D3. Real session-based login with a database instead of HTTP Basic Auth (`.htpasswd`).**
- Chosen because it supports roles (owner / reviewer), a real logout, rate limiting, a
  localized login page and CSRF protection. Basic Auth has no logout and no rate limiting.
- Trade-off: more code that must be secured and tested (sessions, CSRF, brute force).

**D4. Private content in a git-ignored server file instead of the database or the repo.**
- Chosen because the content is long formatted text edited rarely; keeping it out of Git
  guarantees it never appears in the public repository (risk R2).
- Trade-off: the file is not versioned and must be backed up and uploaded manually.

**D5. `?lang=` query parameter instead of `/kk/…` path prefixes.**
- Chosen because it needs no URL rewriting, works on any Apache host and keeps one PHP file
  per page.
- Trade-off: URLs are less pretty; mitigated with `hreflang` alternates and the cookie.

## 6. Reuse and licences

No third-party code, fonts, icons or images are shipped to the server. All runtime code,
CSS and SVG icons were written for this project (MIT licence, see `LICENSE`).
Development-only tools (not deployed) are listed with their licences in `LICENSES.md`.
Design ideas (not code) were studied from mihaileric.com (short professional identity),
lexfridman.com (simple navigation, grouped topics) and karpathy.ai (chronological timeline,
restrained design), as recommended by the course.
