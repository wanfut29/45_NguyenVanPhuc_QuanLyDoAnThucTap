import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {execFileSync} from 'node:child_process';
const require=createRequire(import.meta.url);
const {chromium,firefox}=require(process.env.PLAYWRIGHT_MODULE_PATH || 'playwright');
const base=process.env.DDSS_E2E_BASE_URL || 'http://127.0.0.1:18084';
if (!['http://127.0.0.1:18083','http://127.0.0.1:18084','http://127.0.0.1:18086'].includes(base) || process.env.DDSS_E2E_ALLOW_SYNTHETIC!=='1') throw new Error('SYNTHETIC_TEST_GUARD');
const out=process.env.DDSS_E2E_OUT || '/tmp/ddss-e2e-evidence'; const accounts=JSON.parse(fs.readFileSync(process.env.DDSS_E2E_ACCOUNTS_FILE || '/home/wann/Projects/evidence_DDSS_AB_INTEGRATION_20261030/accounts.json','utf8'));
const container=process.env.DDSS_E2E_CONTAINER || 'ddss-rc1-security-b-php';
fs.mkdirSync(path.join(out,'screenshots'),{recursive:true});
const results=[],pageErrors=[],failedRequests=[],httpErrors=[],screenshots=[];
function check(name,value) { assert.ok(value,name);results.push({name,status:'PASS'}); }
function php(code) {return execFileSync('docker',['exec',container,'php','-r',code],{encoding:'utf8'}).trim();}
function digest() {return php("require '/var/www/html/config/db.php';require '/var/www/html/tests/fixtures/ddss_content_digest.php';echo ddssContentDigest($conn);");}
const isFirefox = process.env.PLAYWRIGHT_BROWSER === 'firefox';
const browserRunner = isFirefox ? firefox : chromium;
const launchOptions = {headless:true};
if (isFirefox && process.env.PLAYWRIGHT_FIREFOX_EXECUTABLE) {
  launchOptions.executablePath = process.env.PLAYWRIGHT_FIREFOX_EXECUTABLE;
} else if (!isFirefox && process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE) {
  launchOptions.executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;
}
const browser=await browserRunner.launch(launchOptions);
const context=await browser.newContext({viewport:{width:1366,height:1000},acceptDownloads:true});const page=await context.newPage();
page.on('pageerror',e=>pageErrors.push(e.message));
page.on('requestfailed',r=>failedRequests.push({url:r.url(),error:r.failure()?.errorText}));
page.on('response',r=>{if(r.status()>=400)httpErrors.push({url:r.url(),status:r.status()});});
async function shot(name) { const file=path.join(out,'screenshots',name+'.png');await page.screenshot({path:file,fullPage:true});screenshots.push({file,sha256:crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex')}); }
try {
 await page.goto(base+'/login.php',{waitUntil:'domcontentloaded'});
 await page.locator('[name="username"]').fill(accounts.dean1);await page.locator('[name="password"]').fill(accounts.password);
 await Promise.all([page.waitForURL('**/dean/dashboard.php'),page.locator('button[type="submit"]').click()]);
 await page.waitForFunction(()=>document.querySelectorAll('[data-gate]').length===6);
 check('Authorized Dean real login',page.url().endsWith('/dean/dashboard.php'));
 const before=digest();
 const response=await context.request.get(base+'/api/dean/ddss_funnel.php?faculty_id=1&round_id=1');const funnel=await response.json();
 const direct=JSON.parse(php("require '/var/www/html/config/db.php';$provider=new \\SmartThesis\\Modules\\Ddss\\Infrastructure\\JsonScopeProvider(getenv('DDSS_REGISTRY_PATH'),'/var/www/html');$policy=$provider->configuration(1,1,1);$service=new \\SmartThesis\\Modules\\Ddss\\Application\\DdssService(new \\SmartThesis\\Modules\\Ddss\\Infrastructure\\SqlSnapshotRepository($conn,$provider));echo json_encode($service->funnel(1,1,1,new DateTimeImmutable('now'),new \\SmartThesis\\Modules\\Ddss\\Domain\\WarningPolicy($policy['warning_days'],$policy['source_ref'])));"));
 check('Core and authenticated API agree',JSON.stringify(funnel.data)===JSON.stringify(direct.data));
 check('Dashboard cohort matches SQL-backed API',(await page.locator('#kpiTotalStudents').textContent())===String(funnel.data.gates.student_topic_matching.eligible));
 check('Synthetic source clearly visible',(await page.locator('#ddssStatus').textContent()).includes('VERIFIED_SYNTHETIC'));
 check('Stored source markup stays text',await page.locator('#funnelProvenanceBadge img').count()===0 && await page.evaluate(()=>!window.__ddssXss));
 await shot('01-funnel-desktop');
 await page.locator('[data-ddss-tab="workload"]').click();await page.waitForSelector('#lecturerWorkloadList tbody tr');
 check('Lecturer workload displayed',await page.locator('#lecturerWorkloadList tbody tr').count()===3);
 await page.locator('#councilRegistrationIds').fill('1');await page.locator('#councilRecommend').click();await page.waitForFunction(()=>document.querySelector('#councilCandidatesList').textContent.includes('recommendations'));
 check('Council explanations displayed',(await page.locator('#councilCandidatesList').textContent()).includes('CONFIGURED_SUPERVISOR_EXCLUSION'));await shot('02-workload-council');
 await page.locator('[data-ddss-tab="skill_gap"]').click();await page.waitForFunction(()=>document.querySelector('#skillGapListContainer').textContent.includes('SELF_DECLARED'));
 check('Skill limitations visible',(await page.locator('#topicClustersContainer').textContent()).includes('NOT_CONFIGURED'));await shot('03-skills');
 await page.locator('[data-ddss-tab="simulation"]').click();await page.waitForSelector('#simProposedGpa');await page.locator('#simProposedGpa').fill('2.5');await page.locator('#btnRunSimulation').click();
 await page.waitForFunction(()=>document.querySelector('#simulationResultContainer').textContent.includes('gpa_condition_met'));
 const simText=await page.locator('#simulationResultContainer').textContent();const firstSimulation=JSON.parse(await page.locator('#simulationResultContainer > details > pre').textContent());
 check('Baseline simulated delta visible',['baseline','simulated','delta'].every(v=>simText.includes(v)));await shot('04-simulation');
 await page.locator('#btnRunSimulation').click();await page.waitForFunction(()=>!document.querySelector('#btnRunSimulation').disabled);
 const previous=firstSimulation;
 const repeated=JSON.parse(await page.locator('#simulationResultContainer > details > pre').textContent());
 // Snapshot includes wall-clock as_of; compare outcomes across different snapshots.
 delete previous.scenario_id;delete repeated.scenario_id;
 check('Scenario repeat deterministic outcomes',JSON.stringify(previous)===JSON.stringify(repeated));
 await page.locator('[data-ddss-tab="trust"]').click();await page.waitForSelector('#ddssDownload');
 check('No false chain certification',(await page.locator('#trustAuditContainer').textContent()).includes('NOT_ASSERTED'));
 const downloadPromise=page.waitForEvent('download');await page.locator('#ddssDownload').click();const download=await downloadPromise;const downloadPath=path.join(out,'downloaded-report.json');await download.saveAs(downloadPath);
 const report=JSON.parse(fs.readFileSync(downloadPath,'utf8'));check('Downloaded report provenance',report.snapshot.data_class==='VERIFIED_SYNTHETIC' && report.report.certification==='NOT_CLAIMED');await shot('05-export');
 await page.selectOption('#ddssContext','1');await page.locator('[data-ddss-tab="funnel"]').click();await page.waitForFunction(()=>document.querySelector('#kpiTotalStudents').textContent==='1');
 check('Period selector changes real cohort',(await page.locator('#ddssStatus').textContent()).includes('đợt 2'));
 await page.locator('[data-ddss-tab="skill_gap"]').click();await page.waitForFunction(()=>document.querySelector('#ddssStatus').textContent.includes('POLICY_REQUIRED'));check('Missing policy explicitly visible',await page.locator('#skillGapListContainer').textContent()==='');await shot('06-policy-required');
 await page.selectOption('#ddssContext','0');await page.locator('[data-ddss-tab="funnel"]').click();await page.waitForFunction(()=>document.querySelector('#kpiTotalStudents').textContent==='2');
 for (const width of [360,768,1366]) {
  await page.setViewportSize({width,height:1000});await page.waitForTimeout(200);
  const metrics=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));
  check('Responsive no document overflow '+width,metrics.scroll<=metrics.width);await shot('07-responsive-'+width);
 }
 // Exercise the schema-2.0 policy route in the actual dashboard as well as TEST_ONLY compatibility.
 php("require '/var/www/html/config/db.php';require '/var/www/html/tests/fixtures/ddss_versioned_policy.php';$p=getenv('DDSS_REGISTRY_PATH');$raw=file_get_contents($p);file_put_contents('/task-evidence/browser-registry-backup.json',$raw);chmod('/task-evidence/browser-registry-backup.json',0600);$j=json_decode($raw,true);$j['grants'][0]['policy']['academic_policy']=rc11Policy()->record;file_put_contents($p,json_encode($j));");
 await page.locator('[data-ddss-tab="workload"]').click();
 await page.waitForFunction(()=>document.querySelector('#ddssStatus').textContent.includes('1.0.0'));
 check('Dashboard displays actual versioned policy',(await page.locator('#ddssStatus').textContent()).includes('INSTITUTIONALLY_APPROVED / 1.0.0'));
 check('Dashboard preserves unknown quota provenance',(await page.locator('#workloadSummaryCards').textContent()).includes('UNKNOWN_QUOTA'));
 await shot('08-versioned-policy-unknown-quota');
 php("$p='/task-evidence/browser-registry-backup.json';file_put_contents(getenv('DDSS_REGISTRY_PATH'),file_get_contents($p));unlink($p);");
 check('No DDSS DOM XSS',await page.evaluate(()=>!window.__ddssXss));check('All authoritative row contents unchanged after browser journeys',before===digest());
 check('No browser runtime errors',pageErrors.length===0);
 // Chromium reports a successful navigation download as ERR_ABORTED; keep it in evidence but not as a transport failure.
 const appFailures=failedRequests.filter(r=>r.url.startsWith(base) && !(r.url.includes('ddss_export.php') && r.error==='net::ERR_ABORTED'));check('No failed application requests',appFailures.length===0);
 const unexpected=httpErrors.filter(r=>r.url.startsWith(base) && !r.url.includes('ddss_skill_gap.php?faculty_id=1&round_id=2'));
 check('No unexpected HTTP errors',unexpected.length===0);
} catch(e) {results.push({name:e.message,status:'FAIL'});await shot('failure');process.exitCode=1;}
finally {php("$p='/task-evidence/browser-registry-backup.json';if(is_file($p)){file_put_contents(getenv('DDSS_REGISTRY_PATH'),file_get_contents($p));unlink($p);}");fs.writeFileSync(path.join(out,'browser-evidence.json'),JSON.stringify({browser:isFirefox?'Playwright Firefox':'Playwright Chromium',results,pageErrors,failedRequests,httpErrors,screenshots},null,2));await browser.close();console.log(JSON.stringify({passed:results.filter(r=>r.status==='PASS').length,failed:results.filter(r=>r.status==='FAIL').length,pageErrors,failedRequests}));}
