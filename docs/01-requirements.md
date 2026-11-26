# T1. Requirements Baseline and Agile Plan

Project: personal website of **Talgatbek Abilkhaiyr** (KBTU, SITE, Information Systems, 2024–2028)
Course: Software Engineering, TSIS #01 "Vibe-Coded Personal Website"
Baseline date: 2026-11-26. Deadline: 2026-12-06 23:59:59.

This document was written **before any code was generated**. Every requirement has an ID.
Later documents use the same IDs: design (`03-design.md`), tests (`06-testing.md`) and the
traceability table.

## 1. Target audience

| Audience | What they want from the site |
|---|---|
| Course teacher and teaching assistants | Check the required content, the three languages, security and the engineering evidence. |
| Future internship / job recruiters (Kazakhstan and Europe) | Quickly see education, skills, a real project and how to contact me. |
| Master's programme admission staff | See the study path, completed subjects and future plans. |
| Classmates and friends | See my projects and interests, send a message. |
| Me (owner) | Keep a private CV, notes, contacts and drafts behind a real login and read messages from visitors. |

Visitors may speak **Kazakh, Russian or English** and may use a phone or a desktop.

## 2. User goals

- G1. Understand who I am in less than 30 seconds (home page).
- G2. Find my education, subjects, skills and project without searching.
- G3. Read everything in their own language and switch language at any moment.
- G4. Contact me without seeing my phone number or private email.
- G5. (Owner / reviewer) Log in and see content that is not public.

## 3. Scope

In scope:
- Public pages: Home, Education, Projects & Skills, Interests, Plans, Contact, Privacy, 404.
- Kazakh, Russian and English for all content, navigation, buttons, validation messages and page metadata.
- Light / dark theme switcher.
- Contact form that stores messages in a database (no email sending).
- Login with real server-side access control, private area, two roles (owner, reviewer).
- Hosting on InfinityFree (free subdomain, HTTPS).
- Documentation for all 8 assessed tasks, automated tests, agentic code review.

## 4. Constraints

- C1. Hosting must be **InfinityFree** free plan: PHP 8 + MySQL, Apache with `.htaccess`, no SSH, no Node.js runtime, no outgoing email from PHP on the free plan.
- C2. Do not buy hosting, domains or vibe-coding subscriptions.
- C3. Truthful information only. No private identifiers, home address, phone number, grades or documents.
- C4. Individual work; the design must be original (not a copy of the reference sites).
- C5. Deadline 2026-12-06. About 10 calendar days.
- C6. The public source repository must not contain secrets or the private-area content.

## 5. Exclusions (out of scope)

- No blog, no comments, no CMS editor in the browser.
- No password reset by email (InfinityFree free plan cannot send mail reliably). The owner resets a password with `setup.php` / phpMyAdmin (documented).
- No user self-registration. Only the owner and one reviewer account exist.
- No photos (owner decision 2026-11-26).
- No analytics, trackers, external fonts or CDNs.
- No additional languages beyond KZ/RU/EN.

## 6. Risks

| ID | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| R1 | Machine-translated Kazakh text is wrong or unnatural | Medium | High (incomplete requirement) | Owner reviews every Kazakh string; glossary in `05-multilingual-accessibility.md`. |
| R2 | Private content leaks through the public GitHub repo | Medium | High | Private content is in a git-ignored file; only an example file is committed; secret scan before push. |
| R3 | Weak login (brute force, session theft) | Medium | High | `password_hash`, rate limiting, CSRF tokens, secure cookies, session regeneration, HTTPS. |
| R4 | InfinityFree outage or slow DNS / SSL activation | Medium | Medium | Deploy early (Sprint 2), keep source backup in Git, site degrades gracefully if DB is down. |
| R5 | AI generates fake facts (achievements, grades) | Medium | High | Every claim is checked against the owner's answers; content inventory lists the source of each fact. |
| R6 | Deadline is short | Medium | Medium | Small scope, no framework, prioritised backlog (MoSCoW). |
| R7 | Spam through the contact form | High | Low | Honeypot field, CSRF token, length limits, rate limit. |

## 7. Functional requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-01 | The home page shows a short introduction, a timeline of my study path and a clearly visible language selector. | Must |
| FR-02 | The Education page shows KBTU, the school (SITE), the major (Information Systems, 2024–2028) and my previous schools (School No. 32 Astana, grades 1–10; Zialy Urpaq school, grade 11; graduated 2024). | Must |
| FR-03 | The Education page lists completed subjects with an accurate one-sentence description each, without grades. | Must |
| FR-04 | The Projects & Skills page shows the Family Budget Tracker project (description, team context, stack, public GitHub link) and my technical skills. | Must |
| FR-05 | The Interests page shows hobbies (basketball, football, esports) and study milestones. | Must |
| FR-06 | The Plans page shows future study and career plans. | Must |
| FR-07 | The Contact page shows public professional links (GitHub, LinkedIn) and a contact form (name, email, message) with server-side validation and localized error messages. Valid messages are stored in the database. | Must |
| FR-08 | A Privacy page explains what is collected, why, how long it is kept and how to ask for deletion. | Must |
| FR-09 | Every page has a language switcher (Қазақша / Русский / English). Switching keeps the visitor on the same page, and the choice is remembered for the next pages. | Must |
| FR-10 | Every page has a light / dark theme switcher. The choice is remembered; the default follows the system setting. | Should |
| FR-11 | A login page authenticates a user with username and password on the server. Only authenticated users can open the private area, which contains: detailed CV, study notes & plans, private contacts, project drafts. | Should (optional in brief, chosen by owner) |
| FR-12 | There are two roles. The **owner** also sees messages from the contact form. The **reviewer** (account for the teacher) sees the private content but not visitor messages. | Should |
| FR-13 | A logged-in user can log out; the session is destroyed on the server. | Should |
| FR-14 | An unknown URL shows a localized 404 page with a link back home. | Should |

