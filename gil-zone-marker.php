<?php
/*
* Plugin Name: Zone Marker
* Description: Highlight an area on a map and submit it. Ideal for marking out an area for drones to capture or land boundaries for legal or other purposes.
* Author: Andy Gilbert
* Text Domain: zone-marker
* Domain Path: /languages
* Version: 1.0.0
* Author URI: http://www.routetoweb.co.uk
* Plugin URI: http://www.routetoweb.co.uk/wordpress-plugins/zone-marker
*/

define( 'GIL_ZM_PLUGIN_NAME', 'Zone Marker' );
define( 'GIL_ZM_PLUGIN_VERSION', '1.0.0' );

if( ! function_exists('is_plugin_active')) {
	require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
}

// Set the text domain for the languages. Also set Domain Path in the metadata
load_plugin_textdomain( 'gil-zone-marker', false ,'gil-zone-marker/languages' );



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
register_activation_hook( __FILE__, 'gil_zm_plugin_install' );



if( !function_exists( 'gil_zm_plugin_uninstall' ) ) {
	function gil_zm_plugin_uninstall() {
		// Nothing to do
	}
}
register_deactivation_hook( __FILE__, 'gil_zm_plugin_uninstall' );



// Just in case another plugin has called this
if( !function_exists( 'gil_zm_scripts' ) ) {
	function gil_zm_scripts() {
		$options = get_option( 'gil_zm_settings' );
		$gil_zm_google_key = isset( $options['gil_zm_google_key'] ) ? $options['gil_zm_google_key'] : '';
		wp_enqueue_script( 'gil-zm-maps', '//maps.googleapis.com/maps/api/js?key=' . $gil_zm_google_key );
		wp_enqueue_script('gil-zm-script', plugins_url( 'public/js/gil-zone-marker.js', __FILE__ ), array( 'jquery' ), GIL_ZM_PLUGIN_VERSION, true);
		if ( is_admin() ) {
			wp_enqueue_style( 'gil-zm-css', plugins_url( 'admin/css/gil-zone-marker-admin.css', __FILE__ ) );
		}
		else{
			wp_enqueue_style( 'gil-zm-css', plugins_url( 'public/css/gil-zone-marker.css', __FILE__ ) );
		}
	}
}
add_action( 'init', 'gil_zm_scripts');



