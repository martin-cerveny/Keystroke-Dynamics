<?php
/**
 * Template for Two-Factor Authentication via Email Code
 *
 * @var string $phrase
 * @var string $verify_url
 * @var string $sample_count
 */

if (!defined('ABSPATH')) {
    exit;
}
?>


<div class="wrap">
    <h2>Calibrate Profile</h2>
    <div id="container" class="container">
        <div id="form-box" class="form-box">
            <div id="message" class="keystroke-message"></div>
            <div id="progress" class="progress"></div>
            <form id="form" class="form">
                <label id="input-label" class="input-label" for="code">Type the following text</label>
                <p class="phrase"><?php echo esc_html($phrase); ?></p>
                <input id="keystroke-input" class="keystroke-input" type="text" placeholder="Type here" autocomplete="off">
                <div id="buttons" class="buttons">
                    <button id="clear-button" class="secondary-button" type="button">Clear</button>
                    <button id="submit-button" class="primary-button" type="submit">Submit</button>
                </div>
            </form>
        </div>
    </div>
</div>