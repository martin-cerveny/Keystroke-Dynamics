<?php
/**
 * Template for Two-Factor Authentication via Email Code
 *
 * @var string $resend_url
 * @var string $verify_url
 * @var string $use_email_url
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta http-equiv="Content-Type" content="<?php bloginfo( 'html_type' ); ?>; charset=<?php bloginfo( 'charset' ); ?>" />
    <title>My Title</title>
    <?php do_action( 'login_head' );?>
</head>

<body>

    <div id="keystroke-form" class="form-box">
        <div class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
                <path d="M28 26H4a2 2 0 0 1-2-2V10a2 2 0 0 1 2-2h24a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2M4 10v14h24V10Z"/>
                <path d="M10 20h11v2H10zm-4-8h2v2H6zm4 0h2v2h-2zm4 0h2v2h-2zm4 0h2v2h-2zM6 20h2v2H6zm0-4h2v2H6zm4 0h2v2h-2zm4 0h2v2h-2zm8-4h4v2h-4zm0 4h4v2h-4zm-4 0h2v2h-2zm5 4h3v2h-3z"/>
            </svg>
        </div>



        <form>
            <label>Type the following text</label>
            <p class="phrase">The quick brown fox jumps over the lazy dog</p>
            <input type="text" placeholder="Zadejte větu zde">

            <div class="buttons">
                <button type="reset" class="btn-secondary">Clear</button>
                <button type="submit" class="btn-primary">Submit</button>
            </div>
            <div class="link">
                <a href="<?php echo esc_url($use_email_url); ?>">
                    Use email instead
                </a>
            </div>
        </form>
    </div>


</body>
</html>
