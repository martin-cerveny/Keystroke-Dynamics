<?php
/**
 * Template for Two-Factor Authentication via Email Code
 *
 * @var string $phrase
 * @var string $resend_url
 * @var string $verify_url
 * @var string $use_email_url
 * @var string $title
 * @var bool $interim_login
 * @var bool $interim_login_success
 */

if (!defined('ABSPATH')) {
    exit;
}
require CTU_FIT_2FA_PLUGIN_DIR . 'templates/header.php';
?>

<div id="keystroke-form" class="form-box">
    <div class="icon">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
            <path d="M28 26H4a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2h24a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2M4 10v14h24V10Z"/>
            <path d="M10 20h11v2H10zm-4-8h2v2H6zm4 0h2v2h-2zm4 0h2v2h-2zm4 0h2v2h-2zM6 20h2v2H6zm0-4h2v2H6zm4 0h2v2h-2zm4 0h2v2h-2zm8-4h4v2h-4zm0 4h4v2h-4zm-4 0h2v2h-2zm5 4h3v2h-3z"/>
        </svg>
    </div>
    <div id="message" class="keystroke-message"></div>
    <form id="form" class="form">
        <label>
            <?php esc_html_e('Type the following text', 'ctu-fit-2fa'); ?>
        </label>
        <p id="phrase" class="phrase"><?php echo esc_html($phrase); ?></p>
        <input id="keystroke-input" class="keystroke-input" type="text" placeholder="<?php esc_attr_e('Type here', 'ctu-fit-2fa'); ?>" autocomplete="off">
        <div id="buttons" class="buttons">
            <button id="clear-button" class="secondary-button" type="button">
                <?php esc_html_e('Clear', 'ctu-fit-2fa'); ?>
            </button>
            <button id="submit-button" class="primary-button" type="submit">
                <?php esc_html_e('Submit', 'ctu-fit-2fa'); ?>
            </button>
        </div>
        <div class="link">
            <a href="<?php echo esc_url($use_email_url); ?>">
                <?php esc_html_e('Use email instead', 'ctu-fit-2fa'); ?>
            </a>
        </div>
    </form>
</div>

<?php
require CTU_FIT_2FA_PLUGIN_DIR . 'templates/footer.php';