<?php
/**
 * WordPress admin dashboard manager and UI generator.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Miiiira_WP_Care_Admin {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function register_submenu() {
		add_submenu_page(
			'miiiira',
			__( 'WP Care Diagnostics', 'miiiira-wp-care' ),
			__( 'WP Care', 'miiiira-wp-care' ),
			'manage_options',
			'miiiira-wp-care',
			array( $this, 'render_dashboard_view' )
		);
	}

	/**
	 * Enqueue CSS / JS
	 */
	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'miiiira' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'miiiira-wp-care-admin-style',
			MIIIIRA_WP_CARE_URL . 'assets/css/admin.css',
			array(),
			MIIIIRA_WP_CARE_VERSION
		);

		wp_enqueue_script(
			'miiiira-wp-care-admin-script',
			MIIIIRA_WP_CARE_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			MIIIIRA_WP_CARE_VERSION,
			true
		);
	}

	/**
	 * Main Dashboard Layout Rendering
	 */
	public function render_dashboard_view() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'miiiira-wp-care' ) );
		}

		// Save Settings form if submitted
		if ( isset( $_POST['miiiira_save_options_nonce_field'] ) ) {
			if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['miiiira_save_options_nonce_field'] ) ), 'miiiira_save_options_action' ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Security token mismatch. Safe return.', 'miiiira-wp-care' ) . '</p></div>';
			} else {
				// Process Options saving
				if ( isset( $_POST['miiiira_wp_care_api_key'] ) ) {
					update_option( 'miiiira_wp_care_api_key', sanitize_text_field( wp_unslash( $_POST['miiiira_wp_care_api_key'] ) ) );
				} else {
					delete_option( 'miiiira_wp_care_api_key' );
				}

				// Scopes mapping
				$scopes = array();
				$available_scopes = array( 'environment', 'plugins', 'security', 'performance' );
				foreach ( $available_scopes as $key ) {
					if ( isset( $_POST['miiiira_wp_care_scopes'][ $key ] ) ) {
						$scopes[ $key ] = '1';
					} else {
						$scopes[ $key ] = '0';
					}
				}
				update_option( 'miiiira_wp_care_scopes', $scopes );

				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Miiiira Care settings saved successfully!', 'miiiira-wp-care' ) . '</p></div>';
			}
		}

		// Gather stats
		$diagnostics = Miiiira_WP_Care_Diagnostics::get_instance();
		$env_audit   = $diagnostics->get_environment_variables();
		$sec_audit   = $diagnostics->get_security_checks();
		$plug_audit  = $diagnostics->get_plugin_statistics();
		$perf_audit  = $diagnostics->get_performance_checks();
		$recs        = $diagnostics->get_actionable_recommendations();

		// Count badges
		$count_healthy  = 0;
		$count_warning  = 0;
		$count_critical = 0;

		$all_badges = array(
			$env_audit['php_version']['status'],
			$env_audit['mysqli']['status'],
			$env_audit['imagick']['status'],
			$env_audit['curl']['status'],
			$env_audit['openssl']['status'],
			$env_audit['mbstring']['status'],
			$sec_audit['wp_debug']['status'],
			$sec_audit['wp_debug_display']['status'],
			$sec_audit['ssl_status']['status'],
			$sec_audit['registration_open']['status'],
			$sec_audit['admin_username']['status'],
		);

		foreach ( $all_badges as $status ) {
			if ( $status === 'healthy' ) {
				$count_healthy++;
			} elseif ( $status === 'warning' ) {
				$count_warning++;
			} elseif ( $status === 'critical' ) {
				$count_critical++;
			}
		}

		$current_api_key = get_option( 'miiiira_wp_care_api_key', '' );
		$current_scopes  = get_option( 'miiiira_wp_care_scopes', array() );
		?>
		<div class="miiiira-dashboard">

			<!-- Logo & Top Hub -->
			<div class="miiiira-header">
				<div class="miiiira-logo-container">
					<div class="miiiira-logo-mark">M</div>
					<h1 class="miiiira-logo-text">Miiiira <span>WP Care</span></h1>
				</div>
				<div class="miiiira-status-connection">
					<?php if ( ! empty( $current_api_key ) ) : ?>
						<span class="miiiira-badge healthy"><?php esc_html_e( 'CONNECTED', 'miiiira-wp-care' ); ?></span>
					<?php else : ?>
						<span class="miiiira-badge warning"><?php esc_html_e( 'LOCAL MODE', 'miiiira-wp-care' ); ?></span>
					<?php endif; ?>
				</div>
			</div>

			<!-- Quick Tab Nav -->
			<div class="miiiira-tabs-nav">
				<button class="miiiira-tab-btn active" data-target="miiiira-tab-overview"><?php esc_html_e( 'Diagnostics Audit', 'miiiira-wp-care' ); ?></button>
				<button class="miiiira-tab-btn" data-target="miiiira-tab-settings"><?php esc_html_e( 'Remote Connection & Scopes', 'miiiira-wp-care' ); ?></button>
			</div>

			<!-- Tab: Metrics & Audit -->
			<div id="miiiira-tab-overview" class="miiiira-tab-pane active">

				<!-- Metric Widgets -->
				<div class="miiiira-summary-grid">
					<div class="miiiira-metric-card">
						<span class="miiiira-metric-label"><?php esc_html_e( 'Healthy Checks', 'miiiira-wp-care' ); ?></span>
						<span class="miiiira-metric-val"><?php echo esc_html( $count_healthy ); ?></span>
					</div>
					<div class="miiiira-metric-card">
						<span class="miiiira-metric-label"><?php esc_html_e( 'Warnings Raised', 'miiiira-wp-care' ); ?></span>
						<span class="miiiira-metric-val text-yellow-500"><?php echo esc_html( $count_warning ); ?></span>
					</div>
					<div class="miiiira-metric-card">
						<span class="miiiira-metric-label"><?php esc_html_e( 'Critical Faults', 'miiiira-wp-care' ); ?></span>
						<span class="miiiira-metric-val text-red-500"><?php echo esc_html( $count_critical ); ?></span>
					</div>
					<div class="miiiira-metric-card">
						<span class="miiiira-metric-label"><?php esc_html_e( 'Active Plugins', 'miiiira-wp-care' ); ?></span>
						<span class="miiiira-metric-val"><?php echo esc_html( $plug_audit['summary']['active'] ); ?>/<?php echo esc_html( $plug_audit['summary']['total'] ); ?></span>
					</div>
				</div>

				<div class="miiiira-cards-grid">

					<!-- Left Stream: Technical & Environment -->
					<div>
						<!-- environment audit -->
						<div class="miiiira-card">
							<div class="miiiira-card-header">
								<h3 class="miiiira-card-title">🖥️ <?php esc_html_e( 'Environment & Server Audit', 'miiiira-wp-care' ); ?></h3>
							</div>
							<table class="miiiira-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Parameter', 'miiiira-wp-care' ); ?></th>
										<th><?php esc_html_e( 'Current Value', 'miiiira-wp-care' ); ?></th>
										<th><?php esc_html_e( 'Status', 'miiiira-wp-care' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<tr>
										<td><?php esc_html_e( 'WordPress Version', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $env_audit['wp_version'] ); ?></td>
										<td><span class="miiiira-badge healthy"><?php esc_html_e( 'HEALTHY', 'miiiira-wp-care' ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'PHP Version', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $env_audit['php_version']['value'] ); ?></td>
										<td><span class="miiiira-badge <?php echo esc_attr( $env_audit['php_version']['status'] ); ?>"><?php echo esc_html( $env_audit['php_version']['status'] ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'Database Engine', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $env_audit['database_version'] ); ?></td>
										<td><span class="miiiira-badge healthy"><?php esc_html_e( 'HEALTHY', 'miiiira-wp-care' ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'Server Engine', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $env_audit['server_software'] ); ?></td>
										<td><span class="miiiira-badge healthy"><?php esc_html_e( 'HEALTHY', 'miiiira-wp-care' ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'Memory Safe Limit', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $env_audit['memory_limit'] ); ?></td>
										<td><span class="miiiira-badge healthy"><?php esc_html_e( 'HEALTHY', 'miiiira-wp-care' ); ?></span></td>
									</tr>
									<tr class="font-bold">
										<td colspan="3"><?php esc_html_e( 'Required PHP Extensions', 'miiiira-wp-care' ); ?></td>
									</tr>
									<?php foreach ( array( 'mysqli', 'imagick', 'curl', 'openssl', 'mbstring' ) as $ext ) : ?>
										<tr>
											<td><?php echo esc_html( $ext ); ?></td>
											<td><?php echo $env_audit[ $ext ]['value'] ? esc_html__( 'Loaded', 'miiiira-wp-care' ) : esc_html__( 'Missing', 'miiiira-wp-care' ); ?></td>
											<td><span class="miiiira-badge <?php echo esc_attr( $env_audit[ $ext ]['status'] ); ?>"><?php echo esc_html( $env_audit[ $ext ]['status'] ); ?></span></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>

						<!-- safety rules card -->
						<div class="miiiira-card">
							<div class="miiiira-card-header">
								<h3 class="miiiira-card-title">🔒 <?php esc_html_e( 'Security & Hardening Audit', 'miiiira-wp-care' ); ?></h3>
							</div>
							<table class="miiiira-table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Check Element', 'miiiira-wp-care' ); ?></th>
										<th><?php esc_html_e( 'Result', 'miiiira-wp-care' ); ?></th>
										<th><?php esc_html_e( 'Status', 'miiiira-wp-care' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<tr>
										<td><?php esc_html_e( 'WP Debug State', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $sec_audit['wp_debug']['value'] ); ?></td>
										<td><span class="miiiira-badge <?php echo esc_attr( $sec_audit['wp_debug']['status'] ); ?>"><?php echo esc_html( $sec_audit['wp_debug']['status'] ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'Expose Debug Warnings', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $sec_audit['wp_debug_display']['value'] ); ?></td>
										<td><span class="miiiira-badge <?php echo esc_attr( $sec_audit['wp_debug_display']['status'] ); ?>"><?php echo esc_html( $sec_audit['wp_debug_display']['status'] ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'SSL / HTTPS Active', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $sec_audit['ssl_status']['value'] ); ?></td>
										<td><span class="miiiira-badge <?php echo esc_attr( $sec_audit['ssl_status']['status'] ); ?>"><?php echo esc_html( $sec_audit['ssl_status']['status'] ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'Public Registrations', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $sec_audit['registration_open']['value'] ); ?></td>
										<td><span class="miiiira-badge <?php echo esc_attr( $sec_audit['registration_open']['status'] ); ?>"><?php echo esc_html( $sec_audit['registration_open']['status'] ); ?></span></td>
									</tr>
									<tr>
										<td><?php esc_html_e( 'Default "admin" User', 'miiiira-wp-care' ); ?></td>
										<td><?php echo esc_html( $sec_audit['admin_username']['value'] ); ?></td>
										<td><span class="miiiira-badge <?php echo esc_attr( $sec_audit['admin_username']['status'] ); ?>"><?php echo esc_html( $sec_audit['admin_username']['status'] ); ?></span></td>
									</tr>
								</tbody>
							</table>
						</div>
					</div>

					<!-- Right Stream: Plugins, Performance, and Recommendations -->
					<div>
						<!-- plugins diagnostics -->
						<div class="miiiira-card">
							<div class="miiiira-card-header">
								<h3 class="miiiira-card-title">🔌 <?php esc_html_e( 'Plugin Audit & Upkeep', 'miiiira-wp-care' ); ?></h3>
							</div>
							<div class="miiiira-list-item">
								<span><?php esc_html_e( 'Active Plugins Count', 'miiiira-wp-care' ); ?>:</span>
								<strong><?php echo esc_html( $plug_audit['summary']['active'] ); ?></strong>
							</div>
							<div class="miiiira-list-item">
								<span><?php esc_html_e( 'Inactive Plugins Count', 'miiiira-wp-care' ); ?>:</span>
								<strong><?php echo esc_html( $plug_audit['summary']['inactive'] ); ?></strong>
							</div>
							<div class="miiiira-list-item">
								<span><?php esc_html_e( 'Pending Plugin Updates', 'miiiira-wp-care' ); ?>:</span>
								<strong><?php echo esc_html( $plug_audit['summary']['plugin_updates'] ); ?></strong>
							</div>
							<div class="miiiira-list-item">
								<span><?php esc_html_e( 'Pending Theme Updates', 'miiiira-wp-care' ); ?>:</span>
								<strong><?php echo esc_html( $plug_audit['summary']['theme_updates'] ); ?></strong>
							</div>

							<div style="margin-top:15px; max-height: 250px; overflow-y:auto;">
								<table class="miiiira-table">
									<thead>
										<tr>
											<th>Plugin Name</th>
											<th>Version</th>
											<th>Status</th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $plug_audit['detail'] as $plug ) : ?>
											<tr>
												<td style="font-size:12px; font-weight:500;"><?php echo esc_html( $plug['name'] ); ?></td>
												<td style="font-size:11px;"><?php echo esc_html( $plug['version'] ); ?></td>
												<td>
													<?php if ( $plug['update_available'] ) : ?>
														<span class="miiiira-badge warning" style="font-size:9px;"><?php esc_html_e( 'Update', 'miiiira-wp-care' ); ?></span>
													<?php elseif ( ! $plug['active'] ) : ?>
														<span class="miiiira-badge info" style="font-size:9px; background:#E5E7EB; color:#4B5563;"><?php esc_html_e( 'Inactive', 'miiiira-wp-care' ); ?></span>
													<?php else : ?>
														<span class="miiiira-badge healthy" style="font-size:9px;"><?php esc_html_e( 'Active', 'miiiira-wp-care' ); ?></span>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>

						<!-- cache and optimization state -->
						<div class="miiiira-card">
							<div class="miiiira-card-header">
								<h3 class="miiiira-card-title">⚡ <?php esc_html_e( 'Performance & Delivery', 'miiiira-wp-care' ); ?></h3>
							</div>
							<div class="miiiira-list-item">
								<span><?php esc_html_e( 'Object/Page Caching', 'miiiira-wp-care' ); ?>:</span>
								<strong>
									<?php if ( ! empty( $perf_audit['cache_provider'] ) ) : ?>
										<span class="miiiira-badge healthy"><?php echo esc_html( $perf_audit['cache_provider'] ); ?></span>
									<?php else : ?>
										<span class="miiiira-badge warning"><?php esc_html_e( 'No Plugin Cache', 'miiiira-wp-care' ); ?></span>
									<?php endif; ?>
								</strong>
							</div>
							<div class="miiiira-list-item">
								<span><?php esc_html_e( 'Email Routing State', 'miiiira-wp-care' ); ?>:</span>
								<strong>
									<?php if ( ! empty( $perf_audit['smtp_plugin'] ) ) : ?>
										<span class="miiiira-badge healthy"><?php echo esc_html( $perf_audit['smtp_plugin'] ); ?></span>
									<?php else : ?>
										<span class="miiiira-badge warning"><?php esc_html_e( 'Fallback SMTP (PHP)', 'miiiira-wp-care' ); ?></span>
									<?php endif; ?>
								</strong>
							</div>
						</div>

						<!-- recommendations list -->
						<div class="miiiira-card">
							<div class="miiiira-card-header">
								<h3 class="miiiira-card-title">💡 <?php esc_html_e( 'Actionable Care Recommendations', 'miiiira-wp-care' ); ?></h3>
							</div>
							<?php if ( empty( $recs ) ) : ?>
								<p style="font-size:13px; color:#4B5563;"><?php esc_html_e( 'Your environment is fully optimized with zero vulnerabilities found.', 'miiiira-wp-care' ); ?></p>
							<?php else : ?>
								<?php foreach ( $recs as $rec ) : ?>
									<div class="miiiira-rec-box">
										<div class="miiiira-rec-title text-red-700"><?php echo esc_html( $rec['title'] ); ?></div>
										<div class="miiiira-rec-desc"><?php echo esc_html( $rec['desc'] ); ?></div>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>

					</div>

				</div>

			</div>

			<!-- Tab: Remote Setup & Scope Settings -->
			<div id="miiiira-tab-settings" class="miiiira-tab-pane">
				<div class="miiiira-card">
					<div class="miiiira-card-header">
						<h3 class="miiiira-card-title">⚙️ <?php esc_html_e( 'Miiiira Platform Integration Settings', 'miiiira-wp-care' ); ?></h3>
					</div>

					<form method="post" action="">
						<?php wp_nonce_field( 'miiiira_save_options_action', 'miiiira_save_options_nonce_field' ); ?>

						<table class="miiiira-form-table">
							<tbody>
								<tr>
									<th><label for="miiiira_wp_care_api_key"><?php esc_html_e( 'Miiiira API Key', 'miiiira-wp-care' ); ?></label></th>
									<td>
										<input type="password" id="miiiira_wp_care_api_key" name="miiiira_wp_care_api_key" class="miiiira-input-text" value="<?php echo esc_attr( $current_api_key ); ?>" placeholder="miiiira_..." />
										<p class="description" style="margin-top:6px;"><?php esc_html_e( 'Add your secret authentication token to synchronize site statistics directly to the central Miiiira Web Care hub securely.', 'miiiira-wp-care' ); ?></p>
									</td>
								</tr>
								<tr>
									<th><?php esc_html_e( 'Local Access Scopes', 'miiiira-wp-care' ); ?></th>
									<td>
										<p class="description" style="margin-bottom:12px; max-width:600px;">
											<?php esc_html_e( 'Determine precisely what technical subsets get synchronized during standard remote pings. Redacted subsets hide telemetry data values immediately.', 'miiiira-wp-care' ); ?>
										</p>

										<label class="miiiira-checkbox-label">
											<input type="checkbox" name="miiiira_wp_care_scopes[environment]" value="1" <?php checked( isset( $current_scopes['environment'] ) ? $current_scopes['environment'] : '1', '1' ); ?> />
											<div>
												<strong><?php esc_html_e( 'Environment Details', 'miiiira-wp-care' ); ?></strong>
												<span class="miiiira-checkbox-desc"><?php esc_html_e( 'Include PHP configurations, DB engine specifications, upload permissions, details and thresholds.', 'miiiira-wp-care' ); ?></span>
											</div>
										</label>

										<label class="miiiira-checkbox-label">
											<input type="checkbox" name="miiiira_wp_care_scopes[plugins]" value="1" <?php checked( isset( $current_scopes['plugins'] ) ? $current_scopes['plugins'] : '1', '1' ); ?> />
											<div>
												<strong><?php esc_html_e( 'Active Plugins & Themes', 'miiiira-wp-care' ); ?></strong>
												<span class="miiiira-checkbox-desc"><?php esc_html_e( 'Share lists of activated libraries, version stamps, updates, or pending warnings.', 'miiiira-wp-care' ); ?></span>
											</div>
										</label>

										<label class="miiiira-checkbox-label">
											<input type="checkbox" name="miiiira_wp_care_scopes[security]" value="1" <?php checked( isset( $current_scopes['security'] ) ? $current_scopes['security'] : '1', '1' ); ?> />
											<div>
												<strong><?php esc_html_e( 'Security Configuration', 'miiiira-wp-care' ); ?></strong>
												<span class="miiiira-checkbox-desc"><?php esc_html_e( 'Expose debug locks, HTTPS readiness levels, public registration files, and default superuser statuses.', 'miiiira-wp-care' ); ?></span>
											</div>
										</label>

										<label class="miiiira-checkbox-label">
											<input type="checkbox" name="miiiira_wp_care_scopes[performance]" value="1" <?php checked( isset( $current_scopes['performance'] ) ? $current_scopes['performance'] : '1', '1' ); ?> />
											<div>
												<strong><?php esc_html_e( 'Performance & Optimization', 'miiiira-wp-care' ); ?></strong>
												<span class="miiiira-checkbox-desc"><?php esc_html_e( 'Expose details of active caching engines and active email routing platforms.', 'miiiira-wp-care' ); ?></span>
											</div>
										</label>
									</td>
								</tr>
							</tbody>
						</table>

						<div style="margin-top:20px; border-top:1px solid var(--miiiira-border); padding-top:20px;">
							<button type="submit" class="miiiira-btn">💾 <?php esc_html_e( 'Save Miiiira Care Config', 'miiiira-wp-care' ); ?></button>
						</div>
					</form>
				</div>
			</div>

		</div>
		<?php
	}
}
