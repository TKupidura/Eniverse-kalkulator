const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs');
const base='http://127.0.0.1:8080';
const records=()=>fs.existsSync(process.env.ENIVERSE_TEST_MAIL_LOG)?fs.readFileSync(process.env.ENIVERSE_TEST_MAIL_LOG,'utf8').trim().split('\n').filter(Boolean).map(JSON.parse):[];
(async()=>{
 const browser=await chromium.launch({headless:true});
 try {
 for(const [label,width,height,legacy] of [['desktop',1440,1000,false],['mobile',390,844,false],['legacy',1440,1000,true]]){
  const page=await browser.newPage({viewport:{width,height},reducedMotion:'reduce'});const errors=[],requests=[];
  page.on('pageerror',e=>errors.push(String(e)));
  page.on('request',r=>{if(r.method()==='POST'&&r.url().includes('/feedback'))requests.push(r.url());});
  await page.route('**/*',route=>{
   const url=new URL(route.request().url());
   if(url.origin!==base)return route.abort();
   // Only the unrelated gallery is mocked. Actual quote requests use WordPress.
   if(url.pathname.endsWith('/eniverse/v1/templates'))return route.fulfill({json:[]});
   if(url.pathname.endsWith('/eniverse/v1/quote-pdf'))return route.fulfill({json:{styled_pdf_form:true}});
   return route.continue();
  });
  await page.goto(base+(legacy?'/eniverse-legacy-test.php':'/eniverse-api-test.php'),{waitUntil:'domcontentloaded'});
  await page.waitForFunction(()=>document.querySelector('#eni-calc')?.dataset.calculatorBuild==='20261208-38'&&document.querySelector('#eni-calc')?.dataset.pricingStatus==='loaded');
  assert.equal(await page.locator('#eniverse-quote-form,#eniverse-pdf-form').count(),legacy?2:0);
  assert.equal(await page.locator('form.wpcf7-form').count(),legacy?2:0);
  const old=records().length;
  await page.locator('[data-choose="one"]').click();
  await page.locator('#ec-client-name').fill('Browser '+label);
  await page.locator('#ec-client-email').fill('browser-'+label+'@example.test');
  await page.locator('#ec-client-phone').fill('+48 500 000 000');
  await page.locator('#ec-copy-toggle').click();
  await page.locator('#ec-copy-email').fill('copy-'+label+'@example.test');
  await page.locator('#ec-privacy-ack').check();
  await page.locator('#ec-lead-form button[type=submit]').click();
  await page.waitForFunction(()=>document.querySelector('#ec-send-status')?.textContent.includes('Zapytanie zostało przyjęte'),{},{timeout:20000});
  assert.equal(records().length,old+3);
  assert.equal(requests.length,1);
  await page.locator('#ec-download-pdf').click();
  await page.locator('#ec-pdf-name').fill('PDF '+label);
  await page.locator('#ec-pdf-email').fill('pdf-browser-'+label+'@example.test');
  await page.locator('#ec-pdf-phone').fill('+48 500 000 000');
  await page.locator('#ec-pdf-privacy').check();
  await page.locator('#ec-pdf-form button[type=submit]').click();
  await page.waitForFunction(()=>document.querySelector('#ec-pdf-status')?.textContent.includes('Wycena została wysłana'),{},{timeout:20000});
  assert.equal(records().length,old+5);
  assert.equal(requests.length,2);
  assert.equal(errors.length,0,errors.join('\n'));
  assert.ok(records().slice(old).every(m=>m.attachments.length===1&&m.attachments[0].pdf));
  await page.screenshot({path:process.env.RUNNER_TEMP+'/eniverse-'+label+'.png',fullPage:true});
  console.log('PASS browser '+label+': actual calculator, 2 submissions, 5 captured mails, no JS exceptions');
  await page.close();
 }
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
