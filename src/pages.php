<?php

defined( 'ABSPATH' ) || exit;

require_once SMARTMAILER_ROOT_DIR . '/src/SmartMailerFunctions.php';

function smartmailer_status_badge( bool $active ): void {
	if ( $active ) {
		echo '<span class="text-success">' . esc_html__( 'Active', 'smartmailer' ) . '</span>';
	} else {
		echo '<span class="text-danger">' . esc_html__( 'Inactive', 'smartmailer' ) . '</span>';
	}
}

function smartmailer_settings_page(): void {
	$api_token  = (string) get_option( 'smartmailer_api_token', '' );
	$uuid       = (string) get_option( 'smartmailer_subscribe_uuid', '' );
	$int_woo    = SmartMailerFunctions::isWooCommerceActive();
	$int_cf7    = SmartMailerFunctions::isContactForm7Active();
	$int_wpf    = SmartMailerFunctions::isWPFormsActive();
	$export_url = wp_nonce_url(
		add_query_arg(
			array(
				'page'                  => 'smartmailer-settings',
				'do_smartmailer_export' => 'true',
			),
			admin_url( 'admin.php' )
		),
		'smartmailer_export'
	);
	?>
	<div class="container mt-4">
		<?php smartmailer_render_header(); ?>

		<form method="post" action="" autocomplete="off">
			<?php wp_nonce_field( 'smartmailer-options' ); ?>

			<div class="row">
				<div class="col-6">
					<h2 class="h4"><?php esc_html_e( 'Settings', 'smartmailer' ); ?></h2>

					<div class="mb-3">
						<label for="api-token">API Token</label>
						<input type="text" name="apiToken" id="api-token" class="form-control" placeholder="smm_" value="<?php echo esc_attr( $api_token ); ?>" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" required />
						<small><?php esc_html_e( 'In the smartmailer.cz dashboard after login → Settings → API api_token → Generate', 'smartmailer' ); ?></small>
					</div>
					<div class="mb-3">
						<label for="subscribe-list-uuid"><?php esc_html_e( 'Address book UUID to upload customer-account e-mails to', 'smartmailer' ); ?></label>
						<input type="text" name="subscribeListUUID" id="subscribe-list-uuid" class="form-control" value="<?php echo esc_attr( $uuid ); ?>" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" required />
						<small><?php esc_html_e( 'You get the UUID value after creating an address book in SmartMailer', 'smartmailer' ); ?></small>
					</div>
				</div>

				<div class="col-6">
					<h2 class="h4"><?php esc_html_e( 'Integrations', 'smartmailer' ); ?></h2>

					<table class="table">
						<thead>
							<tr>
								<th scope="col" style="width: 40px;"></th>
								<th scope="col"></th>
								<th scope="col" style="width: 75px;"></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><input type="checkbox" name="integrationWordpress" <?php checked( (bool) get_option( 'smartmailer_int_wordpress', false ) ); ?>></td>
								<td><?php esc_html_e( 'WordPress (accounts, comments)', 'smartmailer' ); ?></td>
								<td><span class="text-success"><?php esc_html_e( 'Active', 'smartmailer' ); ?></span></td>
							</tr>
							<tr>
								<td><input type="checkbox" name="integrationWoocommerce" <?php checked( (bool) get_option( 'smartmailer_int_woocommerce', false ) ); ?>></td>
								<td>WooCommerce</td>
								<td><?php smartmailer_status_badge( $int_woo ); ?></td>
							</tr>
							<tr>
								<td><input type="checkbox" name="integrationContactform7" <?php checked( (bool) get_option( 'smartmailer_int_contactform7', false ) ); ?>></td>
								<td>Contact Form 7</td>
								<td><?php smartmailer_status_badge( $int_cf7 ); ?></td>
							</tr>
							<tr>
								<td><input type="checkbox" name="integrationWpforms" <?php checked( (bool) get_option( 'smartmailer_int_wpforms', false ) ); ?>></td>
								<td>WPForms</td>
								<td><?php smartmailer_status_badge( $int_wpf ); ?></td>
							</tr>
						</tbody>
					</table>
					<small class="float-end"><?php esc_html_e( 'Plugin active/inactive', 'smartmailer' ); ?></small>
				</div>
			</div>

			<?php smartmailer_tracking_settings(); ?>
			<div class="row">
				<div class="col-6">
					<button type="submit" name="saveSettings" class="btn btn-primary"><?php esc_html_e( 'Save', 'smartmailer' ); ?></button>
				</div>
			</div>
		</form>

		<hr>
		<div class="col-12">
			<h2 class="h4"><?php esc_html_e( 'Export', 'smartmailer' ); ?></h2>
			<a href="<?php echo esc_url( $export_url ); ?>" class="btn btn-secondary btn-sm mt-1"><?php esc_html_e( 'Export data to CSV', 'smartmailer' ); ?></a>
		</div>

		<hr>
		<p><?php echo wp_kses_post( sprintf( __( 'The plugin connects WordPress and WooCommerce to the <a href="%s" target="_blank" rel="noopener">SmartMailer.cz</a> e-mailing service and is free. Contacts are transferred automatically the moment they are created (for example when someone writes a blog comment, creates a WooCommerce order, and so on). Contacts are not transferred retroactively, only from the time you set the plugin up. To transfer contacts retroactively (WordPress and WooCommerce) you can export a CSV and then import it in the SmartMailer dashboard.', 'smartmailer' ), 'https://smartmailer.cz' ) ); ?></p>
	</div>
	<?php
}

