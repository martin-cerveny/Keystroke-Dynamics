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
        <?php esc_html_e( 'Two-Factor Authentication via Keystroke Dynamics', 'ctu-fit-2fa' ); ?>
    </h1>
    <?php settings_errors('ctu_fit_2fa_kd_messages'); ?>
    <form method="post" action="">
        <?php wp_nonce_field('ctu_fit_2fa_kd_settings_save', 'CTU_FIT_2FA_KD_Security', true, true); ?>
        <table class="ctufit2fakd ctufit2fakd-form-table">
            <tr>
                <th scope="row">
                    <?php esc_html_e('Enable', 'ctu-fit-2fa'); ?>
                </th>
                <td>
                    <input type="checkbox" name="enable" value="1" <?php checked(1, $enabled); ?> />
                </td>
            </tr>
        </table>
        <?php submit_button(); ?>
    </form>
</div>