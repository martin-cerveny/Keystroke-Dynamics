<?php
/**
 * Template for interim login success page
 */

if (!defined('ABSPATH')) {
    exit;
}
$interim_login_success = true;
require CTUFIT2FAKD_PLUGIN_DIR . 'templates/header.php';
?>
    <div id="ctufit2fakd-form-box" class="ctufit2fakd ctufit2fakd-form-box">
        <p>
            <?php esc_html_e( 'Two factor verification was successful.', 'ctufit2fakd' ); ?>
        </p>
    </div>
<?php
require CTUFIT2FAKD_PLUGIN_DIR . 'templates/footer.php';
