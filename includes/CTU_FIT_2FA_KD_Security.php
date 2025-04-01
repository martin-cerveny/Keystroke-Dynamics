<?php


class CTU_FIT_2FA_KD_Security
{
    const USER_META_NONCE_KEY = 'ctu_fit_2fa_kd_nonce';
    const LOGIN_NONCE_TTL = 10 * MINUTE_IN_SECONDS;

    public static function uninstall()
    {
        $user_meta_keys = array(
            self::USER_META_NONCE_KEY
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }

    public static function add_hooks(){
        add_action( 'set_auth_cookie', array( __CLASS__, 'collect_auth_cookie_tokens' ) );
        add_action( 'set_logged_in_cookie', array( __CLASS__, 'collect_auth_cookie_tokens' ) );
        // Run as late as possible to prevent other plugins from unintentionally bypassing.
        add_filter( 'authenticate', array( __CLASS__, 'filter_authenticate_block_cookies' ), PHP_INT_MAX );
        // Run only after the core wp_authenticate_username_password() check.
        add_filter( 'authenticate', array( __CLASS__, 'filter_authenticate' ), 50 );
    }

    public static function collect_auth_cookie_tokens( $cookie ) {
        $parsed = wp_parse_auth_cookie( $cookie );

        if ( ! empty( $parsed['token'] ) ) {
            self::$password_auth_tokens[] = $parsed['token'];
        }
    }
    public static function generate_code($length)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $charactersLength = strlen($characters);
        $randomCode = '';

        for ($i = 0; $i < $length; $i++) {
            $randomCode .= $characters[random_int(0, $charactersLength - 1)];

        }

        return $randomCode;
    }

    public static function create_nonce($user)
    {

        $nonce = array(
            'user_login' => $user->user_login,
            'expiration' => time() + self::LOGIN_NONCE_TTL,
        );

        try {
            $nonce['key'] = bin2hex(random_bytes(32));
        } catch (Exception $ex) {
            $nonce['key'] = wp_hash($user->user_login . wp_rand() . microtime(), 'nonce');
        }

        // Store the nonce hashed to avoid leaking it via database access.
        $hashed_key = self::hash_login_nonce($nonce);


        if ($hashed_key) {
            $nonce_stored = array(
                'expiration' => $nonce['expiration'],
                'key' => $hashed_key,
            );

            if (update_user_meta($user->ID, self::USER_META_NONCE_KEY, $nonce_stored)) {
                return $nonce['key'];
            }
        }

        return false;
    }

    protected static function hash_login_nonce($nonce)
    {
        $message = wp_json_encode($nonce);

        if (!$message) {
            return false;
        }

        return wp_hash($message, 'nonce');
    }

    public static function filter_authenticate_block_cookies( $user ) {
        /*
         * NOTE: The `login_init` action is checked for here to ensure we're within the regular login flow,
         * rather than through an unsupported 3rd-party login process which this plugin doesn't support.
         */
        if ( $user instanceof WP_User && CTU_FIT_2FA_KD_Core::is_user_using_two_factor( $user ) && did_action( 'login_init' ) ) {
            add_filter( 'send_auth_cookies', '__return_false', PHP_INT_MAX );
        }

        return $user;
    }
    public static function verify_nonce($user, $nonce)
    {

        $login_nonce = get_user_meta($user->ID, self::USER_META_NONCE_KEY, true);

        if (!$login_nonce || empty($login_nonce['key']) || empty($login_nonce['expiration'])) {
            return false;
        }


        $unverified_nonce = array(
            'user_login' => $user->user_login,
            'expiration' => $login_nonce['expiration'],
            'key' => $nonce,
        );

        $unverified_hash = self::hash_login_nonce($unverified_nonce);
        $hashes_match = $unverified_hash && hash_equals($login_nonce['key'], $unverified_hash);

        if ($hashes_match && time() < $login_nonce['expiration']) {
            return true;
        }

        // Require a fresh nonce if verification fails.
        self::delete_nonce($user);

        return false;
    }

    public static function delete_nonce($user)
    {
        return delete_user_meta($user->ID, self::USER_META_NONCE_KEY);
    }

    public static function log_user_in($user)
    {
        $rememberme = false; // todo
        remove_filter( 'send_auth_cookies', '__return_false', PHP_INT_MAX );
        wp_set_auth_cookie( $user->ID, $rememberme );

    }
    private static $password_auth_tokens = array();
    public static function destroy_current_session_for_user( $user ) {
        $session_manager = WP_Session_Tokens::get_instance( $user->ID );

        foreach ( self::$password_auth_tokens as $auth_token ) {
            $session_manager->destroy( $auth_token );
        }
    }

    public static function filter_authenticate( $user ) {
        if ( $user instanceof WP_User && self::is_api_request() && CTU_FIT_2FA_KD_Core::is_user_using_two_factor( $user ) && ! self::is_user_api_login_enabled( $user->ID ) ) {
            return new WP_Error(
                'invalid_application_credentials',
                __( 'Error: API login for user disabled.', 'ctu-fit-2fa' )
            );

        }

        return $user;
    }


    public static function is_user_api_login_enabled( $user_id ) {
        return (bool) apply_filters( 'ctu_fit_2fa_kd_user_api_login_enable', false, $user_id );
    }

    public static function is_api_request() {
        if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
            return true;
        }

        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return true;
        }

        return false;
    }

}