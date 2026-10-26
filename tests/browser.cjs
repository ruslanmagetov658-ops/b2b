const { chromium } = require('playwright');
const AxeBuilder = require(process.env.CF_AXE_MODULE || '/workspace/.tools/browserqa/node_modules/@axe-core/playwright').default;
const fs = require('node:fs');
const path = require('node:path');

(async () => {
  const base = process.env.CF_TEST_URL;
  if (!base) throw new Error('CF_TEST_URL is required; use tools/check.py --browser');
  const artifacts = path.resolve(__dirname, '../artifacts/qa');
  fs.mkdirSync(artifacts, { recursive: true });
  const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', headless: true, args: ['--no-sandbox', '--disable-dev-shm-usage'] });
  let checks = 0;
  try {
    for (const width of [320, 768, 1024, 1440]) {
      const context = await browser.newContext({ viewport: { width, height: 1000 }, extraHTTPHeaders: { 'X-Fixture-User': '42' } });
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      for (const view of ['overview', 'orders', 'catalog', 'reserves', 'documents', 'materials', 'requests']) {
        const response = await page.goto(`${base}/personal/?cf_view=${view}`, { waitUntil: 'networkidle' });
        if (response.status() !== 200) throw new Error(`${width}/${view}: HTTP ${response.status()}`);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1);
        if (overflow) throw new Error(`${width}/${view}: page overflows viewport`);
        const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
        if (result.violations.length) {
          throw new Error(`${width}/${view}: ${JSON.stringify(result.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) })))}`);
        }
        if (errors.length) throw new Error(errors.join('\n'));
        checks += 4;
        if ((width === 1440 || width === 320) && ['overview', 'documents', 'reserves'].includes(view)) {
          await page.screenshot({ path: path.join(artifacts, `${view}-${width}.png`), fullPage: true });
        }
      }
      await page.goto(`${base}/personal/?cf_view=overview`);
      await page.keyboard.press('Tab');
      const focusVisible = await page.evaluate(() => document.activeElement.tagName === 'A' && getComputedStyle(document.activeElement).outlineStyle !== 'none');
      if (!focusVisible) throw new Error(`${width}: keyboard focus missing`);
      checks++;
      await context.close();
    }
    console.log(`PASS ${checks} browser checks: seven views at 320/768/1024/1440px, axe WCAG AA and keyboard focus (fixture data)`);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
