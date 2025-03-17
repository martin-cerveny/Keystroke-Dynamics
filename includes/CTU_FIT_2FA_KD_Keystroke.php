<?php

class CTU_FIT_2FA_KD_Keystroke
{

    public static function add_hooks(){
        add_action('admin_post_set_keystroke_dynamics_profile', array(__CLASS__, 'set_keystroke_dynamics_profile'));
        add_action('admin_post_set_keystroke_dynamics_profile', array(__CLASS__, 'set_keystroke_dynamics_profile'));
    }
    public static function html_form($use_email_url, $nonce){
        if (!is_user_logged_in()) {
            wp_die('You must be logged in to access this page.');
        }

        wp_enqueue_style( 'ctu_fit_2fa_keystroke_dynamics_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/keystroke_dynamics_form.css' , array(), CTU_FIT_2FA_PLUGIN_VERSION );
        $verify_url = '';
        $resend_url = '';
        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/keystroke_dynamics_form.php';
    }
}