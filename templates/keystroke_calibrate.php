<?php
/**
 * Template for Two-Factor Authentication via Email Code
 * @var string $phrase
 * @var string $verify_url
 * @var string $sample_count
 * @var stdClass[] $languages
 * @var string|null $default_language_code
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap">
    <h2><?php esc_html_e( 'Calibrate Profile', 'ctu-fit-2fa' ); ?></h2>
    <div id="container" class="container">

        <div id="form-box" class="form-box">
            <div id="message" class="keystroke-message"></div>
            <div id="progress" class="progress"></div>
            <form id="form" class="form">
                <label id="input-label" class="input-label" for="code">
                    <?php esc_html_e( 'Type the following text', 'ctu-fit-2fa' ); ?>
                </label>

                <p class="phrase" id="phrase"><?php echo esc_html($phrase) ?></p>


                <input id="keystroke-input" class="keystroke-input" type="text" placeholder="<?php esc_attr_e( 'Type here', 'ctu-fit-2fa' ); ?>" autocomplete="off">
                <div id="buttons" class="buttons">
                    <button id="clear-button" class="secondary-button" type="button">
                        <?php esc_html_e( 'Clear', 'ctu-fit-2fa' ); ?>
                    </button>
                    <button id="submit-button" class="primary-button" type="submit">
                        <?php esc_html_e( 'Next', 'ctu-fit-2fa' ); ?>
                    </button>
                </div>
            </form>

            <div>
                <button type="button", class="text-button" id="exit-calibration-btn"><?php esc_html_e('Exit calibration', 'ctu-fit-2fa'); ?></button>
            </div>
        </div>

    </div>
</div>