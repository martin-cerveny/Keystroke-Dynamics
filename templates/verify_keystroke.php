<?php
/**
 * Template for Two-Factor Authentication via Keystroke Dynamics
 *
 * @var string $phrase
 * @var string $verify_url
 * @var string $resend_url
 * @var string $use_email_url
 * @var string $title
 * @var bool $interim_login
 * @var bool $interim_login_success
 */

if (!defined('ABSPATH')) {
    exit;
}
$title = __('2FA via Keystroke Dynamics', 'ctufit2fakd');
$interim_login_success = false;
require CTUFIT2FAKD_PLUGIN_DIR . 'templates/header.php';
?>

<div class="ctufit2fakd ctufit2fakd-form-section">
    <div class="ctufit2fakd ctufit2fakd-message-area">
        <div id="ctufit2fakd-form-popup-message" class="ctufit2fakd ctufit2fakd-form-popup-message"></div>
    </div>
    <form id="ctufit2fakd-form" class="ctufit2fakd ctufit2fakd-form" action="javascript:void(0)"> <!-- sent by JavaScript -->
        <div class="ctufit2fakd ctufit2fakd-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
                <path d="M28 26H4a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2h24a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2M4 10v14h24V10Z"/>
                <path d="M10 20h11v2H10zm-4-8h2v2H6zm4 0h2v2h-2zm4 0h2v2h-2zm4 0h2v2h-2zM6 20h2v2H6zm0-4h2v2H6zm4 0h2v2h-2zm4 0h2v2h-2zm8-4h4v2h-4zm0 4h4v2h-4zm-4 0h2v2h-2zm5 4h3v2h-3z"/>
            </svg>
        </div>
        <label class="ctufit2fakd ctufit2fakd-input-label" for="keystroke-input">
            <?php esc_html_e('Type the following text', 'ctufit2fakd'); ?>
        </label>
        <div class="ctufit2fakd ctufit2fakd-phrase-row">
            <div class="ctufit2fakd ctufit2fakd-phrase" id="ctufit2fakd-phrase"><?php echo esc_html($phrase) ?></div>
        </div>

        <input id="ctufit2fakd-keystroke-input" class="ctufit2fakd ctufit2fakd-keystroke-input" type="text" placeholder="<?php esc_attr_e('Type here', 'ctufit2fakd'); ?>" autocomplete="off">
        <div class="ctufit2fakd ctufit2fakd-buttons">
            <button id="ctufit2fakd-clear-button" class="ctufit2fakd ctufit2fakd-secondary-button" type="button">
                <?php esc_html_e('Clear', 'ctufit2fakd'); ?>
            </button>
            <button id="ctufit2fakd-submit-button" class="ctufit2fakd ctufit2fakd-primary-button" type="submit">
                <?php esc_html_e('Submit', 'ctufit2fakd'); ?>
            </button>
        </div>
        <div class="ctufit2fakd ctufit2fakd-link">
            <a id="ctufit2fakd-change_method_link" href="<?php echo esc_url($use_email_url); ?>">
                <?php esc_html_e('Use email instead', 'ctufit2fakd'); ?>
            </a>
        </div>
    </form>
</div>


<?php
require CTUFIT2FAKD_PLUGIN_DIR . 'templates/footer.php';