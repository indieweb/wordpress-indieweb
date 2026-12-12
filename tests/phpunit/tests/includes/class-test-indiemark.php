<?php
/**
 * IndieMark assessment and rendering tests.
 *
 * @package Indieweb
 */

/**
 * Test the shared block and shortcode display.
 */
class Test_IndieMark extends WP_UnitTestCase {
	/**
	 * Plugin directories created by a test.
	 *
	 * @var string[]
	 */
	private $plugin_dirs = array();

	/**
	 * Prevent real HTTP calls in detection tests.
	 */
	public function set_up() {
		parent::set_up();
		add_filter(
			'pre_http_request',
			static function () {
				return new WP_Error( 'test_http_disabled' );
			}
		);
	}

	/**
	 * Remove the plugins a test wrote, options and caches are reverted by the framework.
	 */
	public function tear_down() {
		foreach ( $this->plugin_dirs as $dir ) {
			$this->rmdir( $dir );
			rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}

		parent::tear_down();
	}

	/**
	 * Write minimal plugins to the plugins directory.
	 *
	 * @param string[] $plugin_files Plugin files, relative to the plugins directory.
	 * @return string[] The plugin files.
	 */
	private function create_plugins( $plugin_files ) {
		foreach ( $plugin_files as $plugin_file ) {
			$dir = WP_PLUGIN_DIR . '/' . dirname( $plugin_file );
			if ( ! in_array( $dir, $this->plugin_dirs, true ) ) {
				// Never write into a plugin that is really installed.
				if ( is_dir( $dir ) ) {
					$this->markTestSkipped( dirname( $plugin_file ) . ' is installed.' );
				}
				mkdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
				$this->plugin_dirs[] = $dir;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( WP_PLUGIN_DIR . '/' . $plugin_file, "<?php\n/**\n * Plugin Name: Test {$plugin_file}\n * Version: 1.0.0\n */\n" );
		}
		wp_cache_delete( 'plugins', 'plugins' );

		return $plugin_files;
	}

	/**
	 * Install and activate plugins, replacing the active ones.
	 *
	 * @param string[] $plugin_files Plugin files, relative to the plugins directory.
	 */
	private function activate_plugins( $plugin_files ) {
		update_option( 'active_plugins', $this->create_plugins( $plugin_files ) );
	}

	/**
	 * What implements a mark, independent of its level.
	 *
	 * @param string $key Mark.
	 * @return array|null List of implementations, or null if the mark does not exist.
	 */
	private function implemented( $key ) {
		foreach ( \Indieweb\IndieMark::detect() as $criteria ) {
			if ( array_key_exists( $key, $criteria ) ) {
				return $criteria[ $key ];
			}
		}
		return null;
	}

	/**
	 * Whether a mark is met.
	 *
	 * @param string $key Mark.
	 * @return bool Whether at least one implementation is listed.
	 */
	private function met( $key ) {
		return ! empty( $this->implemented( $key ) );
	}

	/**
	 * Both entry points are registered.
	 */
	public function test_registration() {
		$this->assertTrue( shortcode_exists( 'indieweb_indiemark' ) );
		$this->assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( 'indieweb/indiemark' ) );
	}

	/**
	 * The defaults set up all criteria, grouped by level, and every one has a label.
	 */
	public function test_default_structure() {
		$marks  = \Indieweb\IndieMark::detect();
		$labels = \Indieweb\IndieMark::labels();

		$this->assertSame( range( 0, 5 ), array_keys( $marks ) );
		foreach ( $marks as $criteria ) {
			foreach ( $criteria as $key => $implemented ) {
				$this->assertIsArray( $implemented, $key );
				$this->assertArrayHasKey( $key, $labels, $key );
			}
		}
		$this->assertSame( array_keys( $labels ), array_merge( ...array_map( 'array_keys', $marks ) ) );
	}

