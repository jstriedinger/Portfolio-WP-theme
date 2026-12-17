<?php
/**
 * Site Analytics admin page — reads live data from the GA4 Data API.
 *
 * Auth is a user-authorized OAuth client (not a service account key — GA4 service account
 * key creation is blocked by an org policy on this Google Cloud account). One-time setup:
 * create an OAuth 2.0 Client ID (type: Web application) in the same Google Cloud project
 * that already has the Analytics Data API enabled, with this exact Authorized redirect URI:
 *   {admin_url}admin.php?page=jrsp-analytics
 * then paste the Client ID, Client Secret and GA4 Property ID into the form this page shows,
 * and click "Connect Google Analytics" to do the one-time consent + token exchange.
 *
 * Only the 4 events this theme actually sends are tracked here:
 * reel_watch, project_trailer_click, project_view_click, cv_download_click.
 */

define( 'JRSP_GA4_EVENTS', array( 'reel_watch', 'project_trailer_click', 'project_view_click', 'cv_download_click' ) );
define( 'JRSP_GA4_SCOPE', 'https://www.googleapis.com/auth/analytics.readonly' );

add_action( 'admin_menu', 'jrsp_analytics_menu' );
function jrsp_analytics_menu() {
	add_menu_page(
		'Site Analytics',
		'Site Analytics',
		'manage_options',
		'jrsp-analytics',
		'jrsp_analytics_render_page',
		'dashicons-chart-bar',
		80
	);
}

function jrsp_analytics_redirect_uri() {
	return admin_url( 'admin.php?page=jrsp-analytics' );
}

/**
 * Exchanges an authorization code or refresh token for tokens from Google's OAuth endpoint.
 * $body must already contain the right grant_type and its required fields.
 */
function jrsp_ga4_token_request( $body ) {
	$client_id     = get_option( 'jrsp_ga4_client_id' );
	$client_secret = get_option( 'jrsp_ga4_client_secret' );

	$response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
		'timeout' => 15,
		'body'    => array_merge( array(
			'client_id'     => $client_id,
			'client_secret' => $client_secret,
		), $body ),
	) );

	if ( is_wp_error( $response ) ) {
		return array( 'error' => $response->get_error_message() );
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( empty( $data['access_token'] ) && empty( $data['error'] ) ) {
		return array( 'error' => 'Unexpected response from Google.' );
	}
	return $data;
}

/**
 * Returns a valid access token, refreshing it (and caching the fresh one briefly) as needed.
 * Returns WP_Error if there's no refresh token yet, or refreshing fails (e.g. access was revoked).
 */
function jrsp_ga4_get_access_token() {
	$cached = get_transient( 'jrsp_ga4_access_token' );
	if ( $cached ) {
		return $cached;
	}

	$refresh_token = get_option( 'jrsp_ga4_refresh_token' );
	if ( ! $refresh_token ) {
		return new WP_Error( 'not_connected', 'Not connected to Google Analytics yet.' );
	}

	$data = jrsp_ga4_token_request( array(
		'refresh_token' => $refresh_token,
		'grant_type'    => 'refresh_token',
	) );

	if ( ! empty( $data['error'] ) ) {
		return new WP_Error( 'refresh_failed', is_array( $data['error'] ) ? wp_json_encode( $data['error'] ) : $data['error'] );
	}

	set_transient( 'jrsp_ga4_access_token', $data['access_token'], max( 60, intval( $data['expires_in'] ?? 3600 ) - 120 ) );
	return $data['access_token'];
}

/**
 * Runs a GA4 runReport query for our 4 known events, grouped by event name + label,
 * over the given date range. $start/$end are either GA4 relative strings ("today",
 * "7daysAgo") or literal YYYY-MM-DD dates.
 */
function jrsp_ga4_run_report( $start, $end ) {
	$access_token = jrsp_ga4_get_access_token();
	if ( is_wp_error( $access_token ) ) {
		return $access_token;
	}

	$property_id = get_option( 'jrsp_ga4_property_id' );
	$url         = "https://analyticsdata.googleapis.com/v1beta/properties/{$property_id}:runReport";

	$response = wp_remote_post( $url, array(
		'timeout' => 15,
		'headers' => array(
			'Authorization' => 'Bearer ' . $access_token,
			'Content-Type'  => 'application/json',
		),
		'body'    => wp_json_encode( array(
			'dateRanges'      => array( array( 'startDate' => $start, 'endDate' => $end ) ),
			'dimensions'      => array( array( 'name' => 'eventName' ), array( 'name' => 'customEvent:label' ) ),
			'metrics'         => array( array( 'name' => 'eventCount' ) ),
			'dimensionFilter' => array(
				'filter' => array(
					'fieldName'     => 'eventName',
					'inListFilter'  => array( 'values' => JRSP_GA4_EVENTS ),
				),
			),
			'limit'           => 1000,
		) ),
	) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $code !== 200 ) {
		$message = $data['error']['message'] ?? 'Unknown error from the GA4 Data API.';
		return new WP_Error( 'ga4_error', $message );
	}

	return $data['rows'] ?? array();
}

