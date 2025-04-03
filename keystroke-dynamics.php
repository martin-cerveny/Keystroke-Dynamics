<?php
//todo header
/*
 * Plugin Name: 2FA via Keystroke Dynamics
 * Text Domain: ctu-fit-2fa
 * Domain Path: /languages
 */

define( 'CTUFIT2FAKD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

define( 'CTUFIT2FAKD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

define('CTUFIT2FAKD_PLUGIN_VERSION', '1.0');

add_action('plugins_loaded', function () {
    load_plugin_textdomain('ctu-fit-2fa', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_AuthManager.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_Keystroke.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_Email.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_Core.php';

CTUFIT2FAKD_AuthManager::add_hooks();
CTUFIT2FAKD_Core::add_hooks();
CTUFIT2FAKD_Keystroke::add_hooks();
CTUFIT2FAKD_Email::add_hooks();


register_activation_hook(__FILE__, [CTUFIT2FAKD_Core::class, 'activate']);
register_uninstall_hook( __FILE__, array( CTUFIT2FAKD_Core::class, 'uninstall' ));

