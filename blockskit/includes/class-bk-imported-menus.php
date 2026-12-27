<?php
/**
 * Menus of the last demo import.
 *
 * Headers and footers name their menu by the ID it had on the starter site. After an import the menu has another ID
 * here. This class remembers which menu is which, so Bk_Menu_Ref can show the right one in a theme's own
 * header and footer files, and it corrects the IDs in the headers and footers that the classic import (Appearance >
 * Demo Import) saves. Sites that imported before this was added have no saved list and stay as they are.
 *
 * @package Blockskit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remembers and corrects menu IDs of an import.
 */
final class Bk_Imported_Menus {

	const OPTION = 'blockskit_imported_menus';

	/**
	 * IDs without a menu of their own, in the order they are asked for, by site ID, for this request.
	 *
	 * @var array[]
	 */
	private static $unknown = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		// Before the importer's own callback (10), which deletes its list of new IDs.
		add_action( 'wp_ajax_complete_screen', array( __CLASS__, 'classic_finished' ), 5 );
	}

	/**
	 * Remember the menus of an import.
	 *
	 * @param array $menus   Menu ID on the starter site => menu ID here.
	 * @param int[] $posts   Imported posts; the menus of its headers and footers are read from them.
	 * @param int   $primary Menu for a header when the headers name none.
	 */
	public static function save( array $menus, array $posts, $primary = 0 ) {
		$used = array(
			'header' => array(),
			'footer' => array(),
		);
		foreach ( $posts as $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post || 'wp_template_part' !== $post->post_type ) {
				continue;
			}
			$area = self::area( $post );
			if ( isset( $used[ $area ] ) ) {
				$used[ $area ] = array_merge( $used[ $area ], array_intersect( self::refs( $post->post_content ), $menus ) );
			}
		}
		if ( ! $used['header'] && $primary ) {
			$used['header'][] = (int) $primary;
		}
		update_option(
			self::OPTION,
			array(
				'menus'  => array_map( 'intval', $menus ),
				'header' => array_values( array_unique( $used['header'] ) ),
				'footer' => array_values( array_unique( $used['footer'] ) ),
			)
		);
	}

	/**
	 * The classic import is done: correct the menu IDs in what it saved and remember its menus.
	 */
	public static function classic_finished() {
		if ( ! check_ajax_referer( 'advanced-import', 'wpnonce', false ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$ids   = get_transient( 'imported_post_ids' ); // Old ID => new ID; also file URLs.
		$menus = array();
		$posts = array();
		foreach ( is_array( $ids ) ? $ids : array() as $old => $new ) {
			if ( ! is_numeric( $old ) || ! is_numeric( $new ) ) {
				continue;
			}
			$type = get_post_type( (int) $new );
			if ( 'wp_navigation' === $type ) {
				$menus[ (int) $old ] = (int) $new;
			} elseif ( in_array( $type, array( 'wp_template_part', 'wp_template', 'wp_block', 'page', 'post' ), true ) ) {
				$posts[ (int) $new ] = $type;
			}
		}
		if ( ! $menus ) {
			return;
		}

		$missing = array(); // Headers whose menu was not part of the import.
		foreach ( $posts as $post_id => $type ) {
			$content = (string) get_post( $post_id )->post_content;
			$fixed   = self::replace_refs(
				$content,
				static function ( $ref, $alone ) use ( $menus, $type, $post_id, &$missing ) {
					// The importer imports the menus before the template parts and corrects an ID there when it is the
					// block's only setting.
					if ( $alone && 'wp_template_part' === $type && in_array( $ref, $menus, true ) ) {
						return $ref;
					}
					if ( ! isset( $menus[ $ref ] ) ) {
						$missing[ $post_id ] = true;
						return $ref;
					}
					return $menus[ $ref ];
				}
			);
			self::update( $post_id, $content, $fixed );
		}

		self::save( $menus, array_diff( array_keys( $posts ), array_keys( $missing ) ), self::newest( $menus ) );

		$saved = get_option( self::OPTION );
		if ( empty( $saved['header'] ) ) {
			return;
		}
		foreach ( array_keys( $missing ) as $post_id ) {
			$post = get_post( $post_id );
			if ( 'wp_template_part' !== $post->post_type || 'header' !== self::area( $post ) ) {
				continue; // An unknown menu in a footer column stays empty: the main menu would be wrong there.
			}
			$fixed = self::replace_refs(
				$post->post_content,
				static function ( $ref ) use ( $menus, $saved ) {
					return in_array( $ref, $menus, true ) ? $ref : $saved['header'][0];
				}
			);
			self::update( $post_id, $post->post_content, $fixed );
		}
	}

	/**
	 * The menu to show for an ID that is no menu on this site.
	 *
	 * @param int    $ref  Menu ID in the theme's file.
	 * @param string $area 'header', 'footer' or '' (elsewhere).
	 * @return int|null Menu ID; 0 when there is none to show; null when no import was remembered.
	 */
	public static function find( $ref, $area ) {
		$saved = get_option( self::OPTION );
		if ( ! is_array( $saved ) || ! isset( $saved['menus'], $saved['header'], $saved['footer'] ) ) {
			return null;
		}
		$menu = isset( $saved['menus'][ $ref ] ) ? (int) $saved['menus'][ $ref ] : 0;
		// The same ID can be another demo's footer menu when the active theme is not the one of the imported demo.
		$other = array( 'header' => 'footer', 'footer' => 'header' );
		if ( $menu && isset( $other[ $area ] ) && in_array( $menu, $saved[ $other[ $area ] ], true ) && ! in_array( $menu, $saved[ $area ], true ) ) {
			$menu = 0;
		}
		if ( ! self::is_menu( $menu ) ) {
			$menu = 0;
		}
		if ( ! $menu && 'footer' !== $area ) {
			// A header with two menus (a shop) gets the starter site's two header menus, in their order.
			$site = get_current_blog_id();
			if ( ! isset( self::$unknown[ $site ][ $ref ] ) ) {
				self::$unknown[ $site ][ $ref ] = isset( self::$unknown[ $site ] ) ? count( self::$unknown[ $site ] ) : 0;
			}
			$headers = array_values( array_filter( $saved['header'], array( __CLASS__, 'is_menu' ) ) );
			$place   = self::$unknown[ $site ][ $ref ];
			$menu    = isset( $headers[ $place ] ) ? $headers[ $place ] : ( $headers ? $headers[0] : 0 );
		}
		return (int) $menu;
	}

	/**
	 * Whether an ID is a published menu.
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	public static function is_menu( $id ) {
		$post = $id ? get_post( $id ) : null;
		return $post && 'wp_navigation' === $post->post_type && 'publish' === $post->post_status;
	}

	/**
	 * Area of a template part.
	 *
	 * @param \WP_Post $post Template part.
	 * @return string
	 */
	private static function area( $post ) {
		$terms = get_the_terms( $post, 'wp_template_part_area' );
		$area  = is_array( $terms ) && $terms ? $terms[0]->slug : '';
		return self::area_of( $area, $post->post_name );
	}

	/**
	 * Header or footer, from the area or else the slug of a template part.
	 *
	 * @param string $area Area.
	 * @param string $slug Slug.
	 * @return string 'header', 'footer' or ''.
	 */
	public static function area_of( $area, $slug ) {
		foreach ( array( (string) $area, (string) $slug ) as $text ) {
			foreach ( array( 'header', 'footer' ) as $name ) {
				if ( 0 === strpos( $text, $name ) ) {
					return $name;
				}
			}
		}
		return '';
	}

	/**
	 * Menu IDs of the Navigation blocks in block markup.
	 *
	 * @param string $content Block markup.
	 * @return int[]
	 */
	private static function refs( $content ) {
		$refs = array();
		self::replace_refs(
			$content,
			static function ( $ref ) use ( &$refs ) {
				$refs[] = $ref;
				return $ref;
			}
		);
		return $refs;
	}

	/**
	 * Change the menu IDs of the Navigation blocks; every other byte stays.
	 *
	 * @param string   $content Block markup.
	 * @param callable $change  Gets the ID and whether it is the block's only setting; returns the new ID.
	 * @return string
	 */
	private static function replace_refs( $content, $change ) {
		if ( false === strpos( (string) $content, '<!-- wp:navigation {' ) ) {
			return $content;
		}
		// Block settings hold no ">" (WordPress saves it as \u003e).
		return (string) preg_replace_callback(
			'/(<!-- wp:navigation \{[^>]*?"ref":)(\d+)(?=([,}])[^>]*-->)/',
			static function ( $m ) use ( $change ) {
				$alone = '<!-- wp:navigation {"ref":' === $m[1] && '}' === $m[3];
				return $m[1] . (int) call_user_func( $change, (int) $m[2], $alone );
			},
			$content
		);
	}

	/**
	 * Save changed content.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $old     Content before.
	 * @param string $new     Content after.
	 */
	private static function update( $post_id, $old, $new ) {
		if ( '' !== $new && $new !== $old ) {
			wp_update_post(
				wp_slash(
					array(
						'ID'           => $post_id,
						'post_content' => $new,
					)
				)
			);
		}
	}

	/**
	 * The most recent of the imported menus: the one the starter site shows in a header without a menu ID.
	 *
	 * @param int[] $menus Menu IDs.
	 * @return int
	 */
	private static function newest( array $menus ) {
		$found = get_posts(
			array(
				'post_type'      => 'wp_navigation',
				'post_status'    => 'publish',
				'post__in'       => array_values( $menus ),
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		return $found ? (int) $found[0] : 0;
	}
}