function jrsp_analytics_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// Save settings (Client ID / Secret / Property ID).
	if ( isset( $_POST['jrsp_ga4_save_settings'] ) && check_admin_referer( 'jrsp_ga4_settings' ) ) {
		update_option( 'jrsp_ga4_client_id', sanitize_text_field( $_POST['client_id'] ?? '' ) );
		update_option( 'jrsp_ga4_client_secret', sanitize_text_field( $_POST['client_secret'] ?? '' ) );
		update_option( 'jrsp_ga4_property_id', sanitize_text_field( $_POST['property_id'] ?? '' ) );
		echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
	}

	// Disconnect.
	if ( isset( $_GET['jrsp_ga4_disconnect'] ) && check_admin_referer( 'jrsp_ga4_disconnect' ) ) {
		delete_option( 'jrsp_ga4_refresh_token' );
		delete_transient( 'jrsp_ga4_access_token' );
		echo '<div class="notice notice-success"><p>Disconnected.</p></div>';
	}

	// OAuth callback: Google redirected back here with ?code=...
	if ( isset( $_GET['code'] ) ) {
		if ( ! isset( $_GET['state'] ) || ! wp_verify_nonce( $_GET['state'], 'jrsp_ga4_oauth' ) ) {
			echo '<div class="notice notice-error"><p>Could not verify the login response (invalid state). Please try connecting again.</p></div>';
		} else {
			$data = jrsp_ga4_token_request( array(
				'code'         => sanitize_text_field( $_GET['code'] ),
				'grant_type'   => 'authorization_code',
				'redirect_uri' => jrsp_analytics_redirect_uri(),
			) );

			if ( ! empty( $data['refresh_token'] ) ) {
				update_option( 'jrsp_ga4_refresh_token', $data['refresh_token'] );
				echo '<div class="notice notice-success"><p>Connected to Google Analytics.</p></div>';
			} elseif ( ! empty( $data['access_token'] ) ) {
				// Google only sends a refresh_token the first time it grants consent for this app+user.
				echo '<div class="notice notice-error"><p>Google didn\'t return a refresh token (it only does this the first time you connect). Go to <a href="https://myaccount.google.com/permissions" target="_blank">your Google account\'s connected apps</a>, remove this app\'s access, then click Connect again.</p></div>';
			} else {
				$message = is_array( $data['error'] ?? null ) ? wp_json_encode( $data['error'] ) : ( $data['error'] ?? 'Unknown error' );
				echo '<div class="notice notice-error"><p>Could not connect: ' . esc_html( $message ) . '</p></div>';
			}
		}
	}

	$client_id     = get_option( 'jrsp_ga4_client_id' );
	$client_secret = get_option( 'jrsp_ga4_client_secret' );
	$property_id   = get_option( 'jrsp_ga4_property_id' );
	$refresh_token = get_option( 'jrsp_ga4_refresh_token' );
	$configured    = $client_id && $client_secret && $property_id;
	$connected     = $configured && $refresh_token;

	echo '<div class="wrap"><h1>Site Analytics</h1>';

	if ( ! $configured || isset( $_GET['jrsp_ga4_settings'] ) ) {
		jrsp_analytics_render_settings_form( $client_id, $client_secret, $property_id );
	}

	if ( $configured && ! $connected ) {
		$auth_url = add_query_arg( array(
			'client_id'              => rawurlencode( $client_id ),
			'redirect_uri'           => rawurlencode( jrsp_analytics_redirect_uri() ),
			'response_type'          => 'code',
			'scope'                  => rawurlencode( JRSP_GA4_SCOPE ),
			'access_type'            => 'offline',
			'prompt'                 => 'consent',
			'state'                  => wp_create_nonce( 'jrsp_ga4_oauth' ),
		), 'https://accounts.google.com/o/oauth2/v2/auth' );

		echo '<p><a href="' . esc_url( $auth_url ) . '" class="button button-primary">Connect Google Analytics</a></p>';
	}

	if ( $connected ) {
		jrsp_analytics_render_dashboard();
		$disconnect_url = wp_nonce_url( add_query_arg( 'jrsp_ga4_disconnect', '1' ), 'jrsp_ga4_disconnect' );
		$settings_url   = add_query_arg( 'jrsp_ga4_settings', '1' );
		echo '<p style="margin-top:2em;"><a href="' . esc_url( $settings_url ) . '">Edit settings</a> &middot; <a href="' . esc_url( $disconnect_url ) . '" onclick="return confirm(\'Disconnect Google Analytics?\');">Disconnect</a></p>';
	}

	echo '</div>';
}

