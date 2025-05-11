<?php
/*
 * Plugin Name:       2FA via Keystroke Dynamics
 * Plugin URI:        TODO public github repo
 * Description:       Adds a second factor authentication method using keystroke dynamics and email verification.
 * Version:           1.0.0
 * Author:            Martin Červený
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ctufit2fakd
 * Domain Path:       /languages
 * Requires PHP:      7.4
 *
 * This plugin was inspired by the official WordPress Two-Factor plugin:
 * https://wordpress.org/plugins/two-factor/
 */

define( 'CTUFIT2FAKD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

define( 'CTUFIT2FAKD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

define('CTUFIT2FAKD_PLUGIN_VERSION', '1.0');

function ctufit2fakd_load_textdomain() {
    load_plugin_textdomain(
        'ctufit2fakd',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}
add_action('plugins_loaded', 'ctufit2fakd_load_textdomain');

require_once CTUFIT2FAKD_PLUGIN_DIR . 'CTUFIT2FAKD_Test.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_AuthManager.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_Keystroke.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_Email.php';

require_once CTUFIT2FAKD_PLUGIN_DIR . 'includes/CTUFIT2FAKD_Core.php';

CTUFIT2FAKD_AuthManager::add_hooks();
CTUFIT2FAKD_Core::add_hooks();
CTUFIT2FAKD_Keystroke::add_hooks();
CTUFIT2FAKD_Email::add_hooks();
CTUFIT2FAKD_Test::add_hooks();

register_activation_hook(__FILE__, [CTUFIT2FAKD_Core::class, 'activate']);
register_uninstall_hook( __FILE__, array( CTUFIT2FAKD_Core::class, 'uninstall' ));


CTUFIT2FAKD_Test::ctufit2fakd_activate();

