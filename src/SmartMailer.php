<?php

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/core.php';
require_once __DIR__ . '/filters.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/pages.php';
require_once __DIR__ . '/hooks.php';

final class SmartMailer {

	public $plugin_slug;
	public $version;

	public function __construct() {
		$this->plugin_slug = plugin_basename( SMARTMAILER_ROOT_DIR );
		$this->version     = SMARTMAILER_VERSION;

		add_action( 'admin_init', array( $this, 'admin_init' ) );
	}

	public function admin_init(): void {
		$this->handle_export();
		$this->handle_settings_save();
		$this->handle_cf7_save();
		$this->handle_wpf_save();
	}

	private function handle_export(): void {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$do   = isset( $_GET['do_smartmailer_export'] ) ? sanitize_text_field( wp_unslash( $_GET['do_smartmailer_export'] ) ) : '';

		if ( 'smartmailer-settings' !== $page || 'true' !== $do ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export data.', 'smartmailer' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'smartmailer_export' );

		SmartMailerFunctions::exportCsv();
	}

	private function handle_settings_save(): void {
		if ( ! isset( $_POST['saveSettings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'smartmailer-options' );

		update_option( 'smartmailer_api_token', sanitize_text_field( wp_unslash( $_POST['apiToken'] ?? '' ) ) );
		update_option( 'smartmailer_subscribe_uuid', sanitize_text_field( wp_unslash( $_POST['subscribeListUUID'] ?? '' ) ) );
		update_option( 'smartmailer_int_wordpress', isset( $_POST['integrationWordpress'] ) );
		update_option( 'smartmailer_int_woocommerce', isset( $_POST['integrationWoocommerce'] ) );
		update_option( 'smartmailer_int_contactform7', isset( $_POST['integrationContactform7'] ) );
		update_option( 'smartmailer_int_wpforms', isset( $_POST['integrationWpforms'] ) );

		wp_safe_redirect( add_query_arg( array( 'page' => 'smartmailer-settings', 'smu' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function handle_cf7_save(): void {
		if ( ! isset( $_POST['saveCF7Settings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'smartmailer-options' );

		foreach ( SmartMailerFunctions::get_cf7_forms() as $cf7_form ) {
			update_option( 'smartmailer_cf7_' . (int) $cf7_form->ID, $this->collect_field_mapping( 'tab' . (int) $cf7_form->ID ), 'no' );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'smartmailer-cf7-settings', 'smu' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function handle_wpf_save(): void {
		if ( ! isset( $_POST['saveWPFSettings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'smartmailer-options' );

		foreach ( SmartMailerFunctions::get_wpforms_forms() as $wp_form ) {
			update_option( 'smartmailer_wpforms_' . (int) $wp_form->ID, $this->collect_field_mapping( 'tab' . (int) $wp_form->ID ), 'no' );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'smartmailer-wpf-settings', 'smu' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function collect_field_mapping( string $selector ): array {
		// Nonce a opravneni overuje volajici handler (check_admin_referer + current_user_can).
		if ( ! isset( $_POST[ $selector ] ) || ! is_array( $_POST[ $selector ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return array();
		}

		$raw     = map_deep( wp_unslash( $_POST[ $selector ] ), 'sanitize_text_field' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$mapping = array();
		foreach ( $raw as $key => $value ) {
			$mapping[ sanitize_text_field( $key ) ] = $value;
		}

		return $mapping;
	}
}
