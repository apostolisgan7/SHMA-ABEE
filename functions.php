<?php
/**
 * Ruined Theme functions and definitions
 *
 * @package Ruined
 */

if (!defined('RUINED_VERSION')) {
    define('RUINED_VERSION', '1.0.0');
}

// Register shop sidebar
add_action('widgets_init', function() {
    register_sidebar(array(
        'name'          => esc_html__('Shop Sidebar', 'ruined'),
        'id'            => 'sidebar-shop',
        'description'   => esc_html__('Add widgets here to appear in your shop sidebar.', 'ruined'),
        'before_widget' => '<section id="%1$s" class="widget %2$s mb-8">',
        'after_widget'  => '</section>',
        'before_title'  => '<h3 class="widget-title text-lg font-semibold mb-4">',
        'after_title'   => '</h3>',
    ));
});

// --- Theme Includes ---
$includes = [
    'includes/theme-setup.php',       // Theme setup and features
    'includes/vite.php',              // Vite asset loading
    'includes/analytics.php',         // Google Tag Manager (production only)
    'includes/admin.php',             // Admin area customizations
    'includes/admin-docs.php',        // Admin-only "Τεκμηρίωση" viewer (renders woocommerce-admin-docs.md)
    'includes/shortcodes.php',        // Custom shortcodes
    'includes/utilities.php',         // Utility functions
    'includes/translations.php',      // Site-wide English -> Greek string overrides
    'includes/protected-files.php',   // Members-only PDF gate
    'includes/acf.php',               // Advanced Custom Fields configuration
    'includes/account-roles/login_forms.php',       // Custom Forms for login
    'includes/account-roles/account-roles.php',       // Custom Forms for login
    'includes/blocks.php',            // Custom Gutenberg blocks
    'includes/services.php',          // Services archive/breadcrumb consolidation
    'includes/blog.php',              // Blog listing: AJAX category tabs, load more, featured post
    'includes/woocommerce/configurations.php',       // WooCommerce customizations
    'includes/woocommerce/load-more.php',       // WooCommerce load more
    'includes/woocommerce/catalog-menu-sync.php',       // Catalog Menu category sync
    'includes/woocommerce/variation-icons.php',         // Positional swatch icons (Πάχος/Διάσταση Α-Β-Γ)
    'pages-hero.php',
    'includes/maintenance-mode.php',  // Coming soon / maintenance mode (Settings → Maintenance Mode)
];


// Load theme files
foreach ($includes as $file) {
    $filepath = get_template_directory() . '/' . $file;
    if (file_exists($filepath)) {
        require_once $filepath;
    }
}








add_action( 'init', function() {
    if ( class_exists( 'WooCommerce' ) && function_exists( 'WC' ) ) {
        if ( null === WC()->session ) {
            WC()->session = new WC_Session_Handler();
            WC()->session->init();
        }
    }
}, 5 );

// Επιπλέον fix αν το σφάλμα επιμένει σε REST API/Admin περιβάλλον
add_filter( 'woocommerce_persist_notices', '__return_true' );