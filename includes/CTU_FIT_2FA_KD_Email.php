<?php

class CTU_FIT_2FA_KD_Email
{

    public static function html_form($use_keystroke_dynamics_url, $nonce){
        if (!is_user_logged_in()) {
            wp_die('You must be logged in to access this page.');
        }

        wp_enqueue_style( 'ctu_fit_2fa_email_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/email_form.css' , array(), CTU_FIT_2FA_PLUGIN_VERSION );
        $verify_url = '';
        $resend_url = '';
        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/email_code_form.php';
    }

}