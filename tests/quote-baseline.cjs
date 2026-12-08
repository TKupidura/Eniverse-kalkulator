// Run from the repository: node tests/quote-baseline.cjs
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const root=path.resolve(__dirname,'..'),js=fs.readFileSync(path.join(root,'calculator.js'),'utf8'),pricingSource=fs.readFileSync(path.join(root,'pricing.js'),'utf8');
new Function(js);
const cennik=new Function('window',pricingSource+';return window.ENIVERSE_CENNIK;')({});
const settings=cennik.ustawienia,months=settings.okresAbonamentu,abo=cennik.pakiety.find(p=>p.id==='mini').platnosc;
assert.equal(months,12);assert.equal(settings.progZaokraglania,0.5);assert.equal(settings.zaokraglanieRat,true);
assert.deepEqual(abo.okresOplaty,{miesiecznie:'miesiecznie',roczniePromocja:'rocznie',rocznieRegularna:'rocznie'});
const aboPricing={monthly:abo.miesiecznie,annual:abo.roczniePromocja,regularAnnual:abo.rocznieRegularna};
function extract(a,b){const x=js.indexOf(a),y=js.indexOf(b,x+a.length);assert.ok(x>=0&&y>x,'Missing source section '+a);return js.slice(x,y);}
const source=[extract('        const roundMoney=','\n'),extract('        const annualPeriods=','        const annualUnit='),extract('        const prorate=','        const variants='),extract('        const languageConfig=','        const sectionPrice='),extract('        function subscriptionDeposit(','        function paymentInfo('),extract('        function installmentPlan(','        function miniPlan('),extract('        function monthlyAddonRows(','\n        }')+'\n        }'].join('\n');
const {languageCost,languageItems,installmentPlan,subscriptionDeposit,contractBase,monthlyAddonRows}=new Function('cennik','settings','months','aboPricing','rateMoney',source+';const languageChoices=cennik.jezyki.lista;return {languageCost,languageItems,installmentPlan,subscriptionDeposit,contractBase,monthlyAddonRows};')(cennik,settings,months,aboPricing,n=>n);
let count=0;function check(label,actual,expected){assert.deepEqual(actual,expected,label);count++;}
const cases=[['mini','annual',590,[177,147,118,88,88]],['mini','monthly',828,[248,207,166,124,124]],['start','project',1190,[357,297,238,178,178]],['one','project',1690,[507,422,338,253,253]],['wiz','project',2490,[747,622,498,373,373]],['firm','project',3490,[1047,872,698,523,523]]];
for(const [id,billing,base,expected] of cases){
const p=cennik.pakiety.find(x=>x.id===id),recurring=id==='mini',pack={...p,recurring,price:p.cena};
check(id+' '+billing+' base',recurring?contractBase(billing):p.cena,base);
for(let i=0;i<5;i++)check(id+' '+billing+' language '+i,languageCost(pack,billing,i),expected[i]);
const selection={billing,languages:cennik.jezyki.lista.slice(0,5)};
check(id+' sum',languageItems(pack,selection).reduce((s,x)=>s+x.amount,0),expected.reduce((a,b)=>a+b,0));
}
check('duplicates excluded',languageItems({price:1690,recurring:false},{billing:'project',languages:['Angielski','Angielski','Niemiecki','INVALID']}).map(x=>x.amount),[507,422]);
check('empty languages',languageItems({price:1690,recurring:false},{billing:'project',languages:[]}),[]);
for(const [base,expected] of [[1.63,0],[1.6666666666666667,0],[1.7,1],[1408.3,422],[1408.3333333333333,422],[1408.3666666666666,423]])check('language half-down '+base,languageCost({price:base,recurring:false},'project',0),expected);
for(const [extra,expected] of [[0,69],[6,69],[6.01,70],[248,90],[455,107]]){const plan=installmentPlan(extra,'monthly');check('rate '+extra,plan.regular,expected);check('equal installments '+extra,plan.payments,Array(12).fill(expected));check('contract '+extra,plan.contract,12*expected);check('no deposit monthly '+extra,subscriptionDeposit(plan).amount,0);}
for(const [extra,expected] of [[0,0],[410,0],[410.01,500.01],[500,545]])check('annual deposit '+extra,subscriptionDeposit(installmentPlan(extra,'annual')).amount,expected);
const a={extra:455,items:[['Angielski',248,248],['Niemiecki',207,207]]},plan=installmentPlan(a.extra,'monthly');
check('allocated monthly extras sum',monthlyAddonRows(a,{plan}).reduce((sum,r)=>sum+r[1],0),plan.extraPart);
console.log('PASS '+count+' regression assertions (syntax checked separately).');
