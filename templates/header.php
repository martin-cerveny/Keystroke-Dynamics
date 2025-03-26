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
?>
<meta name="viewport" content="width=device-width" />
<?php
});

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta http-equiv="Content-Type" content="<?php bloginfo( 'html_type' ); ?>; charset=<?php bloginfo( 'charset' ); ?>" />
<title><?php echo esc_html($title); ?></title>
<?php do_action( 'login_head' ); ?>
</head>
<body class="ctu-fit-2fa-kd-login<?php if ( $interim_login ) : ?> interim-login<?php endif; ?><?php if ( $interim_login_success ) : ?> interim-login-success<?php endif; ?>">
<?php

