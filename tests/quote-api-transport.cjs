// Native transport contract tests (mocked network, not a WordPress integration test).
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const js=fs.readFileSync(path.join(__dirname,'../calculator.js'),'utf8');
const start=js.indexOf('        function sameOriginQuoteURL('),end=js.indexOf('        function sendToCF7Legacy(',start);
assert.ok(start>=0&&end>start);
const root={dataset:{}},window={location:{href:'https://example.test/page',origin:'https://example.test'}};
class TestFormData{constructor(){this.map=new Map();}set(k,v){this.map.set(k,v);}get(k){return this.map.get(k);}has(k){return this.map.has(k);}}
let requested=[],status='mail_sent',badConfig=false,failPost=false,legacyCalls=0;
const config={version:1,id:31,feedback:'https://example.test/wp-json/contact-form-7/v1/contact-forms/31/feedback',locale:'pl_PL',cf7_version:'6.1',turnstile_sitekey:''};
const fetch=async (url,options)=>{requested.push({url,options});if(options.method==='POST'&&failPost)throw Error('network');return {ok:true,json:async()=>options.method==='GET'?{...config,...(badConfig?{feedback:'https://evil.test/send'}:{})}:{status}};};
const form={isConnected:true,getClientRects:()=>[{}]};
const values={client_name:'Jan',client_email:'test@example.test',privacy_ack:true,quote_layout:'abc'};
function getApi(api){return new Function('root','window','fetch','FormData','quoteApiMode','q','sendToCF7Legacy','AbortController','setTimeout','clearTimeout','let cf7Sending=false;'+js.slice(start,end)+';return {sameOriginQuoteURL,cf7ApiBody,cf7ApiResult,sendToCF7,sendToCF7Api};')(root,window,fetch,TestFormData,api,()=>form,()=>{legacyCalls++;return Promise.resolve();},AbortController,setTimeout,clearTimeout);}
(async()=>{
const api=getApi(true),body=api.cf7ApiBody(values,config,'token');
assert.equal(body.get('_wpcf7'),'31');assert.equal(body.get('_wpcf7_unit_tag'),'wpcf7-f31-o1');assert.equal(body.get('privacy_ack'),'1');assert.equal(body.get('_wpcf7_turnstile_response'),'token');
assert.throws(()=>api.cf7ApiBody({...values,privacy_ack:false},config,''),/polityką/);
assert.throws(()=>api.sameOriginQuoteURL('https://evil.test/x'),/adres/);
assert.throws(()=>api.sameOriginQuoteURL('https://user:pass@example.test/x'),/adres/);
assert.doesNotThrow(()=>api.cf7ApiResult({status:'mail_sent'}));
for(const s of ['spam','validation_failed','acceptance_missing','mail_failed','aborted','unknown'])assert.throws(()=>api.cf7ApiResult({status:s}));
await api.sendToCF7(values);assert.equal(requested.length,2);assert.match(requested[0].url,/mode=inquiry/);assert.equal(requested[1].options.method,'POST');assert.equal(requested[1].options.body.get('quote_layout'),'abc');assert.equal(requested[1].options.body.has('_wpcf7_turnstile_response'),false);
await api.sendToCF7(values,'#eniverse-pdf-form');assert.match(requested[2].url,/mode=pdf/);
badConfig=true;await assert.rejects(api.sendToCF7(values),/adres/);assert.equal(requested.length,5);badConfig=false;
failPost=true;await assert.rejects(api.sendToCF7(values),/Brak potwierdzenia/);assert.equal(legacyCalls,0);assert.equal(requested.length,7);failPost=false;
status='spam';await assert.rejects(api.sendToCF7(values),/antyspamowe/);status='mail_sent';await api.sendToCF7(values);
const legacy=getApi(false);const previous=requested.length;await legacy.sendToCF7(values);assert.equal(legacyCalls,1);assert.equal(requested.length,previous);
// Simulated Turnstile: obtain token exactly once, clean up after POST and fail closed on challenge failure.
let renderCount=0,removeCount=0,slotRemoved=0,challengeMode='success',renderOptions;
const slot={clientWidth:250,style:{},getClientRects:()=>[{}],remove:()=>slotRemoved++};
const document={createElement:()=>slot,scripts:[]};
window.turnstile={render:(element,options)=>{renderCount++;renderOptions=options;queueMicrotask(()=>challengeMode==='success'?options.callback('fresh-token'):options['error-callback']());return 'widget';},remove:()=>removeCount++};
const secureForm={...form,querySelector:()=>({before:()=>{}})};
const secureFetch=async(url,options)=>{requested.push({url,options});return {ok:true,json:async()=>options.method==='GET'?{...config,turnstile_sitekey:'public-key'}:{status:'mail_sent'}};};
const secure=new Function('root','window','document','fetch','FormData','quoteApiMode','q','sendToCF7Legacy','AbortController','setTimeout','clearTimeout','setInterval','clearInterval','let cf7Sending=false;'+js.slice(start,end)+';return {sendToCF7};')(root,window,document,secureFetch,TestFormData,true,()=>secureForm,()=>{legacyCalls++;},AbortController,setTimeout,clearTimeout,setInterval,clearInterval);
let before=requested.length;await secure.sendToCF7(values);assert.equal(renderCount,1);assert.equal(removeCount,1);assert.equal(slotRemoved,1);assert.equal(renderOptions.size,'compact');assert.equal(requested.length,before+2);assert.equal(requested.at(-1).options.body.get('_wpcf7_turnstile_response'),'fresh-token');
challengeMode='error';before=requested.length;await assert.rejects(secure.sendToCF7(values),/weryfikacji/);assert.equal(requested.length,before+1);assert.equal(renderCount,2);assert.equal(removeCount,2);assert.equal(slotRemoved,2);
challengeMode='success';const pending=secure.sendToCF7(values);await assert.rejects(secure.sendToCF7(values),/Trwa wysyłka/);await pending;
assert.ok(requested.every(x=>!x.url.includes('diagnostic')));
console.log('PASS native CF7 transport contract tests including simulated Turnstile, cleanup and concurrent submission (mocked fetch, no live mail).');
})().catch(error=>{console.error(error);process.exitCode=1;});