## 8. Non-functional requirements

| ID | Category | Requirement (measurable) |
|---|---|---|
| NFR-01 | Responsiveness | All pages work from 320 px to 1920 px wide with no horizontal scrolling. On narrow screens the navigation becomes a menu button. |
| NFR-02 | Usability | Every public page is reachable from every other page in 1 click (persistent navigation). The current page is highlighted. Switching language keeps the current page. |
| NFR-03 | Accessibility | Target WCAG 2.1 AA: automated axe-core scan has **0 serious or critical violations** on every page in every language; skip link; visible focus; all functions available by keyboard; text contrast ≥ 4.5:1 in both themes; correct `lang` attribute; meaningful unique `<title>` per page and language; respects `prefers-reduced-motion`. |
| NFR-04 | Privacy | No phone number, home address, grades, ID numbers or documents are published. Private-area content and secrets are not in the public repository. No third-party trackers, fonts or CDNs. Contact messages are deleted after 12 months at the latest. |
| NFR-05 | Security | HTTPS only (HTTP redirects to HTTPS); passwords stored with `password_hash()`; CSRF token on every POST form; max 5 failed logins per username+IP in 15 minutes; prepared SQL statements; all output escaped; session cookie `HttpOnly`, `Secure`, `SameSite=Lax`; session ID regenerated after login; idle timeout 30 minutes; security headers (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy); `app/` folder not reachable from the web. |
| NFR-06 | Performance | No CSS/JS framework. Each page (HTML+CSS+JS) is under 100 KB uncompressed. Static assets are cached by the browser. |
| NFR-07 | Maintainability | Content is stored in language files, separate from templates. One stylesheet with design tokens. README and AGENTS.md describe structure, commands, conventions and acceptance criteria. Automated tests run with one command. |
| NFR-08 | Compatibility & dependability | Works in the latest Chrome, Firefox, Safari and Edge. Public pages work without JavaScript. If the database is unavailable, public pages still work and the form/login show a friendly error instead of a crash. |
| NFR-09 | Internationalisation | UTF-8 everywhere (HTTP header, `<meta charset>`, database `utf8mb4`). Kazakh letters (ә ғ қ ң ө ұ ү һ і) display correctly on the deployed site. The three language files always have the same keys. |

## 9. User stories and acceptance criteria

Acceptance criteria (AC) are referenced by tests in `06-testing.md`.

**US-01 (FR-01, FR-09).** As a visitor, I want to see a short introduction in my language, so that I quickly understand who the owner is.
- AC-01.1 The home page shows name, study programme and a 2–3 sentence introduction.
- AC-01.2 The language selector is visible in the header without scrolling on desktop and mobile.

**US-02 (FR-02, FR-03).** As a teacher or recruiter, I want to see education and completed subjects, so that I can understand the owner's background.
- AC-02.1 The Education page names KBTU, SITE, Information Systems, 2024–2028 and both previous schools.
- AC-02.2 Each listed subject has a description. No grades are shown.

**US-03 (FR-04).** As a recruiter, I want to see a real project with a link, so that I can check the owner's skills.
- AC-03.1 Family Budget Tracker is shown with description, team context, tech stack and a working link to the public GitHub repository.
- AC-03.2 Skills list contains SQL, Python, C++, Java, JavaScript.

**US-04 (FR-05, FR-06).** As a visitor, I want to see interests and plans, so that I know the owner as a person.
- AC-04.1 Interests page lists basketball, football and esports with favourite teams/players.
- AC-04.2 Plans page lists master's programme, relocation (Astana / Europe) and career goal.

**US-05 (FR-07).** As a visitor, I want to send a message without seeing private contact data.
- AC-05.1 Empty or invalid fields show a localized error next to the field; entered values are kept.
- AC-05.2 A valid message is stored and a localized success message is shown.
- AC-05.3 A request without a valid CSRF token is rejected.
- AC-05.4 A bot that fills the hidden honeypot field is not stored.

**US-06 (FR-08).** As a visitor, I want to know how my data is handled.
- AC-06.1 The privacy page exists in all three languages and is linked from the footer and from the form.

