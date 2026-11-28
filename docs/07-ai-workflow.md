# T7. Repository, AI Workflow and Agentic Code Review

## 1. Tools and models

| Role | Tool | Model (as shown in the session) |
|---|---|---|
| Main coding assistant (planning, code, tests, docs, git) | Claude Code, cloud session (claude.ai/code) | Claude Opus 5.5 (`claude-opus-5-5`) |
| Independent code reviewer | Claude Code sub-agent ("general-purpose"), fresh context | Claude Opus 5.5 (inherited) |
| Browser testing | Playwright 1.63 + Chromium, axe-core 4.14 | — |
| Human | Owner: Talgatbek Abilkhaiyr — requirements, facts, decisions, review, deployment, user test | — |

The full chat transcript of the session can be exported from claude.ai/code and is attached
to `03_AI_Evidence.pdf` as an appendix. Below are the meaningful exchanges with the
**exact** prompts. In an agentic tool, some "prompts" are tool outputs (an error log, a
failing test) that the assistant reacts to; these are marked "Input (tool output)".

## 2. Context engineering

Instead of vague prompts ("make me a website"), the assistant always had:

1. **Requirements:** the 50+ assignment slides → turned into `docs/01-requirements.md`
   with IDs (FR/NFR/AC) **before** any code.
2. **Facts and boundaries:** the owner's answers (exchange E2) → content inventory with a
   source for every fact (`docs/02-content-privacy-ethics.md`).
3. **Repository map and conventions:** `docs/03-design.md` §4 and `AGENTS.md` (scope,
   commands, conventions, definition of done) — also read automatically by agents via `CLAUDE.md`.
4. **Constraints:** InfinityFree (PHP + MySQL, no SSH, no Node), no purchases, public repository.
5. **Relevant files:** the real Family Budget Tracker repository was cloned and its README,
   `package.json` and `requirements.txt` were read, so the project description is accurate.
6. **For the reviewer:** a fresh agent with a structured prompt listing the documents to read
   first, the four review areas and the output format (exchange E6).

## 3. Exchanges

### E1 — Planning: understanding the assignment

**Prompt (exact, owner):** 16 photos of slides + "я тебе щас буду кидать скрины, на основе них сделай задачу, напишу делай"

