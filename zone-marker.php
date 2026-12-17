<?php
/*
* Plugin Name: Zone Marker
* Description: Highlight an area on a map and submit it. Ideal for marking out an area for drones to capture or land boundaries for legal or other purposes.
* Author: Andy Gilbert
* Text Domain: zone-marker
* Domain Path: /languages
* Version: 1.0.47
* Author URI: https://www.routetoweb.co.uk
* Plugin URI: https://www.routetoweb.co.uk/zone-marker
*/

namespace zonemarker;

define( 'GIL_ZM_PLUGIN_NAME', 'Zone Marker' );
define( 'GIL_ZM_PLUGIN_VERSION', '1.0.47' );

if( ! function_exists('is_plugin_active')) {
	require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
}

// Set the text domain for the languages. Also set Domain Path in the metadata
load_plugin_textdomain( 'zone-marker', false ,'zone-marker/languages' );



/*
* Activate
* Check for WordPress version
* Set the defaults in the options table
*/
if( !function_exists( 'gil_zm_plugin_install' ) ) {
	function gil_zm_plugin_install() {
		if ( version_compare( get_bloginfo( 'version' ), '4.5', '<' ) ) {
			deactivate_plugins( basename( __FILE__ ) ); // Deactivate our plugin
		}
		$opts = array(
			'gil_zm_google_key'  => '',
			'gil_zm_default_lat' => '51.503181',
			'gil_zm_default_lng' => '-0.119717',
		);
		add_option ( 'gil_zm_settings', $opts, '', '' );

		$opts = array(
			'gil_zm_heading'        => 'Draw your area',
			'gil_zm_intro'          => 'The map below helps you plot a detailed outline of the location you wish us to use. When you submit the form it will be emailed to us to ensure that we understand this and can formulate an accurate proposal.',
			'gil_zm_checkbox_1'     => 'Option 1',
			'gil_zm_checkbox_2'     => 'Option 2',
			'gil_zm_show_submitted' => ''
		);
		add_option ( 'gil_zm_layout', $opts, '', '' );
	}
}
register_activation_hook( __FILE__, 'zonemarker\gil_zm_plugin_install' );



if( !function_exists( 'gil_zm_plugin_uninstall' ) ) {
	function gil_zm_plugin_uninstall() {
		// Nothing to do
	}
}
register_deactivation_hook( __FILE__, 'zonemarker\gil_zm_plugin_uninstall' );



