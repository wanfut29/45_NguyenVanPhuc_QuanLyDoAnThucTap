import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {execFileSync} from 'node:child_process';
const require=createRequire(import.meta.url);const {chromium,firefox}=require(process.env.PLAYWRIGHT_MODULE_PATH || 'playwright');
const base=process.env.DDSS_E2E_BASE_URL;const container=process.env.DDSS_E2E_CONTAINER;const out=process.env.DDSS_E2E_OUT;
if(base!=='http://127.0.0.1:18086'||process.env.DDSS_E2E_ALLOW_SYNTHETIC!=='1'||!container||!out)throw new Error('EXPLICIT_ISOLATED_SYNTHETIC_GUARD');
const accounts=JSON.parse(fs.readFileSync(process.env.DDSS_E2E_ACCOUNTS_FILE,'utf8'));fs.mkdirSync(path.join(out,'screenshots'),{recursive:true});
const results=[],pageErrors=[],screenshots=[],requestFailures=[];let failure=null;let before=null;let after=null;let browser;
function check(name,v){assert.ok(v,name);results.push({name,status:'PASS'});}
function php(code){return execFileSync('docker',['exec',container,'php','-r',code],{encoding:'utf8'}).trim();}
function profile(name){execFileSync('docker',['exec','-w','/var/www/html',container,'php','tests/ddss_academic_demo.php',name],{encoding:'utf8'});}
function digest(){return php("require '/var/www/html/config/db.php';require '/var/www/html/tests/fixtures/ddss_content_digest.php';echo ddssContentDigest($conn);");}
function save(name,value){fs.writeFileSync(path.join(out,name+'.json'),JSON.stringify(value,null,2)+'\n');}
try{
 profile('balanced');const ff=process.env.PLAYWRIGHT_BROWSER==='firefox';const runner=ff?firefox:chromium;browser=await runner.launch({headless:true,executablePath:process.env[ff?'PLAYWRIGHT_FIREFOX_EXECUTABLE':'PLAYWRIGHT_CHROMIUM_EXECUTABLE']});
 const context=await browser.newContext({viewport:{width:1366,height:1000},acceptDownloads:true});const page=await context.newPage();page.on('pageerror',e=>pageErrors.push(e.message));page.on('requestfailed',r=>requestFailures.push({url:r.url(),error:r.failure()?.errorText}));
 async function shot(name){await page.evaluate(()=>window.scrollTo(0,0));const file=path.join(out,'screenshots',name+'.png');await page.screenshot({path:file,fullPage:true});screenshots.push({file,sha256:crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex')});}
 async function api(kind,query=''){const r=await context.request.get(base+'/api/dean/ddss_'+kind+'.php?faculty_id=1&round_id=1'+query);const body=await r.json();return {http:r.status(),...body};}
 async function tab(name,selector){await page.locator('[data-ddss-tab="'+name+'"]').click();await page.waitForFunction(k=>document.querySelector('[data-ddss-pane="'+k+'"]').getAttribute('aria-busy')==='false',name);if(selector)await page.waitForSelector(selector);}
 async function council(expected){await page.locator('#councilRegistrationIds').fill('1');await page.locator('#councilRecommend').click();await page.waitForFunction(()=>!document.getElementById('councilRecommend').disabled);await page.waitForSelector('#councilCandidatesList [data-council-state="'+expected+'"]');}
 await page.goto(base+'/login.php');await page.locator('[name=username]').fill(accounts.dean1);await page.locator('[name=password]').fill(accounts.password);await Promise.all([page.waitForURL('**/dean/dashboard.php'),page.locator('button[type=submit]').click()]);await page.waitForSelector('[data-gate]');before=digest();
 const funnel=await api('funnel');save('canonical-funnel',funnel);check('ACA-A01 six canonical stages',await page.locator('[data-gate]').count()===6);
 check('Distinct students differ from registration unit',funnel.data.observed_unique_students===2&&funnel.data.gates.student_topic_matching.eligible===3&&await page.locator('#kpiTotalStudents').textContent()==='2'&&(await page.locator('#kpiRegistrationCount').textContent()).startsWith('3 hồ sơ'));
 check('Missing duration never shown as zero days',(await page.locator('#funnelGatesContainer').textContent()).includes('không quy đổi thành 0 ngày'));
 check('Deadline timezone comes from Core',(await page.locator('#funnelGatesContainer').textContent()).includes('Asia/Ho_Chi_Minh'));
 check('Descriptive bottleneck no ML claim',(await page.locator('#funnelGatesContainer').textContent()).includes('không phải nguyên nhân tắc nghẽn hay dự báo ML'));
 check('Synthetic source and stored XSS safe',(await page.locator('#ddssSourceBadge').textContent()).includes('SYNTHETIC')&&await page.locator('#funnelProvenanceBadge img').count()===0&&await page.evaluate(()=>!window.__ddssXss));await shot('academic-01-funnel-distinct-units');
 await tab('workload','#lecturerWorkloadList tbody tr');const workload=await api('workload');save('canonical-workload',workload);
 check('ACA-A02 API scoped lecturer rows',await page.locator('#lecturerWorkloadList tbody tr').count()===workload.data.lecturers.length);
 const variance=workload.data.load_distribution.council.population_variance;check('Variance displayed from API',await page.locator('[data-metric="variance-council"]').textContent()===variance.toFixed(3));
 check('Comparable quotas known in synthetic profile',workload.data.lecturers.every(l=>l.overloaded!==null&&l.underutilized!==null));
 for(const l of workload.data.lecturers){const text=await page.locator('[data-lecturer="'+l.lecturer_id+'"]').textContent();check('Capacity delta canonical GV '+l.lecturer_id,text.includes('chênh sức chứa '+l.capacity_delta.council));}
 await council('feasible');const balanced=await api('council','&registration_ids[]=1');save('canonical-council-balanced',balanced);const be=balanced.data.balance_evaluation;
 check('ACA-A03 live server opt-in balancing',balanced.data.feasible===true&&be.enabled===true&&be.proposed.sum_squared_load<be.baseline.sum_squared_load);
 check('J before after equal API',await page.locator('[data-metric="council-baseline-j"]').textContent()===String(be.baseline.sum_squared_load)&&await page.locator('[data-metric="council-proposed-j"]').textContent()===String(be.proposed.sum_squared_load));
 check('Global optimality not claimed',(await page.locator('#councilCandidatesList').textContent()).includes('không bảo đảm tối ưu toàn cục'));await shot('academic-02-live-balance');
 profile('infeasible');await council('infeasible');const infeasible=await api('council','&registration_ids[]=1');save('canonical-council-infeasible',infeasible);
 check('Proven infeasible not empty success',infeasible.data.feasible===false&&infeasible.data.recommendations.length===0&&(await page.locator('#councilCandidatesList').textContent()).includes('CAPACITY'));
 await shot('academic-03-capacity-infeasible');profile('unknown_coi');await council('feasible');const unknownCoi=await api('council','&registration_ids[]=1');save('canonical-council-unknown-coi',unknownCoi);
 check('COI unknown remains NOT_VERIFIABLE',unknownCoi.data.coi_status==='NOT_VERIFIABLE'&&(await page.locator('#councilCandidatesList').textContent()).includes('Chưa có dữ liệu quan hệ'));await shot('academic-04-unknown-coi');
 profile('conflict_coi');await council('infeasible');const conflictCoi=await api('council','&registration_ids[]=1');save('canonical-council-conflict-coi',conflictCoi);check('Confirmed COI never shown as successful assignment',conflictCoi.data.coi_status==='CONFLICT'&&conflictCoi.data.feasible===false&&(await page.locator('#councilCandidatesList').textContent()).includes('Có xung đột đã xác nhận'));await shot('academic-04b-confirmed-coi-conflict');
 profile('unknown_quota');await tab('workload','#lecturerWorkloadList tbody tr');const unknownQuota=await api('workload');save('canonical-workload-unknown',unknownQuota);
 check('Unknown quota is no zero/no unused claim',unknownQuota.data.lecturers.every(l=>l.overloaded===null&&l.underutilized===null)&&(await page.locator('#lecturerWorkloadList tbody').textContent()).includes('Chưa xác minh'));
 check('Unknown quota has no percentage bar',await page.locator('#lecturerWorkloadList progress').count()===0);await shot('academic-05-unknown-quota');
 profile('balanced');await tab('skill_gap','#skillGapListContainer [data-skill-registration]' );const skills=await api('skill_gap');save('canonical-skills',skills);
 check('ACA-A04 self declaration not verified capability',(await page.locator('#skillGapListContainer').textContent()).includes('VERIFIED_UNAVAILABLE')&&(await page.locator('#skillGapListContainer').textContent()).includes('SELF_DECLARED'));
 check('Exact taxonomy groups labeled',(await page.locator('#topicClustersContainer').textContent()).includes(skills.data.grouping_method));
 await shot('academic-06-skills');
 await tab('simulation','#simProposedGpa');await page.locator('#simProposedGpa').fill('2.5');await page.locator('#btnRunSimulation').click();await page.waitForSelector('[data-simulation-part="delta"]');
 const simulation=JSON.parse(await page.locator('#simulationResultContainer > details > pre').textContent());save('canonical-simulation-eligibility',simulation);
 check('ACA-A05 versioned full baseline delta trace',simulation.algorithm_version==='1.1.0'&&simulation.parameters.minimum_gpa===2.5&&await page.locator('[data-simulation-part]').count()===3);
 check('Advisory nonmutation flags visible',(await page.locator('#simulationResultContainer').textContent()).includes('KHÔNG THAY ĐỔI CSDL'));
 const canonicalSim=await context.request.post(base+'/api/dean/ddss_simulate.php',{headers:{'X-CSRF-Token':await page.evaluate(()=>DDSSDashboard.csrfToken)},data:{faculty_id:1,round_id:1,scenario_type:'eligibility',parameters:{minimum_gpa:2.5}}});const canonicalBody=await canonicalSim.json();save('canonical-api-simulation-eligibility',canonicalBody);
 check('UI baseline simulated delta agree with independent API',canonicalBody.success&&['baseline','simulated','delta'].every(k=>JSON.stringify(canonicalBody.data[k])===JSON.stringify(simulation[k])));
 check('Structured baseline numeric metric matches API',await page.locator('[data-simulation-part="baseline"] [data-metric="recorded_core_eligible"]').textContent()===String(canonicalBody.data.baseline.recorded_core_eligible));
 await shot('academic-07-simulation-eligibility');
 const csrf=await page.locator('meta[name="csrf-token"]').getAttribute('content').catch(()=>null)||await page.evaluate(()=>DDSSDashboard.csrfToken);
 for(const kind of ['quota','council_structure','redistribution']){
  await page.selectOption('#simScenarioType',kind);if(kind==='council_structure')await page.locator('#simRegistrationIds').fill('1');
  if(kind==='redistribution'){await page.locator('#simFromLecturer').fill('201');for(const field of await page.locator('[id^="capacity-"]').all())await field.fill('4');}
  await page.locator('#btnRunSimulation').click();await page.waitForFunction(()=>!document.getElementById('btnRunSimulation').disabled);const value=JSON.parse(await page.locator('#simulationResultContainer > details > pre').textContent());save('canonical-simulation-'+kind,value);check('Full Core trace for '+kind,value.scenario===kind&&value.baseline!==undefined&&value.delta!==undefined);await shot('academic-08-simulation-'+kind);
 }
 await tab('research','#researchPreviewCase');await page.selectOption('#researchPreviewCase','2');check('Search-limited is UNDETERMINED',await page.locator('#researchCouncilPreview [data-council-state="undetermined"]').count()===1&&(await page.locator('#researchPreviewFacts').textContent()).includes('ngân sách 1'));
 check('Research artifact never presented as live faculty data',(await page.locator('#ddssResearch').textContent()).includes('không phải số liệu đang vận hành của khoa'));await shot('academic-09-search-budget');
 await page.selectOption('#researchPreviewCase','0');check('Benchmark and preview source hashes visible',(await page.locator('#ddssResearch').textContent()).includes('CSV SHA-256')&&await page.locator('#ddssResearch > .ddss-table-wrapper tbody tr').count()===36);
 await shot('academic-10-benchmark');
 await tab('workload','#lecturerWorkloadList tbody tr');profile('missing_policy');await tab('workload');await page.waitForFunction(()=>document.getElementById('ddssStatus').textContent.includes('POLICY_REQUIRED'));
 check('Missing policy clears prior data',await page.locator('#lecturerWorkloadList tbody tr').count()===0);await shot('academic-11-policy-required');
 for(const [name,code] of [['expired_policy','POLICY_EXPIRED'],['conflicting_policy','POLICY_CONFLICTING']]){profile(name);await tab('workload');await page.waitForFunction(c=>document.getElementById('ddssStatus').textContent.includes(c),code);check(name+' unavailable explicit',await page.locator('#lecturerWorkloadList tbody tr').count()===0);}
 profile('balanced');await tab('workload','#lecturerWorkloadList tbody tr');const internship=await api('council','&registration_ids[]=2');const mixed=await api('council','&registration_ids[]=1&registration_ids[]=2');const foreign=await api('council','&registration_ids[]=4');save('track-binding',{internship,mixed,foreign});
 check('Internship actual-track binding refuses board',internship.code==='COUNCIL_NOT_APPLICABLE');check('Mixed tracks require policy',mixed.code==='POLICY_REQUIRED');check('Out-of-scope registration denied',foreign.http===403&&foreign.code==='ACCESS_DENIED');
 const empty=await context.request.post(base+'/api/dean/ddss_simulate.php',{headers:{'X-CSRF-Token':csrf},data:{faculty_id:1,round_id:1,scenario_type:'council_structure',parameters:{registration_ids:[]}}});check('Empty council simulation cannot succeed',empty.status()===422&&(await empty.json()).code==='INVALID_INPUT');
 const extra=await context.request.get(base+'/api/dean/ddss_council.php?faculty_id=1&round_id=1&registration_ids[]=1&optimize_council_balance=true');check('Browser cannot enable optimizer flag',extra.status()===422);
 await page.locator('[data-ddss-tab="funnel"]').focus();await page.keyboard.press('ArrowRight');check('Keyboard tab and focus',await page.locator('[data-ddss-tab="workload"]').evaluate(e=>e===document.activeElement&&e.getAttribute('aria-selected')==='true'));
 const contrast=await page.evaluate(()=>{
  const selectors=['#ddssMain .ddss-note','#ddssMain .ddss-label','#ddssMain th','#ddssMain [role=tab][aria-selected=true]','#ddssMain [role=tab][aria-selected=false]','#ddssSourceBadge'];
  const rgba=s=>(s.match(/[\d.]+/g)||[]).map(Number);const lum=c=>c.slice(0,3).map(v=>{v/=255;return v<=.04045?v/12.92:((v+.055)/1.055)**2.4;}).reduce((n,v,i)=>n+v*[.2126,.7152,.0722][i],0);
  return selectors.map(selector=>{const el=document.querySelector(selector);if(!el)return {selector,error:'MISSING'};const color=getComputedStyle(el).color;let n=el,bg;while(n){bg=getComputedStyle(n).backgroundColor;if((rgba(bg)[3]??1)>0)break;n=n.parentElement;}const a=lum(rgba(color)),b=lum(rgba(bg||'rgb(255,255,255)'));return {selector,color,background:bg,contrast:(Math.max(a,b)+.05)/(Math.min(a,b)+.05)};});
 });save('accessibility-contrast',contrast);check('Computed normal text contrast at least 4.5',contrast.every(v=>v.contrast>=4.5));
 const semantics=await page.evaluate(()=>({controls:[...document.querySelectorAll('#ddssMain input,#ddssMain select')].every(e=>e.labels?.length>0||e.getAttribute('aria-label')),tables:[...document.querySelectorAll('#ddssMain table')].every(e=>!!e.caption&&[...e.querySelectorAll('th')].every(th=>th.scope==='col')),progress:[...document.querySelectorAll('#ddssMain progress')].every(e=>!!e.getAttribute('aria-label')),tabs:[...document.querySelectorAll('#ddssMain [role=tab]')].every(e=>document.getElementById(e.getAttribute('aria-controls'))?.getAttribute('aria-labelledby')===e.id)}));save('accessibility-semantics',semantics);check('Form/table/chart/tab screen-reader semantics',Object.values(semantics).every(Boolean));
 const focus=await page.locator('[data-ddss-tab="workload"]').evaluate(e=>({style:getComputedStyle(e).outlineStyle,width:getComputedStyle(e).outlineWidth}));check('Visible keyboard focus',focus.style!=='none'&&parseFloat(focus.width)>=2);
 for(const width of [360,768,1366]){await page.setViewportSize({width,height:1000});for(const name of ['workload','simulation','skill_gap','research']){await tab(name,name==='research'?'#researchPreviewCase':name==='workload'?'#lecturerWorkloadList tbody tr':name==='simulation'?'#simFields input':'#skillGapListContainer [data-skill-registration]' );const size=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));check('No page overflow '+name+' '+width,size.scroll<=size.width);}await shot('academic-12-responsive-'+width);}
 after=digest();check('Full DDSS database digest stable after login',before===after);check('No JavaScript page error',pageErrors.length===0);check('No failed browser resource request',requestFailures.length===0);
}catch(e){failure={message:e.message,stack:e.stack};process.exitCode=1;}
finally{try{profile('baseline');}catch(e){failure??={message:'PROFILE_RESTORE_FAILED'};process.exitCode=1;}if(browser)await browser.close();save('summary',{classification:'REAL_BROWSER_ISOLATED_SYNTHETIC',browser:process.env.PLAYWRIGHT_BROWSER||'chromium',base,results,passed:results.length,failure,pageErrors,requestFailures,before,after,screenshots});console.log(JSON.stringify({passed:results.length,failure:failure?.message||null,pageErrors:pageErrors.length,screenshots:screenshots.length}));}