**Response (assistant; shortened with "…" here — the full text is in the exported transcript):**
> Got it. I have read all 16 slides. I will wait for the rest of the screenshots and start only when you write **"делай"**.
>
> **What I understand so far (Supervised Individual Study #01: Vibe-Coded Personal Website):**
> - **Goal:** Build and publish an original personal website through a documented vibe-coding workflow, with requirements, design, coding, testing, review and launch kept as one traceable process.
> - **Content:** Your education at KBTU, your major, your previous high school, interests, achievements, completed subjects, extracurricular activities and future plans.
> - **Privacy:** Only true information. No private identifiers, home address, phone number, grades or documents.
> - **Languages:** Kazakh, Russian and English are required. Extra languages are optional.
> - **Devices:** Must work fully on desktop and mobile.
> - **Hosting:** InfinityFree hosting with a free subdomain (for example `yourID.freedev.app`), uploaded to `htdocs`. Do not buy hosting or a domain.
> - **CSS:** Any framework is allowed (Bootstrap, Tailwind, Bulma, Materialize).
> - **Optional:** Real authentication with a threat model (a fake login page gets no credit), and private content only behind login. Animations are encouraged.
> - **8 assessed tasks:** 1. Requirements and Agile plan (at least 8 functional and 6 non-functional requirements) 2. Content, privacy and ethics review … 8. Deployment, launch evidence and reflection
> - **Rules:** Work alone and don't copy. Two very similar websites means both authors fail.
>
> **Before I start, I need these details from you:** 1. Your name as it should appear on the site 2. Your major at KBTU and your year 3. Your high school … 8. Do you have a style preference …

Two more batches of slides followed (Tasks 3–8, required content, design references,
submission package, deadline); each was answered with a summary of the new rules.

**Evaluation:** Good — the assistant summarised all rules, noticed the trap "fabricated
claims" and asked for real facts instead of inventing them. It correctly waited for the
start word. Weakness: three long summaries; one combined summary after all slides would
have been shorter.

### E2 — Planning: collecting facts and decisions

**Prompt (exact, owner):** "так что тебе нужно?"

**Response (assistant, abridged — the full text is in the transcript):** a 15-item
template (name, major, school, subjects, skills, projects, achievements, extracurricular,
hobbies, plans, public contact, photo, style, extra languages, login) with privacy notes
("don't use a phone number or your personal email"; "I recommend **no** for the login — optional, more work and more risk").

**Prompt (exact, owner):** the filled template — reproduced in full in `04-implementation.md` §2.

**Response (assistant):** three clarifying questions in a dialog: study year (owner:
"3rd year student (2024-2028)"), what goes into the private area (owner: all four
options), how to present teammates (owner: "No friend names"), and a start button
(owner: "Yes, делай").

**Evaluation:** Very useful. The assistant noticed that "achievements: none" and
"extracurricular: -" must not be filled with invented content and that teammates' names
need permission (T2). The owner chose the login although the assistant recommended "no";
the assistant followed the owner's decision. Evidence: content inventory C8, C19, C20.

### E3 — Implementation: first version

**Prompt (exact, owner):** "Yes, делай" (button), then during the work: "u can create a new repo for this task"

**Response (assistant):** explained that it cannot create GitHub repositories from the
session (access limited to one repository) and asked the owner to create an empty repo;
meanwhile it built the project in a separate local folder. Then, in this order:
requirements doc (commit `4a63cba`), content/privacy doc (`2a0ad90`), design + UML
(`f943640`), and the first usable version — all pages, three languages, form, login,
private area (`913fcee`, tag `v0.1-first-output`). The complete output is the Git diff of
these commits.

**Evaluation:** The order "requirements → privacy → design → code" made the code
traceable. The first output worked in the first smoke test except two defects (E4).
The assistant also re-read its own code and removed two pieces of dead code before
committing (see `04-implementation.md` §5).

### E4 — Debugging: crash of setup.php

**Input (tool output, exact):**
```
PHP Fatal error:  Cannot redeclare is_https() (previously declared in .../public/app/bootstrap.php:35) in .../public/app/bootstrap.php on line 35
```
**Response (assistant):** diagnosis — `setup.php` includes `404.php` when setup is
disabled, and both include `bootstrap.php`, so functions are declared twice. Fix: at the
top of `bootstrap.php`, `if (defined('APP_ROOT')) { return; }`.

**Evaluation:** Correct root cause and minimal fix; verified with curl (404 instead of a
crash) and later by test T-34.

### E5 — Testing: writing tests, distrusting a green result

**Input:** requirements with acceptance criteria (AC IDs) → the assistant wrote 20 unit
tests and 37 Playwright tests named after the AC IDs.

**Input (tool output, exact):** `✘ U-12 View::e escapes HTML (XSS protection, NFR-05) — expected '&#039; onmouseover=&#039;', got '&apos; onmouseover=&apos;'`

**Response:** the **test** was wrong, not the code (with `ENT_HTML5`, PHP writes `&apos;`,
which is equally safe); test fixed. Then **all 37 e2e tests passed on the first run** — the
assistant wrote: *"All 37 browser tests passed on the first run. That's suspicious, so I'll check that the tests can actually fail."*
and built `tools/mutation-check.sh`, which breaks 8 security/i18n rules on purpose. All 8 mutations were detected.

**Evaluation:** Good engineering habit: a green test suite was not trusted blindly.
Evidence: `docs/evidence/tests/mutation-check.txt`.

### E6 — Review: independent agentic code review

**Prompt (exact)** and **complete response** of the reviewer agent: `docs/ai/agentic-review.md`.
The reviewer reported 12 findings (R1–R12) in requirements, security, accessibility and
maintainability. Decisions and evidence: §4 below.

**Evaluation:** High value. The reviewer found real security problems the main assistant
had missed (MySQL collation, race condition) because it had a fresh context and a clear
checklist. Its claims were **not** accepted blindly: R1 was reproduced on MariaDB, R2 with
30 parallel requests, R5 with a screenshot, R7 with a recorded tab order.

### E7 — Refactoring: single source of truth (review R10)

**Input:** review finding R10 (links, skills and hobbies duplicated or inside page files;
headers set twice).

**Response (assistant):** new `app/site.php` for language-independent data; footer,
contact, projects and interests read from it; one list of private sections; security
headers only in PHP, `.htaccess` keeps only `nosniff` for static files (commit `613dd4b`).
Tests stayed green.

**Evaluation:** Behaviour unchanged (38/38 tests), less duplication. Note: the reviewer
suggested putting skills into the language files; the assistant put proper names into
`site.php` instead, because they are not translated (test U-04 would flag identical texts).

### E8 — Debugging: the assistant's own tool destroyed work

**Input (tool output, exact):**
```
public/app/lib/RateLimiter.php           REVERTED (same as commit)
public/app/lib/Auth.php                  REVERTED (same as commit)
... (7 files)
```
**Response (assistant):** *"`mutation-check.sh` undoes each mutation with `git checkout -- file`. That restores the last commit, so it also wiped my uncommitted review fixes in the files it mutated."*
It re-applied the fixes, changed the script to restore from a backup copy (`cp` before/after
instead of `git checkout`), and proved with checksums that a new run keeps uncommitted work.

**Evaluation:** A real AI mistake caught by checking `git status`. The lesson (DEF-05):
tools that modify files must never use version control to "undo" unless the tree is clean.

### E9 — Correction: verifying a reviewer suggestion before accepting it

**Input (tool output, exact):**
```
SQLSTATE[HY000]: General error: 1267 Illegal mix of collations (ascii_bin,IMPLICIT) and (utf8mb4_general_ci,COERCIBLE) for operation '='
```
**Response (assistant):** the reviewer's suggested column `CHARACTER SET ascii COLLATE ascii_bin`
breaks with a 500 error as soon as a non-ASCII username reaches a query. Corrected to
`utf8mb4_bin` (exact comparison, accepts any input), and the username rule is checked
before every query anyway. Re-verified: accented variants now match 0 rows; T-38 passes on MariaDB.

**Evaluation:** Shows why every important finding must be verified: the fix proposed by
one AI would have introduced a new bug.

## 4. Agentic review — decisions

Full findings: `docs/ai/agentic-review.md`. Verification log and screenshots:
`docs/evidence/review/`.

| Finding | Decision | What was done | Evidence |
|---|---|---|---|
| **R2** parallel requests bypass login limit | **Accepted** | `RateLimiter::attempt()` records first, then counts | Before: 21 password checks / 30 parallel requests; after: 5. U-21. |
| **R4** messages not deleted after 12 months if no new message; unsalted IP hashes | **Accepted** | Retention also in `latest()`; HMAC with `app_secret`; privacy text in 3 languages | U-14, U-25 |
| **R5** clipped focus ring on language switcher | **Accepted** | Inner outline in text colour | `R5-focus-before.png` / `R5-focus-after.png`; T-30 |
| **R6** email hint not announced | **Accepted** | `aria-describedby="email-hint email-error"` | T-16 |
| **R7** tab order ≠ visual order | **Accepted** | DOM order brand → menu → tools; CSS `order` only on mobile | Tab order before/after in `verification.txt` |
| **R8** contradictory `aria-pressed`; Escape steals focus | **Accepted** | Removed `aria-pressed`; Escape only inside the menu | T-11, T-12 |
| **R9** content invisible if JS fails; print | **Accepted** | `reveal-ready` class set by `main.js`; print styles | T-14 |
| **R10** duplication of links/data/headers | **Accepted (adapted)** | `app/site.php`; headers in one place; `X-Powered-By` removed | E7 |
| **R11** test gaps | **Accepted in part** | U-24 idle timeout, `gc_maxlifetime`, MySQL e2e mode, T-38 | U-24, `e2e-results-mysql.txt` |
| **R1** accent-insensitive usernames on MySQL | **Corrected** | Username rule accepted; the suggested `ascii_bin` column was **corrected** to `utf8mb4_bin` because `ascii_bin` caused "Illegal mix of collations" errors | MariaDB before/after in `verification.txt`; T-38 on MariaDB |
| **R3** IP handling, lockout | **Corrected** | Accepted IPv6 /64 grouping and a higher per-user limit (50/15 min, trade-off documented). **Rejected** the trusted-proxy header parsing: InfinityFree's proxy addresses are unknown, so a `trusted_proxies` list could not be filled and forwarded headers can be faked | U-22; `08-deployment.md` §4 |
| **R12** design drift; rename `login_attempts` | **Rejected in part** | Diagrams updated (accepted). Table rename **rejected**: a schema change on a live database only for a name, with migration risk and no functional gain; the shared use is documented in the schema and design doc instead | `03-design.md` §3.2, §4 |
| **R11** deploy smoke script with curl | **Rejected (for now)** | InfinityFree serves a JavaScript bot check (`__test` cookie) to command-line clients, so a curl script would test the check page, not the site. Replaced by the manual launch checklist L-01…L-18. Re-evaluate after launch. | `08-deployment.md` §2, §4 |

Summary: 9 accepted, 2 corrected, 2 rejected (with reasons and evidence) — meets the
requirement of ≥ 3 accepted, ≥ 1 corrected and ≥ 1 rejected.

## 5. Repository and commit history

Meaningful commits in Conventional Commits style with the task number. Every commit made
with the assistant ends with a `Co-Authored-By` trailer, so AI involvement is visible in the history.

```
git log --oneline   (oldest at the bottom)
docs(T6): manual user test with another person and browser checks
docs(T8): public-page launch screenshots (owner approved)
docs(T8): reflection and owner's AI evaluation from the owner's answers
docs(T8): contact form works end-to-end on the live site (L-08, L-09)
docs(T8): record passed launch checks (HTTPS, 403 on app/, roles, phone)
docs(T8): deployment log and first launch evidence
fix(T5): correct Kazakh spelling of the first name (Әбілхайыр)
docs(T8): record the InfinityFree subdomain
docs(T5): record the owner's translation review (no corrections)
docs(T4): name the commit of the first usable output next to the tag
docs(T8): add the public repository link
docs(T7): refresh commit history listing
docs(T6): final local screenshots, updated test evidence and counts
fix(T6): restore space above page headings (DEF-13)
docs(T8): reflection draft and PDF report builder
docs(T7): AI workflow log, context engineering and review decisions
docs(T6): traceability table, test results, defect log and security review
docs(T7): update UML to match the code (review R12)
test(T7): regression tests for the review findings and MySQL test mode
refactor(T7): single source for links and headers (review R10)
fix(T7): accessibility findings from the agentic review (R5-R9)
fix(T7): login brute-force, IP handling and data retention (review R1-R4, R11)
docs(T8): InfinityFree deployment guide, launch checklist and submission package
docs(T5): multilingual and accessibility documentation
docs(T4): README, AGENTS.md instructions and licence information
test(T6): unit, end-to-end, accessibility and mutation checks
docs(T4): initial prompt, first output evidence and implementation notes
feat(T4): first usable version of the website          <- tag v0.1-first-output
docs(T3): sitemap, wireframes, UML and architecture
docs(T2): content inventory, privacy classification and ethics review
docs(T1): requirements baseline, backlog and agile plan
```

## 6. Owner's evaluation of the AI workflow

*(From the owner's answers, 2026-11-28.)* The AI did almost everything very well: it wrote
the code, tests and documentation and guided me step by step through the InfinityFree
deployment, which was the hardest part for me (database settings, DNS). Its mistakes were
mostly in Kazakh — it misspelled my own name, which I corrected on the live site. I checked
myself the spelling of all data in Kazakh, Russian and English and that every function of
the deployed site works. I trust the result because every important AI claim was verified
by a test, a reproduction or by me.
