<?php
/**
 * Template for interim login success page
 */

if (!defined('ABSPATH')) {
    exit;
}
require CTU_FIT_2FA_PLUGIN_DIR . 'templates/header.php';
?>
    <div id="ctufit2fakd-form-box" class="ctufit2fakd ctufit2fakd-form-box">
        <p>
            <?php esc_html_e( 'Two factor verification was successful.', 'ctu-fit-2fa' ); ?>
        </p>
    </div>
<?php
require CTU_FIT_2FA_PLUGIN_DIR . 'templates/footer.php';
