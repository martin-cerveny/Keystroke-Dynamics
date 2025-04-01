<?php
/**
 * Template for Two-Factor Authentication via Email Code
 *
 * @var string $user_option
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h1>Two-Factor Authentication via Keystroke Dynamics</h1>
    <?php settings_errors('ctu_fit_2fa_kd_messages'); ?>
    <form method="post" action="">
        <?php wp_nonce_field('ctu_fit_2fa_kd_settings_save', 'CTU_FIT_2FA_KD_Security', true, true); ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <?php esc_html_e('Enable', 'ctu-fit-2fa'); ?>
                </th>
                <td>
                    <input type="checkbox" name="enable"
                           value="1" <?php checked(1, $user_option); ?> />
                </td>
            </tr>
        </table>
        <?php submit_button(); ?>
    </form>
</div>