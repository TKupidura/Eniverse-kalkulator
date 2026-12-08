<?php
/**
 * Test-only mail transport. NEVER include in a deployment package.
 */
if (!defined('ABSPATH')) exit;
add_filter('pre_wp_mail',function($return,$atts){
    $path=getenv('ENIVERSE_TEST_MAIL_LOG');
    if (!$path) return false; // fail closed; no real mail
    $attachments=is_array($atts['attachments'])?$atts['attachments']:preg_split('/\r?\n/',(string)$atts['attachments'],-1,PREG_SPLIT_NO_EMPTY);
    $pdfs=array();
    foreach($attachments as $file){
        if(!is_readable($file))continue;
        $data=file_get_contents($file);
        $pdfs[]=array('name'=>basename($file),'sha256'=>hash('sha256',$data),'pdf'=>substr($data,0,5)==='%PDF-','bytes'=>strlen($data));
    }
    $entry=array('to'=>$atts['to'],'subject'=>$atts['subject'],'body'=>$atts['message'],'attachments'=>$pdfs);
    return file_put_contents($path,wp_json_encode($entry)."\n",FILE_APPEND|LOCK_EX)!==false;
},PHP_INT_MAX,2);
