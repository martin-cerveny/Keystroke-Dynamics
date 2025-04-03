<?php

class CTUFIT2FAKD_Core
{
    const ENABLED_2FA = 'CTUFIT2FAKD_ENABLED_2FA';

    const NONCE = 'nonce';

    const EMAIL_METHOD = 'email';

    const KEYSTROKE_DYNAMICS_METHOD = 'keystroke';

    const REMEMBER_ME_VALUE = 'forever';
    public static function add_hooks()
    {
        add_action('wp_login', array(__CLASS__, 'wp_login'), 10, 2);
        add_action('login_form_change_2fa_method', array(__CLASS__, 'login_form_change_2fa_method'));
        add_action('login_form_interim_success_page', array(__CLASS__, 'output_interim_success_page'));
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
    }

    public static function activate()
    {
        CTUFIT2FAKD_Keystroke::activate();
    }

    public static function uninstall()
    {
        CTUFIT2FAKD_Email::uninstall();
        CTUFIT2FAKD_Keystroke::uninstall();
        CTUFIT2FAKD_AuthManager::uninstall();


        $user_meta_keys = array(
            self::ENABLED_2FA
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }

    public static function get_user_login($user_id){
        $user = get_user_by('id', $user_id);
        return $user->user_login;

    }

    public static function add_admin_menu()
    {
        add_menu_page(
            __('2FA Keystroke Dynamics', 'ctu-fit-2fa'),                        // page title
            __('2FA Keystroke Dynamics', 'ctu-fit-2fa'),                        // menu text
            'exist',                                                            // capability
            '2fa-keystroke-dynamics',                                           // menu slug
            array(__CLASS__, 'output_settings_page'),                                  // page content callback
            'dashicons-lock',                                                   // menu icon
            6                                                                   // menu position
        );

        add_submenu_page(
            '2fa-keystroke-dynamics',                                           // parent slug
            __('Settings', 'ctu-fit-2fa'),                                      // page title
            __('Settings', 'ctu-fit-2fa'),                                      // submenu text
            'exist',                                                            // capability
            '2fa-keystroke-dynamics-settings',                                  // submenu slug
            array(__CLASS__, 'output_settings_page')                                   // page content callback
        );

        add_submenu_page(
            '2fa-keystroke-dynamics',                                           // parent slug
            __('Calibrate Profile', 'ctu-fit-2fa'),                             // page title
            __('Calibrate Profile', 'ctu-fit-2fa'),                             // submenu text
            'exist',                                                            // capability
            '2fa-keystroke-dynamics-calibrate',                                 // submenu slug
            array('CTUFIT2FAKD_Keystroke', 'output_calibrate_profile_page')     // page content callback
        );

        remove_submenu_page('2fa-keystroke-dynamics', '2fa-keystroke-dynamics');
    }

    public static function output_settings_page()
    {
        $user_id = get_current_user_id();

        // Check if the form was submitted
        if (isset($_POST['submit'])) {
            check_admin_referer('ctufit2fakd_settings_save', 'CTUFIT2FAKD_AuthManager');
            $option_value = isset($_POST['enable']) ? 1 : 0;
            update_user_meta($user_id, self::ENABLED_2FA, $option_value);

            // Add a success message to be displayed in the settings page
            add_settings_error(
                'ctufit2fakd_messages',
                'ctufit2fakd_updated',
                __('Settings saved.', 'ctu-fit-2fa'),
                'updated'
            );

            // Warn the user if their keystroke profile is not yet calibrated
            if (!CTUFIT2FAKD_Keystroke::is_keystroke_profile_calibrated($user_id)) {
                add_settings_error(
                    'ctufit2fakd_messages',
                    'ctufit2fakd_message_warning',
                    __('Warning: Your typing profile is not calibrated.', 'ctu-fit-2fa'),
                    'warning'
                );
            }
        }
        $enabled = self::is_user_using_two_factor($user_id);
        require CTUFIT2FAKD_PLUGIN_DIR . 'templates/settings.php';
    }

    public static function is_user_using_two_factor($user_id)
    {
        return get_user_meta($user_id, self::ENABLED_2FA, true);
    }

    public static function wp_login($user_login, $user)
    {
        $user_id = $user->ID;
        if (!self::is_user_using_two_factor($user_id)) {
            return;
        }
        CTUFIT2FAKD_AuthManager::destroy_current_session_for_user($user_id);
        wp_clear_auth_cookie();

        $redirect_url = $_REQUEST['redirect_to'] ?? admin_url();
        $remember_me = !empty($_REQUEST['rememberme']) ? self::REMEMBER_ME_VALUE : false;
        $interim_login = isset($_REQUEST['interim-login']);
        if ($interim_login) {
            $redirect_url = self::interim_success_url();
        }

        $method = CTUFIT2FAKD_Keystroke::is_keystroke_profile_calibrated($user_id)
            ? self::KEYSTROKE_DYNAMICS_METHOD
            : self::EMAIL_METHOD;

        self::output_2fa_form($method, $user_id, $redirect_url, $interim_login, $remember_me);

        exit;
    }

    public static function interim_success_url()
    {
        return add_query_arg([
            'action' => 'interim_success_page',
        ], wp_login_url());
    }

    public static function output_2fa_form($method, $user_id, $redirect_url, $interim_login, $remember_me)
    {
        $keystroke_profile_available = CTUFIT2FAKD_Keystroke::is_keystroke_profile_calibrated($user_id);

        $change_method_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id, CTUFIT2FAKD_AuthManager::CHANGE_VERIFICATION_METHOD_NONCE);
        if (!$change_method_nonce) {
            wp_die(esc_html__('Something went wrong.', 'ctufit2fa'));
        }

        $use_keystroke_dynamics_method_url = $keystroke_profile_available
            ? self::use_keystroke_dynamics_method_url($user_id, $change_method_nonce, $interim_login, $remember_me)
            : null;

        $use_email_method_url = self::use_email_method_url($user_id, $change_method_nonce, $interim_login, $remember_me);

        $verify_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id, CTUFIT2FAKD_AuthManager::VERIFY_NONCE);
        if (!$verify_nonce) {
            wp_die(esc_html__('Something went wrong.', 'ctufit2fakd'));
        }
        switch ($method) {
            case self::EMAIL_METHOD:
                CTUFIT2FAKD_Email::output_verify_page($user_id, $use_keystroke_dynamics_method_url, $verify_nonce, $interim_login, $remember_me);
                break;
            case self::KEYSTROKE_DYNAMICS_METHOD:
                if (!$keystroke_profile_available) {
                    wp_die(esc_html__('Your keystroke dynamics profile is not calibrated.', 'ctu-fit-2fa'));
                }
                CTUFIT2FAKD_Keystroke::output_verify_page($user_id, $use_email_method_url, $verify_nonce, $redirect_url, $interim_login, $remember_me);
                break;
            default:
                wp_die(esc_html__('Unsupported 2FA method.', 'ctu-fit-2fa'));
        }

    }

    public static function use_keystroke_dynamics_method_url($user_id, $nonce, $interim_login, $remember_me)
    {
        $user_login = self::get_user_login($user_id);
        $args = [
            'action' => 'change_2fa_method',
            'user_login' => $user_login,
            'method' => self::KEYSTROKE_DYNAMICS_METHOD,
            self::NONCE => $nonce,
        ];

        if ($interim_login) {
            $args['interim-login'] = 1;
        }

        if ($remember_me) {
            $args['remember_me'] = $remember_me;
        }

        return add_query_arg($args, wp_login_url());
    }

    public static function use_email_method_url($user_id, $nonce, $interim_login, $remember_me)
    {
        $user_login = self::get_user_login($user_id);
        $args = [
            'action' => 'change_2fa_method',
            'user_login' => $user_login,
            'method' => self::EMAIL_METHOD,
            self::NONCE => $nonce,
        ];

        if ($interim_login) {
            $args['interim-login'] = 1;
        }

        if ($remember_me) {
            $args['remember_me'] = $remember_me;
        }

        return add_query_arg($args, wp_login_url());
    }

    public static function login_form_change_2fa_method()
    {
        $user_login = !empty($_REQUEST['user_login']) ? sanitize_text_field($_REQUEST['user_login']) : '';
        $nonce = !empty($_REQUEST['nonce']) ? sanitize_text_field($_REQUEST['nonce']) : '';
        $remember_me = !empty($_REQUEST['remember_me']) ? self::REMEMBER_ME_VALUE : false;
        $method = !empty($_REQUEST['method']) ? sanitize_text_field($_REQUEST['method']) : '';
        $redirect_url = !empty($_REQUEST['redirect_to']) ? sanitize_text_field($_REQUEST['redirect_to']) : home_url();
        $interim_login = isset($_REQUEST['interim-login']);

        $user = get_user_by('login', $user_login);
        $user_id = $user->ID;

        $verified = CTUFIT2FAKD_AuthManager::verify_nonce($user_id, $nonce, CTUFIT2FAKD_AuthManager::CHANGE_VERIFICATION_METHOD_NONCE);
        if (!$verified) {
            CTUFIT2FAKD_AuthManager::delete_nonce($user_id, CTUFIT2FAKD_AuthManager::CHANGE_VERIFICATION_METHOD_NONCE);
            wp_safe_redirect(home_url('wp-login.php'));
            return;
        }

        if ($interim_login) {
            $redirect_url = self::interim_success_url();
        }

        self::output_2fa_form($method, $user_id, $redirect_url, $interim_login, $remember_me);
        exit;
    }

    public static function output_interim_success_page()
    {
        $interim_login = true;
        $interim_login_success = true;
        $title = 'Successful 2FA Login';
        require CTUFIT2FAKD_PLUGIN_DIR . 'templates/interim_success.php';
        exit;
    }


}