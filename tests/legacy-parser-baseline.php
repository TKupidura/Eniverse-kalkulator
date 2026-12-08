<?php
// Baseline only: demonstrates the legacy validation gaps. Expected acceptance of tampered models is NOT a v2 acceptance criterion.
define('ABSPATH',__DIR__.'/');
function add_action(...$args) {}
require __DIR__.'/../eniverse-quote-mail/quote-pdf.php';
$encode=fn($x)=>base64_encode(json_encode($x,JSON_UNESCAPED_UNICODE));
$m=['v'=>1,'billing'=>'project','package'=>'One Page','hero'=>'1 690 zł netto','heroNote'=>'Strona internetowa','depositNote'=>'','config'=>[['Pakiet','One Page']],'project'=>[['Pakiet One Page','1 690 zł netto']],'cyc'=>[],'payments'=>[['Rozpoczęcie projektu','845 zł netto']],'highlights'=>[],'included'=>[]];
$cases=[
 'valid'=>[$encode($m),true],
 'invalid base64'=>['!!!',false],
 'oversized'=>[str_repeat('A',60001),false],
 'unknown billing'=>[$encode(array_replace($m,['billing'=>'unknown'])),false],
 'missing fields'=>[$encode(['v'=>1]),false],
 'legacy gap: tampered price'=>[$encode(array_replace($m,['hero'=>'1 zł netto','project'=>[['Pakiet One Page','1 zł netto']]])),true],
 'legacy gap: unknown package'=>[$encode(array_replace($m,['package'=>'Nieistniejący pakiet'])),true],
 'legacy gap: invalid row marker type'=>[$encode(array_replace($m,['project'=>[['Pakiet One Page','1 zł netto','', ['unexpected']]]])),true]
];
foreach($cases as $name=>[$value,$expected]){
 $accepted=eniverse_quote_pdf_model($value)!==null;
 if($accepted!==$expected)throw new RuntimeException($name);
 echo $name.': '.($accepted?'accepted':'rejected').PHP_EOL;
}