**US-07 (FR-09, NFR-09).** As a visitor, I want to switch language on any page and stay on that page.
- AC-07.1 Each page has links to KZ, RU, EN; clicking one reloads the same page in that language.
- AC-07.2 The `<html lang>` attribute and `<title>` change with the language.
- AC-07.3 The chosen language is remembered when I open another page.
- AC-07.4 All three language files have identical keys and no empty values.

**US-08 (FR-10).** As a visitor, I want a dark theme.
- AC-08.1 The theme button switches light/dark and the choice survives a page reload.

**US-09 (FR-11, FR-12, FR-13).** As the owner, I want a private area that only logged-in users can open.
- AC-09.1 Opening `/private/` without login redirects to the login page.
- AC-09.2 Wrong credentials show one generic error ("wrong username or password").
- AC-09.3 After 5 failed attempts the login is blocked for 15 minutes.
- AC-09.4 Correct credentials open the private area with CV, notes & plans, private contacts and drafts.
- AC-09.5 The reviewer does not see visitor messages; the owner does.
- AC-09.6 After logout, `/private/` is not accessible with the old session.

**US-10 (FR-14).** As a visitor who typed a wrong URL, I want a helpful error page.
- AC-10.1 An unknown URL returns HTTP 404 with a localized page and a link home.

**US-11 (NFR-01..NFR-08).** As any visitor, I want a fast, accessible, secure site on any device.
- AC-11.1 No horizontal scroll at 320, 375, 768, 1280 px.
- AC-11.2 axe-core: 0 serious/critical violations on all pages (both themes checked manually).
- AC-11.3 Security headers present; HTTP redirects to HTTPS on the deployed site.
- AC-11.4 All internal links return 200 (except the intentional 404 test).

## 10. Product backlog (MoSCoW)

| # | Item | Requirements | Priority | Estimate | Sprint |
|---|---|---|---|---|---|
| B1 | Requirements, content inventory, privacy review | all | Must | 3 h | 1 |
| B2 | Sitemap, wireframes, UML, architecture | all | Must | 3 h | 1 |
| B3 | Layout, navigation, CSS tokens, theme | FR-01, FR-10, NFR-01..03 | Must | 4 h | 1 |
| B4 | i18n mechanism + KZ/RU/EN content | FR-09, NFR-09 | Must | 5 h | 1 |
| B5 | Public pages content | FR-01..FR-06, FR-08 | Must | 4 h | 1 |
| B6 | Contact form + DB storage | FR-07 | Must | 3 h | 2 |
| B7 | Login, sessions, roles, private area | FR-11..FR-13 | Should | 5 h | 2 |
| B8 | 404 page, `.htaccess`, security headers | FR-14, NFR-05 | Should | 1 h | 2 |
| B9 | Automated tests (unit, e2e, accessibility) | NFR-* | Must | 4 h | 2 |
| B10 | Agentic code review and fixes | T7 | Must | 2 h | 2 |
| B11 | Deploy to InfinityFree, test public URL | T8 | Must | 2 h | 3 |
| B12 | Manual user test with another person | T6 | Must | 1 h | 3 |
| B13 | Kazakh translation review by owner | R1 | Must | 1 h | 3 |
| B14 | Report PDF, AI evidence, Demo.txt, reflection | T8 | Must | 3 h | 3 |
| B15 | Scroll animations | Enhancement | Could | 1 h | 2 |
| B16 | Extra languages (TR/JP) | — | Won't (this release) | — | — |

## 11. Agile plan

Three short sprints (time-boxed), mapped to the teacher checkpoints.

| Sprint | Dates | Goal | Backlog | Checkpoint |
|---|---|---|---|---|
| Sprint 1 | Nov 26 – Nov 28 | Approved requirements and design, first local version in 3 languages | B1–B5 | CP1 Requirements, CP2 Design |
| Sprint 2 | Nov 29 – Dec 2 | Form, login, tests, agentic review, first deployment | B6–B10, B15 | CP3 Prototype, CP4 Quality |
| Sprint 3 | Dec 3 – Dec 6 | Public launch, manual test, evidence package, submission | B11–B14 | CP5 Launch |

Definition of done for every backlog item: code committed with a meaningful message,
tests pass (`npm test`), the item is linked to its requirement in the traceability table,
and the text exists in all three languages.

## 12. Requirements change log

The baseline above was approved on 2026-11-26. Later changes are recorded here so the
history stays traceable.

| Date | Item | Change | Reason |
|---|---|---|---|
| 2026-11-26 | FR-04, AC-03.1 | "my role" → "team context" | The owner did not describe a specific role in the team project; writing one would be a false claim (risk R5). |
| 2026-11-26 | NFR-05 | Added: usernames are lower-case ASCII; a second limit of 50 failed logins per username in 15 minutes; rate-limit keys are keyed hashes kept 24 h | Agentic code review findings R1–R4 (see `07-ai-workflow.md`). |
| 2026-11-26 | NFR-01 | Desktop navigation from 1024 px (was 900 px in the wireframe) | The Kazakh menu did not fit at 900 px (defect DEF-02). |
