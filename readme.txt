=== Zone Marker ===
Contributors: routetoweb
Donate link: https://www.routetoweb.co.uk/wordpress-plugins/zone-marker
Tags: drone, map, photography, video, boundary
Requires at least: 4.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.48
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Lets visitors draw an area on a Google Map and email its location and enquiry details to the site administrator. Useful for aerial photography, video, mapping, and boundary enquiries.

== Description ==
Do you struggle to understand the area a client is describing? Zone Marker lets a visitor mark the location on a map, outline the area, and submit it with their contact details and enquiry. The details are emailed to the site administrator to help prepare a quote or plan the work.
Use the shortcode [zonemarker] in your page or post.

The form allows up to five valid submissions per IP address before applying a 15-minute cooldown. Visitors sharing an IP address share this limit. If you use full-page caching, exclude pages containing this shortcode because cached security tokens can expire.

=== Pro Version ===
This is still in development. But expect the options to choose the email address of the recipient. The ability to change the colours of the zone marker. The option to choose the point markers.

== Installation ==

=== From within WordPress ===
1. Visit Plugins -> Add New
1. Search for 'Zone Marker'
1. Install
1. Activate Zone Marker from your Plugins page
1. Go to Settings > Zone Marker to configure the Google Maps API key, default map location, and form layout.

=== Manually ===

1. Upload the directory `zone-marker` to the `/wp-content/plugins/` directory
1. Activate the plugin through the 'Plugins' menu in WordPress
1. Go to Settings > Zone Marker. Under Settings, enter a Google Maps API key and set the default latitude and longitude (up to six decimal places). If left unchanged, the map defaults to the London Eye.
1. Under Layout, set the heading, introduction, and up to two enquiry-type labels.
1. Enable 'Show submitted' to display the submitted enquiry after it has been emailed to the site administrator.


== Frequently Asked Questions ==
= What is required to submit an enquiry? =
Enter a Google Maps API key in Settings > Zone Marker, then draw an area using at least three boundary points and complete the required contact and enquiry fields.

= Where do I place the map? =
Add the shortcode [zonemarker] to the page or post where the form should appear.

= Why might a submission be temporarily blocked? =
The form allows five valid submissions per IP address before a 15-minute cooldown. Visitors on a shared network may share the same limit. Pages containing the shortcode should be excluded from full-page caching so the security token remains valid.

== Changelog ==
v 1.0.0 release version 2019/05/23
v 1.0.1 Prevented the form from displaying in the back end 2019/05/23
v 1.0.2 Adding '-' to the regex in the admin 2020/09/23
v 1.0.3 Changing the way the content is flushed 2020/10/02
v 1.0.31 Added namespace, fixed an issue with a couple areas not translating 2021/03/13
v 1.0.32 Added the co-ordinates to the email 2021/03/18
v 1.0.33 Added the area of the polygon to the screen and email 2021/03/18
v 1.0.34 Removed the background colour and top border 2021/03/20
v 1.0.35 Tweak to the way in which the output is handled 2021/03/20
v 1.0.36 Added a Google Maps link to show the location. Useful if it's not clear from the embedded map. The facility for showing the polygon is not possible in Google maps 2021/03/21
v 1.0.37 Change brief description to optional. Remove 'Area' display if less than 3 points. Change the Google link from .co.uk to .com. Round the area to 0 descimal places. Added submitting URL to email.
v 1.0.4 Release version containing the updates since version 1.0.3 2021/04/07
v 1.0.41 Added missing namespace to the activate & deactivate hooks, it was causing a warning on activation 2021/04/12
v 1.0.42 Tweak to only load the scripts on the pages/posts that use the plugin 2021/05/20
v 1.0.43 Google map link fixed. Required version of PHP downgraded to 7.2 2021/06/10
v 1.0.44 WP version update and removal of HTML comment 2022/10/17
v 1.0.45 WP version update (6.4.1) and tested to PHP 8.2 2023/11/24
v 1.0.46 WP version update (6.5) and tested to PHP 8.2 2024/04/09
v 1.0.47 Added form nonce and honeypot protection, server-side validation and rate limiting; fixed settings registration, map script loading, email escaping, and uninstall cleanup. Tested to PHP 8.4 2026/12/17
v 1.0.48 Tested to update to 7.2 2026/12/17

== Upgrade Notice ==
A Pro version is in development and will bring several sought-after features

== Screenshots ==
1. The frontend
2. The backend Settings screen
3. The backend Layout screen