/*
* accepts nothing
* Output the public page content
* returns nothing
*/
if( !function_exists( 'gil_zm_display_form' ) ) {
	function gil_zm_display_form(){
		$options = get_option( 'gil_zm_layout' );
		ob_start();
		?>
		<div id="siteLocator" class="gil-zm-wrapper">
			<h2><?php esc_html_e( $options['gil_zm_heading'] ) ?></h2>
			<p><?php esc_html_e( $options['gil_zm_intro'] ) ?></p>
			<!-- Error! form -->
			<form action="<?php echo esc_url( $_SERVER['REQUEST_URI'] ) ?>" method="post">
				<div class="gil-zm-search">
					<label for="gilZmAddress"><?php esc_html_e( 'Please enter the address, town or postcode of the location that you wish to highlight', 'gil-zone-marker' ) ?></label>

					<div>
						<input type="text" name="gil-zm-address" id="gilZmAddress" class="gil-zm-location gil-zm-search-control" placeholder="<?php esc_html_e( 'Address, town or postcode', 'gil-zone-marker' ) ?>">

						<button type="button" name="gil-zm-find-location" id="gilZmFindLocation" class="button gil-zm-search-control"><span class="gil-zm-search-icon" aria-hidden="true"><?php esc_html_e( 'Find location', 'gil-zone-marker' ) ?></span></button>

						<button id="gilZmMyLocation" class="button gil-zm-search-control"><span class="gil-zm-location-icon" aria-hidden="true"><?php esc_html_e( 'Current Location', 'gil-zone-marker' ) ?></span></button>

						<button id="gilZmReset" value="Reset" class="button gil-zm-search-control"><span class="gil-zm-reset-icon" aria-hidden="true"><?php esc_html_e( 'Reset Map', 'gil-zone-marker' ) ?></span></button>
					</div>
				</div>

				<div id="gil-zm-google-map"></div>

				<div class="gil-zm-data-capture">
					<p><?php esc_html_e( 'Create an area on the map by clicking on the map to create boundary points. These points can be dragged to improve the accuracy. To remove a point, click it', 'gil-zone-marker' ) ?>.</p>

					<input type="hidden" id="gilZmGoogleMarkers" name="gil-zm-google-markers">
					<input type="hidden" id="gilZmGoogleMapUrl" name="gil-zm-google-map-url">

					<!-- <a href="" id="gilZmLink" name="gil-zm-link" target="_blank"><?php esc_html_e( 'Link', 'gil-zone-marker' ) ?></a> -->

					<p><label>
					<?php esc_html_e( 'Site name (required)', 'gil-zone-marker' ) ?>
					<input class="gil-zm-input" type="text" name="gil-zm-site-name" id="gilZmSiteName" required></label></p>
					<p><label>
					<?php esc_html_e( 'Brief description', 'gil-zone-marker' ) ?>
					<textarea class="gil-zm-input" aria-gilZmFindLocation="false" name="gil-zm-description" required></textarea>
					</label></p>

					<p><?php esc_html_e( 'Enquiry type', 'gil-zone-marker' ) ?></p>

					<p id="gil-zm-site-type-group">
						<?php if( isset( $options['gil_zm_checkbox_1'] ) && strlen( $options['gil_zm_checkbox_1'] ) > 0 ){ ?>
						<label><?php echo esc_html( $options['gil_zm_checkbox_1'] ) ?> <input type="checkbox" value="<?php echo esc_attr( $options['gil_zm_checkbox_1'] ) ?>" name="gil-zm-site-type[]" required></label>
						<?php }

						if( isset( $options['gil_zm_checkbox_2'] ) && strlen( $options['gil_zm_checkbox_2'] ) > 0 ){ ?>
						<label><?php echo esc_html( $options['gil_zm_checkbox_2'] ) ?> <input type="checkbox" value="<?php echo esc_attr( $options['gil_zm_checkbox_2'] ) ?>" name="gil-zm-site-type[]" required></label>
						<?php } ?>
					</p>
					<p><label>
						<?php esc_html_e( 'Your email address', 'gil-zone-marker' ) ?>
						<input type="email" name="gil-zm-email-address" id="gilZmEmailAddress" class="wpcf7-form-control wpcf7-text gil-zm-input" placeholder="abc@example.com" required>
					</label></p>

					<p><label>
						<?php esc_html_e( 'Your name', 'gil-zone-marker' ) ?>
						<input type="text" name="gil-zm-person-name" id="gilZmPersonName" class="wpcf7-form-control wpcf7-text gil-zm-input" placeholder="<?php esc_html_e( 'First and last name', 'gil-zone-marker' ) ?>" required>
					</label></p>

					<p><input type="submit" value="<?php esc_html_e( 'Submit', 'gil-zone-marker' ) ?>" name="gil-zm-submit" class="button"></p>
				</div>
			</form>
		</div>
		<?php ob_flush();

	} //gil_zm_display_form()
}
add_action('gil_zm_display_form_action', 'gil_zm_display_form');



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
		$settings_options = (array) get_option( 'gil_zm_settings' );
		$layout_options   = (array) get_option( 'gil_zm_layout' );
		// localize the JavaScript
		wp_localize_script( 'gil-zm-script', 'gilZmLocalized', array(
			'googleMarker' => plugins_url('public/images/marker.png',__FILE__),
			'googleKey'    => $settings_options['gil_zm_google_key'],
			'defaultLat'   => $settings_options['gil_zm_default_lat'],
			'defaultLng'   => $settings_options['gil_zm_default_lng'],
			'heading'      => $layout_options['gil_zm_heading'],
			'intro'        => $layout_options['gil_zm_intro'],
		) );

		$action = empty( $_REQUEST['gil-zm-site-name'] ) ? '' : $_REQUEST['gil-zm-site-name'];

		if ( ! empty( $action ) ) {
			do_action( 'gil_zm_deliver_mail_action' );
		}
		else{
			do_action('gil_zm_display_form_action', 'gil_zm_display_form');
		}
	}
}
add_shortcode('zonemarker','gil_zm_map_area');



