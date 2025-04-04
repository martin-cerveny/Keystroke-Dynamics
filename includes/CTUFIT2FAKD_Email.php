<?php

/**
 * Handles email-based Two-Factor Authentication logic: code generation, validation,
 * REST API endpoints, and rendering the verification form.
 */
class CTUFIT2FAKD_Email
{
    /**
     * Number of characters in the 2FA verification code.
     */
    const CODE_LENGTH = 6;

    /**
     * User meta key where hashed code and timestamp are stored.
     */
    const DATABASE_CODE_KEY = 'ctufit2fakd_email_code';

    /**
     * Code expiration time in seconds.
     */
    const CODE_TTL = 10 * MINUTE_IN_SECONDS;

    /**
     * REST API endpoint path for verifying the submitted email code.
     */
    const REST_API_VERIFY_CODE_ROUTE = '/verify-email-code';

    /**
     * REST API endpoint path for requesting a new email verification code.
     */
    const REST_API_RESEND_CODE_ROUTE = '/resend-email-code';

    /**
     * Registers all hooks for this 2FA method.
     *
     * @return void
     */
    public static function add_hooks()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_verify_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_resend_email_route'));
    }

    /**
     * Deletes all user meta data used by this 2FA method.
     * Should be called on plugin uninstall.
     *
     * @return void
     */
    public static function uninstall()
    {
        $user_meta_keys = array(self::DATABASE_CODE_KEY);

        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }

    /**
     * Returns the REST URL for code verification.
     *
     * @return string Full URL to the verification endpoint.
     */
    public static function get_verify_url()
    {
        return rest_url(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE . self::REST_API_VERIFY_CODE_ROUTE);
    }

    /**
     * Returns the REST URL for requesting a new code.
     *
     * @return string Full URL to the resend endpoint
     */
    public static function get_resend_url()
    {
        return rest_url(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE . self::REST_API_RESEND_CODE_ROUTE);
    }

    /**
     * Outputs the frontend form used to enter the verification code.
     * Enqueues JS/CSS assets and passes necessary data to JavaScript.
     *
     * @param int $user_id ID of the user being verified.
     * @param string $use_keystroke_dynamics_url Fallback URL for other login method (used in the template).
     * @param string $nonce Nonce used to verify the session.
     * @param bool $interim_login Whether the login is interim (used in the template).
     * @param string|bool $remember_me Value of remember_me checkbox, or false.
     *
     * @return void
     */
    public static function output_verify_page($user_id, $use_keystroke_dynamics_url, $nonce, $redirect_url, $interim_login, $remember_me)
    {
        $verify_url = self::get_verify_url();
        $resend_url = self::get_resend_url();
        $user = get_user_by('id', $user_id);
        $user_login = $user->user_login;


        wp_enqueue_style('ctufit2fakd_email_form', CTUFIT2FAKD_PLUGIN_URL . 'assets/css/styles.css', array(), CTUFIT2FAKD_PLUGIN_VERSION);
        wp_enqueue_script('ctufit2fakd_messages', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/messages.js', array(), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_requests', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/requests.js', array('ctufit2fakd_messages'), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_email_form', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/email.js', array('ctufit2fakd_messages', 'ctufit2fakd_requests'), CTUFIT2FAKD_PLUGIN_VERSION, true);

        $variables = array(
            'userLogin' => $user_login,
            'nonce' => $nonce,
            'codeLength' => self::CODE_LENGTH,
            'verifyUrl' => esc_url($verify_url),
            'resendUrl' => esc_url($resend_url),
            'redirectUrl' => esc_url($redirect_url),
            'sendingMessageText' => __("Sending...", 'ctufit2fakd')
        );

        if ($remember_me) {
            $variables['rememberMe'] = $remember_me;
        }

        wp_localize_script('ctufit2fakd_email_form', 'ctufit2fakdVariables', $variables);

        require CTUFIT2FAKD_PLUGIN_DIR . 'templates/verify_email_code.php';
    }

    /**
     * Registers the REST API route for verifying a submitted 2FA code.
     *
     * @return void
     */
    public static function register_verify_route()
    {
        register_rest_route(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE, self::REST_API_VERIFY_CODE_ROUTE, array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_code_request'),
            'permission_callback' => '__return_true',
            'args' => array(
                'user_login' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return username_exists($param) !== false;
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                ),
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                ),
                'code' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                ),
                'remember_me' => array(
                    'required' => false,
                    'validate_callback' => function ($param) {
                        return $param === CTUFIT2FAKD_Core::REMEMBER_ME_VALUE;
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                )
            ),
        ));
    }

    /**
     * Handles code verification logic via the REST API.
     * If successful, logs in the user.
     *
     * @param WP_REST_Request $request REST request containing user login, code, nonce and remember_me.
     *
     * @return WP_REST_Response REST response indicating success/failure and related data.
     */
    public static function verify_code_request(WP_REST_Request $request)
    {
        $nonce = $request->get_param('nonce');
        $code = $request->get_param('code');
        $remember_me = $request->get_param('remember_me');
        $user_login = $request->get_param('user_login');
        $user = get_user_by('login', $user_login);
        $user_id = $user->ID;

        if (!CTUFIT2FAKD_AuthManager::verify_nonce($user_id, $nonce)) {
            CTUFIT2FAKD_AuthManager::delete_nonce($user_id);
            return rest_ensure_response(array(
                'success' => false,
                'message' => __("Something went wrong. Please repeat the login process.", 'ctufit2fakd')
            ));
        }

        if (self::verify_code($user_id, $code)) {
            CTUFIT2FAKD_AuthManager::log_user_in($user_id, $remember_me);
            return rest_ensure_response(array('success' => true, 'message' => ''));
        } else {
            $message = !self::code_is_active($user_id)
                ? __('Code expired.', 'ctufit2fakd')
                : __('Invalid code.', 'ctufit2fakd');

            $new_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id);

            return rest_ensure_response(array(
                'success' => false,
                'nonce' => $new_nonce,
                'message' => $message
            ));
        }
    }

    /**
     * Registers the REST API route for resending a verification code by email.
     *
     * @return void
     */
    public static function register_resend_email_route()
    {
        register_rest_route(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE, self::REST_API_RESEND_CODE_ROUTE, array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'resend_email_request'),
            'permission_callback' => '__return_true',
            'args' => array(
                'user_login' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return username_exists($param) !== false;
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                ),
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                )
            ),
        ));
    }

    /**
     * Handles the resend email REST request.
     * Verifies nonce and sends a new verification code to the user.
     *
     * @param WP_REST_Request $request REST request containing user login and nonce.
     *
     * @return WP_REST_Response REST response indicating success and providing a new nonce.
     */
    public static function resend_email_request(WP_REST_Request $request)
    {
        $user_login = $request->get_param('user_login');
        $user = get_user_by('login', $user_login);
        $user_id = $user->ID;
        $nonce = $request->get_param('nonce');

        if (!CTUFIT2FAKD_AuthManager::verify_nonce($user_id, $nonce)) {
            CTUFIT2FAKD_AuthManager::delete_nonce($user_id);
            return rest_ensure_response(array(
                'success' => false,
                'message' => __("Something went wrong. Please repeat the login process.", 'ctufit2fakd')
            ));
        }

        $new_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id);

        self::generate_code_and_send_email($user_id);

        return rest_ensure_response(array(
            'success' => true,
            'nonce' => $new_nonce,
            'message' => __('Email sent.', 'ctufit2fakd')
        ));
    }

    /**
     * Generates a random alphanumeric code, hashes it, and stores it in user meta.
     *
     * @param int $user_id ID of the user to store the code for.
     *
     * @return string The raw code (not hashed) to send via email.
     */
    public static function generate_code($user_id)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $randomCode = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $randomCode .= $characters[random_int(0, strlen($characters) - 1)];
        }

        $data = array(
            'code'      => wp_hash($randomCode),
            'timestamp' => time(),
        );

        self::store_code_data($user_id, $data);

        return $randomCode;
    }

    /**
     * Saves the verification code data to user meta.
     *
     * @param int $user_id ID of the user to store data for.
     * @param array $data Array with 'code' (hashed string) and 'timestamp' (int).
     *
     * @return void
     */
    public static function store_code_data($user_id, $data)
    {
        update_user_meta($user_id, self::DATABASE_CODE_KEY, $data);
    }

    /**
     * Retrieves code data (hash and timestamp) from user meta.
     *
     * @param int $user_id ID of the user whose data to retrieve.
     *
     * @return array|false Array with 'code' and 'timestamp', or false if not found.
     */
    public static function get_code_data($user_id)
    {
        return get_user_meta($user_id, self::DATABASE_CODE_KEY, true);
    }

    /**
     * Deletes stored code data for a user.
     *
     * @param int $user_id ID of the user to delete code data for
     *
     * @return void
     */
    public static function delete_code_data($user_id)
    {
        delete_user_meta($user_id, self::DATABASE_CODE_KEY);
    }

    /**
     * Checks if the current code is still within the valid time window.
     *
     * @param int $user_id ID of the user to check the code for.
     *
     * @return bool True if the code is still valid, false if expired or missing.
     */
    public static function code_is_active($user_id)
    {
        $code_data = self::get_code_data($user_id);
        if(!$code_data){
            return false;
        }
        $created = intval($code_data['timestamp']);
        $valid_until = $created + self::CODE_TTL;
        return $valid_until >= time();
    }

    /**
     * Validates the submitted code against the stored one and its expiration.
     * Deletes the code if it's valid.
     *
     * @param int $user_id ID of the user to verify code for
     * @param string $code The code submitted by the user.
     *
     * @return bool True if the code is correct and active, false otherwise.
     */
    public static function verify_code($user_id, $code)
    {
        $code_data = self::get_code_data($user_id);
        if (!$code_data || !self::code_is_active($user_id) || wp_hash($code) !== $code_data['code']){
            return false;
        }

        self::delete_code_data($user_id);
        return true;
    }

    /**
     * Generates a new code and sends it via email to the user.
     *
     * @param int $user_id ID of the user to send the code to.
     *
     * @return bool True if email was sent successfully, false on failure.
     */
    public static function generate_code_and_send_email($user_id)
    {
        $code = self::generate_code($user_id);
        $user = get_user_by('id', $user_id);
        $to = $user->user_email;
        $subject = __('Verification Code', 'ctufit2fakd');
        $message = sprintf(__('Your verification code is: %s', 'ctufit2fakd'), $code);
        $headers = array('Content-Type: text/plain; charset=UTF-8');

        return wp_mail($to, $subject, $message, $headers);
    }
}
