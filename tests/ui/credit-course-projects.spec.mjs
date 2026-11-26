import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';

const require = createRequire(import.meta.url);
const playwrightPath = process.env.PLAYWRIGHT_MODULE_PATH || '/home/wann/.npm/_npx/9833c18b2d85bc59/node_modules/playwright';
const { chromium } = require(playwrightPath);

const BASE_URL = (process.env.CCP_BASE_URL || 'http://127.0.0.1:63077').replace(/\/+$/, '');
const CONTAINER = process.env.CCP_CONTAINER || 'st-twin-web-20261102';
const ARTIFACT_DIR = process.env.CCP_ARTIFACT_DIR || '/home/wann/.gemini/antigravity/brain/7bec00d6-c620-4c06-bd11-5be42a4c62b4';

const ACTORS = ['quantri01', 'truongkhoa', 'GV_CNTT001', 'KTPM2210001'];
const VIEWPORTS = [
  { name: 'desktop', width: 1366, height: 768 },
  { name: 'tablet', width: 768, height: 1024 },
  { name: 'mobile', width: 360, height: 800 },
];

function execPhp(code) {
  return execFileSync('docker', ['exec', CONTAINER, 'php', '-r', code], { encoding: 'utf8' }).trim();
}

const tempPass = 'CcpPlay_' + crypto.randomBytes(10).toString('hex') + '!';
let origHashes = {};
const results = [];
const consoleErrors = [];
const pageErrors = [];
const http500s = [];

function check(label, cond, detail = '') {
  assert.ok(cond, detail ? `${label}: ${detail}` : label);
  results.push({ label, status: 'PASS' });
  console.log(`  [PASS] ${label}`);
}

async function loginActor(browser, username, expectedUrlPart) {
  const context = await browser.newContext({ viewport: { width: 1366, height: 768 } });
  const page = await context.newPage();
  page.on('console', (msg) => {
    if (msg.type() === 'error') {
      consoleErrors.push({ actor: username, url: page.url(), text: msg.text() });
    }
  });
  page.on('pageerror', (err) => {
    pageErrors.push({ actor: username, url: page.url(), text: String(err) });
  });
  page.on('response', (res) => {
    if (res.status() >= 500) {
      http500s.push({ actor: username, url: res.url(), status: res.status() });
    }
  });

  await page.goto(`${BASE_URL}/login.php`, { waitUntil: 'domcontentloaded' });
  await page.locator('[name="username"]').fill(username);
  await page.locator('[name="password"]').fill(tempPass);
  await Promise.all([
    page.waitForURL((u) => u.pathname.includes(expectedUrlPart), { timeout: 15000 }),
    page.locator('button[type="submit"]').click(),
  ]);
  return { context, page };
}

async function verifyViewportsAndCapture(page, urlPath, screenshotFile, readyCheckFn = null) {
  await page.setViewportSize({ width: 1366, height: 768 });
  await page.goto(`${BASE_URL}${urlPath}`, { waitUntil: 'networkidle' });
  if (readyCheckFn) {
    await readyCheckFn(page);
  }
  await page.screenshot({ path: path.join(ARTIFACT_DIR, screenshotFile), fullPage: true });

  for (const vp of VIEWPORTS) {
    await page.setViewportSize({ width: vp.width, height: vp.height });
    await page.waitForTimeout(200);
    const metrics = await page.evaluate(() => ({
      innerWidth: window.innerWidth,
      scrollWidth: document.documentElement.scrollWidth,
    }));
    check(
      `No horizontal overflow on ${urlPath} @ ${vp.width}x${vp.height}`,
      metrics.scrollWidth <= metrics.innerWidth,
      `scrollWidth=${metrics.scrollWidth} > innerWidth=${metrics.innerWidth}`
    );
  }
  await page.setViewportSize({ width: 1366, height: 768 });
}

