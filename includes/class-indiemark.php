<?php
/**
 * IndieMark block and shortcode.
 *
 * @package Indieweb
 */

namespace Indieweb;

/**
 * Detect IndieMark capabilities and display the resulting mark.
 */
class IndieMark {
	/**
	 * Register both entry points.
	 */
	public static function register() {
		\wp_register_style( 'indieweb-indiemark', INDIEWEB_PLUGIN_URL . 'blocks/indiemark/style.css', array(), (string) filemtime( INDIEWEB_PLUGIN_DIR . '/blocks/indiemark/style.css' ) );
		// ClassicPress has no blocks, its `register_block_type()` only reports the plugin as using them.
		if ( ! \function_exists( 'classicpress_version' ) ) {
			\register_block_type( INDIEWEB_PLUGIN_DIR . '/blocks/indiemark', array( 'render_callback' => array( self::class, 'render' ) ) );
			\wp_set_script_translations( 'indieweb-indiemark-editor-script', 'indieweb' );
			\wp_add_inline_script( 'indieweb-indiemark-editor-script', 'window.indiewebIndieMark = ' . \wp_json_encode( self::labels(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
		}
		\add_shortcode( 'indieweb_indiemark', array( self::class, 'shortcode' ) );
		\add_action( 'indieweb_indiemark_refresh', array( self::class, 'refresh' ) );
		\add_action( 'transition_post_status', array( self::class, 'post_changed' ), 10, 3 );
		\add_action( 'switch_theme', array( self::class, 'schedule_refresh' ) );
		\add_action( 'updated_option', array( self::class, 'option_changed' ) );
		\add_action( 'added_option', array( self::class, 'option_changed' ) );
		\add_action( 'deleted_option', array( self::class, 'option_changed' ) );
		\add_filter( 'indieweb_indiemark', array( self::class, 'default_marks' ), 5 );
		\add_filter( 'indieweb_indiemark', array( self::class, 'fallback_marks' ), 20 );
	}

	/**
	 * Check rendered markup in the background, so rendering never waits on HTTP requests.
	 */
	public static function schedule_refresh() {
		if ( ! \wp_next_scheduled( 'indieweb_indiemark_refresh' ) ) {
			\wp_schedule_single_event( time(), 'indieweb_indiemark_refresh' );
		}
	}

	/**
	 * Store the rendered markup checks.
	 */
	public static function refresh() {
		\set_transient(
			'indieweb_indiemark_markup',
			array(
				'hcard'  => self::homepage_has_hcard(),
				'hentry' => self::posts_have_hentry(),
			),
			DAY_IN_SECONDS
		);
	}

	/**
	 * Refresh markup checks when published content changes.
	 *
	 * @param string   $new_status New post status.
	 * @param string   $old_status Old post status.
	 * @param \WP_Post $post       Post object.
	 */
	public static function post_changed( $new_status, $old_status, $post ) {
		if ( ( 'publish' === $new_status || 'publish' === $old_status ) && \is_post_type_viewable( $post->post_type ) ) {
			self::schedule_refresh();
		}
	}

	/**
	 * Refresh markup checks when a relevant option changes.
	 *
	 * @param string $option Changed option name.
	 */
	public static function option_changed( $option ) {
		if ( in_array( $option, array( 'active_plugins', 'home', 'template', 'stylesheet', 'site_icon', 'blog_public', 'default_comment_status', 'permalink_structure', 'indieblocks_settings', 'webmention_support_post_types', 'uf2_author', 'uf2_media' ), true ) || 0 === strpos( $option, 'theme_mods_' ) || 0 === strpos( $option, 'iw_' ) ) {
			self::schedule_refresh();
		}
	}

	/**
	 * Labels for the IndieMark criteria, used for display.
	 *
	 * @return array Labels keyed by mark.
	 */
	public static function labels() {
		return array(
			'domain'          => \__( 'Personal domain', 'indieweb' ),
			'authentication'  => \__( 'Web sign-in', 'indieweb' ),
			'posts'           => \__( 'Two published posts', 'indieweb' ),
			'markup'          => \__( 'h-entry markup', 'indieweb' ),
			'indexing'        => \__( 'Search visibility', 'indieweb' ),
			'hcard'           => \__( 'h-card and site icon', 'indieweb' ),
			'post_types'      => \__( 'Multiple content types', 'indieweb' ),
			'syndication'     => \__( 'Syndication', 'indieweb' ),
			'posting_ui'      => \__( 'Syndication interface', 'indieweb' ),
			'navigation'      => \__( 'Post navigation', 'indieweb' ),
			'search'          => \__( 'Search', 'indieweb' ),
			'aggregation'     => \__( 'Links and embeds', 'indieweb' ),
			'replies'         => \__( 'Reply posts', 'indieweb' ),
			'webmentions'     => \__( 'Send Webmentions', 'indieweb' ),
			'push'            => \__( 'Push subscriptions', 'indieweb' ),
			'responses'       => \__( 'Likes, reposts, and RSVPs', 'indieweb' ),
			'comments'        => \__( 'Receive responses', 'indieweb' ),
			'reply_context'   => \__( 'Reply context', 'indieweb' ),
			'search_backend'  => \__( 'Own search backend', 'indieweb' ),
			'events'          => \__( 'Event posts', 'indieweb' ),
			'comment_updates' => \__( 'Response updates', 'indieweb' ),
		);
	}

	/**
	 * Detect which criteria are met, and by what.
	 *
	 * @return array Marks grouped by level, each a list of what implements it.
	 */
	public static function detect() {
		/**
		 * Filters the IndieMark criteria and what implements them, grouped by level.
		 *
		 * Add an implementation with `$marks[3]['webmentions'][] = 'Webmention';`.
		 * A criterion is met when at least one implementation is listed.
		 *
		 * @param array $marks Marks grouped by level, each a list of implementations.
		 */
		$marks = (array) \apply_filters( 'indieweb_indiemark', array() );
		ksort( $marks );
		foreach ( $marks as $level => $criteria ) {
			foreach ( (array) $criteria as $key => $implemented ) {
				$marks[ $level ][ $key ] = array_values( array_unique( (array) $implemented ) );
			}
		}
		return $marks;
	}

	/**
	 * Whether the theme declares a microformats2 format.
	 *
	 * Themes declare formats by their root class name:
	 * `add_theme_support( 'microformats2', array( 'h-entry', 'h-card', 'h-feed' ) )`.
	 * A declaration without formats counts as all formats.
	 *
	 * @param string $format Root class name, e.g. h-entry.
	 * @return bool Whether the theme declares the format.
	 */
	public static function theme_supports_microformat( $format ) {
		$support = \get_theme_support( 'microformats2' );
		if ( ! $support ) {
			return false;
		}
		if ( true === $support || empty( $support[0] ) ) {
			return true;
		}
		return in_array( $format, (array) $support[0], true );
	}

	/**
	 * Default criteria, based on https://indieweb.org/IndieMark, and what WordPress, the site and the theme implement.
	 *
	 * @param array $marks Marks grouped by level, each a list of implementations.
	 * @return array Marks.
	 */
	public static function default_marks( $marks ) {
		$criteria = array(
			0 => array( 'domain' ),
			1 => array( 'authentication', 'posts', 'markup', 'indexing' ),
			2 => array( 'hcard', 'post_types', 'syndication', 'posting_ui', 'navigation', 'search', 'aggregation' ),
			3 => array( 'replies', 'webmentions', 'push' ),
			4 => array( 'responses', 'comments', 'reply_context', 'search_backend' ),
			5 => array( 'events', 'comment_updates' ),
		);
		foreach ( $criteria as $level => $keys ) {
			foreach ( $keys as $key ) {
				$marks[ $level ][ $key ] = $marks[ $level ][ $key ] ?? array();
			}
		}

		$host = strtolower( rtrim( (string) \wp_parse_url( \home_url(), PHP_URL_HOST ), '.' ) );
		if ( false !== strpos( $host, '.' ) && 'localhost' !== substr( $host, -9 ) && ! filter_var( trim( $host, '[]' ), FILTER_VALIDATE_IP ) ) {
			$marks[0]['domain'][] = $host;
		}
		if ( (int) \wp_count_posts( 'post' )->publish >= 2 ) {
			$marks[1]['posts'][] = 'WordPress';
		}
		if ( '1' === (string) \get_option( 'blog_public' ) ) {
			$marks[1]['indexing'][] = 'WordPress';
		}
		$marks[2]['navigation'][]  = 'WordPress';
		$marks[2]['search'][]      = 'WordPress';
		$marks[2]['aggregation'][] = 'WordPress';

		$theme = \wp_get_theme()->get( 'Name' );
		if ( self::theme_supports_microformat( 'h-entry' ) ) {
			$marks[1]['markup'][] = $theme;
		}
		if ( \has_site_icon() && self::theme_supports_microformat( 'h-card' ) ) {
			$marks[2]['hcard'][] = $theme;
		}
		return $marks;
	}

	/**
	 * Fallbacks, for sites without a theme or plugin that declares support.
	 *
	 * @param array $marks Marks grouped by level, each a list of implementations.
	 * @return array Marks.
	 */
	public static function fallback_marks( $marks ) {
		if ( 1 === (int) \get_option( 'iw_single_author' ) && Hcard\User::get_rel_me( (int) \get_option( 'iw_default_author' ) ) ) {
			$marks[1]['authentication'][] = \__( 'rel-me links', 'indieweb' );
		}
		$formats = \get_theme_support( 'post-formats' );
		if ( ! empty( $formats[0] ) ) {
			$marks[2]['post_types'][] = \__( 'Post formats', 'indieweb' );
		}
		if ( in_array( \get_template(), array( 'sempress', 'autonomie' ), true ) ) {
			$marks[1]['markup'][] = \wp_get_theme()->get( 'Name' );
		}

		$rendered = \get_transient( 'indieweb_indiemark_markup' );
		if ( ! is_array( $rendered ) ) {
			self::schedule_refresh();
			$rendered = array();
		}
		if ( ! empty( $rendered['hentry'] ) ) {
			$marks[1]['markup'][] = \__( 'Rendered markup', 'indieweb' );
		}
		if ( ! empty( $rendered['hcard'] ) && \has_site_icon() ) {
			$marks[2]['hcard'][] = \__( 'Rendered markup', 'indieweb' );
		}
		return $marks;
	}

	/**
	 * Check rendered homepage markup.
	 *
	 * @return bool|null Whether an h-card was found, or null if unavailable.
	 */
	public static function homepage_has_hcard() {
		return self::url_has_class( \home_url( '/' ), 'h-card' );
	}

	/**
	 * Detect post microformats when no known provider is installed.
	 *
	 * @return bool Whether two published posts use h-entry markup.
	 */
	public static function posts_have_hentry() {
		$posts = \get_posts(
			array(
				'numberposts' => 2,
				'post_status' => 'publish',
			)
		);
		if ( count( $posts ) < 2 ) {
			return false;
		}
		foreach ( $posts as $post ) {
			if ( true !== self::url_has_class( \get_permalink( $post ), 'h-entry' ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Detect a microformat class in rendered HTML.
	 *
	 * @param string $url Page URL.
	 * @param string $class_name Microformat class.
	 * @return bool|null Detected status, or null on request failure.
	 */
	public static function url_has_class( $url, $class_name ) {
		// Not available in ClassicPress.
		if ( ! \class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return null;
		}
		$response = \wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 3,
				'redirection' => 3,
			)
		);
		$found    = null;
		if ( ! \is_wp_error( $response ) && 200 === \wp_remote_retrieve_response_code( $response ) ) {
			$html  = new \WP_HTML_Tag_Processor( \wp_remote_retrieve_body( $response ) );
			$found = $html->next_tag( array( 'class_name' => $class_name ) );
		}
		return $found;
	}

	/**
	 * Render the shortcode using the block renderer.
	 *
	 * @param array|string $attributes Shortcode attributes.
	 * @return string HTML.
	 */
	public static function shortcode( $attributes ) {
		$attributes = \shortcode_atts(
			array(
				'level'   => 'auto',
				'details' => 'false',
				'confirm' => '',
				'exclude' => '',
			),
			$attributes,
			'indieweb_indiemark'
		);
		$overrides  = array();
		foreach ( array(
			'confirm' => 'yes',
			'exclude' => 'no',
		) as $key => $value ) {
			foreach ( explode( ',', $attributes[ $key ] ) as $feature ) {
				$overrides[ trim( $feature ) ] = $value;
			}
		}
		$attributes['overrides'] = $overrides;
		$attributes['details']   = ! in_array( strtolower( $attributes['details'] ), array( 'false', '0', 'no' ), true );
		return self::render( $attributes );
	}

	/**
	 * Render current detection and per-instance overrides.
	 *
	 * @param array          $attributes Block or shortcode attributes.
	 * @param string         $content    Block content.
	 * @param \WP_Block|null $block      Block instance, null for the shortcode.
	 * @return string HTML.
	 */
	public static function render( $attributes = array(), $content = '', $block = null ) {
		$attributes = \wp_parse_args(
			$attributes,
			array(
				'level'     => 'auto',
				'details'   => false,
				'overrides' => array(),
			)
		);
		$manual     = in_array( (string) $attributes['level'], array( '0', '1', '2', '3', '4', '5' ), true );
		$marks      = $manual && ! $attributes['details'] ? array() : self::detect();
		$overrides  = is_array( $attributes['overrides'] ) ? $attributes['overrides'] : array();
		foreach ( $marks as $mark_level => $criteria ) {
			foreach ( $criteria as $key => $implemented ) {
				if ( isset( $overrides[ $key ] ) && in_array( $overrides[ $key ], array( 'yes', 'no' ), true ) ) {
					$marks[ $mark_level ][ $key ] = 'yes' === $overrides[ $key ] ? array( \__( 'Site owner', 'indieweb' ) ) : array();
				}
			}
		}

		$level = 0;
		if ( $manual ) {
			$level = (int) $attributes['level'];
		} else {
			// A level counts when all criteria of this and the lower levels are implemented.
			foreach ( $marks as $mark_level => $criteria ) {
				if ( in_array( array(), $criteria, true ) ) {
					break;
				}
				$level = (int) $mark_level;
			}
		}

		// The shortcode also needs the shared stylesheet.
		\wp_enqueue_style( 'indieweb-indiemark' );
		$title = sprintf(
			/* translators: %d: IndieMark level. */
			\__( 'IndieMark Level %d', 'indieweb' ),
			$level
		);
		$class = 'wp-block-indieweb-indiemark' . ( $attributes['details'] ? ' has-details' : '' );

		// A ring with one segment per level, the reached ones are filled.
		$segments = max( 5, $level );
		$step     = 100 / $segments;
		$seal     = '';
		for ( $segment = 0; $segment < $segments; ++$segment ) {
			$seal .= sprintf(
				'<circle cx="18" cy="18" r="16" pathLength="100" stroke-dasharray="%1$s %2$s" stroke-dashoffset="%3$s"%4$s/>',
				number_format( $step - 2, 2, '.', '' ),
				number_format( 100 - $step + 2, 2, '.', '' ),
				number_format( -1 - $segment * $step, 2, '.', '' ),
				$segment < $level ? '' : ' opacity=".25"'
			);
		}
		$seal = '<svg class="indieweb-indiemark-seal" viewBox="0 0 36 36" width="36" height="36" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="3" transform="rotate(-90 18 18)">' . $seal . '</g><text x="18" y="18" text-anchor="middle" dominant-baseline="central" font-size="15" font-weight="700" fill="currentColor">' . \esc_html( (string) $level ) . '</text></svg>';

		$html  = '<div ' . ( $block instanceof \WP_Block ? \get_block_wrapper_attributes( array( 'class' => $class ) ) : 'class="' . \esc_attr( $class ) . '"' ) . '>';
		$html .= '<p class="indieweb-indiemark-title">' . $seal . '<span>' . \esc_html( $title ) . '</span></p>';
		if ( $attributes['details'] ) {
			$labels = self::labels();
			foreach ( $marks as $mark_level => $criteria ) {
				$html .= '<p class="indieweb-indiemark-level">' . \esc_html(
					sprintf(
						/* translators: 1: IndieMark level, 2: number of met criteria, 3: number of criteria. */
						\__( 'Level %1$d: %2$d of %3$d', 'indieweb' ),
						$mark_level,
						count( array_filter( $criteria ) ),
						count( $criteria )
					)
				) . '</p><ul>';
				foreach ( $criteria as $key => $implemented ) {
					$status = $implemented ? \__( 'Met', 'indieweb' ) : \__( 'Not met', 'indieweb' );
					$html  .= '<li class="' . ( $implemented ? 'is-met' : 'is-not-met' ) . '"><strong>' . \esc_html( $labels[ $key ] ?? $key ) . '</strong>: ' . \esc_html( $status );
					if ( $implemented ) {
						$html .= '<small>' . \esc_html( implode( ', ', $implemented ) ) . '</small>';
					}
					$html .= '</li>';
				}
				$html .= '</ul>';
			}
		}
		return $html . '</div>';
	}
}
