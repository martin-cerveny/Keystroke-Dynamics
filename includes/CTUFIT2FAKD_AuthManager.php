<?php

/**
 * Manages authentication-related logic for the 2FA plugin.
 * Handles nonce generation and validation, cookie/session control,
 * and filters authentication flows for 2FA compatibility.
 */
class CTUFIT2FAKD_AuthManager
{
    /**
     * User meta key for storing verification nonce.
     */
    const VERIFY_NONCE = 'ctufit2fakd_verify_nonce';

    /**
     * User meta key for storing change-method nonce.
     */
    const CHANGE_VERIFICATION_METHOD_NONCE = 'ctufit2fakd_change_method_nonce';


    /**
     * Nonce expiration time in seconds.
     */
    const LOGIN_NONCE_TTL = 10 * MINUTE_IN_SECONDS;

    /**
     * Number of random bytes used to generate a nonce key.
     */
    const NONCE_LENGTH_IN_BYTES = 32;

    /**
     * Internal storage for collected authentication tokens.
     *
     * @var array
     */
    private static $password_auth_tokens = array();

    /**
     * Deletes all user meta data related to authentication nonces.
     * Should be called on plugin uninstall.
     *
     * @return void
     */
    public static function uninstall()
    {
        $user_meta_keys = array(
            self::VERIFY_NONCE,
            self::CHANGE_VERIFICATION_METHOD_NONCE
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }

    /**
     * Registers necessary hooks for authentication filtering and token collection.
     *
     * @return void
     */
    public static function add_hooks(){
        add_action( 'set_auth_cookie', array( __CLASS__, 'collect_auth_cookie_tokens' ) );
        add_action( 'set_logged_in_cookie', array( __CLASS__, 'collect_auth_cookie_tokens' ) );
        // Run as late as possible to prevent other plugins from unintentionally bypassing.
        add_filter( 'authenticate', array( __CLASS__, 'filter_authenticate_block_cookies' ), PHP_INT_MAX );
        add_filter( 'authenticate', array( __CLASS__, 'filter_authenticate' ), 50 );
    }

    /**
    * Checks whether the provided nonce type is one of the allowed types.
    *
    * @param string $nonce_type The meta key to validate.
    *
    * @return bool True if the nonce type is valid, false otherwise.
    */
    public static function is_nonce_type_valid($nonce_type)
    {
        return in_array($nonce_type, array(self::VERIFY_NONCE, self::CHANGE_VERIFICATION_METHOD_NONCE), true);
    }

    /**
     * Hashes a nonce array into a secure string representation.
     *
     * @param array $nonce Associative array containing nonce data.
     * @return string|false Hashed string, or false on failure.
     */
    public static function hash_nonce($nonce)
    {
        $message = wp_json_encode($nonce);
        if (!$message) {
            return false;
        }
        return wp_hash($message, 'nonce');
    }

    /**
     * Generates a random nonce string.
     *
     * Tries to generate secure random bytes using PHP's random_bytes().
     * If that fails, falls back to hashing the user login combined with entropy.
     *
     * @param int $user_id ID of the user to retrieve login name for fallback hashing.
     * @return string Hexadecimal string representing the nonce (2 × NONCE_LENGTH_IN_BYTES characters).
     */
    public static function random_bytes($user_id){
        try {
           return bin2hex(random_bytes(self::NONCE_LENGTH_IN_BYTES));
        } catch (Exception $ex) {
            $user_login = CTUFIT2FAKD_Core::get_user_login($user_id);
            return wp_hash($user_login . wp_rand() . microtime(), 'nonce');
        }
    }

    /**
     * Creates and stores a new nonce for the specified user.
     *
     * @param int $user_id User ID to create the nonce for.
     * @param string $type Type of nonce.
     * @return string|false The raw nonce key, or false on failure.
     */
    public static function create_nonce($user_id, $type = self::VERIFY_NONCE)
    {
        if(!self::is_nonce_type_valid($type)) {
            return false;
        }
        $user_login = CTUFIT2FAKD_Core::get_user_login($user_id);
        $nonce = array(
            'user_login' => $user_login,
            'expiration' => time() + self::LOGIN_NONCE_TTL,
        );

        $nonce['key'] = self::random_bytes($user_id);

        // Store the nonce hashed to avoid leaking it via database access.
        $hashed_key = self::hash_nonce($nonce);


        if ($hashed_key) {
            $nonce_stored = array(
                'expiration' => $nonce['expiration'],
                'key' => $hashed_key,
            );

            if (update_user_meta($user_id, $type, $nonce_stored)) {
                return $nonce['key'];
            }
        }

        return false;
    }

    /**
     * Verifies whether a given nonce is valid and not expired.
     * If invalid, the nonce is deleted.
     *
     * @param int $user_id User ID the nonce belongs to.
     * @param string $nonce Raw nonce to verify.
     * @param string $type Type of nonce.
     *
     * @return bool True if valid, false otherwise.
     */
    public static function verify_nonce($user_id, $nonce, $type = self::VERIFY_NONCE)
    {
        if(!self::is_nonce_type_valid($type)) {
            return false;
        }
        $login_nonce = get_user_meta($user_id, $type, true);

        if (!$login_nonce || empty($login_nonce['key']) || empty($login_nonce['expiration'])) {
            return false;
        }
        $user_login = CTUFIT2FAKD_Core::get_user_login($user_id);
        $unverified_nonce = array(
            'user_login' => $user_login,
            'expiration' => $login_nonce['expiration'],
            'key' => $nonce,
        );

        $unverified_hash = self::hash_nonce($unverified_nonce);
        $hashes_match = $unverified_hash && hash_equals($login_nonce['key'], $unverified_hash);

        if ($hashes_match && time() < $login_nonce['expiration']) {
            // single-use of nonce requires its invalidation after user
            self::delete_nonce($user_id);
            return true;
        }

        return false;
    }

    /**
     * Deletes a stored nonce from user meta.
     *
     * @param int $user_id User ID to delete nonce for.
     * @param string $type Type of nonce.
     *
     * @return bool True on success, false on failure.
     */
    public static function delete_nonce($user_id, $type = self::VERIFY_NONCE)
    {
        if(!self::is_nonce_type_valid($type)) {
            return false;
        }
        return delete_user_meta($user_id, $type);
    }

    /**
     * Logs the user in using WordPress native authentication flow.
     *
     * @param int $user_id ID of the user to log in.
     * @param bool $remember_me Whether the "Remember Me" checkbox was selected during login.
     *
     * @return void
     */
    public static function log_user_in($user_id, $remember_me = false)
    {
        CTUFIT2FAKD_Keystroke::reset_failed_auth_attempts($user_id);
        remove_filter( 'send_auth_cookies', '__return_false', PHP_INT_MAX );
        wp_set_auth_cookie( $user_id, $remember_me );
    }

    /**
     * Collects authentication tokens from cookies during login process.
     *
     * @param string $cookie Auth cookie string.
     *
     * @return void
     */
    public static function collect_auth_cookie_tokens( $cookie ) {
        $parsed = wp_parse_auth_cookie( $cookie );

        if ( ! empty( $parsed['token'] ) ) {
            self::$password_auth_tokens[] = $parsed['token'];
        }
    }

    /**
     * Destroys all collected authentication tokens for the specified user.
     * Used to invalidate sessions after failed 2FA login.
     *
     * @param int $user_id User ID whose sessions to destroy.
     *
     * @return void
     */
    public static function destroy_current_session_for_user( $user_id ) {
        $session_manager = WP_Session_Tokens::get_instance( $user_id );

        foreach ( self::$password_auth_tokens as $auth_token ) {
            $session_manager->destroy( $auth_token );
        }
    }

    /**
     * Checks if the current request is an API request (XML-RPC or REST).
     *
     * @return bool True if API request, false otherwise.
     */
    public static function is_api_request() {
        if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
            return true;
        }

        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return true;
        }

