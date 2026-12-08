<?php
/**
 * Optional API transport for the website calculator.
 * CF7 performs its own submission, validation, spam checks and mail dispatch.
 * Existing CF7 shortcode integration is deliberately untouched.
 */
if (!defined('ABSPATH')) exit;

function eniverse_quote_api_settings() {
    $value=get_option('eniverse_quote_api_settings',array());
    return is_array($value)?$value:array();
}

function eniverse_quote_api_form($id,$mode) {
    if (!class_exists('WPCF7_ContactForm') || !in_array($mode,array('inquiry','pdf'),true) || !$id) return null;
    $form=WPCF7_ContactForm::get_instance((int)$id);
    return $form && eniverse_quote_form_mode($form)===$mode ? $form : null;
}

function eniverse_quote_api_config($request) {
    $mode=$request->get_param('mode');
    $settings=eniverse_quote_api_settings();
    if (!in_array($mode,array('inquiry','pdf'),true)) return new WP_Error('eniverse_quote_mode','Niepoprawny rodzaj formularza.',array('status'=>400));
    if (empty($settings['enabled'])) return new WP_Error('eniverse_quote_disabled','Integracja API nie jest włączona.',array('status'=>503));
    $form=eniverse_quote_api_form($settings[$mode]??0,$mode);
    if (!$form || !defined('WPCF7_VERSION')) return new WP_Error('eniverse_quote_form','Formularz jest niedostępny.',array('status'=>503));
    $sitekey='';
    if (class_exists('WPCF7_Turnstile')) {
        $service=WPCF7_Turnstile::get_instance();
        if ($service->is_active()) $sitekey=(string)$service->get_sitekey();
    }
    // Only public CF7 metadata. Never expose SMTP configuration or the Turnstile secret.
    $response=new WP_REST_Response(array(
        'version'=>1,
        'id'=>(int)$form->id(),
        'feedback'=>rest_url('contact-form-7/v1/contact-forms/'.(int)$form->id().'/feedback'),
        'locale'=>(string)$form->locale(),
        'cf7_version'=>WPCF7_VERSION,
        'turnstile_sitekey'=>$sitekey
    ),200);
    $response->header('Cache-Control','no-store, private');
    return $response;
}

add_action('rest_api_init',function(){
    register_rest_route('eniverse/v1','/quote-config',array(
        'methods'=>'GET','permission_callback'=>'__return_true','callback'=>'eniverse_quote_api_config'
    ));
});

function eniverse_quote_api_admin_menu() {
    add_options_page('Eniverse Quote Mail','Eniverse Quote Mail','manage_options','eniverse-quote-mail','eniverse_quote_api_admin_page');
}
add_action('admin_menu','eniverse_quote_api_admin_menu');

function eniverse_quote_api_save() {
    if (!current_user_can('manage_options')) wp_die('Brak uprawnień.','',array('response'=>403));
    check_admin_referer('eniverse_quote_api_save');
    $next=array('enabled'=>!empty($_POST['enabled'])?1:0);
    $valid=true;
    foreach (array('inquiry','pdf') as $mode) {
        $raw=$_POST[$mode]??'0';
        if (!is_string($raw)||!ctype_digit($raw)) {$valid=false;break;}
        $id=(int)$raw;
        if ($id && !eniverse_quote_api_form($id,$mode)) {$valid=false;break;}
        $next[$mode]=$id;
    }
    if ($valid && $next['enabled'] && (empty($next['inquiry'])||empty($next['pdf'])||$next['inquiry']===$next['pdf'])) $valid=false;
    if ($valid) update_option('eniverse_quote_api_settings',$next,false);
    wp_safe_redirect(add_query_arg(array('page'=>'eniverse-quote-mail','eniverse_saved'=>$valid?'1':'0'),admin_url('options-general.php')));
    exit;
}
add_action('admin_post_eniverse_quote_api_save','eniverse_quote_api_save');

