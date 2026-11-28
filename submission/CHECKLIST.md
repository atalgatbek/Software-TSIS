# Submission checklist — Software Engineering TSIS #01

**Deadline: 6 December 2026, 23:59:59.**
Send to the **teaching assistants' Gmail address from the "Submission details" slide** only (not to the teacher's KBTU address, not even in CC). The address is not written here because this repository is public.
Subject: `Software Engineering - TSIS #01 - Talgatbek Abilkhaiyr`

## Package

| File | Content | How to make it | Done |
|---|---|---|---|
| `01_Report.pdf` | Requirements, backlog, ethics, design decisions, diagrams, traceability, test evidence, launch evidence, reflection | `npm run report` → `dist/01_Report.pdf` (rebuild after filling the launch results and reflection) | ☐ |
| `02_Source` | Repository link (complete source, README, AGENTS.md, diagram sources, licences) | GitHub link in the email | ☐ |
| `03_AI_Evidence.pdf` | Exact prompts and complete responses for ≥ 6 exchanges + your evaluation | `npm run report` → `dist/03_AI_Evidence.pdf`; also attach the exported chat transcript | ☐ |
| `04_Demo.txt` | HTTPS URL, final commit, reviewer test credentials, limitations | Fill `submission/04_Demo.txt` | ☐ |

Never send: personal passwords, the InfinityFree password, the database password, the
owner account password, `config.php`.

## Things only you can do

- [x] Create the GitHub repository and give its name to the assistant (or push yourself).
- [x] Read every Kazakh and Russian text on the site and fix anything unnatural (T5). Done 2026-11-28, no corrections.
- [x] Check the subject descriptions and the Cyrillic spelling of your name (T2). Done 2026-11-28.
- [x] Fill `private-content.php` with your real private texts (draft provided outside Git).
- [x] Deploy to InfinityFree (`docs/08-deployment.md`), run the launch checklist L-01…L-18, take screenshots.
- [x] Manual user test with **at least one other person** (`docs/06-testing.md` §4), write down defects and fixes.
- [x] Check in Firefox / Safari / Edge or a phone browser (§4 of testing doc). Done: Safari on iPhone, Chrome on Windows; Firefox and Edge not checked.
- [x] Reflection from your own answers, 400–600 words (`docs/09-reflection.md`).
- [ ] Tag the release `v1.0.0`, fill `04_Demo.txt`, rebuild the PDFs, send the email.
- [ ] Be ready to explain the code, architecture, AI decisions, security choices and limitations in the demo.

## Teacher checkpoints

| Checkpoint | Show |
|---|---|
| CP1 Requirements approval | `docs/01-requirements.md`, `docs/02-content-privacy-ethics.md` |
| CP2 Design approval | `docs/03-design.md` (sitemap, wireframes, UML, architecture, i18n plan) |
| CP3 Prototype review | Local or deployed site, repository structure, risks (R1–R7) |
| CP4 Quality review | `docs/06-testing.md` (traceability, tests, defects), `docs/07-ai-workflow.md` (agentic review) |
| CP5 Launch review | Public URL, launch evidence, reflection, short demo |
