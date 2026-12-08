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
console.log('PASS native CF7 transport contract tests (mocked fetch, no live mail).');
})().catch(error=>{console.error(error);process.exitCode=1;});
