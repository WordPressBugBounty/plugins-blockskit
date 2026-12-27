<?php
/**
 * Links of a classic starter site import (Appearance > Demo Import).
 *
 * The classic demo files keep the links of the live demo site (https://demo.blockskit.com/<demo>/about-us/) in
 * menus, buttons and templates, and the classic importer only changes file addresses. After that import, every link
 * to a page of the imported demo is changed to the same page on this site: an imported page by its path, the demo's
 * home to this site's home. A page this site does not have keeps its live demo link (better than a link that finds
 * nothing). Files (wp-content, wp-includes), other demos, other sites and "#" links stay as they are. Only what the
 * import just saved is changed.
 *
 * @package Blockskit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Points the demo's own links to this site after a classic import.
 */
final class Bk_Classic_Links {

	/**
	 * Post types the classic import saves that can hold links.
	 */
	const TYPES = array( 'wp_navigation', 'wp_template_part', 'wp_template', 'wp_block', 'page', 'post' );

	/**
	 * Hooks.
	 */
	public static function init() {
		// Before the importer's own callback (10), which deletes its list of new IDs.
		add_action( 'wp_ajax_complete_screen', array( __CLASS__, 'classic_finished' ), 6 );
	}

	/**
	 * Hosts of the live demo sites (filter: blockskit_classic_demo_hosts).
	 *
	 * @return string[]
	 */
	public static function hosts() {
		return array_values( array_filter( array_map( 'strtolower', (array) apply_filters( 'blockskit_classic_demo_hosts', array( 'demo.blockskit.com' ) ) ) ) );
	}

	/**
	 * The classic import is done: point the demo's links to this site.
	 */
	public static function classic_finished() {
		if ( ! check_ajax_referer( 'advanced-import', 'wpnonce', false ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$ids   = get_transient( 'imported_post_ids' ); // Old ID => new ID; also file URLs.
		$posts = array();
		foreach ( is_array( $ids ) ? $ids : array() as $old => $new ) {
			if ( is_numeric( $old ) && is_numeric( $new ) && in_array( get_post_type( (int) $new ), self::TYPES, true ) ) {
				$posts[] = (int) $new;
			}
		}
		self::fix_posts( $posts );
	}

	/**
	 * Point the demo's links in these posts to this site.
	 *
	 * @param int[] $post_ids Imported posts.
	 * @return int Number of posts changed.
	 */
	public static function fix_posts( array $post_ids ) {
		$contents = array();
		foreach ( array_unique( array_map( 'intval', $post_ids ) ) as $id ) {
			$post = get_post( $id );
			if ( $post && in_array( $post->post_type, self::TYPES, true ) ) {
				$contents[ $id ] = (string) $post->post_content;
			}
		}
		$base = self::demo_base( $contents );
		if ( '' === $base ) {
			return 0;
		}
		$changed = 0;
		foreach ( $contents as $id => $content ) {
			$fixed = self::replace( $content, $base );
			if ( $fixed !== $content ) {
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $id,
							'post_content' => $fixed,
						)
					)
				);
				++$changed;
			}
		}
		return $changed;
	}

	/**
	 * Address of the imported demo on the live demo site: the demo most links point to.
	 *
	 * @param string[] $contents Block markup.
	 * @return string For example "https://demo.blockskit.com/online-marketing/", or '' when there is none.
	 */
	public static function demo_base( array $contents ) {
		$hosts = self::hosts();
		if ( ! $hosts ) {
			return '';
		}
		$count = array();
		$re    = '#https?://(' . implode( '|', array_map( 'preg_quote', $hosts ) ) . ')/([a-z0-9][a-z0-9-]*)(?=[/"\'?\#\s<]|$)#i';
		foreach ( $contents as $content ) {
			if ( preg_match_all( $re, $content, $m, PREG_SET_ORDER ) ) {
				foreach ( $m as $hit ) {
					$sub = strtolower( $hit[2] );
					if ( in_array( $sub, array( 'wp-content', 'wp-includes', 'wp-json', 'wp-admin' ), true ) ) {
						continue;
					}
					$key           = 'https://' . strtolower( $hit[1] ) . '/' . $sub . '/';
					$count[ $key ] = isset( $count[ $key ] ) ? $count[ $key ] + 1 : 1;
				}
			}
		}
		if ( ! $count ) {
			return '';
		}
		arsort( $count );
		return (string) key( $count );
	}

	/**
	 * Change the links of one demo in block markup; files and every other byte stay.
	 *
	 * @param string $content Block markup.
	 * @param string $base    Demo address, ending with "/".
	 * @return string
	 */
	public static function replace( $content, $base ) {
		$parts = wp_parse_url( $base );
		if ( empty( $parts['host'] ) || empty( $parts['path'] ) || false === stripos( $content, $parts['host'] . $parts['path'] ) && false === stripos( $content, $parts['host'] . rtrim( $parts['path'], '/' ) ) ) {
			return $content;
		}
		// Block settings and HTML keep "/" unescaped (WordPress saves block settings with unescaped slashes).
		$re = '#https?://' . preg_quote( $parts['host'], '#' ) . preg_quote( rtrim( $parts['path'], '/' ), '#' ) . '(?=[/"\'?\#\s<\\\\]|$)((?:/[^"\'\s<>?\#\\\\]*)*)((?:\?[^"\'\s<>\#\\\\]*)?)((?:\#[^"\'\s<>\\\\]*)?)#i';
		return (string) preg_replace_callback(
			$re,
			static function ( $m ) {
				$path = trim( $m[1], '/' );
				if ( preg_match( '#^(wp-content|wp-includes|wp-json|wp-admin)(/|$)#', $path ) || preg_match( '#\.[a-z0-9]{2,5}$#i', $path ) ) {
					return $m[0]; // A file: the importer handles files.
				}
				$url = self::local_url( $path );
				return '' === $url ? $m[0] : $url . $m[2] . $m[3];
			},
			$content
		);
	}

	/**
	 * Address on this site for a path of the demo.
	 *
	 * @param string $path Path inside the demo, without slashes at the ends ('' for its home).
	 * @return string Address, or '' when this site has no such page.
	 */
	public static function local_url( $path ) {
		if ( '' === $path ) {
			return home_url( '/' );
		}
		$page = get_page_by_path( $path, OBJECT, array( 'page', 'post' ) );
		if ( $page && 'publish' === $page->post_status ) {
			if ( (int) get_option( 'page_on_front' ) === (int) $page->ID ) {
				return home_url( '/' );
			}
			return (string) get_permalink( $page );
		}
		return '';
	}
}
