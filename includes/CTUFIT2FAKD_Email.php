<?php

class CTUFIT2FAKD_Email
{
    const CODE_LENGTH = 6;

    const DATABASE_CODE_KEY = 'ctu_fit_2fa_kd_email_code';

    public static function uninstall()
    {
        $user_meta_keys = array(
            self::DATABASE_CODE_KEY
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }
    }

    const CODE_TTL = 10 * MINUTE_IN_SECONDS;

    public static function add_hooks()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_verify_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_resend_email_route'));
    }

    public static function get_verify_url()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-verify-email');
    }

    public static function get_resend_url()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-resend-email');
    }

    public static function output_verify_page($user_id, $use_keystroke_dynamics_url, $nonce, $interim_login, $remember_me)
    {
        $title = __('2FA via Email', 'ctu-fit-2fa');
        $verify_url = self::get_verify_url();
        $resend_url = self::get_resend_url();
        $user = $user = get_user_by('id', $user_id);
        $user_login = $user->user_login;
        $interim_login_success = false;

        wp_enqueue_style('ctu_fit_2fa_email_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_requests', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/requests.js', array('ctu_fit_2fa_kd_messages'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_email_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/email.js', array('ctu_fit_2fa_kd_messages', 'ctu_fit_2fa_kd_requests'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        $variables = array(
            'user_login' => $user_login,
            'nonce' => $nonce,
            'code_length' => 6,
            'verify_url' => esc_url($verify_url),
            'resend_url' => esc_url($resend_url),
            'redirect_url' => esc_url(home_url()),
        );
        if($remember_me){
            $variables['remember_me'] = $remember_me;
        }
        wp_localize_script('ctu_fit_2fa_email_form', 'ctufit2fakd_variables', $variables);

        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/verify_email_code.php';
    }

    public static function register_verify_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-verify-email', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_code_request'),
            'permission_callback' => '__return_true',
            'args' => array(
                'user_login' => array(
                    'required' => true,
                    'validate_callback' => 'username_exists',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'code' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'remember_me' => array(
                    'required' => false,
                    'validate_callback' => function ( $param, $request, $key ) {
                        return $param === CTUFIT2FAKD_Core::REMEMBER_ME_VALUE;
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                )
            ),
        ));
    }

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
                'message' => __("Something went wrong. Please repeat the login process.", 'ctu-fit-2fa')
            ));
        }


        if(self::verify_code($user_id, $code)){
            CTUFIT2FAKD_AuthManager::log_user_in($user_id, $remember_me);
            return rest_ensure_response(array(
                'success' => true,
                'message' => ''
            ));
        } else {

            $message = !self::code_is_active($user_id)
                ? __('Code expired.', 'ctu-fit-2fa')
                : __('Invalid code.', 'ctu-fit-2fa');


            $new_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id);

            return rest_ensure_response(array(
                'success' => false,
                'nonce' => $new_nonce,
                'message' => $message
            ));

        }
    }

    public static function register_resend_email_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-resend-email', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'resend_email_request'),
            'permission_callback' => '__return_true',
            'args' => array(
                'user_login' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                )
            ),
        ));
    }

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
                'message' => __("Something went wrong. Please repeat the login process.", 'ctu-fit-2fa')
            ));
        }

        $new_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id);

        self::generate_code_and_send_email($user);

        return rest_ensure_response(array(
            'success' => true,
            'nonce' => $new_nonce,
            'message' => __('Email sent.', 'ctu-fit-2fa')
        ));
    }


    public static function generate_code($user)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $charactersLength = strlen($characters);
        $randomCode = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $randomCode .= $characters[random_int(0, $charactersLength - 1)];

        }

        $data = array(
            'code'      => wp_hash($randomCode),
            'timestamp' => time(),
        );

        self::store_code_data($user, $data);

        return $randomCode;
    }

    public static function store_code_data($user, $data)
    {
        update_user_meta($user->ID, self::DATABASE_CODE_KEY, $data);
    }

    public static function get_code_data($user)
    {
        return get_user_meta($user->ID, self::DATABASE_CODE_KEY, true);
    }
    public static function delete_code_data($user)
    {
        delete_user_meta($user->ID, self::DATABASE_CODE_KEY);
    }

    public static function code_is_active($user)
    {
        $code_data = self::get_code_data($user);

        if(!$code_data){
            return false;
        }
        $created = intval($code_data['timestamp']);
        $valid_until = $created + self::CODE_TTL;
        $now = time();

        return $valid_until >= $now;
    }
    public static function verify_code($user, $code)
    {
        $code_data = self::get_code_data($user);
        if(!$code_data){
            return false;
        }
        if(wp_hash($code) !== $code_data['code']){
            return false;
        }
        if(!self::code_is_active($user)){
            return false;
        }
        self::delete_code_data($user);
        return true;
    }

    public static function generate_code_and_send_email($user)
    {
        $code = self::generate_code($user);

        $to = $user->user_email;
        $subject = __('Verification Code', 'ctu-fit-2fa');
        $message = sprintf(
            __('Your verification code is: %s', 'ctu-fit-2fa'),
            $code
        );
        $headers = array('Content-Type: text/plain; charset=UTF-8');

        if (wp_mail($to, $subject, $message, $headers)  ) {
            return true;
        } else {
            return false;
        }
    }




}