function eniverse_quote_api_admin_page() {
    if (!current_user_can('manage_options')) return;
    $settings=eniverse_quote_api_settings();
    $forms=class_exists('WPCF7_ContactForm')?WPCF7_ContactForm::find(array('posts_per_page'=>-1)):array();
    $saved=isset($_GET['eniverse_saved'])&&is_string($_GET['eniverse_saved'])?sanitize_text_field(wp_unslash($_GET['eniverse_saved'])):'';
    echo '<div class="wrap"><h1>Eniverse Quote Mail</h1><p>Przypisz dwa istniejące formularze Contact Form 7. Dotychczasowa integracja shortcode pozostaje aktywna niezależnie od tych ustawień.</p>';
    if ($saved==='1') echo '<div class="notice notice-success is-dismissible"><p>Zapisano ustawienia.</p></div>';
    if ($saved==='0') echo '<div class="notice notice-error"><p>Nie zapisano ustawień. Wybierz dwa poprawnie skonfigurowane formularze.</p></div>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="eniverse_quote_api_save">';
    wp_nonce_field('eniverse_quote_api_save');
    echo '<table class="form-table" role="presentation">';
    foreach (array('inquiry'=>'Zapytanie ofertowe','pdf'=>'Wycena PDF Lead') as $mode=>$label) {
        echo '<tr><th scope="row"><label for="eniverse-'.$mode.'">'.esc_html($label).'</label></th><td><select id="eniverse-'.$mode.'" name="'.esc_attr($mode).'"><option value="0">— Wybierz formularz —</option>';
        foreach ($forms as $form) {
            if (eniverse_quote_form_mode($form)!==$mode) continue;
            $id=(int)$form->id();
            echo '<option value="'.esc_attr($id).'" '.selected((int)($settings[$mode]??0),$id,false).'>'.esc_html($form->title().' (ID '.$id.')').'</option>';
        }
        echo '</select><p class="description">Widoczne są formularze z odpowiednimi znacznikami Eniverse i aktywnym Mail (2) w HTML.</p></td></tr>';
    }
    echo '<tr><th scope="row">REST API</th><td><label><input type="checkbox" name="enabled" value="1" '.checked(!empty($settings['enabled']),true,false).'> Udostępnij konfigurację API</label><p class="description">Tylko kalkulatory z jawnie włączonym trybem API skorzystają z tej integracji. Nie przełącza to istniejących stron.</p></td></tr></table>';
    submit_button('Zapisz ustawienia');
    echo '</form><hr><h2>Diagnostyka pomocnicza</h2><p>Sprawdzenie ustawień jest opcjonalne i nie wpływa na wysyłkę. Nie wysyła wiadomości.</p>';
    $url=wp_nonce_url(add_query_arg(array('page'=>'eniverse-quote-mail','eniverse_check'=>'1'),admin_url('options-general.php')),'eniverse_quote_api_check');
    echo '<p><a class="button" href="'.esc_url($url).'">Sprawdź integrację</a></p>';
    if (isset($_GET['eniverse_check']) && isset($_GET['_wpnonce']) && is_string($_GET['_wpnonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])),'eniverse_quote_api_check')) {
        $items=array(
            'Contact Form 7'=>class_exists('WPCF7_ContactForm'),
            'Formularz ofertowy'=>(bool)eniverse_quote_api_form($settings['inquiry']??0,'inquiry'),
            'PDF Lead'=>(bool)eniverse_quote_api_form($settings['pdf']??0,'pdf'),
            'Konfiguracja API'=>!empty($settings['enabled']),
            'Generator PDF'=>function_exists('eniverse_quote_pdf_generate'),
            'Turnstile (natywny CF7)'=>class_exists('WPCF7_Turnstile') && (bool)WPCF7_Turnstile::get_instance()->is_active()
        );
        echo '<table class="widefat striped" style="max-width:700px"><tbody>';
        foreach ($items as $label=>$ok) echo '<tr><td>'.esc_html($label).'</td><td>'.esc_html($ok?'Dostępny / ustawiony':'Brak lub nieustawiony').'</td></tr>';
        echo '</tbody></table><p>To kontrola konfiguracji, nie test dostarczenia maila, połączenia HTTP ani Turnstile.</p>';
    }
    echo '</div>';
}
