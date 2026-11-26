# Licences and reused components

## Deployed to the server (runtime)

**Nothing third-party.** Every file in `public/` was written for this project and is
covered by the repository `LICENSE` (MIT):

| Component | Origin | Licence |
|---|---|---|
| PHP code (`public/*.php`, `public/app/**`) | Written for this project with an AI coding assistant, reviewed by the owner | MIT |
| Stylesheet `public/assets/css/main.css` | Written for this project | MIT |
| Scripts `public/assets/js/*.js` | Written for this project | MIT |
| Inline SVG icons (moon, sun, menu) in `app/templates/header.php` | Drawn for this project (simple paths) | MIT |
| Favicon `public/assets/img/favicon.svg` (letters "TA") | Made for this project | MIT |
| Fonts | System font stack, no font files are shipped | — |

No CDN, web font, analytics or social media widget is loaded.

## Development only (not deployed)

Installed with `npm install`, used for tests and building the report PDF.

| Package | Version | Licence | Used for |
|---|---|---|---|
| `@playwright/test` (with `playwright`, `playwright-core`) | 1.63.0 | Apache-2.0 | Browser end-to-end tests |
| `@axe-core/playwright` (with `axe-core`) | 4.14.1 | MPL-2.0 | Accessibility scans in tests |
| `marked` | 18.3.0 | MIT | Markdown → HTML for `npm run report` |
| `mermaid` | 12.3.0 | MIT | Rendering UML diagrams in the report |

Other tools: PHP 8 (PHP License 3.01), SQLite (public domain) for local tests, Chromium
(BSD-style) for tests.

## Design references (ideas only, no code or assets copied)

- mihaileric.com — short professional identity
- lexfridman.com — simple navigation and topic grouping
- karpathy.ai — chronological timeline, restrained visual design

## Names and trademarks

Names of universities, schools, sports teams, players, games and companies
(KBTU, Golden State Warriors, FC Barcelona, Como 1907, FURIA, Counter-Strike 2, GitHub,
LinkedIn, InfinityFree, …) are used only as plain text to describe the owner's education
and interests. No logos are used.
