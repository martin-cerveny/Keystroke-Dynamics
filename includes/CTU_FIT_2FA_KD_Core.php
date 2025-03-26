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

        add_action('wp_login', array(__CLASS__, 'wp_login'), 10, 2);
        add_action('login_form_change_2fa_method', array(__CLASS__, 'login_form_change_2fa_method'));
        add_action('login_form_interim_success_page', array(__CLASS__, 'login_form_interim_success_page'));
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));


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

    public static function add_admin_menu()
    {
        add_menu_page(
            '2FA Keystroke Dynamics',           // page title
            '2FA Keystroke Dynamics',           // menu text
            'exist',                            // capability
            '2fa-keystroke-dynamics',                        // menu slug
            array(__CLASS__, 'settings_page'),  // page content callback
            'dashicons-lock',                   // menu icon
            6                                   // menu position
        );

        add_submenu_page(
            '2fa-keystroke-dynamics',                        // parent slug
            'Settings',                         // page title
            'Settings',                         // submenu text
            'exist',                            // capability
            '2fa-keystroke-dynamics-settings',               // submenu slug
            array(__CLASS__, 'settings_page')   // page content callback
        );

        add_submenu_page(
            '2fa-keystroke-dynamics',                        // parent slug
            'Calibrate Profile',                // page title
            'Calibrate Profile',                // submenu text
            'exist',                            // capability
            '2fa-keystroke-dynamics-calibrate',                 // submenu slug
            array('CTU_FIT_2FA_KD_Keystroke', 'html_calibrate_form')     // page content callback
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
                'ctu_fit_2fa_kd_message',
                'Settings saved.',
                'updated'
            );
        }
        $user_option = self::is_user_using_two_factor($user);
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
            wp_die( esc_html__( 'Failed to create a login nonce.', 'two-factor' ) );
        }



        $redirect_url = isset( $_REQUEST['redirect_to'] ) ? $_REQUEST['redirect_to'] : admin_url();

        $interim_login = isset( $_REQUEST['interim-login'] );
        if($interim_login){
            $redirect_url = self::interim_success_url();
        }
        $use_email_url = self::use_email_method_url($user_login, $nonce, $interim_login);

        CTU_FIT_2FA_KD_Keystroke::html_verify_form($user->user_login, $use_email_url, $nonce, $redirect_url, $interim_login);
        exit;
    }
    public static function login_form_change_2fa_method()
    {

        $user_login = !empty($_REQUEST['user_login']) ? sanitize_text_field($_REQUEST['user_login']) : '';
        $nonce = !empty($_REQUEST['nonce']) ? sanitize_text_field($_REQUEST['nonce']) : '';
        $user = get_user_by('login', $user_login);

        $verified = CTU_FIT_2FA_KD_Security::verify_nonce($user, $nonce);
        if(!$verified){
            wp_safe_redirect( home_url() );
            return;
        }

        $nonce = CTU_FIT_2FA_KD_Security::create_nonce($user);

        $method = !empty($_REQUEST['method']) ? sanitize_text_field($_REQUEST['method']) : '';
        $redirect_url = !empty($_REQUEST['redirect_to']) ? sanitize_text_field($_REQUEST['redirect_to']) : home_url();
        $interim_login = isset( $_REQUEST['interim-login'] );
        if($interim_login){
            $redirect_url = self::interim_success_url();
        }


        switch ($method) {
            case self::EMAIL_METHOD:
                CTU_FIT_2FA_KD_Email::html_form($user_login, self::use_keystroke_dynamics_method_url($user_login, $nonce, $interim_login), $nonce, $interim_login);
                break;
            case self::KEYSTROKE_DYNAMICS_METHOD:
                CTU_FIT_2FA_KD_Keystroke::html_verify_form($user_login, self::use_email_method_url($user_login, $nonce, $interim_login), $nonce, $redirect_url, $interim_login);
                break;
            default:
                wp_die('Unsupported 2FA method.');
        }
        exit;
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