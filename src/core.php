<?php

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_enqueue_scripts',
	function () {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'smartmailer' === substr( $page, 0, 11 ) ) {
			wp_enqueue_style( 'smartmailer-bootstrap', SMARTMAILER_ASSETS_DIR_URL . '/css/bootstrap.min.css', array(), SMARTMAILER_VERSION );
			wp_enqueue_style( 'smartmailer', SMARTMAILER_ASSETS_DIR_URL . '/css/smartmailer.css', array( 'smartmailer-bootstrap' ), SMARTMAILER_VERSION );
			wp_enqueue_script( 'smartmailer-bootstrap', SMARTMAILER_ASSETS_DIR_URL . '/js/bootstrap.bundle.min.js', array(), SMARTMAILER_VERSION, true );
		}
	}
);

function smartmailer_write_notices(): void {
	$smu = isset( $_GET['smu'] ) ? sanitize_text_field( wp_unslash( $_GET['smu'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( '1' === $smu ) {
		$class   = 'notice notice-success is-dismissible mt-4';
		$message = __( 'Saved!', 'smartmailer' );

		printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
	}

	if ( '2' === $smu ) {
		$class   = 'notice notice-error is-dismissible mt-4';
		$message = __( 'The entered text does not contain the subscription form UUID. Copy the hosted form page address from SmartMailer.', 'smartmailer' );

		printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
	}

	$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( SmartMailerFunctions::isContactForm7Active() && 'smartmailer-settings' === $current_page ) {
		$cf7_page_url = add_query_arg(
			array(
				'page' => 'smartmailer-cf7-settings',
			),
			get_admin_url() . 'admin.php'
		);
		$class   = 'notice notice-warning is-dismissible mt-4';
		$message = sprintf(
			/* translators: %s: URL stranky parovani poli */
			__( 'Don\'t forget to map the Contact Form 7 fields <a href="%s">here</a>.', 'smartmailer' ),
			esc_url( $cf7_page_url )
		);

		printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), wp_kses_post( $message ) );
	}

	if ( SmartMailerFunctions::isWPFormsActive() && 'smartmailer-settings' === $current_page ) {
		$wpf_page_url = add_query_arg(
			array(
				'page' => 'smartmailer-wpf-settings',
			),
			get_admin_url() . 'admin.php'
		);
		$class   = 'notice notice-warning is-dismissible mt-4';
		$message = sprintf(
			/* translators: %s: URL stranky parovani poli */
			__( 'Don\'t forget to map the WPForms fields <a href="%s">here</a>.', 'smartmailer' ),
			esc_url( $wpf_page_url )
		);

		printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), wp_kses_post( $message ) );
	}
}

function smartmailer_render_header(): void {
	printf(
		'<div class="mb-2"><img src="%s/images/logo_black.svg" alt="SmartMailer" width="150" /></div><hr>',
		esc_url( SMARTMAILER_ASSETS_DIR_URL )
	);
}
