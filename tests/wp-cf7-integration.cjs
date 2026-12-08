// Real WordPress + CF7 HTTP integration. SMTP deliberately intercepted by a test-only MU plugin.
const fs=require('node:fs'),assert=require('node:assert/strict');
const base='http://127.0.0.1:8080',ids=JSON.parse(fs.readFileSync(process.env.ENIVERSE_FIXTURE,'utf8'));
const records=()=>fs.existsSync(process.env.ENIVERSE_TEST_MAIL_LOG)?fs.readFileSync(process.env.ENIVERSE_TEST_MAIL_LOG,'utf8').trim().split('\n').filter(Boolean).map(JSON.parse):[];
const get=async(mode)=>{if(process.env.ENIVERSE_ROLLBACK==='1')return {id:ids[mode],feedback:base+'/?rest_route=/contact-form-7/v1/contact-forms/'+ids[mode]+'/feedback',locale:'en_US',cf7_version:process.env.ENIVERSE_CF7_VERSION,turnstile_sitekey:''};const u=new URL(base);u.searchParams.set('rest_route','/eniverse/v1/quote-config');u.searchParams.set('mode',mode);const r=await fetch(u);assert.equal(r.status,200);return r.json();};
const quote={v:1,billing:'project',package:'One Page',subscription:false,hero:'1 690 zł netto',heroNote:'Strona internetowa wraz z wybranymi dodatkami.',depositNote:'',config:[['Pakiet','One Page']],project:[['Pakiet One Page','1 690 zł netto'],['Łączna wartość projektu','1 690 zł netto','','total']],cyc:[],payments:[['Rozpoczęcie projektu','845 zł netto'],['Uruchomienie strony','845 zł netto']],included:['Strona internetowa'],highlights:[['Pakiet','One Page']]};
const payload=Buffer.from(JSON.stringify(quote)).toString('base64');
async function submit(config,values){
 const data=new FormData();
 for(const [k,v] of Object.entries({_wpcf7:String(config.id),_wpcf7_version:config.cf7_version,_wpcf7_locale:config.locale,_wpcf7_unit_tag:'wpcf7-f'+config.id+'-o1',_wpcf7_container_post:'0',_wpcf7_posted_data_hash:'',client_name:'Jan Test',client_phone:'+48 500 000 000',client_email:'client@example.test',package_name:'One Page',quote_summary:'Test quote',quote_layout:payload,privacy_ack:'1',...values}))if(v!==null)data.set(k,v);
 const response=await fetch(config.feedback,{method:'POST',body:data});
 const json=await response.json();assert.equal(response.status,200,JSON.stringify(json));return json;
}
function pdfs(messages){
 for(const m of messages){assert.equal(m.attachments.length,1,JSON.stringify(m));assert.ok(m.attachments[0].pdf);assert.ok(m.attachments[0].bytes>1000);}
 assert.equal(new Set(messages.map(m=>m.attachments[0].sha256)).size,1,'same PDF for all recipients');
}
function to(m,address){return (Array.isArray(m.to)?m.to.join(','):m.to).includes(address);}
(async()=>{
 const inquiry=await get('inquiry'),pdf=await get('pdf');
 assert.equal(inquiry.id,ids.inquiry);assert.equal(pdf.id,ids.pdf);assert.equal(pdf.turnstile_sitekey,'');
 assert.equal(records().length,0);
 let result=await submit(inquiry,{has_site:'Nie',existing_site_url:'',quote_copy_email:'copy@example.test'});
 assert.equal(result.status,'mail_sent',JSON.stringify(result));let mail=records();assert.equal(mail.length,3);pdfs(mail);
 assert.ok(mail.some(m=>to(m,'agency@example.test')));assert.ok(mail.some(m=>to(m,'client@example.test')));assert.ok(mail.some(m=>to(m,'copy@example.test')));
 assert.ok(mail.every(m=>m.body.includes('1 690 zł netto')));
 result=await submit(pdf,{client_email:'pdf-client@example.test'});
 assert.equal(result.status,'mail_sent',JSON.stringify(result));mail=records().slice(3);assert.equal(mail.length,2);pdfs(mail);
 assert.ok(mail.some(m=>to(m,'agency@example.test')&&m.body.includes('Jan Test')));
 assert.ok(mail.some(m=>to(m,'pdf-client@example.test')&&m.body.includes('Dziękujemy')));
 assert.ok(mail.every(m=>!m.body.includes('1 690 zł netto')&&!m.body.includes('ENIVERSE_PDF_')));
 result=await submit(pdf,{client_email:'missing-consent@example.test',privacy_ack:null});
 assert.notEqual(result.status,'mail_sent',JSON.stringify(result));assert.equal(records().length,5);
 result=await submit(pdf,{client_email:'invalid-model@example.test',quote_layout:'broken'});
 assert.notEqual(result.status,'mail_sent',JSON.stringify(result));assert.equal(records().length,5);
 result=await submit(pdf,{client_email:'pdf-client@example.test'});
 assert.notEqual(result.status,'mail_sent',JSON.stringify(result));assert.equal(records().length,5);
 console.log('PASS real WordPress/CF7 integration: both flows, 5 captured messages, PDF identity, copy recipient, missing consent, malformed model, duplicate PDF rate limit. No actual SMTP.');
})().catch(error=>{console.error(error);process.exitCode=1;});
