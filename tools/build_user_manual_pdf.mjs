import { chromium } from 'playwright-chromium';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const sourcePath = path.join(root, 'docs', 'USER_MANUAL.md');
const outputDir = path.join(root, 'output', 'pdf');
const outputPath = path.join(outputDir, 'jaziah-user-manual.pdf');
const captureStatusPath = path.join(root, 'docs', 'assets', 'screenshots', '_capture_status.json');

function escapeHtml(value) {
  return value
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

function inlineMarkdown(value) {
  return escapeHtml(value)
    .replace(/`([^`]+)`/g, '<code>$1</code>')
    .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
}

function imageSrc(relativePath) {
  return pathToFileURL(path.join(path.dirname(sourcePath), relativePath)).href;
}

function markdownToHtml(markdown) {
  const lines = markdown.split(/\r?\n/);
  const html = [];
  let paragraph = [];
  let inCode = false;
  let code = [];

  const flushParagraph = () => {
    if (!paragraph.length) {
      return;
    }
    html.push(`<p>${inlineMarkdown(paragraph.join(' '))}</p>`);
    paragraph = [];
  };

  const flushCode = () => {
    if (!code.length) {
      return;
    }
    html.push(`<pre><code>${escapeHtml(code.join('\n'))}</code></pre>`);
    code = [];
  };

  for (const rawLine of lines) {
    const line = rawLine.trimEnd();

    if (line.startsWith('```')) {
      flushParagraph();
      if (inCode) {
        flushCode();
      }
      inCode = !inCode;
      continue;
    }

    if (inCode) {
      code.push(rawLine);
      continue;
    }

    if (!line.trim()) {
      flushParagraph();
      continue;
    }

    const image = line.match(/^!\[([^\]]*)\]\(([^)]+)\)$/);
    if (image) {
      flushParagraph();
      html.push(`<figure><img src="${imageSrc(image[2])}" alt="${escapeHtml(image[1])}"><figcaption>${escapeHtml(image[1])}</figcaption></figure>`);
      continue;
    }

    if (line.startsWith('# ')) {
      flushParagraph();
      html.push(`<h1>${inlineMarkdown(line.slice(2))}</h1>`);
      continue;
    }

    if (line.startsWith('## ')) {
      flushParagraph();
      html.push(`<h2>${inlineMarkdown(line.slice(3))}</h2>`);
      continue;
    }

    if (line.startsWith('### ')) {
      flushParagraph();
      html.push(`<h3>${inlineMarkdown(line.slice(4))}</h3>`);
      continue;
    }

    if (line.startsWith('- ')) {
      flushParagraph();
      html.push(`<ul><li>${inlineMarkdown(line.slice(2))}</li></ul>`);
      continue;
    }

    const numbered = line.match(/^(\d+)\.\s+(.*)$/);
    if (numbered) {
      flushParagraph();
      html.push(`<ol start="${numbered[1]}"><li>${inlineMarkdown(numbered[2])}</li></ol>`);
      continue;
    }

    paragraph.push(line);
  }

  flushParagraph();
  flushCode();
  return html.join('\n');
}

const captureStatus = fs.existsSync(captureStatusPath)
  ? JSON.parse(fs.readFileSync(captureStatusPath, 'utf8'))
  : { ok: false };

if (!captureStatus.ok) {
  throw new Error('Admin screenshots have not been captured yet. Run `node tools/capture_admin_screenshots.mjs` first.');
}

fs.mkdirSync(outputDir, { recursive: true });
const markdown = fs.readFileSync(sourcePath, 'utf8');
const body = markdownToHtml(markdown);
const generatedAt = new Date().toLocaleString('en-PH', { timeZone: 'Asia/Manila' });

const html = `<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Jaziah Customs Brokerage User Manual</title>
<style>
  @page { size: Letter; margin: 0.58in 0.58in 0.65in; }
  * { box-sizing: border-box; }
  body { color: #1c2730; font-family: Arial, Helvetica, sans-serif; font-size: 10.5pt; line-height: 1.42; margin: 0; }
  h1 { color: #234d6f; font-size: 26pt; line-height: 1.1; margin: 0 0 12pt; text-align: center; }
  h2 { border-bottom: 1px solid #c7d3df; color: #234d6f; font-size: 17pt; margin: 22pt 0 8pt; padding-bottom: 4pt; break-after: avoid; }
  h3 { color: #3973a5; font-size: 12.5pt; margin: 14pt 0 5pt; break-after: avoid; }
  p { margin: 0 0 7pt; }
  ul, ol { margin: 0 0 7pt 18pt; padding: 0; }
  li { margin: 0 0 2pt; }
  code { background: #eef5fb; border-radius: 3px; color: #234d6f; font-family: Consolas, monospace; padding: 1px 3px; }
  pre { background: #f4f8fb; border: 1px solid #c7d3df; border-radius: 5px; padding: 8pt; white-space: pre-wrap; }
  figure { break-inside: avoid; margin: 14pt 0 18pt; padding: 0; }
  figure img { border: 1px solid #b9c8d6; border-radius: 6px; display: block; max-height: 8.55in; max-width: 100%; object-fit: contain; width: 100%; }
  figcaption { color: #506070; font-size: 8.5pt; margin-top: 4pt; text-align: center; }
  .manual-meta { color: #506070; font-size: 8.5pt; margin-bottom: 12pt; text-align: center; }
</style>
</head>
<body>
<div class="manual-meta">Generated ${escapeHtml(generatedAt)} | Actual admin screenshots captured from ${escapeHtml(captureStatus.baseUrl || 'local app')}</div>
${body}
</body>
</html>`;

const browser = await chromium.launch({ headless: true });
try {
  const page = await browser.newPage();
  await page.setContent(html, { waitUntil: 'load' });
  await page.pdf({
    path: outputPath,
    format: 'Letter',
    printBackground: true,
    displayHeaderFooter: true,
    headerTemplate: '<div style="font-family: Arial, sans-serif; font-size: 8px; color: #ffffff; width: 100%; background: #3973a5; padding: 5px 42px;">Jaziah Customs Brokerage User Manual</div>',
    footerTemplate: '<div style="font-family: Arial, sans-serif; font-size: 8px; color: #666; width: 100%; padding: 0 42px;"><span>Confidential internal guide</span><span style="float: right;">Page <span class="pageNumber"></span> of <span class="totalPages"></span></span></div>',
    margin: { top: '0.72in', right: '0.58in', bottom: '0.65in', left: '0.58in' },
  });
} finally {
  await browser.close();
}

console.log(outputPath);