	/**
	 * Plugins add their implementations, and they are aggregated.
	 */
	public function test_plugins_aggregate() {
		$first  = static function ( $marks ) {
			$marks[3]['webmentions'][] = 'First';
			$marks[4]['comments'][]    = 'First';
			return $marks;
		};
		$second = static function ( $marks ) {
			$marks[3]['webmentions'][] = 'Second';
			$marks[3]['webmentions'][] = 'Second';
			$marks[6]['custom'][]      = 'Second';
			return $marks;
		};
		add_filter( 'indieweb_indiemark', $first, 1 );
		add_filter( 'indieweb_indiemark', $second );

		$marks = \Indieweb\IndieMark::detect();
		$this->assertSame( array( 'First', 'Second' ), $marks[3]['webmentions'] );
		$this->assertContains( 'First', $marks[4]['comments'] );
		$this->assertSame( array( 'Second' ), $marks[6]['custom'] );

		remove_filter( 'indieweb_indiemark', $first, 1 );
		remove_filter( 'indieweb_indiemark', $second );
	}

	/**
	 * Local settings and published content affect detection.
	 */
	public function test_detection() {
		update_option( 'blog_public', '0' );
		$this->assertFalse( $this->met( 'indexing' ) );
		$this->factory->post->create_many( 2, array( 'post_status' => 'publish' ) );
		$this->assertTrue( $this->met( 'posts' ) );
		update_option( 'blog_public', '1' );
	}

	/**
	 * Domains are assumed to belong to the owner, while local addresses are excluded.
	 */
	public function test_domain_detection() {
		$url      = '';
		$home_url = static function () use ( &$url ) {
			return $url;
		};
		add_filter( 'home_url', $home_url );
		foreach ( array( 'https://example.com', 'https://blog.example.com', 'https://example.com:8443/blog', 'https://myblog.wordpress.com' ) as $url ) {
			$this->assertTrue( $this->met( 'domain' ), $url );
		}
		foreach ( array( 'http://localhost:8890', 'http://blog.localhost', 'http://127.0.0.1', 'http://[::1]', 'http://wordpress' ) as $url ) {
			$this->assertFalse( $this->met( 'domain' ), $url );
		}
		remove_filter( 'home_url', $home_url );
	}

