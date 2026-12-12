<?php
/**
 * Third party integrations for Indieweb.
 *
 * @package Indieweb
 */

namespace Indieweb;

/**
 * Third party integrations.
 */
class Integrations {

	/**
	 * Initialize integrations.
	 */
	public static function init() {
		\add_filter( 'pubsubhubbub_feed_urls', array( self::class, 'add_pubsubhubbub_feeds' ) );
		\add_filter( 'indieweb_indiemark', array( self::class, 'indiemark' ) );
	}

	/**
	 * IndieMark criteria implemented by other IndieWeb plugins.
	 *
	 * @param array $marks Marks grouped by level, each a list of implementations.
	 * @return array Marks.
	 */
	public static function indiemark( $marks ) {
		if ( Plugin_Installer::is_plugin_active_by_slug( 'indieauth' ) ) {
			$marks[1]['authentication'][] = 'IndieAuth';
		}

		foreach ( array( 'microformats2', 'microformats-2', 'wp-uf2', 'wordpress-uf2' ) as $slug ) {
			if ( Plugin_Installer::is_plugin_active_by_slug( $slug ) ) {
				$marks[1]['markup'][] = 'Microformats2';
			}
		}

		if ( Plugin_Installer::is_plugin_active_by_slug( 'syndication-links' ) ) {
			$marks[2]['syndication'][] = 'Syndication Links';
			$marks[2]['posting_ui'][]  = 'Syndication Links';
		}

		if ( Plugin_Installer::is_plugin_active_by_slug( 'pubsubhubbub' ) ) {
			$marks[3]['push'][] = 'WebSub';
		}

		if ( Plugin_Installer::is_plugin_active_by_slug( 'elasticpress' ) ) {
			$marks[4]['search_backend'][] = 'ElasticPress';
		}
		if ( Plugin_Installer::is_plugin_active_by_slug( 'jetpack-search' ) || ( class_exists( '\Jetpack' ) && \Jetpack::is_module_active( 'search' ) ) ) {
			$marks[4]['search_backend'][] = 'Jetpack Search';
		}

		$replies    = array();
		$webmention = array();

		if ( Plugin_Installer::is_plugin_active_by_slug( Plugin_Installer::POST_KINDS_CLASSIC ) || Plugin_Installer::is_plugin_active_by_slug( Plugin_Installer::POST_KINDS_BLOCK ) ) {
			$marks[2]['post_types'][] = 'Post Kinds';
			$replies[]                = 'Post Kinds';
		}
		if ( \taxonomy_exists( 'kind' ) ) {
			$event = \get_term_by( 'slug', 'event', 'kind' );
			if ( $event && $event->count > 0 ) {
				$marks[5]['events'][] = 'Post Kinds';
			}
		}

		if ( Plugin_Installer::is_plugin_active_by_slug( 'webmention' ) && in_array( 'post', (array) \get_option( 'webmention_support_post_types', array( 'post', 'page' ) ), true ) ) {
			$webmention[] = 'Webmention';
		}

		if ( Plugin_Installer::is_plugin_active_by_slug( 'indieblocks' ) ) {
			$options = (array) \get_option( 'indieblocks_settings', array() );
			if ( ( \wp_is_block_theme() || \current_theme_supports( 'add_block_template_part_support' ) ) && ! empty( $options['add_mf2'] ) ) {
				$marks[1]['markup'][] = 'IndieBlocks';
			}
			if ( ! empty( $options['enable_notes'] ) || ! empty( $options['post_types'] ) ) {
				$marks[2]['post_types'][] = 'IndieBlocks';
			}
			if ( ! isset( $options['enable_blocks'] ) || ! empty( $options['enable_blocks'] ) ) {
				$replies[] = 'IndieBlocks';
			}
			if ( ! empty( $options['webmention'] ) && in_array( 'post', (array) ( $options['webmention_post_types'] ?? array( 'post' ) ), true ) ) {
				$webmention[] = 'IndieBlocks';
			}
		}

		foreach ( $replies as $name ) {
			$marks[3]['replies'][]       = $name;
			$marks[4]['reply_context'][] = $name;
		}
		foreach ( $webmention as $name ) {
			$marks[3]['webmentions'][]     = $name;
			$marks[5]['comment_updates'][] = $name;
			if ( 'open' === \get_option( 'default_comment_status' ) ) {
				$marks[4]['comments'][] = $name;
			}
		}
		if ( $replies && $webmention ) {
			foreach ( array_merge( $replies, $webmention ) as $name ) {
				$marks[4]['responses'][] = $name;
			}
		}

		return $marks;
	}

	/**
	 * Adds the Microformats (2) feed to PubsubHubBub.
	 *
	 * @param array $feeds Array of feed URLs.
	 * @return array Modified array of feed URLs.
	 */
	public static function add_pubsubhubbub_feeds( $feeds ) {
		$feeds[] = \get_post_type_archive_link( 'post' );

		return array_unique( $feeds );
	}
}
