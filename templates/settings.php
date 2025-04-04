<?php
/**
 * Template plugin settings page
 *
 * @var string $enabled
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="ctufit2fakd ctufit2fakd-wrap">
    <h1>
        <?php esc_html_e( 'Two-Factor Authentication via Keystroke Dynamics', 'ctufit2fakd' ); ?>
    </h1>
    <?php settings_errors('ctufit2fakd_messages'); ?>
    <form method="post" action="">
        <?php wp_nonce_field('ctufit2fakd_settings_save', 'CTUFIT2FAKD_AuthManager', true, true); ?>
        <table class="ctufit2fakd ctufit2fakd-form-table">
            <tr>
                <th scope="row">
                    <?php esc_html_e('Enable', 'ctufit2fakd'); ?>
                </th>
                <td>
                    <input type="checkbox" name="enable" value="1" <?php checked(1, $enabled); ?> />
                </td>
            </tr>
        </table>
        <?php submit_button(); ?>
    </form>
</div>