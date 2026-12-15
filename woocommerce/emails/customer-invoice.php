<?php
/**
 * Theme override: customer invoice / order details email.
 * Quote orders: no name greeting, no payment link (prices are hidden in includes/quote-emails.php).
 *
 * @var WC_Order $order
 * @var string   $email_heading
 * @var string   $additional_content
 * @var bool     $sent_to_admin
 * @var bool     $plain_text
 * @var WC_Email $email
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_quote = 'yes' === $order->get_meta( 'ywraq_raq' );

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p>Καλωσήλθατε στη ΣΗΜΑ,</p>
<?php if ( $is_quote ) : ?>
	<p>Ακολουθούν τα στοιχεία του αιτήματος προσφοράς σας:</p>
<?php elseif ( $order->needs_payment() ) : ?>
	<p>
		<?php
		printf(
			'Δημιουργήθηκε μια παραγγελία για εσάς στο %1$s. Μπορείτε να πραγματοποιήσετε την πληρωμή εδώ: %2$s',
			esc_html( get_bloginfo( 'name', 'display' ) ),
			'<a href="' . esc_url( $order->get_checkout_payment_url() ) . '">Πληρωμή παραγγελίας</a>'
		);
		?>
	</p>
<?php else : ?>
	<p>Στοιχεία της παραγγελίας σας από <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?>:</p>
<?php endif; ?>

<?php
do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email );
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
