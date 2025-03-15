<?php
/**
 *
 * @var bool $enabled
 * @var bool $profile_calibrated
 * @var string $set_profile_url
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<h2>Two Factor via Keystroke Dynamics</h2>
<table class="form-table two-factor-methods-table" role="presentation">
    <tr>
        <th scope="row">Enable</th>
        <td>
            <label for="enable-2fa">
                <input name="enable-2fa" type="checkbox" id="enable-2fa" value="1" <?php checked($enabled, '1'); ?>>
                Use two-factor authentication via keystroke dynamics
            </label>
        </td>
    </tr>
    <tr>
        <th scope="row">Calibration Time</th>
        <td>

            <?php if ($profile_calibrated): ?>
                <p>
                    Your typing pattern is calibrated. Two-factor authentication (2FA) will use keystroke dynamics for verification.
                </p>
            <?php else: ?>
                <p>
                    &#9888; Your typing pattern is not calibrated. Two-factor authentication (2FA) will default to email verification code.
                </p>
            <?php endif; ?>


            <p>
                <a href="<?php echo esc_url($set_profile_url); ?>">
                    Recalibrate your typing pattern.
                </a>
            </p>





        </td>
    </tr>
</table>
