<?php
/**
 * Template for Two-Factor Authentication via Email Code
 *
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
                <div id="select-language" class="select-language">
                    <label for="language"><?php esc_html_e( 'Select a phrase', 'ctu-fit-2fa' ); ?></label>
                    <select id="language">
                        <?php if ($default_language_code === null): ?>
                            <option value="" selected disabled>Select</option>
                        <?php endif; ?>
                        <?php foreach ($languages as $language): ?>
                            <option value="<?php echo esc_attr($language->code); ?>"
                                <?php if (!empty($default_language_code) && $default_language_code === $language->code) : ?>
                                    selected="selected"
                                <?php endif; ?>
                            >
                                <?php echo esc_html($language->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="phrase-row">
                    <p class="phrase" id="phrase"></p>
                    <button type="button" id="changePhraseBtn" class="icon-button" title="Change phrase" aria-label="Change phrase">
                        <svg class="icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 20q-3.35 0-5.675-2.325T4 12t2.325-5.675T12 4q1.725 0 3.3.712T18 6.75V5q0-.425.288-.712T19 4t.713.288T20 5v5q0 .425-.288.713T19 11h-5q-.425 0-.712-.288T13 10t.288-.712T14 9h3.2q-.8-1.4-2.187-2.2T12 6Q9.5 6 7.75 7.75T6 12t1.75 4.25T12 18q1.7 0 3.113-.862t2.187-2.313q.2-.35.563-.487t.737-.013q.4.125.575.525t-.025.75q-1.025 2-2.925 3.2T12 20"/>
                        </svg>
                    </button>
                </div>


                <button id="submit-button" class="primary-button" type="submit">
                    <?php esc_html_e( 'Next', 'ctu-fit-2fa' ); ?>
                </button>
            </form>

        </div>

    </div>
</div>