function smartmailer_cf7_settings_page(): void {
	$tabs = array();

	foreach ( SmartMailerFunctions::get_cf7_forms() as $form ) {
		$cf7 = WPCF7_ContactForm::get_instance( $form );
		if ( null === $cf7 ) {
			continue;
		}

		$fields = array();
		foreach ( $cf7->scan_form_tags() as $tag ) {
			if ( 'submit' === $tag['type'] ) {
				continue;
			}
			$key            = str_ireplace( '-', '', sanitize_title( $tag['name'] ) );
			$fields[ $key ] = $tag['name'];
		}

		$tabs[] = array(
			'id'     => (int) $form->ID,
			'title'  => $form->post_title,
			'fields' => $fields,
			'values' => (array) get_option( 'smartmailer_cf7_' . (int) $form->ID, array() ),
		);
	}

	smartmailer_render_mapping_page( __( 'Contact Form 7: field mapping', 'smartmailer' ), $tabs, 'saveCF7Settings', __( 'You have no Contact Form 7 form', 'smartmailer' ) );
}

function smartmailer_wpf_settings_page(): void {
	$tabs = array();

	foreach ( SmartMailerFunctions::get_wpforms_forms() as $form ) {
		$fields = array();
		foreach ( wpforms_get_form_fields( $form ) as $field ) {
			$key            = str_ireplace( '-', '', sanitize_title( $field['label'] ) );
			$fields[ $key ] = $field['label'];
		}

		$tabs[] = array(
			'id'     => (int) $form->ID,
			'title'  => $form->post_title,
			'fields' => $fields,
			'values' => (array) get_option( 'smartmailer_wpforms_' . (int) $form->ID, array() ),
		);
	}

	smartmailer_render_mapping_page( __( 'WPForms: field mapping', 'smartmailer' ), $tabs, 'saveWPFSettings', __( 'You have no WPForms form', 'smartmailer' ) );
}

function smartmailer_render_mapping_page( string $title, array $tabs, string $submit_name, string $empty_msg ): void {
	?>
	<div class="container mt-4">
		<?php smartmailer_render_header(); ?>

		<form method="post" action="">
			<?php wp_nonce_field( 'smartmailer-options' ); ?>

			<div class="row">
				<div class="col-6">
					<h2 class="h4"><?php echo esc_html( $title ); ?></h2>
				</div>
			</div>

			<ul class="nav nav-tabs mt-2" role="tablist">
				<li class="nav-item">
					<a class="nav-link disabled" aria-disabled="true"><strong><?php esc_html_e( 'Select a form', 'smartmailer' ); ?></strong> <span class="dashicons dashicons-arrow-right-alt"></span></a>
				</li>
				<?php if ( empty( $tabs ) ) : ?>
					<li class="nav-item">
						<a class="nav-link disabled" aria-disabled="true"><?php echo esc_html( $empty_msg ); ?></a>
					</li>
				<?php else : ?>
					<?php foreach ( $tabs as $i => $tab ) : ?>
						<li class="nav-item" role="presentation">
							<button class="nav-link<?php echo 0 === $i ? ' active' : ''; ?>" id="tab-<?php echo (int) $tab['id']; ?>" data-bs-toggle="tab" data-bs-target="#tab-<?php echo (int) $tab['id']; ?>-pane" type="button" role="tab" aria-controls="tab-<?php echo (int) $tab['id']; ?>-pane" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>"><?php echo esc_html( $tab['title'] ); ?></button>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>

			<div class="tab-content mb-2">
				<?php foreach ( $tabs as $i => $tab ) : ?>
					<div class="tab-pane fade p-3 show<?php echo 0 === $i ? ' active' : ''; ?>" id="tab-<?php echo (int) $tab['id']; ?>-pane" role="tabpanel" aria-labelledby="tab-<?php echo (int) $tab['id']; ?>" tabindex="0">
						<div class="col-md-6">
							<?php foreach ( $tab['fields'] as $key => $caption ) : ?>
								<?php $val = isset( $tab['values'][ $key ] ) ? (string) $tab['values'][ $key ] : ''; ?>
								<div class="mb-3">
									<label for="tab<?php echo (int) $tab['id'] . esc_attr( $key ); ?>" class="form-label"><?php echo esc_html( $caption ); ?></label>
									<input type="text" id="tab<?php echo (int) $tab['id'] . esc_attr( $key ); ?>" class="form-control" name="tab<?php echo (int) $tab['id']; ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $val ); ?>" placeholder="SmartMailer SLUG field [FNAME]" />
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="row">
				<div class="col-6">
					<button type="submit" name="<?php echo esc_attr( $submit_name ); ?>" class="btn btn-primary"><?php esc_html_e( 'Save', 'smartmailer' ); ?></button>
				</div>
			</div>
		</form>

		<hr>
		<p><?php esc_html_e('Map the marketing checkbox to CONSENT. Without this mapping, forms are skipped when consent is required.', 'smartmailer'); ?></p>
		<p><?php esc_html_e( 'You will find the field SLUG in the SmartMailer dashboard → Address books → Recipients → Edit address book. There you will see the SLUG of each field, by which the fields are mapped.', 'smartmailer' ); ?></p>
	</div>
	<?php
}