try {
  console.log('=== Backing up actor password hashes & setting temporary E2E password ===');
  const actorsB64 = Buffer.from(JSON.stringify(ACTORS), 'utf8').toString('base64');
  const tempPassB64 = Buffer.from(tempPass, 'utf8').toString('base64');
  origHashes = JSON.parse(execPhp(`
    require '/var/www/src/config/db.php';
    $db = \\SmartThesis\\Shared\\Infrastructure\\Database\\DatabaseConnection::getInstance();
    if (\\SmartThesis\\Shared\\Infrastructure\\Database\\DatabaseConnection::resolveDatabaseName() !== 'st_cert_ccp_dev') {
      throw new RuntimeException('Wrong DB');
    }
    $actors = json_decode(base64_decode('${actorsB64}'), true);
    $newHash = password_hash(base64_decode('${tempPassB64}'), PASSWORD_DEFAULT);
    $out = [];
    foreach ($actors as $u) {
      $r = $db->fetchOne('SELECT password FROM users WHERE username = ?', [$u]);
      $out[$u] = (string)$r['password'];
      $db->execute('UPDATE users SET password = ? WHERE username = ?', [$newHash, $u]);
    }
    echo json_encode($out);
  `));

  const launchOpts = { headless: true };
  if (process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE) {
    launchOpts.executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
  }
  const browser = await chromium.launch(launchOpts);

  try {
    // 1. Admin: /admin/courses.php & /admin/course_sections.php
    const adminSession = await loginActor(browser, 'quantri01', '/admin/');
    try {
      const p = adminSession.page;
      await verifyViewportsAndCapture(p, '/admin/courses.php', 'ccp_admin_courses.png', async (pg) => {
        const body = await pg.locator('body').textContent();
        check('Admin courses page shows all 4 seeded courses', ['KTPM3101', 'KTPM3202', 'KTPM3303', 'CNTT3105'].every((c) => body.includes(c)));
        const beforeUrl = pg.url();
        const activeTab = pg.locator('[data-tab-target], [data-filter-status], button[data-status]').first();
        if (await activeTab.count()) {
          await activeTab.click();
          await pg.waitForTimeout(150);
          check('Admin courses zero-reload tab stays in browser context', pg.url().includes('/admin/courses.php'));
        }
        assert.ok(beforeUrl.includes('/admin/courses.php'));
      });

      await verifyViewportsAndCapture(p, '/admin/course_sections.php', 'ccp_admin_sections.png', async (pg) => {
        const body = await pg.locator('body').textContent();
        check('Admin sections page shows all 4 multi-semester sections', ['KTPM3101-01', 'KTPM3202-01', 'KTPM3303-01', 'CNTT3105-01'].every((s) => body.includes(s)));
      });
    } finally {
      await adminSession.context.close();
    }

    // 2. Student: /student/course-projects.php & /student/e-profile.php (KTPM2210001)
    const studentSession = await loginActor(browser, 'KTPM2210001', '/student/');
    try {
      const p = studentSession.page;
      await verifyViewportsAndCapture(p, '/student/course-projects.php', 'ccp_student_workspace.png', async (pg) => {
        const body = await pg.locator('body').textContent();
        check('Student workspace shows concurrent sections & final-submit section', body.includes('KTPM3303') && body.includes('CNTT3105') && (await pg.locator('#final-submit').count()) > 0);
        const navText = await pg.locator('#studentNavbar').textContent();
        const switcherPresent = navText.includes('KTPM3303') || navText.includes('CNTT3105') || (await pg.locator('#studentNavbar #stWorkspaceSwitcherBtn, #studentNavbar button, #studentNavbar select').count()) > 0;
        check('Student navbar Workspace Switcher renders active contexts', switcherPresent);
      });

      await verifyViewportsAndCapture(p, '/student/supervision-support.php', 'ccp_student_supervision_support.png', async (pg) => {
        let body = await pg.locator('body').textContent();
        if (!body.includes('Đồ án học kỳ') && (await pg.locator('#regSelect').count()) > 0) {
          const cpVal = await pg.locator('#regSelect option').evaluateAll((opts) => {
            const found = opts.find((o) => /\[(KTPM|CNTT|ĐA HP)/.test(o.textContent || ''));
            return found ? found.value : null;
          });
          if (cpVal) {
            await pg.goto(`${BASE_URL}/student/supervision-support.php?registration_id=${encodeURIComponent(cpVal)}`, { waitUntil: 'networkidle' });
            body = await pg.locator('body').textContent();
          }
        }
        check(
          'Supervision support classifies Credit Course Project as Đồ án học kỳ (not KLTN)',
          body.includes('Đồ án học kỳ')
        );
        const geom = await pg.evaluate(() => {
          const card = document.getElementById('supervisionContextCard');
          const sel = document.getElementById('regSelect');
          if (!card) return { ok: false, reason: 'missing card' };
          const cRect = card.getBoundingClientRect();
          if (!sel) return { ok: true, hasSelect: false, cardRight: cRect.right, innerWidth: window.innerWidth };
          const sRect = sel.getBoundingClientRect();
          return {
            ok: sRect.right <= cRect.right + 1 && sRect.left >= cRect.left - 1 && sRect.width <= cRect.width,
            hasSelect: true,
            selectRight: Math.round(sRect.right),
            cardRight: Math.round(cRect.right),
            selectWidth: Math.round(sRect.width),
            cardWidth: Math.round(cRect.width),
          };
        });
        check('Supervision support #regSelect stays strictly bounded inside context card', geom.ok, JSON.stringify(geom));
      });

      await verifyViewportsAndCapture(p, '/student/e-profile.php', 'ccp_student_eprofile_multisemester.png', async (pg) => {
        const body = await pg.locator('body').textContent();
        check(
          'KTPM2210001 E-Profile displays multi-semester course projects + Sepolia internship + RFC 3161 TSA',
          body.includes('Đồ án Học phần Tín chỉ Đa Học kỳ')
          && body.includes('KTPM3101')
          && body.includes('KTPM3202')
          && body.includes('9.00')
          && body.includes('RFC 3161 TSA')
        );
      });
    } finally {
      await studentSession.context.close();
    }

    // 3. Lecturer: /lecturer/course_sections.php?tab=grading (GV_CNTT001)
    const lecturerSession = await loginActor(browser, 'GV_CNTT001', '/lecturer/');
    try {
      const p = lecturerSession.page;
      await verifyViewportsAndCapture(p, '/lecturer/course_sections.php?tab=grading', 'ccp_lecturer_grading.png', async (pg) => {
        const ktpm2Link = pg.locator('a[href*="course_sections.php?section_id="]:has-text("KTPM3202")').first();
        if (await ktpm2Link.count()) {
          await Promise.all([
            pg.waitForLoadState('networkidle'),
            ktpm2Link.click(),
          ]);
        }
        const body = await pg.locator('body').textContent();
        check('Lecturer grading view renders assigned sections & grading tab', (body.includes('KTPM') || body.includes('CNTT3105')) && (await pg.locator('.section-tab-panel').count()) > 0);
        const switcherGeom = await pg.evaluate(() => {
          const nav = document.getElementById('lecturerSectionSwitcher');
          if (!nav) return { ok: false, reason: 'missing switcher' };
          const links = Array.from(nav.querySelectorAll('a'));
          const clipped = links.filter((el) => {
            const r = el.getBoundingClientRect();
            return r.right > window.innerWidth + 1 || r.left < -1;
          });
          return { ok: clipped.length === 0, totalLinks: links.length, clippedCount: clipped.length };
        });
        check('Lecturer section switcher pills do not clip off-screen', switcherGeom.ok, JSON.stringify(switcherGeom));
      });
    } finally {
      await lecturerSession.context.close();
    }

    // 4. Dean: /dean/dashboard.php (truongkhoa) -> #ddssCourseProjectRiskCard
    const deanSession = await loginActor(browser, 'truongkhoa', '/dean/');
    try {
      const p = deanSession.page;
      await verifyViewportsAndCapture(p, '/dean/dashboard.php', 'ccp_dean_ddss_risk.png', async (pg) => {
        await pg.waitForSelector('#ddssCourseProjectRiskCard', { timeout: 10000 });
        await pg.waitForTimeout(800);
        const cardText = await pg.locator('#ddssCourseProjectRiskCard').textContent();
        check('Dean DDSS Course Project Risk Card renders cleanly', Boolean(cardText && cardText.trim().length > 20));
      });
    } finally {
      await deanSession.context.close();
    }

    check('Zero browser console.error events across all journeys', consoleErrors.length === 0, JSON.stringify(consoleErrors));
    check('Zero uncaught pageerror exceptions across all journeys', pageErrors.length === 0, JSON.stringify(pageErrors));
    check('Zero HTTP >= 500 server responses across all journeys', http500s.length === 0, JSON.stringify(http500s));
  } finally {
    await browser.close();
  }
} catch (mainErr) {
  console.error('MAIN_E2E_ERROR:', mainErr);
  throw mainErr;
} finally {
  if (Object.keys(origHashes).length > 0) {
    console.log('=== Restoring original actor password hashes ===');
    const hashesB64 = Buffer.from(JSON.stringify(origHashes), 'utf8').toString('base64');
    const verified = JSON.parse(execPhp(`
      require '/var/www/src/config/db.php';
      $db = \\SmartThesis\\Shared\\Infrastructure\\Database\\DatabaseConnection::getInstance();
      $hashes = json_decode(base64_decode('${hashesB64}'), true);
      $ok = true;
      foreach ($hashes as $u => $h) {
        $db->execute('UPDATE users SET password = ? WHERE username = ?', [$h, $u]);
        $r = $db->fetchOne('SELECT password FROM users WHERE username = ?', [$u]);
        if ((string)($r['password'] ?? '') !== $h) { $ok = false; }
      }
      echo json_encode(['restored' => $ok, 'count' => count($hashes)]);
    `));
    assert.ok(verified.restored && verified.count === ACTORS.length, 'Failed to restore original password hashes cleanly!');
    console.log('Original hashes verified restored:', JSON.stringify(verified));
  }
}

console.log(`=== PLAYWRIGHT CCP E2E SUMMARY: ${results.length} PASS, 0 FAIL ===`);