/*
* Uses the POST vars from the form
* Sends the mail from the public form
* Echos a sussess or failure message
* retruns nothing
*/
if( !function_exists( 'gil_zm_deliver_mail' ) ) {
	function gil_zm_deliver_mail() {
		// if the submit button is clicked, send the email
		if ( isset( $_POST['gil-zm-submit'] ) ) {
			$name      = stripslashes( sanitize_text_field( $_POST["gil-zm-person-name"] ) );
			$email     = sanitize_email( $_POST["gil-zm-email-address"] );
			$site_name = stripslashes( sanitize_text_field( $_POST["gil-zm-site-name"] ) );
			$map_url   = esc_url( $_POST["gil-zm-google-map-url"] );

			$msg       = '<div style="font-family: sans-serif">';

			$msg      .= '<p><strong>' . esc_html__( 'Name', 'gil-zone-marker' ) . ':</strong> ' . $name . '</p>';
			$msg      .= '<p><strong>' . esc_html__( 'Email', 'gil-zone-marker' ) . ':</strong> ' . $email . '</p>';
			$msg      .= '<p><strong>' . esc_html__( 'Site name', 'gil-zone-marker' ) . ':</strong> ' . $site_name  . '</p>';
			$msg      .= '<p><img src="' . $map_url . '"></p>';
			$msg      .= '<p><strong>' . esc_html__( 'Search Address', 'gil-zone-marker' ) . ':</strong> ' . esc_html( $_POST["gil-zm-address"] ) . '</p>';
			$msg      .= '<p><strong>' . esc_html__( 'Description', 'gil-zone-marker' ) . ':</strong> ' . esc_html( $_POST["gil-zm-description"] ) . '</p>';
			$msg      .= '<p><strong>' . esc_html__( 'Project type', 'gil-zone-marker' ) . ':</strong> ' . esc_html( implode( ', ', $_POST["gil-zm-site-type"] ) ) . '</p>';

			$msg      .= '</div>';
			// sanitize form values
			//$name    = sanitize_text_field( $_POST["gil-zm-person-name"] );
			//$email   = sanitize_email( $_POST["gil-zm-email-address"] );
			$subject = GIL_ZM_PLUGIN_NAME . ' Enquiry | ' . $site_name;
			$message = $msg;

			// get the blog administrator's email address
			$to      = get_option( 'admin_email' );
			$headers = array(
				'From: ' . $name . ' <' . $email . '>',
				'Content-Type: text/html; charset=UTF-8',
				'Reply-To: ' . $name . '<' . $email . '>',
			);

			// If email has been process for sending, display a success message
			if ( wp_mail( $to, $subject, $message, $headers ) ) {
				$options = (array) get_option( 'gil_zm_layout' );
				echo $options['gil_zm_show_submitted'] ? '<div style="font-size: smaller;">' . $msg . '</div>' : ''; ?>
				<p><?php esc_html_e( 'Thanks for contacting us, expect a response soon', 'gil-zone-marker' ) ?>.</p>
				<p><a href="#" onclick="javascript:window.history.back();"><?php esc_html_e( 'Back to the map', 'gil-zone-marker' ) ?></a></p>
				<?php
				} else {
				esc_html_e( 'An unexpected error occurred', 'gil-zone-marker' );
			}
		}
	}
}
add_action( 'gil_zm_deliver_mail_action', 'gil_zm_deliver_mail' );



/* ***************************** Admin Section ****************************** */
if ( is_admin() ) {
	// we are in admin mode
	require_once( dirname( __FILE__ ) . '/admin/gil-zone-marker-admin.php' );
}
?>