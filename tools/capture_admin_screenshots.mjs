import { chromium } from 'playwright-chromium';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const outputDir = path.join(root, 'docs', 'assets', 'screenshots');
const envPath = path.join(root, '.env');
const baseUrl = process.env.MANUAL_APP_URL || 'http://127.0.0.1:8087';

function readEnv(file) {
  if (!fs.existsSync(file)) {
    return {};
  }

  return Object.fromEntries(
    fs.readFileSync(file, 'utf8')
      .split(/\r?\n/)
      .map((line) => line.trim())
      .filter((line) => line && !line.startsWith('#') && line.includes('='))
      .map((line) => {
        const index = line.indexOf('=');
        return [line.slice(0, index), line.slice(index + 1).replace(/^"|"$/g, '')];
      }),
  );
}

const env = readEnv(envPath);
const email = process.env.MANUAL_ADMIN_EMAIL || env.INITIAL_ADMIN_EMAIL || 'admin@shipment.local';
const password = process.env.MANUAL_ADMIN_PASSWORD || env.INITIAL_ADMIN_PASSWORD || 'password123';

const pages = [
  ['admin-dashboard.png', '/dashboard'],
  ['admin-shipments.png', '/shipments'],
  ['admin-customs-entries.png', '/customs-entries'],
  ['admin-containers.png', '/containers'],
  ['admin-budgets.png', '/budgets'],
  ['admin-rates.png', '/rates'],
  ['admin-billings.png', '/billings'],
  ['admin-documents.png', '/documents'],
  ['admin-reports.png', '/reports'],
  ['admin-master-data.png', '/master-data'],
  ['admin-users.png', '/users'],
];

async function prepareManualScreenshot(page) {
  await page.evaluate(() => {
    const titles = [...document.querySelectorAll('.nav-title')];
    const hrTitle = titles.find((title) => title.textContent?.trim() === 'Human Resources');
    if (!hrTitle) {
      return;
    }

    let node = hrTitle.nextElementSibling;
    hrTitle.remove();
    while (node && !node.classList.contains('nav-title')) {
      const next = node.nextElementSibling;
      node.remove();
      node = next;
    }
  });
}

fs.mkdirSync(outputDir, { recursive: true });

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({
  viewport: { width: 1440, height: 1050 },
  deviceScaleFactor: 1,
});
const page = await context.newPage();
page.setDefaultTimeout(60000);
page.setDefaultNavigationTimeout(90000);

const status = {
  ok: false,
  baseUrl,
  captured: [],
};

try {
  await page.goto(`${baseUrl}/login`, { waitUntil: 'domcontentloaded', timeout: 90000 });
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await Promise.all([
    page.waitForURL(/dashboard|login/, { timeout: 90000 }),
    page.locator('button', { hasText: 'Sign in' }).click(),
  ]);

  if (!page.url().includes('/dashboard')) {
    throw new Error(`Login did not reach dashboard. Current URL: ${page.url()}`);
  }

  for (const [filename, route] of pages) {
    await page.goto(`${baseUrl}${route}`, { waitUntil: 'domcontentloaded', timeout: 90000 });
    await page.waitForTimeout(700);
    await prepareManualScreenshot(page);
    await page.screenshot({
      path: path.join(outputDir, filename),
      fullPage: false,
    });
    status.captured.push({ filename, route, title: await page.title() });
  }

  status.ok = true;
} catch (error) {
  status.ok = false;
  status.error = String(error);
  status.stack = error?.stack;
  throw error;
} finally {
  fs.writeFileSync(path.join(outputDir, '_capture_status.json'), JSON.stringify(status, null, 2));
  await browser.close();
}

console.log(`Captured ${status.captured.length} admin screenshots in ${outputDir}`);
