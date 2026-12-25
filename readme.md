# IndieWeb

- Contributors: pfefferle, indieweb, dshanske
- Donate link: https://indieweb.org/how-to-sponsor
- Tags: indieweb, webmention, POSSE, indieauth
- Requires at least: 6.2
- Requires PHP: 7.4
- Tested up to: 7.2
- Stable tag: 5.4.0
- License: MIT
- License URI: https://opensource.org/license/mit

IndieWeb for WordPress!

## Description

The IndieWeb Plugin for WordPress helps you establish your IndieWeb identity by extending the user profile to provide [rel-me](https://indieweb.org/rel-me) and [h-card](https://indieweb.org/h-card) fields and optionally adding widgets to display this. It also includes a bundled installer for a core set of IndieWeb-related plugins. It's meant to be a one-stop shop to help WordPress users quickly and easily join the growing [IndieWeb](https://indieweb.org) movement (see below).

Some of these plugins allow you to:

* send and receive comments, likes, reposts, and other kinds of post responses using your own site
* allow comments on others' sites to show up as comments on your posts
* help make IndieWeb comments and mentions look better on your site
* allow support for webmentions
* add location support to your posts
* more easily syndicate your content to other sites to take advantage of network effects and other communities while still owning all of your original content
* link to syndicated versions of a post so that comments on your content in silos like Facebook, Twitter, Instagram can come back to your original post as comments there
* set up a MicroPub Server to use other posting interfaces. (You could potentially use services like Instagram, Foursquare, and others to post to your WordPress site.)
* Use your site to log into other services with [IndieAuth](https://indieweb.org/indieauth).

### The IndieWeb

**The [IndieWeb](https://indieweb.org/) is a people-focused alternative to the ‘corporate web’ that allows you to be the hub of your own web presence.** It's been written about in [Wired](https://www.wired.com/2013/08/indie-web/), [The Atlantic](https://www.theatlantic.com/technology/archive/2014/08/the-new-editors-of-the-internet/378983/), [Slate](https://slate.com/technology/2014/04/indiewebcamps-create-tools-for-a-new-internet.html), and [Gigaom](https://gigaom.com/2014/09/03/dont-like-facebook-owning-and-controlling-your-content-use-tools-that-support-the-open-web/) amongst others.

### The IndieWeb, like WordPress, feels that your content is yours

When you post something on the web, it should belong to you, not a corporation. Too many companies have gone out of business and lost all of their users’ data. By joining the IndieWeb, your content stays yours and in your control.

### The IndieWeb is here to help you be better connected

Your articles and status messages can be syndicated to all services, not just one, allowing you to engage with everyone in your social network/social graph. Even replies and likes on other services can come back to your site so they’re all in one place.

Interested in connecting your WordPress site to the [IndieWeb](https://indieweb.org/)? Let us help you get started.

## Frequently Asked Questions

### How do I display IndieMark?

Add the **IndieMark** block or use `[indieweb_indiemark]`. It automatically detects your site's capabilities and displays your IndieMark level. To choose a level yourself, use the block's Level setting or `[indieweb_indiemark level="2"]`.

Detection uses the configured domain, published posts, IndieAuth or the rel-me links of the default author, microformats2 theme support (including SemPress and Autonomie), Microformats2 or rendered h-entry markup, search visibility, homepage h-card and site icon, WordPress post formats, Post Kinds (classic or block), IndieBlocks’ enabled microformats, post type, and Webmention modules, Syndication Links, PubSubHubbub, Webmention post type support, comment settings, published event posts, and ElasticPress or Jetpack Search as own search backend. WordPress supplies search, navigation, links, and embeds. Active plugins are treated as available capabilities; the result is an estimate of draft levels 0–5. Rendered markup checks (homepage h-card and post h-entry) run in the background via WP-Cron, are cached for a day, and are refreshed when plugins, relevant settings, themes, or published posts change.

Themes can declare which microformats they support, by their root class name: `add_theme_support( 'microformats2', array( 'h-entry', 'h-card', 'h-feed' ) )`. A declaration without formats counts as all formats. Plugins add what they implement with the `indieweb_indiemark` filter, grouped by level: `$marks[3]['webmentions'][] = 'Webmention';`. Implementations of several plugins are listed together, a criterion is met when at least one is listed.

To list the criteria of each level and what implements them, turn on **Show criteria** in the block settings or use `[indieweb_indiemark details="true"]`. Single criteria can be marked as met or not met in the block's **Criteria** panel, or with `confirm="key,..."` and `exclude="key,..."` in the shortcode.

### How do I get Started?

IndieWeb for WordPress includes a plugin installer program. A Getting Started Guide can be found under IndieWeb.

### Where can I find help? Can I contribute?

A group of web developers (including those knowledgeable about WordPress, among many other web technologies) can be found discussing and working on IndieWeb related technologies in the wiki at [indieweb.org](https://indieweb.org) or in the [IndieWeb chat](https://indieweb.org/discuss). WordPress specific portions of the IndieWeb camp can be found at [WordPress](https://indieweb.org/wordpress), [Getting Started on WordPress](https://indieweb.org/Getting_Started_on_WordPress), [Examples](https://indieweb.org/WordPress/Examples), and other [plugins](https://indieweb.org/WordPress/Plugins).

If you need additional assistance, feel free to reach out to any of the [WordPress Outreach Club](https://indieweb.org/WordPress_Outreach_Club) members via the website, our individual websites, or our social media presences -- we're happy to help!

### Why IndieWeb?

Find more information and details for the motivations for joining the IndieWeb at [indieweb.org/Why](https://indieweb.org/Why).

### An icon for my profile is missing. What can I do?

The plugin ships a curated set of icons, so not every site has one. If you think an icon should be part of the plugin, please file an issue on [GitHub](https://github.com/indieweb/wordpress-indieweb/issues).

You can also add icons yourself. The plugin searches a list of directories for a file named after the domain, for example `example.svg` for `example.com`. Add your own directory with the `indieweb_icon_file_dirs` filter:

	add_filter(
		'indieweb_icon_file_dirs',
		function ( $dirs ) {
			$dirs[] = get_stylesheet_directory() . '/indieweb-icons/';
			return $dirs;
		}
	);

The directories are searched in order and the first match wins, so adding a directory to the front of the list also replaces a bundled icon. Use `indieweb_icon_title` to set a readable title for your icon, and `pre_indieweb_icon_svg` to return the SVG markup directly instead of adding a file. Icons that are not part of the bundled set have no color of their own, they use the color of the surrounding text.

### Does it work with block themes (Full Site Editing)?

Yes. The plugin does not change your theme, so the profile fields and the rel-me links in the `<head>` work with every theme. The h-card and rel-me widgets need a widget area, and block themes do not have one.

### What about plugin XYZ?

If you think we missed a plugin reference, please file an issue on [GitHub](https://github.com/indieweb/wordpress-indieweb/issues).

### What plugins are included in this package? Can I install them separately?

One could certainly download, install, and activate some or all of these plugins separately, picking and choosing features as needed, but it is much quicker and easier to utilize the interface provided by this IndieWeb plugin to install and activate them.

* [Webmention](https://wordpress.org/plugins/webmention/) - allows you to send and receive by adding webmention support to WordPress. Mentions show up as comments on your site.
* [Micropub](https://wordpress.org/plugins/micropub/) - A Micropub Server for publishing posts using third-party Micropub clients
* [Post Kinds](https://wordpress.org/plugins/indieweb-post-kinds/) - Allows you to reply/like/RSVP etc to another site from your own, by adding support for kinds of posts to WordPress. Sites that can run it get [Post Kinds for IndieWeb in Block Themes](https://wordpress.org/plugins/post-kinds-for-indieweb-in-block-themes/) recommended instead.
* [Syndication Links](https://wordpress.org/plugins/syndication-links/) - Automatically adds syndication links from a supported syndication plugin or by manual entry in the post editor.
* [IndieAuth](https://wordpress.org/plugins/indieauth/) - Adds an IndieAuth endpoint to WordPress.
* [Simple Location](https://wordpress.org/plugins/simple-location/) - adds basic location and weather support to WordPress posts
* [WebSub](https://wordpress.org/plugins/pubsubhubbub/) - notifies subscribers of your feeds in real time when you publish
* [IndieBlocks](https://wordpress.org/plugins/indieblocks/) - adds blocks for IndieWeb post types like replies, likes and bookmarks to the block editor

## Changelog

Project maintained on GitHub at [indieweb/wordpress-indieweb](https://github.com/indieweb/wordpress-indieweb).

### 5.4.0
* Tested with WordPress 7.2
* Added a pronouns field to the profile, shown as `p-pronouns` in the h-card
* Show the PGP key in the h-card
* Fix the country not being shown in the h-card
* Restored the `HCard_User` class name, themes that check for it show the h-card again
* Fix REST API user fields when the user has no ID
* Renamed the "Mastodon Server (URL)" profile field to "Mastodon profile URL"
* Added a FAQ entry about block themes

### 5.3.0
* Reduced the bundled icons from 3,447 to 73, `indieweb.css` is now about 3 KB instead of 121 KB
* Removed icons of services that are gone (Google+, Google Podcasts, GTalk, Pocket, Keybase, reading.am)
* `twitter.com` links now use the X icon
* Removed the unused Genericons
* Added `indieweb_icon_file_dirs` filter to add custom icons
* Use the IndieWeb icon for the admin menu
* Added a Playground blueprint for the live preview

### 5.2.0
* Requires WordPress 6.2 or higher
* Tested with WordPress 7.1
* Replaced the bundled plugin installer on the Extensions page with core's own plugin cards
* Fix failed installs being reported as successful
* Cache the WordPress.org plugin data instead of requesting it on every page load
* Recommend the block editor version of Post Kinds when the site can run it
* Added `indieweb_recommended_plugins` filter
* Added unit tests for the plugin installer
* Updated dependencies

### 5.1.1
* Update Plugin Installer to upstream version 1.0.2
* Fix broken styles and scripts on extensions page
* Fix PHP deprecation warning for uninstalled plugins

### 5.1.0
* Tested with WordPress 7.0
* Added namespacing and PSR-4 style autoloader
* Added unit tests
* Centralized hook registrations
* Fix fatal error when `get_rel_me` returns false in REST API
* Updated dependencies

### 5.0.0
* Requires PHP 7.4 or higher
* Tested with WordPress 6.9
* Refreshed icons
* Improved security with better input sanitization and output escaping
* Improved code quality and plugin structure

### 4.0.5
* Update dependencies
* Update assets
* Added IndieBlocks

### 4.0.4
* Profile setting for reddit was missing a /

### 4.0.3
* Refresh icons
* Add minimal CSS file
* Replace Bluesky with now official icon
* Add user profile setting for bluesky and reddit as both are now supported by Bridgy
* Fix null check

### 4.0.2
* Refresh icons
* Add bluesky and nostr icon manually per prior request
* Add legacy widget block support

### 4.0.1
* Refresh dependencies and icons

### 4.0.0
* Remove Semantic Linkbacks recommendation
* Remove Microformats2 recommendation
* Update dependencies
* Refresh icons

### 3.4.7
* Update dependencies
* Refresh icons
* Fix h-card markup issue

### 3.4.6
* Refresh icons
* Update CSS

### 3.4.5
* Refresh dependencies
* Refresh icons
* Fix issue with CSS name collision causing black icons to turn green.

### 3.4.4
* Refresh dependencies

### 3.4.3
* Refresh dependencies

### 3.4.2
* Update domain to icon mapping functionality
* Add mastodon profile url field and store the mastodon URL in a transient so it can be mapped

### 3.4.1
* Replace missing icon
* Remove Google Plus profile option due impending shutdown of service

### 3.4.0
* Switch from svg sprite to inline svg
* Change to layout of Getting Started page, (props @tw2113)

### 3.3.14
* Fixed issue with missing closing tag on h-card widget
* Turned h-card widget into an HTML template to allow for easier customization

### 3.3.13
* Typo causing rel-me error. Sorry folks.

### 3.3.12
* Update icon file
* Add option to show rel-me icons inside h-card
* Remove Bridgy from Suggested Plugins

### 3.3.11
* Code cleanups

### 3.3.10
* Fix email property not being used and hook it to setting
* Fix micro.blog icon
* Fix PHP notice

### 3.3.9
* Update dependencies
* Change text on widgets to be more descriptive
* Add uid to h-card widget
* Add toggles for location, avatar, and notes to h-card widget setting
* Only update author post URL to user_url when option set only on displayed links as messing up backend lookup.

### 3.3.8
* Add privacy declaration
* Remove unused dependencies
* Change svg generation package to ensure maximum size of svg icons
* Add link to chat page in Getting Started page
* Add Websub plugin

### 3.3.7
* Add micro.blog username to user profile as it uses rel-me
* Remove last.fm due no indieweb support
* Add option for the icons to be black and white only

### 3.3.6
* Refresh icons

### 3.3.5
* Fix missing file on previous commit

### 3.3.4
* Script creation of icon pack, CSS colors, and textual notes
* Adopt a combination of Genericons Neue and Simple Icons for icon pack
* Move telephone out of rel-me as no more authentication in Indieauth

### 3.3.3
* Add colors for the new icons added in previous version
* Add Simple Location to the extensions list
* Amend Getting Started to be clearer about first steps

### 3.3.2
* Add PHP compatibility testing
* Add Travis CI testing of all supported versions of PHP
* Add textdomain testing
* New icons for the rel-me misc options
* Icons now included as SVG and generated within the plugin development files

### 3.3.1
* fix PHP compatibility problem

### 3.3.0
* Add Basic H-Card widget
* Minor fixes
* Basic CONTRIBUTING.md

### 3.2.2
* Change extra rel-me field to array to ensure proper handlin
* Remove hover text field feature

### 3.2.1
* Added IndieWeb admin menu icon

### 3.2.0
* Add Microformats 2 (wp-uf2) to installer.

### 3.1.1
* Disable single author checkbox if not multi-author site
* Remove `get_the_author_id` as deprecated since 2.8

### 3.1.0
* Remove Webmentions for Threaded Comments, hopefully to merge into Webmentions at some future point.
* Remove Hum URL Shortener in attempt to narrow focus
* Bridgy Publish plugin to assist people in Publish.
* Remove Webactions in attempt to narrow focus
* Remove IndieWeb Press This as not distributed through wordpress repo
* Switch plugin installer from TGM to simpler [WordPress Plugin Installer](https://github.com/dcooney/wordpress-plugin-installer)
* Fix issue where extra user properties were incorrectly sanitized
* Handle an @ in the twitter username
* If silo field contains valid URL, pass through instead of adding baseurl
* Add setting to override author page URL with user website URL
* Support enhanced registration of settings introduced in 4.7
* Internationalize additional strings

### 3.0.6
* Fix bug in single author display
* Add constant INDIEWEB_ADD_HCARD_SUPPORT to disable hcard additions
* Add constant INDIEWEB_ADD_RELME_SUPPORT to disable rel-me widget

### 3.0.5
* Textual improvements

### 3.0.4
* Hidden relme links will be active whenever the relme widget is not active
* Changes in documentation

### 3.0.3
* Bug fix re rel=me on multi-author sites
* Removal of post author option due changes in global config
* Remove use of deprecated functions
* Disable hidden rel=me option due error

### 3.0.2
* WordPress coding style
* Fixed indents

### 3.0.1
* General cleanups
* Update TGM Plugin Activation to 2.6.1
* SVG Icon Support

### 3.0.0
* The plugin now supports establishing your identity on the web with your site.
* Extended User Profile
* includes additional properties to be used to generate h-card
* includes rel-me for the silos supported by IndieAuth plus any arbitrary additional ones
* supports 'hidden' rel-me links or a rel-me widget with SVG icons
* Admin is redesigned with a top-level menu
* Update TGM Plugins Activate to Version 2.6.1


### 2.2.0
* Update to Version 2.5.0 of the TGM Plugins Activation which adds update capability
* Now that Syndication Links has the functionality of WordPress Syndication remove as duplicative

### 2.1.1
* "Post Kinds" is now in the WordPress repository
* "MicroPub" server plugin added
* "Syndication Links" is now in the WordPress repository

### 2.1.0
* added "syndication-links", "indieauth" and "wordpress-syndication plugins
* expanded IndieWeb Page with description of plugins
* second contributor
* fixed some small bugs

### 2.0.0
* plugins are not bundled any more

### 1.1.0
* updated webmention and semantic-linkbacks plugins
* added hum (url shortener)

### 1.0.0
* initial release

## Installation

1. Upload the `indieweb`-folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the *Plugins* menu in WordPress
3. ...and that's it :)
4. Seriously though, this plugin includes a number of other configurable files as well as services, which need to be set up/configured individually. A good resource for details on setting them up quickly can be found at [IndieWeb: Getting Started on WordPress](https://indieweb.org/Getting_Started_on_WordPress). We also recommend viewing the instruction pages of the individual sub-plugins themselves.