function jrsp_analytics_render_settings_form( $client_id, $client_secret, $property_id ) {
	?>
	<div class="card" style="max-width:600px;">
		<h2>Connect to Google Analytics</h2>
		<p>Create an OAuth 2.0 Client ID (type: Web application) in your Google Cloud project, with this exact Authorized redirect URI:</p>
		<p><code><?php echo esc_html( jrsp_analytics_redirect_uri() ); ?></code></p>
		<form method="post">
			<?php wp_nonce_field( 'jrsp_ga4_settings' ); ?>
			<table class="form-table">
				<tr>
					<th><label for="client_id">Client ID</label></th>
					<td><input type="text" id="client_id" name="client_id" value="<?php echo esc_attr( $client_id ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><label for="client_secret">Client Secret</label></th>
					<td><input type="password" id="client_secret" name="client_secret" value="<?php echo esc_attr( $client_secret ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><label for="property_id">GA4 Property ID</label></th>
					<td><input type="text" id="property_id" name="property_id" value="<?php echo esc_attr( $property_id ); ?>" class="regular-text" placeholder="e.g. 123456789"></td>
				</tr>
			</table>
			<p><button type="submit" name="jrsp_ga4_save_settings" value="1" class="button button-primary">Save settings</button></p>
		</form>
	</div>
	<?php
}

function jrsp_analytics_render_dashboard() {
	$range = sanitize_text_field( $_GET['range'] ?? '7d' );
	$ranges = array(
		'today' => array( 'today', 'today', 'Today' ),
		'7d'    => array( '7daysAgo', 'today', 'Last 7 days' ),
		'30d'   => array( '30daysAgo', 'today', 'Last 30 days' ),
	);
	if ( $range === 'custom' && ! empty( $_GET['start'] ) && ! empty( $_GET['end'] ) ) {
		$start = sanitize_text_field( $_GET['start'] );
		$end   = sanitize_text_field( $_GET['end'] );
	} else {
		if ( ! isset( $ranges[ $range ] ) ) {
			$range = '7d';
		}
		list( $start, $end ) = $ranges[ $range ];
	}

	echo '<form method="get" style="margin:1.5em 0;">';
	echo '<input type="hidden" name="page" value="jrsp-analytics">';
	echo '<select name="range" onchange="this.form.submit()">';
	foreach ( $ranges as $key => $def ) {
		echo '<option value="' . esc_attr( $key ) . '"' . selected( $range, $key, false ) . '>' . esc_html( $def[2] ) . '</option>';
	}
	echo '<option value="custom"' . selected( $range, 'custom', false ) . '>Custom range</option>';
	echo '</select> ';
	echo '<input type="date" name="start" value="' . esc_attr( $range === 'custom' ? $start : '' ) . '"> ';
	echo '<input type="date" name="end" value="' . esc_attr( $range === 'custom' ? $end : '' ) . '"> ';
	echo '<button type="submit" class="button">Apply</button>';
	echo '</form>';

	$rows = jrsp_ga4_run_report( $start, $end );

	if ( is_wp_error( $rows ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $rows->get_error_message() ) . '</p></div>';
		return;
	}

	// Totals per event, and per-label breakdown for events that carry one.
	$totals = array_fill_keys( JRSP_GA4_EVENTS, 0 );
	$by_label = array();
	foreach ( $rows as $row ) {
		$event_name = $row['dimensionValues'][0]['value'];
		$label      = $row['dimensionValues'][1]['value'];
		$count      = intval( $row['metricValues'][0]['value'] );

		if ( isset( $totals[ $event_name ] ) ) {
			$totals[ $event_name ] += $count;
		}
		if ( $label && $label !== '(not set)' ) {
			$by_label[ $event_name ][ $label ] = ( $by_label[ $event_name ][ $label ] ?? 0 ) + $count;
		}
	}

	$max_total = max( 1, max( $totals ) );
	$labels    = array(
		'reel_watch'             => 'Reel watches',
		'project_trailer_click'  => 'Project trailer plays',
		'project_view_click'     => 'Project view clicks',
		'cv_download_click'      => 'CV downloads',
	);

	echo '<h2>Totals</h2>';
	foreach ( $totals as $event => $count ) {
		$pct = round( $count / $max_total * 100 );
		echo '<div style="margin-bottom:12px;">';
		echo '<div style="display:flex;justify-content:space-between;max-width:500px;"><strong>' . esc_html( $labels[ $event ] ) . '</strong><span>' . intval( $count ) . '</span></div>';
		echo '<div style="background:#e2e4e7;max-width:500px;height:10px;border-radius:5px;overflow:hidden;"><div style="background:#2271b1;width:' . $pct . '%;height:100%;"></div></div>';
		echo '</div>';
	}

	foreach ( array( 'project_view_click', 'project_trailer_click' ) as $event ) {
		if ( empty( $by_label[ $event ] ) ) {
			continue;
		}
		arsort( $by_label[ $event ] );
		echo '<h2>' . esc_html( $labels[ $event ] ) . ' by project</h2>';
		echo '<table class="widefat striped" style="max-width:500px;"><thead><tr><th>Project</th><th>Clicks</th></tr></thead><tbody>';
		foreach ( $by_label[ $event ] as $label => $count ) {
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . intval( $count ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
