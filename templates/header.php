<?php
/**
 * Template for header
 * @var string $title
 * @var bool $interim_login
 * @var bool $interim_login_success
 */

add_filter( 'wp_robots', 'wp_robots_sensitive_page' );
add_action( 'login_head', 'wp_strict_cross_origin_referrer' );
add_action( 'login_head', function() {
    echo '<meta name="viewport" content="width=device-width"/>';
});

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta http-equiv="Content-Type" content="<?php bloginfo( 'html_type' ); ?>; charset=<?php bloginfo( 'charset' ); ?>" />
    <title><?php echo esc_html($title); ?></title>
    <?php do_action( 'login_head' ); ?>
</head>
<body class="ctufit2fakd-login<?php echo esc_attr( $interim_login ? ' interim-login' : '' ); ?><?php echo esc_attr( $interim_login_success ? ' interim-login-success' : '' ); ?>">
<?php

