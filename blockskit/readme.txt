=== Blockskit ===
Contributors: blockskitdev
Tags: block, image block, demo data, one click demo import, demo data importer
Requires at least: 5.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An easy plugin to import starter sites and add different effects to the image.

== Description ==
An easy plugin to import starter sites and add different effects to the image.

== Installation ==
= Using The WordPress Dashboard =
* Navigate to the 'Add New' in the plugins dashboard
* Search for "Blockskit"
* Click Install Now
* Activate the plugin on the Plugin dashboard

= Uploading in WordPress Dashboard =
* Navigate to the 'Add New' in the plugins dashboard
* Navigate to the 'Upload' area
* Select blockskit.zip from your computer
* Click 'Install Now'
* Activate the plugin in the Plugin dashboard

= Using FTP =
* Download blockskit.zip
* Extract the blockskit directory to your computer
* Upload the blockskit directory to the /wp-content/plugins/ directory
* Activate the plugin in the Plugin dashboard

== External services ==

Blockskit connects to external services only for the starter sites under Appearance > Demo Import, which need the Advanced Import plugin. It does not send your content or your personal details. As with any web request, the server that answers sees the IP address the request comes from.

= Demo list, screenshots and demo files (gitlab.com and Cloudflare Pages) =
While a Blockskit theme is active, the list of starter sites is loaded from gitlab.com (project files of the Blockskit organization) by your website's server when the demo list is needed. The request includes the Blockskit version, and the list is kept on your site for one day.
The screenshots and demo files in that list are on gitlab.com or on Cloudflare Pages (blockskit-starter-sites.pages.dev and blockskit-pro-demos.pages.dev). Screenshots are loaded by your browser when you open Appearance > Demo Import. The files of a demo (content, options and widgets) are downloaded only when you import it. The Advanced Import plugin makes that download from your website's server, and WordPress includes its version and your site address in it, as it does by default for web requests.
GitLab terms: https://about.gitlab.com/terms/ - GitLab privacy statement: https://about.gitlab.com/privacy/
Cloudflare terms: https://www.cloudflare.com/website-terms/ - Cloudflare privacy policy: https://www.cloudflare.com/privacypolicy/

= Demo images and fonts (demo.blockskit.com or Cloudflare Pages) =
When you import a demo, the Advanced Import plugin downloads its images from demo.blockskit.com or from Blockskit's files on Cloudflare Pages (pages.dev) into your media library in the same way. The font files of a demo are not copied: after the import, the browsers of your site's visitors load them from there and send their IP address, as with any web request.
Cloudflare's terms and privacy policy are linked above.
Terms of service: https://blockskit.com/terms-conditions/ - Privacy policy: https://blockskit.com/privacy-policy/

= WordPress.org =
The theme and plugins a demo needs are installed from WordPress.org when you confirm. WordPress makes these requests and includes your WordPress version and site address, as it does for every theme or plugin install.

== Frequently Asked Questions ==
1. Where I can see the Settings?
Check all the available options inside Appearance > Demo Import

== Screenshots ==

1. Demo Import Page

2. Block Setting

== Changelog ==

= 1.2.5 =
* Fixed: Blank menus in the header and footer of newly imported demos.
* Fixed: The header or footer no longer shows the content of a page in place of a menu.
* Fixed: After a demo import, menu links to the demo's pages open the imported pages on your site instead of the live demo.
* Fixed: Cart and checkout pages of an imported demo have their header and footer.

= 1.2.4 =
* Fixed: Classic demos keep their own colors and text styles on import.

= 1.2.3 =
* Removed the Advanced Import Template Import menu.
* Tested up to WordPress 7.2.
* Requires PHP 7.4.
* License in the readme matches the plugin: GPLv2 or later.
* Image Effects block uses block API version 3 for the WordPress 7.0+ editor.
* Demo Import screen strings use the Blockskit text domain; output escaping improved.
* Fixed a fatal error on the Demo Import screen when the demo list request fails (for example a rate limit): the last good list is used and the request is retried after 10 minutes.

= 1.2.2 =
* Theme recommendation in demo import updated.

= 1.2.1 =
* Base installation update.

= 1.2.0 =
* Demo importer style update.

= 1.1.9 =
* New demo compatibility update.
* Demos list update.

= 1.1.8 =
* New demo compatibility update.

= 1.1.7 =
* New demo compatibility update.

= 1.1.6 =
* New demo compatibility update.

= 1.1.5 =
* Demo import update.

= 1.1.4 =
* New demo compatibility update.

= 1.1.3 =
* New demo compatibility update.

= 1.1.2 =
* Child theme compatibility update.

= 1.1.1 =
* Child theme compatibility update.

= 1.1.0 =
* Child theme compatibility update.

= 1.0.9 =
* Child theme compatibility update.

= 1.0.8 =
* Child theme compatibility update.

= 1.0.7 =
* Child theme compatibility update.

= 1.0.6 =
* Child theme compatibility update.

= 1.0.5 =
* Child theme compatibility update.

= 1.0.4 =
* Demo import update.

= 1.0.3 =
* Child theme compatibility update.

= 1.0.2 =
* Child theme compatibility update.

= 1.0.1 =
* Demo import update.

= 1.0.0 =
* Screenshots added.

= 0.0.2 =
* Demo importer added.

= 0.0.1 =
* Initial release.
