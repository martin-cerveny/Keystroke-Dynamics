<?php

class CTU_FIT_2FA_KD_Core
{
    const ENABLED_2FA = 'CTU_FIT_2FA_KD_ENABLED_2FA';
    const PROFILE_CALIBRATED = 'CTU_FIT_2FA_KD_PROFILE_CALIBRATED';

    const NONCE = 'nonce';

    const EMAIL_METHOD = 'email';

    const KEYSTROKE_DYNAMICS_METHOD = 'keystroke';

    public static function add_hooks()
    {
        add_action('show_user_profile', array(__CLASS__, 'plugin_options'));
        add_action('personal_options_update', array(__CLASS__, 'plugin_options_update'));

        add_action('wp_login', array(__CLASS__, 'wp_login'));
        add_action('login_form_use_2fa_method', array(__CLASS__, 'login_form_use_2fa_method'));


    }

    public static function uninstall()
    {
        $user_meta_keys = array(
            self::ENABLED_2FA,
            self::PROFILE_CALIBRATED
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }


    public static function plugin_options($user)
    {
        $user_id = $user->ID;
        $enabled = get_user_meta($user_id, self::ENABLED_2FA, true);
        $profile_calibrated = get_user_meta($user_id, self::PROFILE_CALIBRATED, true);
        $set_profile_url = site_url('wp-login.php?action=set_2fa_profile');
        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/plugin_settings.php';
    }

    public static function plugin_options_update($user_id)
    {
        if (current_user_can('edit_user', $user_id)) {
            $enabled = isset($_POST["enable-2fa"]);
            update_user_meta($user_id, self::ENABLED_2FA, $enabled);
        }
    }


    public static function wp_login()
    {
        $nonce = 'todo';
        $use_email_url = self::use_email_method_url($nonce);
        CTU_FIT_2FA_KD_Keystroke::html_form($use_email_url, $nonce);
        exit;
    }

    public static function use_keystroke_dynamics_method_url($nonce)
    {
        return add_query_arg([
            'action' => 'use_2fa_method',
            'method' => self::KEYSTROKE_DYNAMICS_METHOD,
            self::NONCE => $nonce,
        ], wp_login_url());
    }

    public static function use_email_method_url($nonce)
    {
        return add_query_arg([
            'action' => 'use_2fa_method',
            'method' =>    self::EMAIL_METHOD,
            self::NONCE => $nonce,
        ], wp_login_url());
    }

    public static function login_form_use_2fa_method()
    {
        $nonce = !empty($_REQUEST['nonce']) ? $_REQUEST['nonce'] : '';
        // verify nonce
        // generate new nonce
        $method = !empty($_REQUEST['method']) ? $_REQUEST['method'] : '';
        switch ($method) {
            case self::EMAIL_METHOD:
                CTU_FIT_2FA_KD_Email::html_form(self::use_keystroke_dynamics_method_url($nonce), $nonce);
                break;
            case self::KEYSTROKE_DYNAMICS_METHOD:
                CTU_FIT_2FA_KD_Keystroke::html_form(self::use_email_method_url($nonce), $nonce);
                break;
            default:
                wp_die('Unsupported 2FA method.');
        }
        exit;
    }


}