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
        'name'          => esc_html__('Shop Sidebar', 'shma'),
        'id'            => 'sidebar-shop',
        'description'   => esc_html__('Add widgets here to appear in your shop sidebar.', 'shma'),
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
    'includes/quote-emails.php',      // YITH quote emails: no name greeting, no prices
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
// TI Wishlist: the default title is stored as HTML entities (&Lambda;…) and gets escaped again on output.
foreach ( array( 'tinvwl_wishlist_header_title', 'tinvwl_default_wishlist_title' ) as $tag ) {
    add_filter( $tag, function ( $title ) {
        // shortcut: two decode passes cover single/double-encoded titles, add more if a third level ever shows up.
        return html_entity_decode( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ), ENT_QUOTES, 'UTF-8' );
    } );
}

/**
 * ERP availability label ("Κατόπιν Παραγγελίας" …). The ERP sync stores it as the global
 * attribute pa_erp_availability; the old _erp_availability meta is kept as a fallback.
 */
function rv_get_erp_availability( $product_id ) {
    $terms = taxonomy_exists( 'pa_erp_availability' ) ? wp_get_post_terms( $product_id, 'pa_erp_availability', array( 'fields' => 'names' ) ) : array();
    if ( ! is_wp_error( $terms ) && $terms ) {
        return $terms[0];
    }
    return (string) get_post_meta( $product_id, '_erp_availability', true );
}

// "In stock" filter: also hide products the ERP labels "Κατόπιν Παραγγελίας" (YITH counts backorder as in stock).
add_action( 'woocommerce_product_query', function ( $q ) {
    if ( empty( $_GET['instock_filter'] ) ) {
        return;
    }
    $mq   = (array) $q->get( 'meta_query' );
    $mq[] = array(
        'relation' => 'OR',
        array( 'key' => '_erp_availability', 'compare' => 'NOT EXISTS' ),
        array( 'key' => '_erp_availability', 'value' => 'Κατόπιν', 'compare' => 'NOT LIKE' ),
    );
    $q->set( 'meta_query', $mq );

    if ( taxonomy_exists( 'pa_erp_availability' ) ) {
        $ids = get_terms( array( 'taxonomy' => 'pa_erp_availability', 'name__like' => 'Κατόπιν', 'fields' => 'ids', 'hide_empty' => false ) );
        if ( $ids && ! is_wp_error( $ids ) ) {
            $tq   = (array) $q->get( 'tax_query' );
            $tq[] = array( 'taxonomy' => 'pa_erp_availability', 'field' => 'term_id', 'terms' => $ids, 'operator' => 'NOT IN' );
            $q->set( 'tax_query', $tq );
        }
    }
} );