	/**
	 * Network-active IndieAuth contributes to automatic detection.
	 *
	 * @group ms-required
	 */
	public function test_network_plugin_evidence() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Network activation needs multisite.' );
		}
		$this->create_plugins( array( 'indieauth/indieauth.php' ) );
		$previous = get_site_option( 'active_sitewide_plugins', array() );
		update_site_option( 'active_sitewide_plugins', array( 'indieauth/indieauth.php' => time() ) );
		$implemented = $this->implemented( 'authentication' );
		update_site_option( 'active_sitewide_plugins', $previous );
		$this->assertContains( 'IndieAuth', $implemented );
	}

	/**
	 * A plugin only counts when it is installed, whatever its main file is called.
	 */
	public function test_plugin_has_to_be_installed() {
		update_option( 'active_plugins', array( 'indieauth/indieauth.php' ) );
		$this->assertFalse( $this->met( 'authentication' ) );

		$this->activate_plugins( array( 'indieauth/main.php' ) );
		$this->assertSame( array( 'IndieAuth' ), $this->implemented( 'authentication' ) );
	}

	/**
	 * Rel-me links of the default author count as web sign-in without IndieAuth.
	 */
	public function test_relme_authentication_fallback() {
		$user_id = $this->factory->user->create();
		update_user_meta( $user_id, 'github', 'example' );
		update_option( 'iw_default_author', $user_id );

		update_option( 'iw_single_author', 0 );
		$this->assertFalse( $this->met( 'authentication' ) );

		update_option( 'iw_single_author', 1 );
		$this->assertSame( array( 'rel-me links' ), $this->implemented( 'authentication' ) );

		delete_option( 'iw_single_author' );
		delete_option( 'iw_default_author' );
	}

	/**
	 * Automatic levels require all earlier checks and exclusions take priority.
	 */
	public function test_automatic_levels_and_overrides() {
		update_option( 'home', 'http://localhost' );
		$keys = implode( ',', array_keys( \Indieweb\IndieMark::labels() ) );
		$this->assertStringContainsString( 'IndieMark Level 0', do_shortcode( '[indieweb_indiemark]' ) );
		$this->assertStringContainsString( 'IndieMark Level 5', do_shortcode( '[indieweb_indiemark confirm="' . $keys . '"]' ) );
		$this->assertStringContainsString( 'IndieMark Level 0', do_shortcode( '[indieweb_indiemark confirm="' . $keys . '" exclude="authentication"]' ) );
	}

	/**
	 * Manual levels and compact rendering work through both entry points.
	 */
	public function test_shared_rendering() {
		update_option( 'home', 'http://localhost' );
		$shortcode = do_shortcode( '[indieweb_indiemark level="4" details="false"]' );
		$block     = render_block(
			array(
				'blockName'    => 'indieweb/indiemark',
				'attrs'        => array(
					'level'   => '4',
					'details' => false,
				),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
		$this->assertStringContainsString( 'IndieMark Level 4', $shortcode );
		$this->assertStringContainsString( 'IndieMark Level 4', $block );
		$this->assertStringNotContainsString( '<ul>', $shortcode );
		$this->assertStringNotContainsString( '<ul>', $block );
		$this->assertStringNotContainsString( '<a ', $block );
		$this->assertStringNotContainsString( '<button', $block );
		$this->assertStringContainsString( 'IndieMark Level 0', do_shortcode( '[indieweb_indiemark level="99"]' ) );
		$this->assertStringNotContainsString( '<ul>', do_shortcode( '[indieweb_indiemark]' ) );
		$this->assertStringContainsString( '<ul>', do_shortcode( '[indieweb_indiemark details="true"]' ) );
		$this->assertStringContainsString( '<strong>Search</strong>: Met<small>WordPress</small>', do_shortcode( '[indieweb_indiemark details="true"]' ) );
		$this->assertStringStartsWith( '<div class="wp-block-indieweb-indiemark">', $shortcode );
	}

	/**
	 * Every option is available in the block and in the shortcode, with the same result.
	 */
	public function test_block_and_shortcode_parity() {
		// Block attribute => shortcode attributes. A new block attribute fails here until the shortcode has it too.
		$counterparts = array(
			'level'     => array( 'level' ),
			'details'   => array( 'details' ),
			'overrides' => array( 'confirm', 'exclude' ),
		);
		$metadata     = wp_json_file_decode( INDIEWEB_PLUGIN_DIR . '/blocks/indiemark/block.json', array( 'associative' => true ) );
		$this->assertSame( array_keys( $counterparts ), array_keys( $metadata['attributes'] ) );

		$cases = array(
			'[indieweb_indiemark]'                => array(),
			'[indieweb_indiemark level="3"]'      => array( 'level' => '3' ),
			'[indieweb_indiemark details="true"]' => array( 'details' => true ),
			'[indieweb_indiemark level="2" details="true"]' => array(
				'level'   => '2',
				'details' => true,
			),
			'[indieweb_indiemark details="true" confirm="authentication,markup" exclude="search"]' => array(
				'details'   => true,
				'overrides' => array(
					'authentication' => 'yes',
					'markup'         => 'yes',
					'search'         => 'no',
				),
			),
		);
		$used  = array();
		foreach ( $cases as $shortcode => $attributes ) {
			$block = render_block(
				array(
					'blockName'    => 'indieweb/indiemark',
					'attrs'        => $attributes,
					'innerBlocks'  => array(),
					'innerHTML'    => '',
					'innerContent' => array(),
				)
			);
			// Only the wrapper differs, the block adds its supports to it.
			$this->assertSame( preg_replace( '/^<div[^>]*>/', '', do_shortcode( $shortcode ) ), preg_replace( '/^<div[^>]*>/', '', $block ), $shortcode );
			$used += $attributes;
		}
		$this->assertSame( array(), array_diff( array_keys( $counterparts ), array_keys( $used ) ), 'Every attribute needs a case.' );

		$overridden = do_shortcode( '[indieweb_indiemark details="true" confirm="authentication" exclude="search"]' );
		$this->assertStringContainsString( '<li class="is-met"><strong>Web sign-in</strong>: Met<small>Site owner</small></li>', $overridden );
		$this->assertStringContainsString( '<li class="is-not-met"><strong>Search</strong>: Not met</li>', $overridden );
	}

	/**
	 * The ring has one segment per level, and the criteria are grouped by level.
	 */
	public function test_presentation() {
		foreach ( range( 0, 5 ) as $level ) {
			$html = do_shortcode( '[indieweb_indiemark level="' . $level . '"]' );
			$this->assertSame( 5, substr_count( $html, '<circle ' ), (string) $level );
			$this->assertSame( 5 - $level, substr_count( $html, 'opacity=".25"' ), (string) $level );
			$this->assertStringContainsString( '>' . $level . '</text>', $html );
		}

		remove_theme_support( 'post-formats' );
		$html = do_shortcode( '[indieweb_indiemark details="true" exclude="search"]' );
		$this->assertSame( 6, substr_count( $html, '<p class="indieweb-indiemark-level">' ) );
		$this->assertStringContainsString( '<p class="indieweb-indiemark-level">Level 2: 2 of 7</p>', $html );
	}

	/**
	 * Detect rendered h-card markup and the configured site icon together.
	 */
	public function test_homepage_hcard_and_icon() {
		$body     = '<div class="profile h-card"><span class="p-name">Alice</span></div>';
		$requests = 0;
		$mock     = static function () use ( &$body, &$requests ) {
			++$requests;
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => $body,
			);
		};
		add_filter( 'pre_http_request', $mock );
		$attachment = $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		update_option( 'site_icon', $attachment );
		\Indieweb\IndieMark::refresh();
		$this->assertTrue( $this->met( 'hcard' ) );
		$this->assertTrue( $this->met( 'hcard' ) );
		$this->assertSame( 1, $requests );
		$body = '<div class="h-cardish">No h-card</div><script>"<div class=\"h-card\">"</script>';
		\Indieweb\IndieMark::refresh();
		$this->assertFalse( $this->met( 'hcard' ) );
		delete_option( 'site_icon' );
		$this->assertFalse( $this->met( 'hcard' ) );
		remove_filter( 'pre_http_request', $mock );
	}

	/**
	 * Installed capabilities calculate the mark without any manual confirmations.
	 */
	public function test_automatic_plugin_detection() {
		$home = static function () {
			return 'https://example.com/';
		};
		$http = static function () {
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => '<div class="h-card"></div>',
			);
		};
		add_filter( 'home_url', $home );
		add_filter( 'pre_http_request', $http );
		$this->factory->post->create_many( 2, array( 'post_status' => 'publish' ) );
		update_option( 'site_icon', $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) );
		\Indieweb\IndieMark::refresh();
		update_option( 'blog_public', '1' );
		update_option( 'default_comment_status', 'open' );
		$plugins = array( 'indieauth/indieauth.php', 'microformats2/microformats2.php', 'post-kinds-for-indieweb-in-block-themes/plugin.php', 'syndication-links/syndication-links.php', 'pubsubhubbub/pubsubhubbub.php', 'webmention/webmention.php' );
		$this->activate_plugins( $plugins );
		// Level 4 needs an own search backend, the default WordPress search is not enough.
		$this->assertStringContainsString( 'IndieMark Level 3', do_shortcode( '[indieweb_indiemark]' ) );
		$this->activate_plugins( array_merge( $plugins, array( 'elasticpress/elasticpress.php' ) ) );
		$this->assertStringContainsString( 'IndieMark Level 4', do_shortcode( '[indieweb_indiemark]' ) );
		update_option( 'webmention_support_post_types', array( 'page' ) );
		$this->assertStringContainsString( 'IndieMark Level 2', do_shortcode( '[indieweb_indiemark]' ) );
		update_option( 'blog_public', '0' );
		$this->assertStringContainsString( 'IndieMark Level 0', do_shortcode( '[indieweb_indiemark]' ) );
		remove_filter( 'home_url', $home );
		remove_filter( 'pre_http_request', $http );
	}

	/**
	 * A theme providing h-entry can be detected without a microformats plugin.
	 */
	public function test_rendered_post_markup_detection() {
		$this->factory->post->create_many( 2, array( 'post_status' => 'publish' ) );
		$http = static function () {
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => '<article class="post h-entry"></article>',
			);
		};
		add_filter( 'pre_http_request', $http );
		\Indieweb\IndieMark::refresh();
		$this->assertContains( 'Rendered markup', $this->implemented( 'markup' ) );
		remove_filter( 'pre_http_request', $http );
	}

	/**
	 * Plugins and themes can declare microformats2 support through WordPress.
	 */
	public function test_microformats_theme_support() {
		add_theme_support( 'microformats2' );
		$this->assertTrue( $this->met( 'markup' ) );
		remove_theme_support( 'microformats2' );
		$this->assertFalse( $this->met( 'markup' ) );
	}

	/**
	 * Themes declare microformats2 formats by their root class name.
	 */
	public function test_microformats_theme_support_formats() {
		update_option( 'site_icon', $this->factory->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' ) );

		add_theme_support( 'microformats2', array( 'h-card' ) );
		$this->assertFalse( $this->met( 'markup' ) );
		$this->assertTrue( $this->met( 'hcard' ) );

		add_theme_support( 'microformats2', array( 'h-entry', 'h-card' ) );
		$this->assertTrue( $this->met( 'markup' ) );

		// A declaration without formats counts as all formats.
		add_theme_support( 'microformats2' );
		$this->assertTrue( $this->met( 'markup' ) );
		$this->assertTrue( $this->met( 'hcard' ) );

		remove_theme_support( 'microformats2' );
		delete_option( 'site_icon' );
	}

	/**
	 * Standard articles plus a supported post format provide multiple content types.
	 */
	public function test_post_formats_detection() {
		remove_theme_support( 'post-formats' );
		$this->assertFalse( $this->met( 'post_types' ) );
		add_theme_support( 'post-formats', array( 'status', 'image' ) );
		$this->assertTrue( $this->met( 'post_types' ) );
		remove_theme_support( 'post-formats' );
		$this->assertFalse( $this->met( 'post_types' ) );
	}

	/**
	 * SemPress, Autonomie, and their child themes supply microformats.
	 */
	public function test_known_microformats_themes() {
		$previous = get_option( 'template' );
		foreach ( array( 'sempress', 'autonomie' ) as $theme ) {
			update_option( 'template', $theme );
			$this->assertTrue( $this->met( 'markup' ) );
		}
		update_option( 'template', $previous );
	}

	/**
	 * Level 4 needs an own search backend.
	 */
	public function test_search_backend() {
		$this->activate_plugins( array() );
		$this->assertFalse( $this->met( 'search_backend' ) );

		$this->activate_plugins( array( 'elasticpress/elasticpress.php' ) );
		$this->assertSame( array( 'ElasticPress' ), $this->implemented( 'search_backend' ) );

		$this->activate_plugins( array( 'jetpack-search/jetpack-search.php' ) );
		$this->assertSame( array( 'Jetpack Search' ), $this->implemented( 'search_backend' ) );
	}

	/**
	 * IndieBlocks detection respects its enabled modules and changes schedule a markup refresh.
	 */
	public function test_indieblocks_settings_and_cache() {
		$this->activate_plugins( array( 'indieblocks/indieblocks.php' ) );
		add_theme_support( 'add_block_template_part_support' );
		update_option( 'indieblocks_settings', array() );
		$this->assertFalse( $this->met( 'markup' ) );
		$this->assertFalse( $this->met( 'post_types' ) );
		$this->assertFalse( $this->met( 'webmentions' ) );
		$this->assertNotFalse( wp_next_scheduled( 'indieweb_indiemark_refresh' ) );
		wp_clear_scheduled_hook( 'indieweb_indiemark_refresh' );
		update_option(
			'indieblocks_settings',
			array(
				'add_mf2'               => true,
				'enable_notes'          => true,
				'webmention'            => true,
				'webmention_post_types' => array( 'post' ),
			)
		);
		$this->assertNotFalse( wp_next_scheduled( 'indieweb_indiemark_refresh' ) );
		$this->assertTrue( $this->met( 'markup' ) );
		$this->assertTrue( $this->met( 'post_types' ) );
		$this->assertTrue( $this->met( 'webmentions' ) );
		wp_clear_scheduled_hook( 'indieweb_indiemark_refresh' );
		$this->factory->post->create( array( 'post_status' => 'draft' ) );
		$this->assertFalse( wp_next_scheduled( 'indieweb_indiemark_refresh' ) );
		$this->factory->post->create();
		$this->assertNotFalse( wp_next_scheduled( 'indieweb_indiemark_refresh' ) );
		remove_theme_support( 'add_block_template_part_support' );
	}
}
