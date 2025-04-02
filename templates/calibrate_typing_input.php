<?php
/**
 * Template for profile calibration page
 * @var string $phrase
 * @var string $exit_calibration_url
 * @var stdClass[] $languages
 * @var string|null $default_language_code
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="ctufit2fakd ctufit2fakd-wrap">
    <h2><?php esc_html_e( 'Calibrate Profile', 'ctu-fit-2fa' ); ?></h2>
    <div class="ctufit2fakd ctufit2fakd-page-container">
        <div class="ctufit2fakd ctufit2fakd-form-section">
            <div class="ctufit2fakd ctufit2fakd-message-area">
                <div id="ctufit2fakd-form-popup-message" class="ctufit2fakd ctufit2fakd-form-popup-message"></div>
            </div>
            <form id="ctufit2fakd-form" class="ctufit2fakd ctufit2fakd-form" action="javascript:void(0)"> <!-- sent by JavaScript -->
                <div id="ctufit2fakd-progress" class="ctufit2fakd ctufit2fakd-progress"></div>
                <label class="ctufit2fakd ctufit2fakd-input-label" for="phrase">
                    <?php esc_html_e( 'Type the following text', 'ctu-fit-2fa' ); ?>
                </label>
                <div class="ctufit2fakd ctufit2fakd-phrase-row">
                    <div class="ctufit2fakd ctufit2fakd-phrase" id="ctufit2fakd-phrase"><?php echo esc_html($phrase) ?></div>
                </div>

                <input id="ctufit2fakd-keystroke-input" class="ctufit2fakd ctufit2fakd-keystroke-input" type="text" placeholder="<?php esc_attr_e( 'Type here', 'ctu-fit-2fa' ); ?>" autocomplete="off">
                <div id="ctufit2fakd-buttons" class="ctufit2fakd ctufit2fakd-buttons">
                    <button id="ctufit2fakd-clear-button" class="ctufit2fakd ctufit2fakd-secondary-button" type="button">
                        <?php esc_html_e( 'Clear', 'ctu-fit-2fa' ); ?>
                    </button>
                    <button id="ctufit2fakd-submit-button" class="ctufit2fakd ctufit2fakd-primary-button" type="submit">
                        <?php esc_html_e( 'Next', 'ctu-fit-2fa' ); ?>
                    </button>
                </div>
                <div class="ctufit2fakd ctufit2fakd-link">
                    <a href="<?php echo esc_url($exit_calibration_url); ?>">
                        <?php esc_html_e('Exit calibration', 'ctu-fit-2fa'); ?>
                    </a>
                </div>
            </form>


        </div>

    </div>
</div>