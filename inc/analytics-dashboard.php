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
 * Runs a raw GA4 runReport request body against the Data API. $body is the full
 * runReport JSON payload (dateRanges/dimensions/metrics/etc.) — the 3 report
 * functions below build that payload for each specific view this page shows.
 */
function jrsp_ga4_query( $body ) {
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
		'body'    => wp_json_encode( $body ),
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

/** Top pages by views — the plain "pages and screens" view, no event filter. */
function jrsp_ga4_pageviews_report( $start, $end ) {
	return jrsp_ga4_query( array(
		'dateRanges' => array( array( 'startDate' => $start, 'endDate' => $end ) ),
		'dimensions' => array( array( 'name' => 'pagePath' ) ),
		'metrics'    => array( array( 'name' => 'screenPageViews' ) ),
		'orderBys'   => array( array( 'metric' => array( 'metricName' => 'screenPageViews' ), 'desc' => true ) ),
		'limit'      => 15,
	) );
}

/** Per-day counts for the given events — used to draw the reel-watch/CV-download line charts. */
function jrsp_ga4_events_timeseries( $start, $end, $events ) {
	return jrsp_ga4_query( array(
		'dateRanges'      => array( array( 'startDate' => $start, 'endDate' => $end ) ),
		'dimensions'      => array( array( 'name' => 'date' ), array( 'name' => 'eventName' ) ),
		'metrics'         => array( array( 'name' => 'eventCount' ) ),
		'dimensionFilter' => array(
			'filter' => array(
				'fieldName'    => 'eventName',
				'inListFilter' => array( 'values' => $events ),
			),
		),
		'orderBys' => array( array( 'dimension' => array( 'dimensionName' => 'date' ) ) ),
		'limit'    => 1000,
	) );
}

/** Counts for the given events, broken down by the "label" custom dimension (project name). */
function jrsp_ga4_events_by_label( $start, $end, $events ) {
	return jrsp_ga4_query( array(
		'dateRanges'      => array( array( 'startDate' => $start, 'endDate' => $end ) ),
		'dimensions'      => array( array( 'name' => 'eventName' ), array( 'name' => 'customEvent:label' ) ),
		'metrics'         => array( array( 'name' => 'eventCount' ) ),
		'dimensionFilter' => array(
			'filter' => array(
				'fieldName'    => 'eventName',
				'inListFilter' => array( 'values' => $events ),
			),
		),
		'limit' => 1000,
	) );
}

/** Fills in zero-count days so the line chart is continuous, not just the days GA4 returned. */
function jrsp_fill_date_series( $counts_by_date, DateTime $start_date, DateTime $end_date ) {
	$series = array();
	$cursor = clone $start_date;
	while ( $cursor <= $end_date ) {
		$series[ $cursor->format( 'Ymd' ) ] = $counts_by_date[ $cursor->format( 'Ymd' ) ] ?? 0;
		$cursor->modify( '+1 day' );
	}
	return $series;
}

/** A plain SVG line chart — no JS, just a polyline over a zero-filled day-by-day series. */
function jrsp_render_line_chart( $series, $width = 560, $height = 100 ) {
	$values = array_values( $series );
	if ( count( $values ) < 2 ) {
		echo '<p style="color:#777;">Not enough data yet to chart.</p>';
		return;
	}

	$max    = max( 1, max( $values ) );
	$pad    = 4;
	$count  = count( $values );
	$points = array();
	foreach ( $values as $i => $v ) {
		$x        = $pad + ( $i / ( $count - 1 ) ) * ( $width - 2 * $pad );
		$y        = $height - $pad - ( $v / $max ) * ( $height - 2 * $pad );
		$points[] = round( $x, 1 ) . ',' . round( $y, 1 );
	}

	$dates = array_keys( $series );
	$first = DateTime::createFromFormat( 'Ymd', $dates[0] )->format( 'M j' );
	$last  = DateTime::createFromFormat( 'Ymd', end( $dates ) )->format( 'M j' );

	echo '<svg viewBox="0 0 ' . $width . ' ' . $height . '" width="100%" height="' . $height . '" style="display:block;background:#fff;border:1px solid #dcdcde;border-radius:4px;">';
	echo '<polyline fill="none" stroke="#2271b1" stroke-width="2" points="' . esc_attr( implode( ' ', $points ) ) . '" />';
	echo '</svg>';
	echo '<div style="display:flex;justify-content:space-between;font-size:12px;color:#777;"><span>' . esc_html( $first ) . '</span><span>' . esc_html( $last ) . '</span></div>';
}

/** A horizontal bar list — $items is an array of [label, count] pairs, already sorted. */
function jrsp_render_bar_list( $items ) {
	$max = max( 1, max( array_column( $items, 1 ) ) );
	foreach ( $items as list( $label, $count ) ) {
		$pct = round( $count / $max * 100 );
		echo '<div style="margin-bottom:10px;">';
		echo '<div style="display:flex;justify-content:space-between;font-size:13px;"><span>' . esc_html( $label ) . '</span><span>' . intval( $count ) . '</span></div>';
		echo '<div style="background:#e2e4e7;height:8px;border-radius:4px;overflow:hidden;"><div style="background:#2271b1;width:' . $pct . '%;height:100%;"></div></div>';
		echo '</div>';
	}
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
	// --- date range: resolve to real PHP dates, not just GA4's relative strings,
	// so the line charts can be zero-filled day by day. ---
	$range = sanitize_text_field( $_GET['range'] ?? '7d' );
	$today = new DateTime( 'today', wp_timezone() );
	$start_date = $end_date = null;

	if ( $range === 'today' ) {
		$start_date = clone $today;
		$end_date   = clone $today;
	} elseif ( $range === '30d' ) {
		$start_date = ( clone $today )->modify( '-29 days' );
		$end_date   = clone $today;
	} elseif ( $range === 'custom' && ! empty( $_GET['start'] ) && ! empty( $_GET['end'] ) ) {
		$start_date = DateTime::createFromFormat( 'Y-m-d', sanitize_text_field( $_GET['start'] ) );
		$end_date   = DateTime::createFromFormat( 'Y-m-d', sanitize_text_field( $_GET['end'] ) );
	}

	if ( ! $start_date || ! $end_date ) {
		$range      = '7d';
		$start_date = ( clone $today )->modify( '-6 days' );
		$end_date   = clone $today;
	}

	$start = $start_date->format( 'Y-m-d' );
	$end   = $end_date->format( 'Y-m-d' );

	echo '<form method="get" style="margin:1.5em 0;">';
	echo '<input type="hidden" name="page" value="jrsp-analytics">';
	echo '<select name="range" onchange="this.form.submit()">';
	foreach ( array( 'today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days' ) as $key => $text ) {
		echo '<option value="' . esc_attr( $key ) . '"' . selected( $range, $key, false ) . '>' . esc_html( $text ) . '</option>';
	}
	echo '<option value="custom"' . selected( $range, 'custom', false ) . '>Custom range</option>';
	echo '</select> ';
	echo '<input type="date" name="start" value="' . esc_attr( $range === 'custom' ? $start : '' ) . '"> ';
	echo '<input type="date" name="end" value="' . esc_attr( $range === 'custom' ? $end : '' ) . '"> ';
	echo '<button type="submit" class="button">Apply</button>';
	echo '</form>';

	$labels = array(
		'reel_watch'            => 'Reel watches',
		'project_trailer_click' => 'Project trailer plays',
		'project_view_click'    => 'Project view clicks',
		'cv_download_click'     => 'CV downloads',
	);

	echo '<style>
		.jrsp-grid { display: grid; grid-template-columns: repeat(2, minmax(280px, 1fr)); gap: 20px; margin-top: 10px; }
		.jrsp-grid .jrsp-full { grid-column: 1 / -1; }
		.jrsp-card { background: #fff; border: 1px solid #dcdcde; border-radius: 6px; padding: 16px 20px 20px; }
		.jrsp-card h2 { margin: 0 0 14px; font-size: 14px; text-transform: uppercase; letter-spacing: .03em; color: #50575e; }
		@media (max-width: 900px) { .jrsp-grid { grid-template-columns: 1fr; } }
	</style>';
	echo '<div class="jrsp-grid">';

	// --- 1. Page visits by page — plain GA4 "pages and screens" view, bar chart. ---
	echo '<div class="jrsp-card jrsp-full"><h2>Page visits</h2>';
	$pv_rows = jrsp_ga4_pageviews_report( $start, $end );
	if ( is_wp_error( $pv_rows ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $pv_rows->get_error_message() ) . '</p></div>';
	} elseif ( empty( $pv_rows ) ) {
		echo '<p style="color:#777;">No page visit data yet for this range.</p>';
	} else {
		$items = array();
		foreach ( $pv_rows as $row ) {
			$items[] = array( $row['dimensionValues'][0]['value'], intval( $row['metricValues'][0]['value'] ) );
		}
		jrsp_render_bar_list( $items );
	}
	echo '</div>';

	// --- 2 & 3. Reel watches and CV downloads: a number, not a bar, plus a trend line. ---
	$ts_rows         = jrsp_ga4_events_timeseries( $start, $end, array( 'reel_watch', 'cv_download_click' ) );
	$series_by_event = array( 'reel_watch' => array(), 'cv_download_click' => array() );
	if ( ! is_wp_error( $ts_rows ) ) {
		foreach ( $ts_rows as $row ) {
			$date  = $row['dimensionValues'][0]['value'];
			$event = $row['dimensionValues'][1]['value'];
			if ( isset( $series_by_event[ $event ] ) ) {
				$series_by_event[ $event ][ $date ] = intval( $row['metricValues'][0]['value'] );
			}
		}
	}

	foreach ( array( 'reel_watch', 'cv_download_click' ) as $event ) {
		echo '<div class="jrsp-card"><h2>' . esc_html( $labels[ $event ] ) . '</h2>';
		if ( is_wp_error( $ts_rows ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $ts_rows->get_error_message() ) . '</p></div>';
		} else {
			$series = jrsp_fill_date_series( $series_by_event[ $event ], $start_date, $end_date );
			echo '<p style="font-size:28px;font-weight:600;margin:0 0 8px;">' . intval( array_sum( $series ) ) . '</p>';
			jrsp_render_line_chart( $series );
		}
		echo '</div>';
	}

	// --- 4. Project view clicks & trailer plays: total, broken down by project. ---
	$label_rows     = jrsp_ga4_events_by_label( $start, $end, array( 'project_view_click', 'project_trailer_click' ) );
	$by_event_label = array();
	$totals         = array( 'project_view_click' => 0, 'project_trailer_click' => 0 );
	if ( ! is_wp_error( $label_rows ) ) {
		foreach ( $label_rows as $row ) {
			$event = $row['dimensionValues'][0]['value'];
			$label = $row['dimensionValues'][1]['value'];
			$count = intval( $row['metricValues'][0]['value'] );
			if ( isset( $totals[ $event ] ) ) {
				$totals[ $event ] += $count;
				if ( $label && $label !== '(not set)' ) {
					$by_event_label[ $event ][ $label ] = $count;
				}
			}
		}
	}

	foreach ( array( 'project_view_click', 'project_trailer_click' ) as $event ) {
		echo '<div class="jrsp-card"><h2>' . esc_html( $labels[ $event ] ) . ' — ' . intval( $totals[ $event ] ) . ' total</h2>';
		if ( is_wp_error( $label_rows ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $label_rows->get_error_message() ) . '</p></div>';
		} elseif ( empty( $by_event_label[ $event ] ) ) {
			echo '<p style="color:#777;">No per-project data yet.</p>';
		} else {
			arsort( $by_event_label[ $event ] );
			$items = array();
			foreach ( $by_event_label[ $event ] as $label => $count ) {
				$items[] = array( $label, $count );
			}
			jrsp_render_bar_list( $items );
		}
		echo '</div>';
	}

	echo '</div>'; // .jrsp-grid
}