// Just in case another plugin has called this
if( !function_exists( 'gil_zm_scripts' ) ) {
	function gil_zm_scripts() {
		$options = (array) get_option( 'gil_zm_settings' );
		$gil_zm_google_key = isset( $options['gil_zm_google_key'] ) && is_string( $options['gil_zm_google_key'] ) ? $options['gil_zm_google_key'] : '';
		wp_enqueue_script( 'gil-zm-maps', 'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode( $gil_zm_google_key ) . '&libraries=geometry', array(), null, true );
		wp_enqueue_script( 'gil-zm-script', plugins_url( 'public/js/zone-marker.js', __FILE__ ), array( 'jquery', 'gil-zm-maps' ), GIL_ZM_PLUGIN_VERSION, true );
		if ( is_admin() ) {
			wp_enqueue_style( 'gil-zm-css', plugins_url( 'admin/css/zone-marker-admin.css', __FILE__ ) );
		}
		else{
			wp_enqueue_style( 'gil-zm-css', plugins_url( 'public/css/zone-marker.css', __FILE__ ) );
		}
	}
}
add_action( 'admin_init', 'zonemarker\gil_zm_scripts' );
add_action( 'gil_zm_load_scripts', 'zonemarker\gil_zm_scripts' );



/*
* accepts nothing
* Output the public page content
* returns nothing
*/
if( !function_exists( 'gil_zm_display_form' ) ) {
	function gil_zm_display_form(){
		$options = get_option( 'gil_zm_layout' );
		// Check that it is frontend and not backend
		$ret = 'ABC';
		if ( ! is_admin() || is_preview() ) {
			ob_start();
			?>
			<div id="siteLocator" class="gil-zm-wrapper">
				<h2><?php esc_html_e( $options['gil_zm_heading'], 'zone-marker' ) ?></h2>
				<p><?php esc_html_e( $options['gil_zm_intro'], 'zone-marker' ) ?></p>
				<!-- form -->
				<form id="gilZmDataCapture" action="<?php echo esc_url( $_SERVER['REQUEST_URI'] ) ?>" method="post">
					<?php wp_nonce_field( 'gil_zm_submit', 'gil-zm-nonce' ); ?>
					<div class="gil-zm-search">
						<p for="gilZmAddress"><?php esc_html_e( 'Please enter the address, town or postcode of the location that you wish to highlight', 'zone-marker' ) ?>.</p>

						<div>
							<input type="text" name="gil-zm-address" id="gilZmAddress" class="gil-zm-location gil-zm-search-control" placeholder="<?php esc_html_e( 'Address, town or postcode', 'zone-marker' ) ?>">
						</div>
						<div class="gil-zm-buttons">
							<button type="button" name="gil-zm-find-location" id="gilZmFindLocation" class="button gil-zm-search-control"><span class="gil-zm-search-icon" aria-hidden="true"><?php esc_html_e( 'Find location', 'zone-marker' ) ?></span></button>

							<button id="gilZmMyLocation" class="button gil-zm-search-control"><span class="gil-zm-location-icon" aria-hidden="true"><?php esc_html_e( 'Current Location', 'zone-marker' ) ?></span></button>

							<button id="gilZmReset" value="Reset" class="button gil-zm-search-control"><span class="gil-zm-reset-icon" aria-hidden="true"><?php esc_html_e( 'Reset Map', 'zone-marker' ) ?></span></button>
						</div>
					</div>

					<div id="gil-zm-google-map"></div>
					<div id="gil-zm-google-map-zone-area" class="gil-zm-google-map-zone-area"></div>

					<div class="gil-zm-data-capture">
						<p><?php esc_html_e( 'Create an area on the map by clicking on the map to create boundary points. These points can be dragged to improve the accuracy. To remove a point, click it', 'zone-marker' ) ?>.</p>

						<input type="hidden" id="gilZmGoogleMarkers" name="gil-zm-google-markers">
						<input type="hidden" id="gilZmGoogleMapUrl" name="gil-zm-google-map-url">
						<input type="hidden" id="gilZmGoogleMapZoneArea" name="gil-zm-google-map-zone-area">
						<input type="hidden" id="gilZmHref" name="gil-zm-href">

						<p><label>
						<?php esc_html_e( 'Site name', 'zone-marker' ) ?> <span class="asterisk">*</span>
						<input class="gil-zm-input" type="text" name="gil-zm-site-name" id="gilZmSiteName" required></label></p>
						<p><label>
						<?php esc_html_e( 'Brief description', 'zone-marker' ) ?>
						<textarea class="gil-zm-input" aria-gilZmFindLocation="false" name="gil-zm-description"></textarea>
						</label></p>

						<p><?php esc_html_e( 'Enquiry type', 'zone-marker' ) ?> <span class="asterisk">*</span></p>

						<section id="gil-zm-site-type-group">
							<?php if( isset( $options['gil_zm_checkbox_1'] ) && strlen( $options['gil_zm_checkbox_1'] ) > 0 ){ ?>
							<label><?php echo esc_html( $options['gil_zm_checkbox_1'] ) ?> <input type="checkbox" value="<?php echo esc_attr( $options['gil_zm_checkbox_1'] ) ?>" name="gil-zm-site-type[]" required></label>
							<?php }

							if( isset( $options['gil_zm_checkbox_2'] ) && strlen( $options['gil_zm_checkbox_2'] ) > 0 ){ ?>
							<label><?php echo esc_html( $options['gil_zm_checkbox_2'] ) ?> <input type="checkbox" value="<?php echo esc_attr( $options['gil_zm_checkbox_2'] ) ?>" name="gil-zm-site-type[]" required></label>
							<?php } ?>
						</section>
						<p><label>
							<?php esc_html_e( 'Your email address', 'zone-marker' ) ?> <span class="asterisk">*</span>
							<input type="email" name="gil-zm-email-address" id="gilZmEmailAddress" class="wpcf7-form-control wpcf7-text gil-zm-input" placeholder="abc@example.com" required>
						</label></p>

						<p><label>
							<?php esc_html_e( 'Your name', 'zone-marker' ) ?> <span class="asterisk">*</span>
							<input type="text" name="gil-zm-person-name" id="gilZmPersonName" class="wpcf7-form-control wpcf7-text gil-zm-input" placeholder="<?php esc_html_e( 'First and last name', 'zone-marker' ) ?>" required>
						</label></p>

						<div class="gil-zm-honeypot" aria-hidden="true">
							<label for="gilZmWebsite"><?php esc_html_e( 'Leave this field empty', 'zone-marker' ) ?></label>
							<input type="text" name="gil-zm-website" id="gilZmWebsite" tabindex="-1" autocomplete="off">
						</div>

						<p><input type="submit" value="<?php esc_html_e( 'Submit', 'zone-marker' ) ?>" name="gil-zm-submit" id="gilZmSubmit" class="button"></p>
					</div>
				</form>
			</div>
			<?php
			$ret = ob_get_contents();
			ob_end_clean();
		}
		return $ret;
	} //gil_zm_display_form()
} // end if
add_filter('gil_zm_display_form_action', 'zonemarker\gil_zm_display_form');



/*
* Accepts nothing
* The controller
* Sets the localized variable to pass data to the JavaScript
* Calls the page output using the shortcode: [zone-marker]
* Calls the emailer
* Returns nothing
*/
if( !function_exists( 'gil_zm_map_area' ) ) {
	function gil_zm_map_area(){
		do_action( 'gil_zm_load_scripts' );
		$settings_options = (array) get_option( 'gil_zm_settings' );
		$layout_options   = (array) get_option( 'gil_zm_layout' );
		// localize the JavaScript
		wp_localize_script( 'gil-zm-script', 'gilZmLocalized', array(
			'googleMarker' => plugins_url('public/images/marker.png', __FILE__ ),
			'googleKey'    => isset( $settings_options['gil_zm_google_key'] ) ? $settings_options['gil_zm_google_key'] : '',
			'defaultLat'   => isset( $settings_options['gil_zm_default_lat'] ) ? $settings_options['gil_zm_default_lat'] : '51.503181',
			'defaultLng'   => isset( $settings_options['gil_zm_default_lng'] ) ? $settings_options['gil_zm_default_lng'] : '-0.119717',
			'heading'      => isset( $layout_options['gil_zm_heading'] ) ? $layout_options['gil_zm_heading'] : '',
			'intro'        => isset( $layout_options['gil_zm_intro'] ) ? $layout_options['gil_zm_intro'] : '',
		) );

		if ( isset( $_POST['gil-zm-submit'] ) ) {
			return apply_filters( 'gil_zm_deliver_mail_action','' );
		}
		else{
			return apply_filters('gil_zm_display_form_action','');
		}
	}
}
add_shortcode('zonemarker','zonemarker\gil_zm_map_area');



/*
* Uses the POST vars from the form
* Sends the mail from the public form
* Echos a sussess or failure message
* retruns nothing
*/
if( !function_exists( 'gil_zm_deliver_mail' ) ) {
	function gil_zm_deliver_mail() {
		if ( ! isset( $_POST['gil-zm-submit'] ) ) {
			return '';
		}

		$posted = wp_unslash( $_POST );
		$error  = '<p>' . esc_html__( 'Please check the form and try again.', 'zone-marker' ) . '</p>';
		$nonce  = isset( $posted['gil-zm-nonce'] ) && is_string( $posted['gil-zm-nonce'] ) ? $posted['gil-zm-nonce'] : '';

		if ( ! wp_verify_nonce( $nonce, 'gil_zm_submit' ) ) {
			return $error;
		}

		if ( ! isset( $posted['gil-zm-website'] ) || ! is_string( $posted['gil-zm-website'] ) || '' !== trim( $posted['gil-zm-website'] ) ) {
			return $error;
		}

		$required_fields = array(
			'gil-zm-person-name',
			'gil-zm-email-address',
			'gil-zm-site-name',
			'gil-zm-google-markers',
			'gil-zm-google-map-zone-area',
		);

		foreach ( $required_fields as $field ) {
			if ( ! isset( $posted[ $field ] ) || ! is_string( $posted[ $field ] ) ) {
				return $error;
			}
		}

		$name        = sanitize_text_field( $posted['gil-zm-person-name'] );
		$email       = sanitize_email( $posted['gil-zm-email-address'] );
		$site_name   = sanitize_text_field( $posted['gil-zm-site-name'] );
		$address     = isset( $posted['gil-zm-address'] ) && is_string( $posted['gil-zm-address'] ) ? sanitize_text_field( $posted['gil-zm-address'] ) : '';
		$description = isset( $posted['gil-zm-description'] ) && is_string( $posted['gil-zm-description'] ) ? sanitize_textarea_field( $posted['gil-zm-description'] ) : '';

		if ( '' === $name || strlen( $name ) > 150 || '' === $site_name || strlen( $site_name ) > 150 || ! is_email( $email ) || strlen( $email ) > 254 || strlen( $address ) > 500 || strlen( $description ) > 4000 ) {
			return $error;
		}

		$layout_options  = (array) get_option( 'gil_zm_layout' );
		$allowed_types   = array();
		$submitted_types = array();

		foreach ( array( 'gil_zm_checkbox_1', 'gil_zm_checkbox_2' ) as $option_key ) {
			if ( isset( $layout_options[ $option_key ] ) && is_string( $layout_options[ $option_key ] ) && '' !== $layout_options[ $option_key ] ) {
				$allowed_types[] = sanitize_text_field( $layout_options[ $option_key ] );
			}
		}

		if ( empty( $posted['gil-zm-site-type'] ) || ! is_array( $posted['gil-zm-site-type'] ) || count( $posted['gil-zm-site-type'] ) > 2 ) {
			return $error;
		}

		foreach ( $posted['gil-zm-site-type'] as $site_type ) {
			if ( ! is_string( $site_type ) ) {
				return $error;
			}

			$site_type = sanitize_text_field( $site_type );
			if ( ! in_array( $site_type, $allowed_types, true ) ) {
				return $error;
			}
			$submitted_types[] = $site_type;
		}

		$submitted_types = array_values( array_unique( $submitted_types ) );
		$raw_coords      = $posted['gil-zm-google-markers'];
		if ( strlen( $raw_coords ) > 15000 ) {
			return $error;
		}

		$coordinate_pairs = explode( '|', $raw_coords );
		if ( count( $coordinate_pairs ) < 3 || count( $coordinate_pairs ) > 100 ) {
			return $error;
		}

		$formatted_coords = array();
		$p_coords         = '';
		foreach ( $coordinate_pairs as $index => $coordinate_pair ) {
			$coordinate = explode( ',', $coordinate_pair );
			if ( 2 !== count( $coordinate ) || ! is_numeric( trim( $coordinate[0] ) ) || ! is_numeric( trim( $coordinate[1] ) ) ) {
				return $error;
			}

			$latitude  = (float) trim( $coordinate[0] );
			$longitude = (float) trim( $coordinate[1] );
			if ( ! is_finite( $latitude ) || ! is_finite( $longitude ) || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180 ) {
				return $error;
			}

			$formatted_pair    = number_format( $latitude, 9, '.', '' ) . ',' . number_format( $longitude, 9, '.', '' );
			$formatted_coords[] = $formatted_pair;
			$p_coords .= 'P' . ( $index + 1 ) . ': ' . esc_html( $formatted_pair ) . '<br>';
		}

		$settings_options = (array) get_option( 'gil_zm_settings' );
		$google_key = isset( $settings_options['gil_zm_google_key'] ) && is_string( $settings_options['gil_zm_google_key'] ) ? $settings_options['gil_zm_google_key'] : '';
		$map_path   = 'color:0x00FF00FF|fillcolor:0x00FF0033|weight:3|' . implode( '|', $formatted_coords ) . '|' . $formatted_coords[0];
		$map_url    = add_query_arg(
			array(
				'path'    => $map_path,
				'size'    => '640x500',
				'maptype' => 'hybrid',
				'key'     => $google_key,
			),
			'https://maps.googleapis.com/maps/api/staticmap'
		);

		$map_href = '';
		if ( isset( $posted['gil-zm-href'] ) && is_string( $posted['gil-zm-href'] ) && '' !== trim( $posted['gil-zm-href'] ) ) {
			if ( strlen( $posted['gil-zm-href'] ) > 2048 ) {
				return $error;
			}

			$map_href       = esc_url_raw( $posted['gil-zm-href'], array( 'https' ) );
			$map_href_parts = wp_parse_url( $map_href );
			$map_href_host  = is_array( $map_href_parts ) && isset( $map_href_parts['host'] ) ? strtolower( $map_href_parts['host'] ) : '';
			$map_href_path  = is_array( $map_href_parts ) && isset( $map_href_parts['path'] ) ? $map_href_parts['path'] : '';

			if ( ! $map_href || ! in_array( $map_href_host, array( 'google.com', 'www.google.com' ), true ) || 0 !== strpos( $map_href_path, '/maps/' ) ) {
				return $error;
			}
		}

		$area = trim( $posted['gil-zm-google-map-zone-area'] );
		if ( ! is_numeric( $area ) || ! is_finite( (float) $area ) || (float) $area < 0 || (float) $area > 510065621724000 ) {
			return $error;
		}

		$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
		if ( ! filter_var( $remote_addr, FILTER_VALIDATE_IP ) ) {
			return '<p>' . esc_html__( 'Unable to verify your submission. Please try again later.', 'zone-marker' ) . '</p>';
		}

		if ( gil_zm_rate_limit_exceeded( $remote_addr ) ) {
			return '<p>' . esc_html__( 'Too many submissions. Please try again later.', 'zone-marker' ) . '</p>';
		}

		$msg        = '<div style="font-family: sans-serif">';
		$msg       .= '<p><strong>' . esc_html__( 'Name', 'zone-marker' ) . ':</strong> ' . esc_html( $name ) . '</p>';
		$msg       .= '<p><strong>' . esc_html__( 'Email', 'zone-marker' ) . ':</strong> ' . esc_html( $email ) . '</p>';
		$msg       .= '<p><strong>' . esc_html__( 'Site name', 'zone-marker' ) . ':</strong> ' . esc_html( $site_name ) . '</p>';
		$msg       .= '<p><img src="' . esc_url( $map_url ) . '" alt=""></p>';
		if ( $map_href ) {
			$msg .= '<p><strong>' . esc_html__( 'Link', 'zone-marker' ) . ':</strong> <a href="' . esc_url( $map_href ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $map_href ) . '</a></p>';
		}
		$msg .= '<p><strong>' . esc_html__( 'Search Address', 'zone-marker' ) . ':</strong> ' . esc_html( $address ) . '</p>';
		$msg .= '<p><strong>' . esc_html__( 'Description', 'zone-marker' ) . ':</strong> ' . esc_html( $description ) . '</p>';
		$msg .= '<p><strong>' . esc_html__( 'Project type', 'zone-marker' ) . ':</strong> ' . esc_html( implode( ', ', $submitted_types ) ) . '</p>';
		$msg .= '<p><strong>' . esc_html__( 'Latitude, longitude', 'zone-marker' ) . ':</strong><br>' . $p_coords . '</p>';
		if ( (float) $area > 0 ) {
			$msg .= '<p><strong>' . esc_html__( 'Area', 'zone-marker' ) . ':</strong> ' . number_format_i18n( (float) $area, 0 ) . 'm<sup>2</sup></p>';
		}
		$msg .= '</div>';

		$subject = GIL_ZM_PLUGIN_NAME . ' Enquiry | ' . $site_name;
		$referer = wp_get_referer();
		$email_only_msg = '<div style="font-family: sans-serif">';
		if ( $referer ) {
			$email_only_msg .= '<p><strong>Submitting URL:</strong> ' . esc_html( $referer ) . '</p>';
		}
		$email_only_msg .= '</div>';
		$message = $msg . $email_only_msg;

		$to      = get_option( 'admin_email' );
		$headers = array(
			'From: ' . $name . ' <' . $email . '>',
			'Content-Type: text/html; charset=UTF-8',
			'Reply-To: ' . $name . ' <' . $email . '>',
		);

		if ( wp_mail( $to, $subject, $message, $headers ) ) {
			$ret     = '';
			$options = (array) get_option( 'gil_zm_layout' );
			if ( ! empty( $options['gil_zm_show_submitted'] ) ) {
				$ret .= '<div style="font-size: smaller;">' . $msg . '</div>';
			}
			$ret .= '<p>' . esc_html__( 'Thanks for contacting us, expect a response soon', 'zone-marker' ) . '</p>';
			$ret .= '<p><a href="#" onclick="javascript:window.history.back();">' . esc_html__( 'Back to the map', 'zone-marker' ) . '</a></p>';
			return $ret;
		}

		return esc_html__( 'An unexpected error occurred', 'zone-marker' );
	}
}
add_filter( 'gil_zm_deliver_mail_action', 'zonemarker\gil_zm_deliver_mail' );

if ( ! function_exists( 'gil_zm_rate_limit_exceeded' ) ) {
	function gil_zm_rate_limit_exceeded( $remote_addr ) {
		$transient_key = 'gil_zm_submit_' . hash_hmac( 'sha256', $remote_addr, wp_salt( 'auth' ) );
		$submissions   = (int) get_transient( $transient_key );
		if ( $submissions >= 5 ) {
			return true;
		}

		set_transient( $transient_key, $submissions + 1, 15 * MINUTE_IN_SECONDS );
		return false;
	}
}



/* ***************************** Admin Section ****************************** */
if ( is_admin() ) {
	// we are in admin mode
	require_once( dirname( __FILE__ ) . '/admin/zone-marker-admin.php' );
}
?>