<?php
// Test-only, run through WP-CLI. Never deploy to Eniverse.
if (!defined('ABSPATH')) exit;
$repo=getenv('ENIVERSE_REPO');
$ids=json_decode(file_get_contents(getenv('ENIVERSE_FIXTURE')),true);
$root=ABSPATH;
$dir=$root.'wp-content/eniverse-calculator/websites/';
wp_mkdir_p($dir.'quote-mail-2/');
copy($repo.'/pricing.js',$dir.'pricing.js');
foreach(array('calculator.js','calculator.css') as $f) copy($repo.'/'.$f,$dir.'quote-mail-2/'.$f);
$html=file_get_contents($repo.'/index-production.html');
$html=str_replace('data-quote-api="/wp-json/eniverse/v1/quote-config"','data-quote-api="/?rest_route=/eniverse/v1/quote-config"',$html);
$html=str_replace('https://eniverse.pl/wp-json/eniverse/v1/templates','http://127.0.0.1:8080/wp-json/eniverse/v1/templates',$html);
file_put_contents($root.'eniverse-api-test.php','<?php require __DIR__."/wp-load.php"; ?><!doctype html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body>'.$html.'<?php wp_footer(); ?></body></html>');
// Exercise the preserved legacy JS path, with real shortcode rendering and old hidden-form CSS.
// Same calculator release JS; no production HTML needs to contain these shortcodes.
$legacy=str_replace('data-quote-transport="api"','data-quote-transport="legacy"',$html);
$legacy='<style>body:not(.elementor-editor-active) :is(#eniverse-quote-form,#eniverse-pdf-form){position:absolute!important;width:1px!important;height:1px!important;overflow:hidden!important;clip-path:inset(50%);pointer-events:none;}</style>'.$legacy;
$prefix='<?php require __DIR__."/wp-load.php"; $inquiry=do_shortcode(\'[contact-form-7 id="'.$ids['inquiry'].'"]\'); $pdf=do_shortcode(\'[contact-form-7 id="'.$ids['pdf'].'"]\'); ?><!doctype html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body>';
file_put_contents($root.'eniverse-legacy-test.php',$prefix.$legacy.'<div id="eniverse-quote-form"><?php echo $inquiry; ?></div><div id="eniverse-pdf-form"><?php echo $pdf; ?></div><?php wp_footer(); ?></body></html>');
