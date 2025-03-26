<?php

class CTU_FIT_2FA_KD_Keystroke
{
    const PROFILE_DATABASE_KEY = 'ctu_fit_2fa_kd_profile';
    const PHRASE_TO_TYPE = 'Type to enter';
    const MAX_TYPO_RATIO = 0.1;
    const PROFILE_CALIBRATION_SAMPLE_COUNT = 3;

    public static function add_hooks()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_verify_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_calibrate_route'));
        add_action('admin_post_set_keystroke_dynamics_profile', array(__CLASS__, 'set_keystroke_dynamics_profile'));

    }

    public static function register_verify_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-verify-keystroke-dynamics', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_keystroke'),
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
                ),
                'keys' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return self::validate_keys($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return self::sanitize_keys($param);
                    },
                ),
            ),
        ));
    }

    public static function validate_keys($param)
    {

        if (!is_array($param)) {
            return false;
        }


        foreach ($param as $key) {

            foreach (['timeToNextPress', 'holdTime'] as $field) {
                if (!array_key_exists($field, $key)) {
                    return false;
                }


                $value = $key[$field];

                if (!is_null($value) && (!is_numeric($value) || $value < 0)) {
                    return false;
                }
            }

        }


        // check count of typos
        // count of typos = number of keys with missing hold time
        $typo_count = 0;
        $length = count($param);

        foreach ($param as $i => $item) {
            if ($item['holdTime'] === null) {
                $typo_count++;
            }
            if ($item['timeToNextPress'] === null && $i + 1 < $length) {
                $typo_count++;
            }
        }
        $vector_length = 2 * $length - 1;
        $max_typo_count = (int) floor(self::MAX_TYPO_RATIO * $vector_length);
        if ($typo_count > $max_typo_count) {
            return false;
        }


        return true;
    }

    public static function sanitize_keys($param)
    {
        $sanitized = [];
        foreach ($param as $item) {
            foreach (['timeToNextPress', 'holdTime'] as $field) {
                if (array_key_exists($field, $item) && is_numeric($item[$field])) {
                    $item[$field] = intval($item[$field]);
                }
            }
            $sanitized[] = $item;
        }
        return $sanitized;


    }

    public static function register_calibrate_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-calibrate-keystroke', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'calibrate_keystroke'),
            'permission_callback' => function () {
                return is_user_logged_in();
            },
            'args' => array(
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'profile' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return self::validate_profile($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return self::sanitize_profile($param);
                    },
                ),
            ),
        ));
    }

    public static function validate_profile($param)
    {
        if (!is_array($param) || count($param) !== self::PROFILE_CALIBRATION_SAMPLE_COUNT) {
            return false;
        }
        foreach ($param as $sample) {
            if (!self::validate_keys($sample)) {
                return false;
            }
        }
        return true;
    }

    public static function sanitize_profile($param)
    {
        $sanitized = [];
        foreach ($param as $item) {
            $sanitized[] = self::sanitize_keys($item);
        }
        return $sanitized;
    }

    public static function verify_keystroke(WP_REST_Request $request)
    {
        $user_login = $request->get_param('user_login');
        $nonce = $request->get_param('nonce');
        $keys = $request->get_param('keys');
        $user = get_user_by('login', $user_login);

        if (!CTU_FIT_2FA_KD_Security::verify_nonce($user, $nonce)) {
            CTU_FIT_2FA_KD_Security::delete_nonce($user);
            return rest_ensure_response(array(
                'success' => false,
                'message' => "Something went wrong. Please repeat the login process.",
            ));
        }

        $prepared_keys = self::prepare_keys_for_matching($keys);
        $prepared_profile = self::get_prepared_profile();

        $match = self::matcher($prepared_keys, $prepared_profile);

        if ($match) {

            CTU_FIT_2FA_KD_Security::log_user_in($user);

            return rest_ensure_response(array(
                'success' => true,
                'message' => "Good"
            ));

        } else {
            $new_nonce = CTU_FIT_2FA_KD_Security::create_nonce($user);
            return rest_ensure_response(array(
                'success' => false,
                'nonce' => $new_nonce,
                'message' => "Your typing does not match. Please try again.",
            ));
        }
    }

    public static function prepare_keys_for_matching($keys)
    {
        return $keys;
    }

    public static function get_prepared_profile()
    {

        return [];
    }

    public static function matcher($sample, $profile)
    {

        return true;
    }

    public static function calibrate_keystroke(WP_REST_Request $request)
    {

        $nonce = $request->get_header('X-WP-Nonce');

        if (!wp_verify_nonce($nonce, 'wp_rest')) {
            return new WP_Error('rest_invalid_nonce', 'Invalid nonce', array('status' => 403));
        }

        if (!is_user_logged_in()) {
            return new WP_Error('rest_forbidden', 'You must be logged in to access this endpoint.', array('status' => 403));
        }

        $user_login = $request->get_param('user_login');
        $nonce = $request->get_param('nonce');
        $profile = $request->get_param('profile');
        $user = get_user_by('login', $user_login);

        $user_id = username_exists($user_login);
        if (!$user_id || !CTU_FIT_2FA_KD_Security::verify_nonce($user, $nonce)) {
            return rest_ensure_response(array(
                'success' => false,
                'message' => "Something went wrong. Please repeat the login process.",
            ));
        }
        CTU_FIT_2FA_KD_Security::clear_nonce($nonce, $user_id);

        self::store_profile($user_id, $profile);

        return rest_ensure_response(array(
            'success' => true,
            'message' => "Profile successfully updated.",
        ));
    }

    public static function store_profile($user_id, $profile)
    {
        update_user_meta($user_id, self::PROFILE_DATABASE_KEY, $profile);
    }

    public static function html_verify_form($user_login, $use_email_url, $nonce, $redirect_url, $interim_login)
    {

        $verify_url = self::get_verify_url();
        $user_id = username_exists($user_login);
        $phrase = self::get_phrase_for_user($user_id);
        $title = '2FA via Keystroke Dynamics';
        $interim_login_success = false;

        wp_enqueue_style('ctu_fit_2fa_keystroke_dynamics_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_keystroke', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/keystroke.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_send_verify', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/send_verify.js', array('ctu_fit_2fa_kd_messages', 'ctu_fit_2fa_kd_keystroke'), CTU_FIT_2FA_PLUGIN_VERSION, true);


        wp_localize_script(
            'ctu_fit_2fa_kd_send_verify',
            'variablesSendVerify',
            array(
                'user_login' => $user_login,
                'nonce' => $nonce,
                'verify_url' => esc_url($verify_url),
                'redirect' => esc_url($redirect_url),
                'phrase' => $phrase,
                'typoRatioTolerance' => self::MAX_TYPO_RATIO
            )
        );


        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/keystroke_verify.php';
    }

    public static function get_verify_url()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-verify-keystroke-dynamics');
    }

    public static function get_phrase_for_user($user_id)
    {
        return self::PHRASE_TO_TYPE;
    }

    public static function html_calibrate_form()
    {
        $user = wp_get_current_user();
        $nonce = wp_create_nonce('wp_rest');
        $user_login = $user->user_login;
        $calibrate_url = self::get_calibrate_url();
        $phrase = self::get_phrase_for_user($user->ID);

        wp_enqueue_style('ctu_fit_2fa_kd_calibrate', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_keystroke', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/keystroke.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_send_calibrate', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/send_calibrate.js', array('ctu_fit_2fa_kd_messages', 'ctu_fit_2fa_kd_keystroke'), CTU_FIT_2FA_PLUGIN_VERSION, true);


        wp_localize_script(
            'ctu_fit_2fa_kd_send_calibrate',
            'variablesSendCalibrate',
            array(
                'user_login' => $user_login,
                'nonce' => $nonce,
                'calibrate_url' => $calibrate_url,
                'phrase' => $phrase,
                'typoRatioTolerance' => self::MAX_TYPO_RATIO,
                'sampleCount' => self::PROFILE_CALIBRATION_SAMPLE_COUNT
            )
        );

        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/keystroke_calibrate.php';
    }

    public static function get_calibrate_url()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-calibrate-keystroke');
    }

}