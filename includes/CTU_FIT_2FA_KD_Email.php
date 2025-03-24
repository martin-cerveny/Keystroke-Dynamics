<?php

class CTU_FIT_2FA_KD_Email
{
    public static function add_hooks()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_verify_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_resend_email_route'));
    }

    public static function get_verify_url(){
        return rest_url('ctu-fit-2fa-kd/v1/2fa-verify-email');
    }

    public static function get_resend_url(){
        return rest_url('ctu-fit-2fa-kd/v1/2fa-resend-email');
    }

    public static function html_form($user_login, $use_keystroke_dynamics_url, $nonce)
    {

        $verify_url = self::get_verify_url();
        $resend_url = self::get_resend_url();


        wp_enqueue_style('ctu_fit_2fa_email_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_email_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/email.js', array('ctu_fit_2fa_kd_messages'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_localize_script('ctu_fit_2fa_email_form', 'variables', array(
            'user_login' => $user_login,
            'nonce' => $nonce,
            'verify_url' => esc_url($verify_url),
            'resend_url' => esc_url($resend_url),
            'redirect_url' => esc_url(home_url())
        ));


        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/email_code_form.php';
    }

    public static function register_verify_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-verify-email', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_code'),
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
            ),
        ));
    }

    public static function verify_code(WP_REST_Request $request)
    {
        $user_login = $request->get_param('user_login');
        $nonce = $request->get_param('nonce');
        $code = $request->get_param('code');

        // check nonce
        // check code

        // if ok
        return rest_ensure_response(array(
            'success' => true,
            'message' => 'Oou'
        ));

        // else
        // generate new nonce
        return rest_ensure_response(array(
            'success' => false,
            'nonce' => $nonce,
            'message' => 'Invalid code.'
        ));

    }

    public static function register_resend_email_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-resend-email', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'resend_email'),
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

    public static function resend_email(WP_REST_Request $request){
        $user_login = $request->get_param('user_login');
        $nonce = $request->get_param('nonce');
        // check nonce

        // resend email
        sleep(5);
        // generate new nonce

        return rest_ensure_response(array(
            'success' => true,
            'nonce' => $nonce,
            'message' => 'Email sent.'
        ));
    }

}