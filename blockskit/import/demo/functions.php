<?php
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) exit;

/**
 * The Blockskit Import hooks callback functionality of the plugin.
 *
 */
class Bk_Import_Hooks {

    private $hook_suffix;

    public static function instance() {

        static $instance = null;

        if ( null === $instance ) {
            $instance = new self();
        }

        return $instance;
    }

    /**
     * Initialize the class and set its properties.
     *
     */
    public function __construct() {
        add_action( 'switch_theme', array( $this, 'flush_transient' ) );
        if( class_exists( 'Advanced_Import' ) ){
            add_action( 'init', array( $this, 'bk_template_import_remove') );
        }
    }

    /**
     * Check to see if advanced import plugin is not installed or activated.
     * Adds the Demo Import menu under Apperance.
     *
     */
    public function import_menu() {
        if( !class_exists( 'Advanced_Import' ) ){
            $this->hook_suffix[] = add_theme_page( esc_html__( 'Demo Import ','blockskit' ), esc_html__( 'Demo Import','blockskit'  ), 'manage_options', 'advanced-import', array( $this, 'demo_import_screen' ) );
        } 
    }

    /**
     * Enqueue styles.
     *
     */
    public function enqueue_styles( $hook_suffix ) {
        if ( !is_array( $this->hook_suffix ) || !in_array( $hook_suffix, $this->hook_suffix ) ){
            return;
        }
    
        wp_enqueue_style( 'bk-demo-import', BK_TEMPLATE_URL . 'assets/demo-import.css',array( 'wp-admin' ), '1.0.0', 'all' );
    }

    /**
     * Enqueue scripts.
     *
     */
    public function enqueue_scripts( $hook_suffix ) {
        if ( !is_array($this->hook_suffix) || !in_array( $hook_suffix, $this->hook_suffix )){
            return;
        }

        wp_enqueue_script( 'bk-demo-import', BK_TEMPLATE_URL . 'assets/demo-import.js', array( 'jquery' ), '1.0.0', true );
        wp_localize_script( 'bk-demo-import', 'bk_import', array(
            'btn_text' => esc_html__( 'Processing...', 'blockskit' ),
            'nonce'    => wp_create_nonce( 'bk_import_nonce' )
        ) );
    }

    /**
     * Deletes the demo upon theme switch.
     *
     */
    public function flush_transient(){
        delete_transient( 'bk_import_demo_lists' );
    }

    /**
     * The demo import menu page content.
     *
     */
    public function demo_import_screen() {
        ?>
        <div id="ads-notice">
            <div class="ads-container">
                <img class="ads-screenshot" src="<?php echo esc_url( bk_import_get_theme_screenshot() ) ?>" >
                <div class="ads-notice">
                    <h2>
                        <?php
                        printf(
                            /* translators: %1$s: Theme name. */
                            esc_html__( 'Thank you for choosing %1$s! It is detected that an essential plugin, Advanced Import, is not activated. Importing demos for %1$s can begin after pressing the button below.', 'blockskit' ), '<strong>'. esc_html( wp_get_theme()->get('Name') ). '</strong>');
                        ?>
                    </h2>

                    <p class="plugin-install-notice"><?php esc_html_e( 'Clicking the button below will install and activate the Advanced Import plugin.', 'blockskit' ); ?></p>

                    <a class="ads-gsm-btn button button-primary" href="#" data-name="" data-slug="" aria-label="<?php esc_html_e( 'Get started with the Theme', 'blockskit' ); ?>">
                        <?php esc_html_e( 'Install Now', 'blockskit' );?>
                    </a>
                </div>
            </div>
        </div>
        <?php

    }

    /**
     * Installs or activates advanced import plugin if not detected as such.
     *
     */
    public function install_advanced_import() {

        check_ajax_referer( 'bk_import_nonce', 'security' );

        $slug   = 'advanced-import';
        $plugin = 'advanced-import/advanced-import.php';
        $status = array(
            'install' => 'plugin',
            'slug'    => sanitize_key( wp_unslash( $slug ) ),
        );
        $status['redirect'] = admin_url( '/themes.php?page=advanced-import&browse=all&at-gsm-hide-notice=welcome' );

        if ( is_plugin_active_for_network( $plugin ) || is_plugin_active( $plugin ) ) {
            // Plugin is activated
            wp_send_json_success( $status );
        }

        if ( ! current_user_can( 'install_plugins' ) ) {
            $status['errorMessage'] = __( 'Sorry, you are not allowed to install plugins on this site.', 'blockskit' );
            wp_send_json_error( $status );
        }

        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/plugin-install.php';

        // Looks like a plugin is installed, but not active.
        if ( file_exists( WP_PLUGIN_DIR . '/' . $slug ) ) {
            $plugin_data          = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
            $status['plugin']     = $plugin;
            $status['pluginName'] = $plugin_data['Name'];

            if ( current_user_can( 'activate_plugin', $plugin ) && is_plugin_inactive( $plugin ) ) {
                $result = activate_plugin( $plugin );

                if ( is_wp_error( $result ) ) {
                    $status['errorCode']    = $result->get_error_code();
                    $status['errorMessage'] = $result->get_error_message();
                    wp_send_json_error( $status );
                }

                wp_send_json_success( $status );
            }
        }

        $api = plugins_api(
            'plugin_information',
            array(
                'slug'   => sanitize_key( wp_unslash( $slug ) ),
                'fields' => array(
                    'sections' => false,
                ),
            )
        );

        if ( is_wp_error( $api ) ) {
            $status['errorMessage'] = $api->get_error_message();
            wp_send_json_error( $status );
        }

        $status['pluginName'] = $api->name;

        $skin     = new WP_Ajax_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader( $skin );
        $result   = $upgrader->install( $api->download_link );

        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            $status['debug'] = $skin->get_upgrade_messages();
        }

