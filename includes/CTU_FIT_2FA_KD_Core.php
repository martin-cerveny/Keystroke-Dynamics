<?php

class CTU_FIT_2FA_KD_Core
{
    const ENABLED_2FA = 'CTU_FIT_2FA_KD_ENABLED_2FA';
    const PROFILE_CALIBRATED = 'CTU_FIT_2FA_KD_PROFILE_CALIBRATED';

    public static function add_hooks()
    {
        add_action('show_user_profile', array(__CLASS__, 'plugin_options'));
        add_action('personal_options_update', array(__CLASS__, 'plugin_options_update'));
        add_action('login_form_set_2fa_profile', array(__CLASS__, 'login_form_set_2fa_profile'));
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
    public static function load_template($template_name, $args = array())
    {
        $template_path = CTU_FIT_2FA_PLUGIN_DIR . 'templates/' . $template_name . '.php';
        extract($args);
        require $template_path;
    }


    public static function login_form_set_2fa_profile()
    {
        delete_user_meta(1, self::PROFILE_CALIBRATED); // QUICK DEBUG TEST
        wp_safe_redirect(admin_url('profile.php'));
        exit;
    }

    public static function plugin_options($user)
    {
        $user_id = $user->ID;
        $enabled = get_user_meta($user_id, self::ENABLED_2FA, true);
        $profile_calibrated = get_user_meta($user_id, self::PROFILE_CALIBRATED, true);
        $set_profile_url = site_url('wp-login.php?action=set_2fa_profile');
        self::load_template('plugin_settings', compact('enabled', 'profile_calibrated', 'set_profile_url'));
    }

    public static function plugin_options_update($user_id)
    {
        if (current_user_can('edit_user', $user_id)) {
            $enabled = isset($_POST["enable-2fa"]);
            update_user_meta($user_id, self::ENABLED_2FA, $enabled);
        }
    }

}