        return false;
    }

    /**
     * Determines if API login is enabled for the user via filter.
     *
     * @param int $user_id User ID to check.
     *
     * @return bool True if enabled, false otherwise.
     */
    public static function is_user_api_login_enabled( $user_id ) {
        return (bool) apply_filters( 'ctufit2fakd_user_api_login_enable', false, $user_id );
    }

    /**
     * Filters login process to prevent setting auth cookies during 2FA.
     *
     * @param WP_User|WP_Error|null $user The authenticated user or error object.
     * @return WP_User|WP_Error|null Possibly modified user object.
     */
    public static function filter_authenticate_block_cookies( $user ) {
        /*
         * NOTE: The `login_init` action is checked for here to ensure we're within the regular login flow,
         * rather than through an unsupported 3rd-party login process which this plugin doesn't support.
         */
        if ( $user instanceof WP_User && CTUFIT2FAKD_Core::is_user_using_two_factor( $user ->ID ) && did_action( 'login_init' ) ) {
            add_filter( 'send_auth_cookies', '__return_false', PHP_INT_MAX );
        }
        return $user;
    }

    /**
     * Blocks API login if the user has 2FA enabled and API login is not explicitly allowed.
     *
     * @param WP_User|WP_Error|null $user The authenticated user or error object.
     * @return WP_User|WP_Error|null Modified user object or error if login is blocked.
     */
    public static function filter_authenticate( $user ) {
        if ( $user instanceof WP_User && self::is_api_request() && CTUFIT2FAKD_Core::is_user_using_two_factor( $user -> ID) && ! self::is_user_api_login_enabled( $user->ID ) ) {
            return new WP_Error(
                'invalid_application_credentials',
                __( 'Error: API login for user disabled.', 'ctufit2fakd' )
            );

        }

        return $user;
    }
}