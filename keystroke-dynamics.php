<?php

/*
 * Plugin Name: 2FA via Keystroke Dynamics
 * TODO: COMPLETE THE HEADER
 */

define( 'CTU_FIT_2FA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

define( 'CTU_FIT_2FA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

define('CTU_FIT_2FA_PLUGIN_VERSION', '1.0');


require_once CTU_FIT_2FA_PLUGIN_DIR . 'includes/CTU_FIT_2FA_KD_Security.php';

require_once CTU_FIT_2FA_PLUGIN_DIR . 'includes/CTU_FIT_2FA_KD_Keystroke.php';

require_once CTU_FIT_2FA_PLUGIN_DIR . 'includes/CTU_FIT_2FA_KD_Email.php';

require_once CTU_FIT_2FA_PLUGIN_DIR . 'includes/CTU_FIT_2FA_KD_Core.php';

CTU_FIT_2FA_KD_Security::add_hooks();
CTU_FIT_2FA_KD_Core::add_hooks();
CTU_FIT_2FA_KD_Keystroke::add_hooks();
CTU_FIT_2FA_KD_Email::add_hooks();

register_uninstall_hook( __FILE__, array( CTU_FIT_2FA_KD_Core::class, 'uninstall' ) );

