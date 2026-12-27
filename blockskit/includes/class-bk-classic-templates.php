<?php
/**
 * WooCommerce templates of a classic demo import (Appearance > Demo Import).
 *
 * A demo can bring its own cart and checkout templates, saved for WooCommerce and not for a theme. They name the theme
 * the demo was made with for the header and footer. WordPress shows nothing for a header or footer of a theme that is
 * not active. After the import those blocks name the active theme when it has that header or footer. Only what the
 * import just saved is changed.
 *
 * @package Blockskit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gives imported WooCommerce templates the header and footer of the active theme.
 */
final class Bk_Classic_Templates {

	/**
	 * Hooks.
	 */
	public static function init() {
		// Before the importer's own callback (10), which deletes its list of new IDs.
		add_action( 'wp_ajax_complete_screen', array( __CLASS__, 'classic_finished' ), 7 );
	}

	/**
	 * The classic import is done: correct its WooCommerce templates.
	 */
	public static function classic_finished() {
		if ( ! check_ajax_referer( 'advanced-import', 'wpnonce', false ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$ids = get_transient( 'imported_post_ids' ); // Old ID => new ID; also file URLs.
		foreach ( is_array( $ids ) ? $ids : array() as $old => $new ) {
			$post = is_numeric( $old ) && is_numeric( $new ) ? get_post( (int) $new ) : null;
			if ( ! $post || 'wp_template' !== $post->post_type || ! has_term( 'woocommerce/woocommerce', 'wp_theme', $post ) ) {
				continue;
			}
			$fixed = self::replace( $post->post_content );
			if ( '' !== $fixed && $fixed !== $post->post_content ) {
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $post->ID,
							'post_content' => $fixed,
						)
					)
				);
			}
		}
	}

	/**
	 * Change the theme of the Template Part blocks to the active one; every other byte stays.
	 *
	 * @param string $content Block markup.
	 * @return string
	 */
	public static function replace( $content ) {
		// Block settings hold no ">" (WordPress saves it as \u003e).
		return (string) preg_replace_callback(
			'/<!-- wp:template-part (\{[^>]*\}) \/-->/',
			static function ( $m ) {
				$block = json_decode( $m[1], true );
				$theme = isset( $block['theme'] ) && is_string( $block['theme'] ) ? $block['theme'] : '';
				// A name with "/" is a plugin's own part, such as WooCommerce's checkout header.
				if ( '' === $theme || get_stylesheet() === $theme || false !== strpos( $theme, '/' ) || empty( $block['slug'] ) || ! is_string( $block['slug'] ) ) {
					return $m[0];
				}
				if ( ! get_block_template( get_stylesheet() . '//' . $block['slug'], 'wp_template_part' ) ) {
					return $m[0];
				}
				return str_replace( '"theme":' . wp_json_encode( $theme ), '"theme":' . wp_json_encode( get_stylesheet() ), $m[0] );
			},
			(string) $content
		);
	}
}
