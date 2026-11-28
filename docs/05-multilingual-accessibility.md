# T5. Multilingual and Accessible Experience

## 1. What is translated

Everything a visitor can see or hear is in Kazakh, Russian and English:

| Item | Where | Check |
|---|---|---|
| Page content (all sections, lists, timeline) | `public/app/lang/{kk,ru,en}.php` | U-01, U-02, U-04, U-06 |
| Navigation labels, skip link, menu button, theme button labels | `nav.*` | T-02, T-11, T-12 |
| Buttons and links ("Send message", "Log in", "Log out", "Delete"…) | `contact.*`, `login.*`, `private.*` | T-16, T-27 |
| Validation and error messages | `contact.errors.*`, `login.error_*` | T-16, T-17, T-23, T-37 |
| Page metadata: `<title>`, `meta description`, `og:title`, `og:locale`, `hreflang` | `pages.*`, header template | T-02, T-32 |
| `<html lang>`, `Content-Language` header | `bootstrap.php`, header template | T-02, T-04 |
| 404 and 500 error pages | `notfound.*`, `error.*` | T-08 |
| Private area labels (content texts per language in `private-content.php`) | `private.*` | T-24, T-25 |

**Exception (documented):** `setup.php` is a one-time administrator tool used only by the
owner, so it is English only. Proper names (Family Budget Tracker, React, FastAPI,
Golden State Warriors, FURIA…) are not translated.

## 2. How switching works

- The switcher (ҚАЗ / РУС / ENG) is in the header of **every** page, including the login,
  private area and 404 page, and links to **the same page** in the other language.
- The choice is stored in the `lang` cookie (1 year), so the next pages open in the same
  language; internal links also carry `?lang=`.
- First visit without a choice: the browser language (`Accept-Language`) is used, then English.
- Each language link has `lang` and `hreflang` attributes, a full language name for screen
  readers (for example "Қазақша") and `aria-current="true"` for the active language.

## 3. Encoding

- Files are saved as UTF-8 without BOM. The server sends `Content-Type: text/html; charset=UTF-8`;
  pages also have `<meta charset="UTF-8">`; `.htaccess` has `AddDefaultCharset UTF-8`.
- MySQL tables use `utf8mb4` (DSN contains `charset=utf8mb4`), so Kazakh names in messages are stored correctly.
- Kazakh letters ә ғ қ ң ө ұ ү һ і are checked by tests U-03 and T-04.
  **After deployment** the same check must be done on the live URL (`docs/08-deployment.md`, launch checklist L-05).

## 4. Consistent terminology (glossary)

The same English term is always translated with the same word.

| English | Қазақша | Русский |
|---|---|---|
| Home | Басты бет | Главная |
| Education | Білім | Образование |
| Projects | Жобалар | Проекты |
| Interests | Қызығушылықтар | Интересы |
| Plans | Жоспарлар | Планы |
| Contact | Байланыс | Контакты |
| Privacy (statement) | Құпиялылық (туралы мәлімдеме) | Конфиденциальность (политика) |
| Log in / Log out | Кіру / Шығу | Войти / Выйти |
| Private area | Жеке бөлім | Личный раздел |
| Kazakh-British Technical University (KBTU) | Қазақстан-Британ техникалық университеті (ҚБТУ) | Казахстанско-Британский технический университет (КБТУ) |
| School of Information Technology and Engineering | Ақпараттық технологиялар және инженерия мектебі | Школа информационных технологий и инженерии |
| Information Systems | Ақпараттық жүйелер | Информационные системы |
| Major | Мамандық | Направление |
| Grade (school year) | Сынып | Класс |
| Milestones | Белестер | Этапы |
| Master's degree | Магистратура | Магистратура |
| Message | Хабарлама | Сообщение |
| Email | Электрондық пошта | Электронная почта / email |
| Password | Құпиясөз | Пароль |
| Owner / Reviewer | Иесі / Тексеруші | Владелец / Проверяющий |
| Dark / light theme | Қараңғы / жарық тақырып | Тёмная / светлая тема |

