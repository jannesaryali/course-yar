<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class CY_Plugin {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {

        require_once CY_PATH . 'includes/class-cy-cpt.php';
        require_once CY_PATH . 'includes/class-cy-taxonomy.php';
        require_once CY_PATH . 'includes/class-cy-metabox.php';
        require_once CY_PATH . 'includes/class-cy-shortcodes.php';

        // در init_hooks()
        CY_Metabox::instance();

    }

    private function init_hooks() {
        CY_CPT::instance();
        CY_Taxonomy::instance();
        CY_Shortcodes::instance();

        add_action( 'init', array( $this, 'load_textdomain' ) );
        register_activation_hook( CY_FILE, array( $this, 'activate' ) );
        register_deactivation_hook( CY_FILE, array( $this, 'deactivate' ) );
    }


    public function load_textdomain() {
        load_plugin_textdomain(
            'course-yar',
            false,
            dirname( plugin_basename( CY_FILE ) ) . '/languages/'
        );
    }

    /**
     * متد فعال‌سازی (باید استاتیک باشد تا بدون وابستگی به چرخه ساخت نمونه آبجکت اجرا شود)
     */
    public static function activate() {
        // در گام‌های بعد:
        // require_once CY_PATH . 'includes/class-cy-database.php';
        // CY_Database::create_tables();
        
        flush_rewrite_rules();
    }

    /**
     * متد غیرفعال‌سازی
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }
}
