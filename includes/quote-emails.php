<?php
/**
 * YITH Request a Quote emails: no customer name greeting, no prices anywhere.
 */
defined( 'ABSPATH' ) || exit;

// Prices hidden in quote emails/tables. The PDF is still attached; its totals block is emptied below.
add_filter( 'pre_option_ywraq_quote_my_account_hide_price_new_quote', fn() => 'yes' );
add_filter( 'pre_option_ywraq_hide_price', fn() => 'yes' );
add_filter( 'ywraq_hide_prices_email_admin', '__return_true' );

// The quote email table (sent quote) prints wc_price() unconditionally: blank it while the table renders.
$ruined_blank_price = fn() => '';
add_action( 'yith_ywraq_email_before_raq_table', function () use ( $ruined_blank_price ) {
    add_filter( 'wc_price', $ruined_blank_price, 99 );
} );
add_action( 'yith_ywraq_email_after_raq_table', function () use ( $ruined_blank_price ) {
    remove_filter( 'wc_price', $ruined_blank_price, 99 );
} );

// Greeting: "Αγαπητέ πελάτη ΟΝΟΜΑ," -> "Καλωσήλθατε στη ΣΗΜΑ," (text lives in the DB email settings).
add_filter( 'woocommerce_email_format_string', function ( $string, $email ) {
    if ( ! is_object( $email ) || 0 !== strpos( (string) $email->id, 'ywraq' ) ) {
        return $string;
    }
    return preg_replace( '/Αγαπητ[έήΕΉ]\s+πελάτ[ηΗ]\s+[^,\n<]*,/u', 'Καλωσήλθατε στη ΣΗΜΑ,', $string );
}, 10, 2 );

// WooCommerce order emails ("Στοιχεία παραγγελίας…") for quote orders: product + qty only, no prices/totals.
add_action( 'woocommerce_email_order_details', function ( $order ) {
    if ( ! $order instanceof WC_Order || 'yes' !== $order->get_meta( 'ywraq_raq' ) ) {
        return;
    }
    remove_action( 'woocommerce_email_order_details', array( WC()->mailer(), 'order_details' ), 10 );
    echo '<h2>' . esc_html( sprintf( 'Αίτημα Προσφοράς #%s', $order->get_order_number() ) ) . '</h2>';
    echo '<table cellspacing="0" cellpadding="6" style="width:100%;border:1px solid #eee;border-collapse:collapse;"><tr><th style="text-align:left;border:1px solid #eee;">Προϊόν</th><th style="border:1px solid #eee;">Ποσότητα</th></tr>';
    foreach ( $order->get_items() as $item ) {
        echo '<tr><td style="border:1px solid #eee;">' . esc_html( $item->get_name() ) . '</td><td style="text-align:center;border:1px solid #eee;">' . esc_html( $item->get_quantity() ) . '</td></tr>';
    }
    echo '</table>';
}, 5 );
// Re-attach WC's own renderer after each email so normal orders are unaffected.
add_action( 'woocommerce_email_order_details', function () {
    if ( ! has_action( 'woocommerce_email_order_details', array( WC()->mailer(), 'order_details' ) ) ) {
        add_action( 'woocommerce_email_order_details', array( WC()->mailer(), 'order_details' ), 10, 4 );
    }
}, 99 );

// Drop the "Hello from <site>!" tagline from WooCommerce emails (its source isn't in code, so strip it from the final HTML).
add_filter( 'woocommerce_mail_content', fn( $html ) => preg_replace( '/Hello from [^<!]*!\s*/u', '', $html ) );

// PDF template builder: drop the totals block (all prices). Unit price/Subtotal columns are switched off in YITH > PDF Template.
add_filter( 'ywraq_pdf_builder_render_product_totals', '__return_empty_string' );
