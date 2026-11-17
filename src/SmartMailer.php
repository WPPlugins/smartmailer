<?php

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/core.php';
require_once __DIR__ . '/filters.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/pages.php';
require_once __DIR__ . '/hooks.php';
require_once __DIR__ . '/Tracking.php';
require_once __DIR__ . '/tracking-settings.php';
require_once __DIR__ . '/SubscribeForm.php';

final class SmartMailer {

	public $plugin_slug;
	public $version;

	public function __construct() {
		$this->plugin_slug = plugin_basename( SMARTMAILER_ROOT_DIR );
		$this->version     = SMARTMAILER_VERSION;

		add_action( 'init', array( $this, 'maybe_upgrade' ) );
		add_action( 'admin_init', array( $this, 'admin_init' ) );
	}

	// Jednou po aktualizaci podle verze ulozene v options; aktivacni hook se pri aktualizaci nespousti.
	public function maybe_upgrade(): void {
		$stored = (string) get_option( 'smartmailer_version', '' );
		if ( SMARTMAILER_VERSION === $stored ) {
			return;
		}
		if ( version_compare( $stored, '1.1.9', '<' ) ) {
			$this->migrate_legacy_mappings();
		}
		update_option( 'smartmailer_version', SMARTMAILER_VERSION );
	}

	// Stara self-hosted kopie ukladala parovani poli jako sm_cf7_<id> a sm_wpforms_<id>, od 1.1.4
	// se cte smartmailer_*. Prevezme se tam, kde novy klic chybi nebo nema zadnou vyplnenou
	// hodnotu (stranka parovani v 1.1.4 az 1.1.8 ukladala i prazdna pole vsech formularu);
	// vyplnene nove parovani zustava, stare klice taky.
	private function migrate_legacy_mappings(): void {
		global $wpdb;

		$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- volby podle prefixu, WP na to API nema.
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( 'sm_cf7_' ) . '%',
				$wpdb->esc_like( 'sm_wpforms_' ) . '%'
			)
		);
		foreach ( $names as $name ) {
			if ( ! preg_match( '/\Asm_((?:cf7|wpforms)_[0-9]+)\z/', $name, $match ) ) {
				continue;
			}
			$new_name = 'smartmailer_' . $match[1];
			if ( ! array_filter( (array) get_option( $new_name, array() ) ) ) {
				update_option( $new_name, get_option( $name ), 'no' );
			}
		}
	}

	public function admin_init(): void {
		$this->handle_export();
		$this->handle_settings_save();
		$this->handle_form_save();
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
		update_option('smartmailer_consent_only', isset($_POST['consentOnly']) ? '1' : '0');
		update_option('smartmailer_consent_review', '0');
		update_option('smartmailer_cookie_days', max(1, min(3650, (int) ($_POST['cookieDays'] ?? 365))));
		update_option('smartmailer_first_conversion', isset($_POST['firstConversion']) ? '1' : '0');
		$states = isset($_POST['conversionStates']) && is_array($_POST['conversionStates']) ? array_map('sanitize_key', wp_unslash($_POST['conversionStates'])) : array();
		$allowed = function_exists('wc_get_order_statuses') ? array_map(function ($state) { return preg_replace('/^wc-/', '', $state); }, array_keys(wc_get_order_statuses())) : array();
		update_option('smartmailer_conversion_states', array_values(array_intersect($states, $allowed)));

		wp_safe_redirect( add_query_arg( array( 'page' => 'smartmailer-settings', 'smu' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function handle_form_save(): void {
		if ( ! isset( $_POST['saveFormSettings'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'smartmailer-options' );

		$input = sanitize_text_field( wp_unslash( $_POST['formUuid'] ?? '' ) );
		$uuid  = SmartMailer_SubscribeForm::uuidFrom( $input );
		update_option( 'smartmailer_form_uuid', $uuid );
		update_option( 'smartmailer_form_consent', sanitize_textarea_field( wp_unslash( $_POST['formConsent'] ?? '' ) ) );

		// Vlozeny text bez UUID by se jinak tise smazal.
		wp_safe_redirect( add_query_arg( array( 'page' => 'smartmailer-form-settings', 'smu' => '' !== $input && '' === $uuid ? 2 : 1 ), admin_url( 'admin.php' ) ) );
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
