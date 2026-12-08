<?php
// Test-only fixture, executed by WP-CLI inside an isolated WordPress.
if (!defined('ABSPATH')) exit;
$repo=getenv('ENIVERSE_REPO');
$fixture_path=getenv('ENIVERSE_FIXTURE');
if (!$repo||!$fixture_path||!getenv('ENIVERSE_TEST_MAIL_LOG')) throw new RuntimeException('Missing test paths.');
$ids=array();
foreach (array('inquiry'=>'cf7-form.txt','pdf'=>'cf7-pdf-form.txt') as $mode=>$file) {
    $form=WPCF7_ContactForm::get_template(array('title'=>'Eniverse test '.$mode,'locale'=>'en_US'));
    $mail=array_merge($form->prop('mail'),array(
        'active'=>true,'recipient'=>'agency@example.test','sender'=>'Eniverse <wordpress@example.test>',
        'subject'=>'Test Eniverse '.$mode.' [package_name]',
        'body'=>($mode==='pdf'?'ENIVERSE_PDF_AGENCY_V1':'ENIVERSE_QUOTE_AGENCY_V1')."\n<p>[client_name] [client_email] [quote_summary]</p>",
        'additional_headers'=>'Reply-To: [client_email]','attachments'=>'','use_html'=>true,'exclude_blank'=>false
    ));
    $mail2=array_merge($form->prop('mail_2'),array(
        'active'=>true,'recipient'=>'[client_email]','sender'=>'Eniverse <wordpress@example.test>',
        'subject'=>'Test klient '.$mode,'body'=>($mode==='pdf'?'ENIVERSE_PDF_CLIENT_V1':'ENIVERSE_QUOTE_CLIENT_V1')."\n<p>[quote_summary]</p>",
        'additional_headers'=>'','attachments'=>'','use_html'=>true,'exclude_blank'=>false
    ));
    $form->set_properties(array('form'=>file_get_contents($repo.'/'.$file),'mail'=>$mail,'mail_2'=>$mail2));
    $form->save();$ids[$mode]=(int)$form->id();
    if (!$ids[$mode]) throw new RuntimeException('Cannot create '.$mode);
}
update_option('eniverse_quote_api_settings',array_merge(array('enabled'=>1),$ids));
file_put_contents($fixture_path,wp_json_encode($ids));
echo 'Test forms: '.wp_json_encode($ids).PHP_EOL;
