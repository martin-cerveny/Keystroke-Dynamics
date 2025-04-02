<?php

class CTU_FIT_2FA_KD_Core
{
    const ENABLED_2FA = 'CTU_FIT_2FA_KD_ENABLED_2FA';

    const NONCE = 'nonce';

    const EMAIL_METHOD = 'email';

    const KEYSTROKE_DYNAMICS_METHOD = 'keystroke';

    public static function add_hooks()
    {

        add_action('wp_login', array(__CLASS__, 'wp_login'), 10, 2);
        add_action('login_form_change_2fa_method', array(__CLASS__, 'login_form_change_2fa_method'));
        add_action('login_form_interim_success_page', array(__CLASS__, 'login_form_interim_success_page'));
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));


    }

    public static function activate(){
        CTU_FIT_2FA_KD_Keystroke::activate();
    }

    public static function uninstall()
    {
        CTU_FIT_2FA_KD_Email::uninstall();
        CTU_FIT_2FA_KD_Keystroke::uninstall();
        CTU_FIT_2FA_KD_Security::uninstall();


        $user_meta_keys = array(
            self::ENABLED_2FA
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }

    public static function add_admin_menu()
    {
        add_menu_page(
            __('2FA Keystroke Dynamics', 'ctu-fit-2fa'),    // page title
            __('2FA Keystroke Dynamics', 'ctu-fit-2fa'),    // menu text
            'exist',                            // capability
            '2fa-keystroke-dynamics',                        // menu slug
            array(__CLASS__, 'settings_page'),  // page content callback
            'dashicons-lock',                   // menu icon
            6                                   // menu position
        );

        add_submenu_page(
            '2fa-keystroke-dynamics',                        // parent slug
            __('Settings', 'ctu-fit-2fa'),                         // page title
            __('Settings', 'ctu-fit-2fa'),                         // submenu text
            'exist',                            // capability
            '2fa-keystroke-dynamics-settings',               // submenu slug
            array(__CLASS__, 'settings_page')   // page content callback
        );

        add_submenu_page(
            '2fa-keystroke-dynamics',                        // parent slug
            __('Calibrate Profile', 'ctu-fit-2fa'),                // page title
            __('Calibrate Profile', 'ctu-fit-2fa'),                // submenu text
            'exist',                            // capability
            '2fa-keystroke-dynamics-calibrate',                 // submenu slug
            array('CTU_FIT_2FA_KD_Keystroke', 'output_calibrate_profile_page')     // page content callback
        );

        remove_submenu_page('2fa-keystroke-dynamics', '2fa-keystroke-dynamics');
    }

    public static function settings_page()
    {
        $user = wp_get_current_user();

        if (isset($_POST['submit'])) {
            check_admin_referer('ctu_fit_2fa_kd_settings_save', 'CTU_FIT_2FA_KD_Security');

            $option_value = isset($_POST['enable']) ? 1 : 0;


            update_user_meta($user->ID, self::ENABLED_2FA, $option_value);

            add_settings_error(
                'ctu_fit_2fa_kd_messages',
                'ctu_fit_2fa_kd_updated',
                __('Settings saved.', 'ctu-fit-2fa'),
                'updated'
            );

            if(!CTU_FIT_2FA_KD_Keystroke::is_keystroke_profile_available($user)){
                add_settings_error(
                    'ctu_fit_2fa_kd_messages',
                    'ctu_fit_2fa_kd_message_warning',
                    __('Warning: Your typing profile is not calibrated.', 'ctu-fit-2fa'),
                    'warning'
                );
            }
        }
        $enabled = self::is_user_using_two_factor($user);
        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/settings.php';
    }

    public static function is_user_using_two_factor($user)
    {
        return get_user_meta($user->ID, self::ENABLED_2FA, true);
    }
    public static function wp_login($user_login, $user)
    {
        file_put_contents('./soubor.txt', "ahoj");
        if(!self::is_user_using_two_factor($user)){
            return;
        }

        CTU_FIT_2FA_KD_Security::destroy_current_session_for_user( $user );

        wp_clear_auth_cookie();


        $nonce = CTU_FIT_2FA_KD_Security::create_nonce($user);
        if ( ! $nonce ) {
            wp_die( esc_html__( 'Failed to create a login nonce.', 'ctu_fit_2fa_kd' ) );
        }



        $redirect_url = isset( $_REQUEST['redirect_to'] ) ? $_REQUEST['redirect_to'] : admin_url();

        $interim_login = isset( $_REQUEST['interim-login'] );
        if($interim_login){
            $redirect_url = self::interim_success_url();
        }
        if(CTU_FIT_2FA_KD_Keystroke::is_keystroke_profile_available($user)){
           self::output_2fa_form(self::KEYSTROKE_DYNAMICS_METHOD, $user->user_login, $nonce, $redirect_url, $interim_login);
        } else {
            self::output_2fa_form(self::EMAIL_METHOD, $user->user_login, $nonce, $redirect_url, $interim_login);
        }

        exit;
    }
    public static function login_form_change_2fa_method()
    {

        $user_login = !empty($_REQUEST['user_login']) ? sanitize_text_field($_REQUEST['user_login']) : '';
        $nonce = !empty($_REQUEST['nonce']) ? sanitize_text_field($_REQUEST['nonce']) : '';
        $user = get_user_by('login', $user_login);

        $verified = CTU_FIT_2FA_KD_Security::verify_nonce($user, $nonce);
        if(!$verified){
            wp_safe_redirect( home_url('wp-login.php') );
            return;
        }

        $nonce = CTU_FIT_2FA_KD_Security::create_nonce($user);

        $method = !empty($_REQUEST['method']) ? sanitize_text_field($_REQUEST['method']) : '';
        $redirect_url = !empty($_REQUEST['redirect_to']) ? sanitize_text_field($_REQUEST['redirect_to']) : home_url();
        $interim_login = isset( $_REQUEST['interim-login'] );
        if($interim_login){
            $redirect_url = self::interim_success_url();
        }

        self::output_2fa_form($method, $user_login, $nonce, $redirect_url, $interim_login);
        exit;
    }

    public static function output_2fa_form($method, $user_login, $nonce, $redirect_url, $interim_login){
        $user = get_user_by('login', $user_login);
        $keystroke_profile_available = CTU_FIT_2FA_KD_Keystroke::is_keystroke_profile_available($user);

        $use_keystroke_dynamics_method_url = $keystroke_profile_available
            ? self::use_keystroke_dynamics_method_url($user_login, $nonce, $interim_login)
            : null;


        $use_email_method_url = self::use_email_method_url($user_login, $nonce, $interim_login);

        switch ($method) {
            case self::EMAIL_METHOD:
                CTU_FIT_2FA_KD_Email::html_form($user_login, $use_keystroke_dynamics_method_url, $nonce, $interim_login);
                break;
            case self::KEYSTROKE_DYNAMICS_METHOD:
                if (!$keystroke_profile_available) {
                    wp_die( esc_html__( 'Your keystroke dynamics profile is not calibrated.', 'ctu-fit-2fa' ) );
                }
                CTU_FIT_2FA_KD_Keystroke::output_verify_page($user_login, $use_email_method_url, $nonce, $redirect_url, $interim_login);
                break;
            default:
                wp_die( esc_html__( 'Unsupported 2FA method.', 'ctu-fit-2fa' ) );
        }

    }

    public static function use_keystroke_dynamics_method_url( $user_login, $nonce, $interim_login ) {
        $args = [
            'action'     => 'change_2fa_method',
            'user_login' => $user_login,
            'method'     => self::KEYSTROKE_DYNAMICS_METHOD,
            self::NONCE  => $nonce,
        ];

        if ( $interim_login ) {
            $args['interim-login'] = 1;
        }

        return add_query_arg( $args, wp_login_url() );
    }


    public static function use_email_method_url($user_login, $nonce, $interim_login)
    {
        $args = [
            'action'     => 'change_2fa_method',
            'user_login' => $user_login,
            'method'     => self::EMAIL_METHOD,
            self::NONCE  => $nonce,
        ];

        if ( $interim_login ) {
            $args['interim-login'] = 1;
        }

        return add_query_arg( $args, wp_login_url() );
    }

    public static function interim_success_url()
    {
        return add_query_arg([
            'action' => 'interim_success_page',
        ], wp_login_url());
    }

    public static function login_form_interim_success_page(){
        $interim_login = true;
        $interim_login_success = true;
        $title = 'Successful 2FA Login';
        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/interim_success.php';
        exit;
    }



}