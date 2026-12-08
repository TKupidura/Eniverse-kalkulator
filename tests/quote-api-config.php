<?php
// Isolated configuration contract. No WordPress boot, no mail or external network.
define('ABSPATH',__DIR__.'/');
define('WPCF7_VERSION','6.1');
$settings=array();$hooks=array();
function add_action($name,$callback) {global $hooks;$hooks[$name][]=$callback;}
function get_option($key,$default) {global $settings;return $settings;}
function rest_url($path) {return 'https://example.test/wp-json/'.$path;}
class WP_Error {
    public $code,$message,$data;
    public function __construct($code,$message,$data) {$this->code=$code;$this->message=$message;$this->data=$data;}
}
class WP_REST_Response {
    public $data,$status,$headers=array();
    public function __construct($data,$status) {$this->data=$data;$this->status=$status;}
    public function header($key,$value) {$this->headers[$key]=$value;}
}
class Request {
    private $mode;public function __construct($mode) {$this->mode=$mode;}
    public function get_param($key) {return $this->mode;}
}
class WPCF7_ContactForm {
    private $id;public function __construct($id) {$this->id=$id;}
    public static function get_instance($id) {return in_array($id,array(10,20,30),true)?new self($id):null;}
    public function id() {return $this->id;}
    public function locale() {return 'pl_PL';}
    public function prop($key) {return array();}
}
class WPCF7_Turnstile {
    public static $active=false;
    public static function get_instance() {return new self();}
    public function is_active() {return self::$active;}
    public function get_sitekey() {return 'PUBLIC_SITE_KEY';}
    public function get_secret() {throw new RuntimeException('Secret must not be accessed');}
}
function eniverse_quote_form_mode($form) {return array(10=>'inquiry',20=>'pdf',30=>'')[$form->id()];}
require __DIR__.'/../eniverse-quote-mail/integration-api.php';
$n=0;function check($value,$expected,$label) {global $n;if($value!==$expected)throw new RuntimeException($label);$n++;}
function config($mode) {return eniverse_quote_api_config(new Request($mode));}
check(config('bad')->data['status'],400,'invalid mode');
check(config('pdf')->data['status'],503,'API off by default');
$settings=array('enabled'=>1,'inquiry'=>10,'pdf'=>20);
check(config('inquiry')->data['id'],10,'inquiry ID');
check(config('pdf')->data['id'],20,'PDF ID');
check(config('pdf')->data['feedback'],'https://example.test/wp-json/contact-form-7/v1/contact-forms/20/feedback','native endpoint');
check(config('pdf')->headers['Cache-Control'],'no-store, private','cache');
check(config('pdf')->data['turnstile_sitekey'],'','Turnstile off');
WPCF7_Turnstile::$active=true;
check(config('pdf')->data['turnstile_sitekey'],'PUBLIC_SITE_KEY','public sitekey');
check(array_keys(config('pdf')->data),array('version','id','feedback','locale','cf7_version','turnstile_sitekey'),'public keys only');
$settings['pdf']=10;check(config('pdf')->data['status'],503,'wrong mode');
check(config('inquiry')->data['id'],10,'other valid form works independently');
$settings['pdf']=999;check(config('pdf')->data['status'],503,'deleted form');
$settings['pdf']=20;check(config('pdf')->data['id'],20,'diagnostics never called');
$settings['enabled']=0;check(config('pdf')->data['status'],503,'API off');
check(isset($hooks['wpcf7_before_send_mail']),false,'new module adds no mail hook');
echo 'PASS '.$n.' PHP configuration assertions (mocked WordPress/CF7).'.PHP_EOL;
