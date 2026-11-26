# T4. Vibe-Coded Implementation

## 1. Tool

| Item | Value |
|---|---|
| AI coding assistant | Claude Code (cloud session on claude.ai/code) |
| Model | Claude Opus 5.5 (`claude-opus-5-5`, shown in the session settings) |
| Mode | Agentic: the assistant reads the requirements and design docs, writes files, runs commands and tests in a Linux container, and commits to Git |
| Human role | Owner gives requirements, personal facts and decisions; reviews and approves every claim, translation and design choice |

## 2. Exact initial prompt

The workflow started with the owner sending photos of the 50+ assignment slides and these
exact messages (original language kept):

> **Message 1** (with 16 slide photos): "я тебе щас буду кидать скрины, на основе них сделай задачу, напишу делай"
>
> **Message 2 and 3:** more slide photos (Tasks 3–8, required content, design references, submission package, deadline).
>
> **Message 4:** "так что тебе нужно?"
>
> **Message 5** (personal facts, the source for `docs/02-content-privacy-ethics.md`):
> ```
> 1. Talgatbek Abilkhaiyr
> 2. School of Information and Technology (SITE) , Information Systems
> 3.School #32 Astana from 1-10 classes, ZUM(Zialy Urpaq Mektebi) 11 class, graduated year 2024
> 4.OOP, Web Dev, ADS, Database, Intro to Machine Learning, IT Audit etc
> 5. SQL, Python, C++, Java, JavaScript
> 6. FamilyBudgetTracker( My and my friends project for calcuate your budget. Link: https://github.com/atalgatbek/Family-Budget-Tracker
> 7. Нету
> 8. -
> 9. Basketball ( Favourite team : Golden State Warriors, Favourite players : Steph Curry, Kyrie Irving), Football ( favourite team : Barcelona, Como. Favourite player : Lionel Messi,  Pedri), also like cybersport( CS2 , fav team Furia and fav player Molodoy(from furia)
> 10. I want to enroll in a master's program at a university. Move to Astana/Europe. And find good job
> 11. github : https://github.com/atalgatbek
> linkedIn : https://www.linkedin.com/in/abilkhaiyr-talgatbek-7921103a2/
> 12.No
> 13.Style changer ( light and dark)
> 14. KZ/RU/EN
> 15 . Yes
> ```
>
> **Message 6** (answers to clarifying questions): study year "3rd year student (2024-2028)";
> private area "Detailed CV, Study notes & plans, Private contacts, Project drafts";
> team project "No friend names"; start "Yes, делай".

**Context engineering.** Instead of a vague "make me a website", the assistant was given
(and built itself, in this order, before writing code):
1. the full assignment text (slides),
2. the owner's facts and decisions (above),
3. `docs/01-requirements.md` — requirement IDs, constraints (InfinityFree, PHP, no purchases),
4. `docs/02-content-privacy-ethics.md` — what may and may not be published,
5. `docs/03-design.md` — sitemap, wireframes, architecture, file map,
6. the real Family Budget Tracker repository (README, `package.json`, `requirements.txt`) to describe it accurately.

## 3. First usable output

- Git tag **`v0.1-first-output`** = commit **`913fcee`** — all public pages in three languages, contact form,
  login, private area, theme switcher, responsive layout.
- Screenshots of that output: `docs/evidence/first-output/`.
- The first local smoke test (all pages × 3 languages) returned 200, 303 (private → login),
  404 (unknown URL) and 403 (`/app/`). It also found two defects that were fixed right away
  and are recorded in `06-testing.md`:
  - **DEF-01** `setup.php` with setup disabled crashed with "Cannot redeclare is_https()" because `404.php` loaded the bootstrap twice → bootstrap made idempotent.
  - **DEF-02** desktop header: brand name and "Log in" wrapped to two lines (see `home-desktop-light.png`), and the Kazakh menu overflowed at 900 px → wider header container, `nowrap`, desktop breakpoint moved to 1024 px.

## 4. How the code is organised

See `docs/03-design.md` §4 for the full file map. Key rules (also in `AGENTS.md`):

- **Semantic HTML:** `header`, `nav` (with `aria-label`), `main`, `section` with headings, `ol` for timelines, `dl` for facts, `form` with `label`s, `footer`.
- **Content separate from presentation:** all visible text is in `public/app/lang/{kk,ru,en}.php`; templates only print escaped values. Proper names that do not change between languages (team names, technologies) are in the page script.
- **Maintainable CSS:** one file, design tokens in `:root`, dark theme only overrides tokens, mobile-first media queries, numbered sections.
- **JavaScript only for enhancement:** theme button, mobile menu, reveal animation. All pages and forms work without JavaScript.
- **PHP:** `declare(strict_types=1)`, small final classes, prepared statements, all output through `View::e()`.

## 5. Inspection of generated files and dependencies

Done before each commit and again before the release (checklist):

| Check | Result |
|---|---|
| Unused code removed | A useless `str_starts_with(..., '')` check in `setup.php` and a dead `http_response_code(403)` before a redirect in `private/index.php` were found in self-review and removed. |
| Placeholder text | Only in `private-content.example.php` (intentional example, never shown when the real file exists). No "Lorem ipsum" in public pages (checked by a test). |
| Fabricated claims | Every public fact is mapped to the owner's message in the content inventory. No invented achievements, grades or roles. |
| Exposed secrets | `config.php` and `private-content.php` are git-ignored. `git grep` for passwords/tokens before pushing (see `06-testing.md`). |
| Runtime dependencies | **None.** No npm/composer packages are deployed. |
| Dev dependencies | Only `@playwright/test`, `@axe-core/playwright`, `marked` (see `LICENSES.md`), used for tests and the report build. |
