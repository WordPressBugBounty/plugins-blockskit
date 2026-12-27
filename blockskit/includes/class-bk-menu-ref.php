<?php
/**
 * Menus with a fixed ID in a theme's header or footer.
 *
 * A theme file can carry the ID its menu had on the site it was made on ("ref" of the Navigation block). On another
 * site that ID can belong to a page or a template, and WordPress then shows its content in place of the menu. Such an
 * ID is ignored while the block is rendered, so WordPress picks a menu as for a block without one. On a site without any
 * published menu WordPress would create one for that, so the block shows nothing there. Nothing is saved.
 *
 * On a site with a starter site imported since Bk_Imported_Menus was added, the block shows the imported
 * menu that belongs to the ID, also when the ID belongs to nothing here (WordPress shows an empty menu for that).
 *
 * @package Blockskit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Navigation block menu ID check.
 */
final class Bk_Menu_Ref {

	/**
	 * Whether a site has a published menu, by site ID, for this request.
	 *
	 * @var bool[]
	 */
	private static $has_menu = array();

	/**
	 * Areas of the template parts being rendered, innermost last ('header', 'footer' or '').
	 *
	 * @var string[]
	 */
	private static $areas = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		// Not render_block_data: before WordPress 6.8 a nested block can keep the attributes it had before that filter.
		add_filter( 'register_block_type_args', array( __CLASS__, 'wrap' ), 20, 2 );
	}

	/**
	 * Check the menu ID before the Navigation block's own render callback gets it.
	 *
	 * @param array  $args Block type arguments.
	 * @param string $name Block name.
	 * @return array
	 */
	public static function wrap( $args, $name ) {
		if ( ! in_array( $name, array( 'core/navigation', 'core/template-part' ), true ) || empty( $args['render_callback'] ) || ! is_callable( $args['render_callback'] ) ) {
			return $args;
		}
		$render = $args['render_callback'];
		if ( 'core/template-part' === $name ) {
			$args['render_callback'] = static function ( $attributes, $content = '', $block = null ) use ( $render ) {
				self::$areas[] = self::area( $attributes );
				$html          = call_user_func( $render, $attributes, $content, $block );
				array_pop( self::$areas );
				return $html;
			};
			return $args;
		}
		$args['render_callback'] = static function ( $attributes, $content = '', $block = null ) use ( $render ) {
			$attributes = self::checked( $attributes );
			return false === $attributes ? '' : call_user_func( $render, $attributes, $content, $block );
		};
		return $args;
	}

	/**
	 * Area of a template part block. A part inside a header or footer belongs to it.
	 *
	 * @param mixed $attributes Block attributes.
	 * @return string 'header', 'footer' or ''.
	 */
	private static function area( $attributes ) {
		$area = '';
		if ( is_array( $attributes ) ) {
			$area = isset( $attributes['area'] ) ? $attributes['area'] : ( isset( $attributes['tagName'] ) ? $attributes['tagName'] : '' );
			$area = Bk_Imported_Menus::area_of( $area, isset( $attributes['slug'] ) ? $attributes['slug'] : '' );
		}
		return '' === $area && self::$areas ? end( self::$areas ) : $area;
	}

	/**
	 * The attributes without a menu ID that belongs to published content other than a menu. WordPress shows no wrong
	 * content for any other ID (a menu of any status, an unpublished post, nothing), so those stay. After an import the
	 * imported menu is used, also for an ID of nothing.
	 *
	 * @param mixed $attributes Block attributes.
	 * @return mixed False when the ID is wrong and the site has no published menu: show nothing.
	 */
	public static function checked( $attributes ) {
		if ( ! is_array( $attributes ) ) {
			return $attributes;
		}
		foreach ( array( 'ref', 'navigationMenuId' ) as $key ) { // The second one is the old name of the first.
			$ref  = isset( $attributes[ $key ] ) && is_numeric( $attributes[ $key ] ) ? (int) $attributes[ $key ] : 0;
			$post = $ref ? get_post( $ref ) : null;
			if ( $ref && ( ! $post || ( 'wp_navigation' !== $post->post_type && 'publish' === $post->post_status ) ) ) {
				$area = self::$areas ? end( self::$areas ) : '';
				$menu = Bk_Imported_Menus::find( $ref, $area );
				if ( $menu ) {
					$attributes[ $key ] = $menu;
					continue;
				}
				if ( null === $menu && ! $post ) {
					continue; // No import remembered: an ID of nothing is left to WordPress.
				}
				// The main menu would be wrong in a footer column, so a menu the import does not know shows nothing there.
				if ( ( 0 === $menu && 'footer' === $area ) || ! self::has_menu() ) {
					return false;
				}
				unset( $attributes[ $key ] );
			}
		}
		return $attributes;
	}

	/**
	 * Whether WordPress finds a published menu to fall back to (same query as WP_Navigation_Fallback, which creates a
	 * menu when it finds none).
	 *
	 * @return bool
	 */
	private static function has_menu() {
		$site = get_current_blog_id();
		if ( ! isset( self::$has_menu[ $site ] ) ) {
			$query                   = new \WP_Query(
				array(
					'post_type'              => 'wp_navigation',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'order'                  => 'DESC',
					'orderby'                => 'date',
					'post_status'            => 'publish',
					'posts_per_page'         => 1,
				)
			);
			self::$has_menu[ $site ] = count( $query->posts ) > 0;
		}
		return self::$has_menu[ $site ];
	}
}
