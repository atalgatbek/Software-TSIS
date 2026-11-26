// Builds the submission PDFs from the Markdown documentation:
//   dist/01_Report.pdf       T1–T6, T8 and the reflection
//   dist/03_AI_Evidence.pdf  T7 AI workflow log with prompts, responses and evaluation
// Mermaid diagrams are rendered to SVG in the browser before printing.
// Usage: npm run report
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { createRequire } from 'node:module';
import { marked } from 'marked';

const require = createRequire(import.meta.url);
const { chromium } = require('@playwright/test');

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const docs = join(root, 'docs');
const dist = join(root, 'dist');
mkdirSync(dist, { recursive: true });

const documents = {
    '01_Report': {
        title: 'Vibe-Coded Personal Website — Engineering Report',
        files: [
            '01-requirements.md',
            '02-content-privacy-ethics.md',
            '03-design.md',
            '04-implementation.md',
            '05-multilingual-accessibility.md',
            '06-testing.md',
            '08-deployment.md',
            '09-reflection.md',
        ],
    },
    '03_AI_Evidence': {
        title: 'AI Evidence — prompts, responses and evaluation',
        files: ['07-ai-workflow.md'],
    },
};

const css = `
  body { font-family: "Noto Sans", "DejaVu Sans", Arial, sans-serif; font-size: 10.5pt; line-height: 1.45; color: #1b1e23; }
  h1 { font-size: 18pt; border-bottom: 2px solid #0a6780; padding-bottom: 4px; page-break-before: always; }
  h1:first-of-type { page-break-before: avoid; }
  h2 { font-size: 13.5pt; color: #0a6780; margin-top: 18px; }
  h3 { font-size: 11.5pt; }
  table { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 9pt; page-break-inside: auto; }
  th, td { border: 1px solid #c9c4b8; padding: 3px 5px; vertical-align: top; text-align: left; }
  th { background: #e2f0f4; }
  tr { page-break-inside: avoid; }
  pre { background: #f4f2ec; padding: 8px; font-size: 8pt; white-space: pre-wrap; word-break: break-word; }
  code { font-family: "DejaVu Sans Mono", monospace; font-size: 8.5pt; }
  blockquote { border-left: 3px solid #0a6780; margin: 8px 0; padding: 2px 10px; color: #333; background: #f7fafb; }
  img { max-width: 100%; max-height: 520px; border: 1px solid #ddd; }
  .cover { text-align: center; padding-top: 180px; }
  .cover h1 { border: none; font-size: 24pt; page-break-before: avoid; }
  .cover p { font-size: 12pt; }
  pre.mermaid { background: none; text-align: center; }
`;

function cover(title) {
    return `<section class="cover">
      <h1>${title}</h1>
      <p><strong>Talgatbek Abilkhaiyr</strong><br>KBTU, School of Information Technology and Engineering, Information Systems</p>
      <p>Software Engineering — TSIS #01 "Vibe-Coded Personal Website"</p>
      <p>Built: ${new Date().toISOString().slice(0, 10)}</p>
    </section>`;
}

const browser = await chromium.launch();
for (const [name, { title, files }] of Object.entries(documents)) {
    const body = files.map((file) => {
        const markdown = readFileSync(join(docs, file), 'utf8');
        return marked.parse(markdown).replace(
            /<pre><code class="language-mermaid">([\s\S]*?)<\/code><\/pre>/g,
            (_, code) => `<pre class="mermaid">${code}</pre>`
        );
    }).join('\n');

    const html = `<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
      <base href="${pathToFileURL(docs + '/').href}">
      <title>${title}</title><style>${css}</style></head>
      <body>${cover(title)}${body}</body></html>`;
    const htmlFile = join(dist, `${name}.html`);
    writeFileSync(htmlFile, html);

    const page = await browser.newPage();
    await page.goto(pathToFileURL(htmlFile).href);
    if (html.includes('class="mermaid"')) {
        await page.addScriptTag({ path: join(root, 'node_modules/mermaid/dist/mermaid.min.js') });
        await page.evaluate(async () => {
            window.mermaid.initialize({ startOnLoad: false, theme: 'neutral' });
            await window.mermaid.run({ querySelector: 'pre.mermaid' });
        });
    }
    await page.pdf({
        path: join(dist, `${name}.pdf`),
        format: 'A4',
        margin: { top: '18mm', bottom: '18mm', left: '16mm', right: '16mm' },
        printBackground: true,
        displayHeaderFooter: true,
        headerTemplate: '<span></span>',
        footerTemplate: `<div style="font-size:8px;width:100%;text-align:center;color:#666">${title} — <span class="pageNumber"></span>/<span class="totalPages"></span></div>`,
    });
    await page.close();
    console.log(`dist/${name}.pdf`);
}
await browser.close();
