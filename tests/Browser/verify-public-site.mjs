import { chromium } from 'playwright';
import fs from 'fs';
import path from 'path';

const BASE = 'http://127.0.0.1:8000';
const SHOT_DIR = 'C:\\Users\\dell\\.gemini\\antigravity\\brain\\f22198de-8819-4fb5-8da3-6c541e6b4deb\\scratch\\final-screenshots';
fs.mkdirSync(SHOT_DIR, { recursive: true });

const publicRoutes = [
  '/',
  '/about',
  '/academics',
  '/facilities',
  '/admissions',
  '/apply',
  '/pay',
  '/results',
  '/gallery',
  '/events',
  '/notices',
  '/news',
  '/staff',
  '/achievements',
  '/testimonials',
  '/contact',
  '/privacy-policy',
  '/terms',
];

const screenshotRoutes = {
  '/': 'home',
  '/about': 'about',
  '/admissions': 'admissions',
  '/gallery': 'gallery',
  '/contact': 'contact',
};

const widths = [1440, 768, 390];
const failures = [];
const summary = [];

const browser = await chromium.launch();

for (const route of publicRoutes) {
  for (const width of widths) {
    const context = await browser.newContext({ viewport: { width, height: 900 } });
    const page = await context.newPage();

    const resp = await page.goto(BASE + route, { waitUntil: 'load', timeout: 20000 });
    const status = resp ? resp.status() : 0;

    if (status !== 200) {
      failures.push(`${route} @ ${width}px returned HTTP ${status}`);
      await context.close();
      continue;
    }

    // Ensure lazy images load & decode
    await page.evaluate(async () => {
      const imgs = Array.from(document.querySelectorAll('img'));
      for (const img of imgs) {
        if (img.loading === 'lazy') img.loading = 'eager';
        img.scrollIntoView({ behavior: 'instant', block: 'center' });
      }
      await Promise.all(imgs.map(img => img.decode().catch(() => {})));
      window.scrollTo(0, 0);
    });

    const result = await page.evaluate((rt) => {
      const bodyText = document.body.innerText;
      const hasRawAmp = bodyText.includes('&amp;') || bodyText.includes('&lt;') || bodyText.includes('&gt;');
      const h1Count = document.querySelectorAll('h1').length;
      const overflowX = document.documentElement.scrollWidth > window.innerWidth;
      const brokenImages = Array.from(document.querySelectorAll('img'))
        .filter(img => !img.complete || img.naturalWidth === 0)
        .map(img => img.getAttribute('src'));

      const emptyStates = [];
      for (const phrase of ['No upcoming events', 'No notices', 'No gallery', 'Coming Soon']) {
        if (bodyText.toLowerCase().includes(phrase.toLowerCase())) {
          emptyStates.push(phrase);
        }
      }

      const clippedCards = [];
      if (rt === '/') {
        for (const t of ['Online Admission', 'Pay School Fees', 'Attendance & Portal', 'Check Results']) {
          const el = Array.from(document.querySelectorAll('h2')).find(e => e.textContent.trim() === t);
          if (!el) {
            clippedCards.push(`Missing card: ${t}`);
            continue;
          }
          const r = el.getBoundingClientRect();
          const cx = r.left + r.width / 2;
          const cy = r.top + r.height / 2;
          const topEl = document.elementFromPoint(cx, cy);
          if (topEl && !el.contains(topEl) && !topEl.contains(el)) {
            clippedCards.push(`${t} covered by ${topEl.tagName}.${topEl.className}`);
          }
        }
      }

      return { hasRawAmp, h1Count, overflowX, brokenImages, emptyStates, clippedCards };
    }, route);

    if (result.hasRawAmp) failures.push(`${route} @ ${width}px has raw &amp; entity`);
    if (result.h1Count !== 1) failures.push(`${route} @ ${width}px has h1Count=${result.h1Count}`);
    if (result.overflowX) failures.push(`${route} @ ${width}px has horizontal overflow`);
    if (result.brokenImages.length) failures.push(`${route} @ ${width}px has broken images: ${result.brokenImages.join(', ')}`);
    if (result.emptyStates.length) failures.push(`${route} @ ${width}px has empty states: ${result.emptyStates.join(', ')}`);
    if (result.clippedCards.length) failures.push(`${route} @ ${width}px has clipped cards: ${result.clippedCards.join(', ')}`);

    if (screenshotRoutes[route] && (width === 1440 || width === 390)) {
      const tag = width === 1440 ? 'desktop' : 'mobile';
      await page.screenshot({
        path: path.join(SHOT_DIR, `${screenshotRoutes[route]}_${tag}.png`),
        fullPage: true,
      });
    }

    summary.push({ route, width, status, ...result });
    await context.close();
  }
}

// Verify all header & footer links return 200
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const homePage = await ctx.newPage();
await homePage.goto(BASE + '/', { waitUntil: 'load' });
const internalLinks = await homePage.evaluate((base) => {
  const anchors = Array.from(document.querySelectorAll('header a[href], footer a[href]'));
  const urls = new Set();
  for (const a of anchors) {
    const href = a.href;
    if (href.startsWith(base) && !href.includes('#')) {
      urls.add(href);
    }
  }
  return Array.from(urls);
}, BASE);

for (const url of internalLinks) {
  const res = await ctx.request.get(url);
  if (res.status() !== 200) {
    failures.push(`Header/footer link ${url} returned HTTP ${res.status()}`);
  }
}
await ctx.close();
await browser.close();

fs.writeFileSync(path.join(SHOT_DIR, 'verify-report.json'), JSON.stringify({ totalChecks: summary.length, internalLinksChecked: internalLinks.length, failures }, null, 2));

if (failures.length > 0) {
  console.error('VERIFICATION FAILED:\n' + failures.join('\n'));
  process.exit(1);
}
console.log(`VERIFICATION PASSED: ${summary.length} page/viewport checks + ${internalLinks.length} header/footer links all 200 OK!`);