        if ( is_wp_error( $result ) ) {
            $status['errorCode']    = $result->get_error_code();
            $status['errorMessage'] = $result->get_error_message();
            wp_send_json_error( $status );
        } elseif ( is_wp_error( $skin->result ) ) {
            $status['errorCode']    = $skin->result->get_error_code();
            $status['errorMessage'] = $skin->result->get_error_message();
            wp_send_json_error( $status );
        } elseif ( $skin->get_errors()->get_error_code() ) {
            $status['errorMessage'] = $skin->get_error_messages();
            wp_send_json_error( $status );
        } elseif ( is_null( $result ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            WP_Filesystem();
            global $wp_filesystem;

            $status['errorCode']    = 'unable_to_connect_to_filesystem';
            $status['errorMessage'] = __( 'Unable to connect to the filesystem. Please confirm your credentials.', 'blockskit' );

            // Pass through the error from WP_Filesystem if one was raised.
            if ( $wp_filesystem instanceof WP_Filesystem_Base && is_wp_error( $wp_filesystem->errors ) && $wp_filesystem->errors->get_error_code() ) {
                $status['errorMessage'] = esc_html( $wp_filesystem->errors->get_error_message() );
            }

            wp_send_json_error( $status );
        }

        $install_status = install_plugin_install_status( $api );

        if ( current_user_can( 'activate_plugin', $install_status['file'] ) && is_plugin_inactive( $install_status['file'] ) ) {
            $result = activate_plugin( $install_status['file'] );

            if ( is_wp_error( $result ) ) {
                $status['errorCode']    = $result->get_error_code();
                $status['errorMessage'] = $result->get_error_message();
                wp_send_json_error( $status );
            }
        }

        wp_send_json_success( $status );

    }
    /**
     * Demo list of the Blockskit with their recommended plugins.
     *
     */
    public function bk_import_demo_import_lists( $demos ){

        $demo_lists = array();
        $theme_slug = bk_import_get_theme_slug();
        if( bk_import_theme_check( 'blockskit' ) ){
            $demo_lists = get_transient( 'bk_import_demo_lists' );
            if ( ! is_array( $demo_lists ) || ! $demo_lists ) {
                $demo_lists = $this->bk_import_fetch_demo_lists( $theme_slug );
            }
        }
        if ( ! is_array( $demo_lists ) ) {
            $demo_lists = array();
        }
        if ( ! is_array( $demos ) ) {
            $demos = array();
        }

        return array_merge( $demo_lists, $demos );
    }

    /**
     * Fetches the demo list from GitLab. A failed request (for example a 429 rate limit) never breaks the screen: the
     * last good list is used, and the next try waits 10 minutes.
     *
     * @param string $theme_slug Active theme slug; its demos are listed first.
     * @return array
     */
    private function bk_import_fetch_demo_lists( $theme_slug ){
        $backup = get_option( 'bk_import_demo_lists_backup', array() );
        $backup = is_array( $backup ) ? $backup : array();
        if ( get_transient( 'bk_import_demo_lists_retry' ) ) {
            return $backup;
        }
        $list_url = 'https://gitlab.com/api/v4/projects/46250773/repository/files/v2%2Fblockskit-demo-list%2Ejson?ref=master';
        $response = wp_remote_get( $list_url, array( 'timeout' => 20, 'user-agent' => 'Blockskit/' . BLOCKSKIT_PLUGIN_VERSION ) );
        $body     = 200 === (int) wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
        $lists    = is_array( $body ) && ! empty( $body['content'] ) ? json_decode( base64_decode( $body['content'] ), true ) : null;
        if ( ! is_array( $lists ) || ! $lists ) {
            set_transient( 'bk_import_demo_lists_retry', 1, 10 * MINUTE_IN_SECONDS );
            return $backup;
        }
        if ( $theme_slug ) {
            $first = array();
            foreach ( array( $theme_slug, $theme_slug . '-pro' ) as $slug ) {
                if ( isset( $lists[ $slug ] ) ) {
                    $first[ $slug ] = $lists[ $slug ];
                }
            }
            $lists = array_merge( $first, $lists );
        }
        set_transient( 'bk_import_demo_lists', $lists, DAY_IN_SECONDS );
        update_option( 'bk_import_demo_lists_backup', $lists, false );
        return $lists;
    }

    /**
     * Includes options in advanced export plugin demo zip.
     *
     */
    public function bk_import_include_options( $included_options ){
        $my_options = array(
            'site_logo',
            'site_icon'
        );
        return array_unique (array_merge( $included_options, $my_options));
    }

    /**
     * Replaces attachment id during demo import.
     *
     */
    public function bk_import_replace_attachment_ids( $replace_attachment_ids ){

        /*attachments IDS*/
        $attachment_ids = array(
            'site_logo',
            'site_icon'
        );
                
        return array_merge( $replace_attachment_ids, $attachment_ids );
    }

    /**
     * Remove Template Import.
     *
     */
    public function bk_template_import_remove(){
        // Check if Advance Import Function exist
        if ( ! function_exists( 'advanced_import_admin_template' ) ) {
            return;
        };

        // remove template import hook from admin menu
        remove_action('admin_menu', [ advanced_import_admin_template(), 'add_theme_menu' ] );
    }
}

/**
 * Begins execution of the hooks.
 *
 */
function bk_import_hooks( ) {
    return Bk_Import_Hooks::instance();
}