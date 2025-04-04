<?php
/**
 * Template for Two-Factor Authentication via Email Code
 *
 * @var string $use_keystroke_dynamics_url
 * @var string $title
 * @var bool $interim_login
 */

if (!defined('ABSPATH')) {
    exit;
}
$title = __('2FA via Email', 'ctufit2fakd');
$interim_login_success = false;
require CTUFIT2FAKD_PLUGIN_DIR . 'templates/header.php';
?>
    <div class="ctufit2fakd ctufit2fakd-form-section">
        <div class="ctufit2fakd ctufit2fakd-message-area">
            <div id="ctufit2fakd-form-popup-message" class="ctufit2fakd ctufit2fakd-form-popup-message"></div>
        </div>
        <form id="ctufit2fakd-form" class="ctufit2fakd ctufit2fakd-form" action="javascript:void(0)"> <!-- sent by JavaScript -->
            <div class="ctufit2fakd ctufit2fakd-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                    <path d="m16.484 11.976l6.151-5.344v10.627zm-7.926.905l2.16 1.875c.339.288.781.462 1.264.462h.017h-.001h.014c.484 0 .926-.175 1.269-.465l-.003.002l2.16-1.875l6.566 5.639H1.995zM1.986 5.365h20.03l-9.621 8.356a.6.6 0 0 1-.38.132h-.014h.001h-.014a.6.6 0 0 1-.381-.133l.001.001zm-.621 1.266l6.15 5.344l-6.15 5.28zm21.6-2.441c-.24-.12-.522-.19-.821-.19H1.859a1.9 1.9 0 0 0-.835.197l.011-.005A1.86 1.86 0 0 0 0 5.855v12.172a1.86 1.86 0 0 0 1.858 1.858h20.283a1.86 1.86 0 0 0 1.858-1.858V5.855c0-.727-.419-1.357-1.029-1.66l-.011-.005z"/>
                </svg>
            </div>
            <label class="ctufit2fakd ctufit2fakd-input-label" for="code-input">
                <?php esc_html_e('Email code', 'ctufit2fakd'); ?>
            </label>
            <input id="ctufit2fakd-code-input" class="ctufit2fakd ctufit2fakd-code-input" type="text" autocomplete="off">
            <div class="ctufit2fakd ctufit2fakd-buttons">
                <button id="ctufit2fakd-resend-button" class="ctufit2fakd ctufit2fakd-primary-button" type="button">
                    <?php esc_html_e('Resend Code', 'ctufit2fakd'); ?>
                </button>
            </div>
            <?php if ($use_keystroke_dynamics_url) : ?>
                <div id="ctufit2fakd-change-method-link" class="ctufit2fakd ctufit2fakd-link">
                    <a href="<?php echo esc_url($use_keystroke_dynamics_url); ?>">
                        <?php esc_html_e('Use keystroke dynamics instead', 'ctufit2fakd'); ?>
                    </a>
                </div>
            <?php endif; ?>
        </form>
    </div>

<?php
require CTUFIT2FAKD_PLUGIN_DIR . 'templates/footer.php';