Tone: polite and neutral. Russian uses the formal «вы»; Kazakh uses the formal «сіз».

## 5. Translation review

Translations were drafted by the AI assistant and must be reviewed by a person
(the course says untranslated or misleading text counts as an incomplete requirement).

| Step | Who | Status |
|---|---|---|
| Automatic checks: same keys, no empty strings, no English left in kk/ru, same list lengths | tests U-01…U-06 | ✅ passed |
| Russian read-through on every page | Owner (native speaker) | ✅ 2026-11-28 — no corrections needed |
| Kazakh read-through on every page, especially subject names and the privacy statement | Owner (native speaker) | ✅ 2026-11-28 — no corrections needed |
| Check personal names in Cyrillic (Талғатбек Әбілхайыр / Талгатбек Абилхаир in meta descriptions) | Owner | ✅ 2026-11-28 — corrected on the deployed site (see below) |
| Check on the deployed site | Owner | ✅ 2026-11-28 — found the name error below |

Corrections made during review are recorded here:

| Date | Language | Before | After | Reason |
|---|---|---|---|---|
| 2026-11-26 | kk | Жоба жобалары (черновиктер) | Жобалардың алғашқы нұсқалары | Repeated word and a Russian loanword; unnatural Kazakh (found by the assistant's self-review) |
| 2026-11-28 | kk | Әбілқайыр (greeting and 6 meta descriptions) | Әбілхайыр | Owner noticed on the live site that the AI had spelled the first name wrongly in Kazakh. The AI guessed the spelling from the Latin form; only the owner knows the correct one (example of why every claim must be verified by a person). |

## 6. Accessibility

Target: **WCAG 2.1 level AA**.

| Area | What was done | Evidence |
|---|---|---|
| Structure | Landmarks `header`, `nav` (labelled), `main`, `footer`; one `h1` per page; ordered headings; lists for menus, timelines and cards; `dl` for facts | T-32, axe |
| Keyboard | Skip link as the first focusable element; visible `:focus-visible` outline (3 px); everything reachable by Tab; Escape closes the mobile menu and returns focus to the button; honeypot field has `tabindex="-1"` | T-11, T-32, T-33 |
| Screen readers | Language links have full names and `lang`; icon buttons have localized `aria-label`; menu button has `aria-expanded`/`aria-controls`; current page has `aria-current="page"`; decorative SVGs are `aria-hidden` | T-11, T-12, axe |
| Forms | Every field has a `<label>`; required fields say "required" in text; errors are text next to the field, connected with `aria-describedby`, field marked `aria-invalid`; error summary with `role="alert"` and links to fields; entered values are kept | T-16, T-17 |
| Colour and contrast | Text ≥ 4.5:1 in both themes (checked by axe in light and dark); information is never given by colour only (current language/page also uses `aria-current`, errors use text) | T-30, T-31 |
| Motion | Reveal animation only when `prefers-reduced-motion: no-preference`; content is visible without JavaScript | CSS §8, T-14 |
| Zoom and size | `rem`-based fonts, no fixed heights, works at 320 px (equals 400 % zoom of 1280 px); touch targets ≥ 44 px | T-09 |
| Images | No content images (no photo by owner decision). Favicon and icons are decorative. | — |
| Language of page | Correct `lang` on `<html>` for every language | T-02 |

**Automated result:** axe-core (WCAG 2.0/2.1 A + AA + best practices) reports
**0 serious or critical violations** on all 8 pages × 3 languages + the 404 page, the dark
theme on mobile, the open mobile menu, the form with errors and the private area (T-30, T-31).

**Manual checks to do by the owner** (with results in `06-testing.md` §4): navigate the
whole site with the keyboard only; try a screen reader (NVDA on Windows or VoiceOver on
iPhone/Mac) on Home and Contact; zoom the browser to 200 %.
