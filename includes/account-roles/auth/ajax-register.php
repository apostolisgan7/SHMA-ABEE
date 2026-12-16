<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_ajax_sigma_register', 'sigma_ajax_register' );
add_action( 'wp_ajax_nopriv_sigma_register', 'sigma_ajax_register' );

function sigma_ajax_register() {

    // 🔐 Nonce Check
    if ( ! check_ajax_referer( 'sigma-register', 'nonce', false ) ) {
        wp_send_json_error([
            'html' => '<ul class="woocommerce-error"><li>' . __( 'Security error.', 'shma' ) . '</li></ul>'
        ], 403);
    }

    // 🚦 Rate limit: 5 tries / 10 λεπτά / IP
    $rl_key = sigma_rl_key( 'sigma_register' );
    $rl     = sigma_rate_limit_check( $rl_key, 10, 600 );

    if ( ! $rl['allowed'] ) {
        wp_send_json_error([
            'html' => '<ul class="woocommerce-error"><li>' .
                sprintf(
                    __( 'Πολλές προσπάθειες. Δοκίμασε ξανά σε %d δευτ.', 'shma' ),
                    (int) $rl['retry_after']
                ) .
                '</li></ul>'
        ], 429);
    }

    // 🍯 Honeypot / timing / Turnstile / success limit — before any validation or VIES call
    $spam_msg = sigma_registration_trap_error() ?? sigma_turnstile_error() ?? sigma_registration_success_limit_error();
    if ( $spam_msg ) {
        sigma_rate_limit_hit( $rl_key, 600 );
        wp_send_json_error([
            'html' => '<ul class="woocommerce-error"><li>' . esc_html( $spam_msg ) . '</li></ul>'
        ], 400);
    }

    $errors = new WP_Error();

    // Sanitize and validate customer type
    $type = isset($_POST['sigma_customer_type']) ? sanitize_text_field($_POST['sigma_customer_type']) : '';
    $allowed_types = ['customer', 'company', 'municipality'];

    if ( $type === '' ) {
        $errors->add('type_required', __( 'Παρακαλώ επιλέξτε τύπο λογαριασμού (Φορείς Δημοσίου, Κατασκευαστικός Κλάδος ή Εταιρείες).', 'shma' ));
    } elseif (!in_array($type, $allowed_types, true)) {
        $errors->add('invalid_type', __( 'Μη έγκυρος τύπος λογαριασμού.', 'shma' ));
    }

    // Κοινά πεδία (Phone) — ίδιος κανόνας με το native WC registration path (register.php): Ελλάδα, 10 ψηφία
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    if ( empty($phone) ) {
        $errors->add('phone_required', __( 'Το τηλέφωνο είναι υποχρεωτικό.', 'shma' ));
    } elseif ( strlen( preg_replace( '/\D/', '', $phone ) ) !== 10 ) {
        $errors->add('phone_format', __( 'Το τηλέφωνο πρέπει να έχει 10 ψηφία.', 'shma' ));
    }

    // Όνομα / Επώνυμο (υποχρεωτικά για όλους τους τύπους)
    $first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
    $last_name  = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
    if ( empty($first_name) || empty($last_name) ) {
        $errors->add('name_required', __( 'Το όνομα και το επώνυμο είναι υποχρεωτικά.', 'shma' ));
    }

    // Αποδοχή όρων χρήσης (υποχρεωτική)
    $accept_terms = isset($_POST['accept_terms']) && $_POST['accept_terms'] === '1';
    if ( ! $accept_terms ) {
        $errors->add('terms_required', __( 'Πρέπει να αποδεχτείτε τους όρους χρήσης.', 'shma' ));
    }

    $newsletter_optin = isset($_POST['newsletter_optin']) && $_POST['newsletter_optin'] === '1';

    if ( in_array($type, ['customer', 'company', 'municipality'], true) ) {
        if ( in_array($type, ['customer', 'company'], true) ) {
            $company_name = isset($_POST['company_name']) ? sanitize_text_field($_POST['company_name']) : '';
            if ( empty($company_name) ) {
                $errors->add('company_required', __( 'Η επωνυμία εταιρείας είναι υποχρεωτική.', 'shma' ));
            }
        }

        if ( $type === 'municipality' ) {
            $municipality_name = isset($_POST['municipality_name']) ? sanitize_text_field($_POST['municipality_name']) : '';
            if ( empty($municipality_name) ) {
                $errors->add('municipality_required', __( 'Το όνομα δήμου είναι υποχρεωτικό.', 'shma' ));
            }
        }

        $vat = isset($_POST['vat']) ? sanitize_text_field($_POST['vat']) : '';
        if (empty($vat)) {
            $errors->add('vat_required', __( 'Το ΑΦΜ είναι υποχρεωτικό.', 'shma' ));
        } else {
            $vat = preg_replace('/\D/', '', $vat);
            if (strlen($vat) !== 9) {
                $errors->add('vat_format', __( 'Το ελληνικό ΑΦΜ πρέπει να έχει 9 ψηφία.', 'shma' ));
            }
            if ($type === 'company' && ! sigma_validate_vat_vies('EL', $vat)) {
                $errors->add('vat_invalid', __( 'Το ΑΦΜ δεν είναι έγκυρο στο VIES.', 'shma' ));
            }
        }
    }

    // ⛔ Αν υπάρχουν errors στο validation
    if ( $errors->has_errors() ) {
        sigma_rate_limit_hit( $rl_key, 600 );
        foreach ( $errors->get_error_messages() as $msg ) {
            wc_add_notice( $msg, 'error' );
        }
        ob_start();
        wc_print_notices();
        wp_send_json_error([ 'html' => ob_get_clean() ], 400);
    }

    wc_clear_notices();

    // 👤 Account Credentials Validation
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($email) || !is_email($email)) {
        $errors->add('invalid_email', __( 'Παρακαλώ δώστε ένα έγκυρο email.', 'shma' ));
    }
    if (empty($password) || strlen($password) < 8) {
        $errors->add('weak_password', __( 'Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες.', 'shma' ));
    }

    if ($errors->has_errors()) {
        sigma_rate_limit_hit( $rl_key, 600 );
        foreach ( $errors->get_error_messages() as $msg ) {
            wc_add_notice( $msg, 'error' );
        }
        ob_start();
        wc_print_notices();
        wp_send_json_error([ 'html' => ob_get_clean() ]);
    }

    // 🛠 Δημιουργία Χρήστη μέσω WooCommerce
    // Απενεργοποιούμε το WC welcome email (θα στείλουμε custom pending email)
    add_filter( 'woocommerce_email_enabled_customer_new_account', '__return_false' );

    $user_id = wc_create_new_customer( $email, '', $password, [
        'first_name' => $first_name,
        'last_name'  => $last_name,
    ] );

    remove_filter( 'woocommerce_email_enabled_customer_new_account', '__return_false' );

    if ( is_wp_error( $user_id ) ) {
        sigma_rate_limit_hit( $rl_key, 600 );
        wc_add_notice( $user_id->get_error_message(), 'error' );
        ob_start();
        wc_print_notices();
        wp_send_json_error([ 'html' => ob_get_clean() ]);
    }

    /**
     * -----------------------------------------------------------------
     * 🚀 PENDING APPROVAL LOGIC (όλοι οι τύποι λογαριασμού)
     * -----------------------------------------------------------------
     */

    // 1. Ορισμός κατάστασης σε "pending"
    update_user_meta($user_id, '_sigma_account_status', 'pending');
    update_user_meta($user_id, '_sigma_accepted_terms', current_time('mysql'));
    update_user_meta($user_id, '_sigma_newsletter_optin', $newsletter_optin ? '1' : '0');

    // 2. Ειδοποίηση στον Διαχειριστή (Email)
    $admin_email  = sigma_get_registration_notify_emails();
    $site_name    = 'ΣΗΜΑ'; // χωρίς "ΑΒΕΕ" στα emails (αίτημα πελάτη)
    $contact_name = trim( $first_name . ' ' . $last_name );
    $entity_name  = in_array( $type, [ 'customer', 'company' ], true )
        ? ( isset( $company_name ) ? $company_name : '—' )
        : ( $type === 'municipality'
            ? ( isset( $municipality_name ) ? $municipality_name : '—' )
            : ( $contact_name ?: '—' ) );
    $type_label   = $type === 'company' ? 'Εταιρεία' : ( $type === 'municipality' ? 'Δήμος' : 'Κατασκευαστικός Κλάδος' );
    $approve_url  = admin_url( 'user-edit.php?user_id=' . $user_id );

    $subject = '[' . $site_name . '] Νέα εγγραφή προς έγκριση — ' . $entity_name;

    $message = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,sans-serif;">';
    $message .= '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:32px 0;">';
    $message .= '<tr><td align="center">';
    $message .= '<table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:6px;overflow:hidden;">';

    // Header
    $message .= '<tr><td style="background:#1a1a1a;padding:24px 32px;">';
    $message .= '<p style="margin:0;color:#ffffff;font-size:20px;font-weight:bold;">' . esc_html( $site_name ) . '</p>';
    $message .= '<p style="margin:4px 0 0;color:#aaaaaa;font-size:13px;">Νέος λογαριασμός προς έγκριση</p>';
    $message .= '</td></tr>';

    // Body
    $message .= '<tr><td style="padding:32px;">';
    $message .= '<p style="margin:0 0 24px;font-size:15px;color:#333333;">Ένας νέος χρήστης ζήτησε εγγραφή και περιμένει έγκριση.</p>';

    // Details table
    $message .= '<table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e8e8e8;border-radius:4px;">';
    $rows = [
        [ 'Τύπος',      $type_label ],
        [ 'Επωνυμία',   $entity_name ],
    ];
    if ( in_array( $type, [ 'customer', 'company', 'municipality' ], true ) ) {
        $rows[] = [ 'Υπεύθυνος Επικοινωνίας', $contact_name ?: '—' ];
    }
    $rows[] = [ 'Email',    $email ];
    $rows[] = [ 'Τηλέφωνο', isset( $phone ) ? $phone : '—' ];
    $rows[] = [ 'ΑΦΜ',      isset( $vat ) ? $vat : '—' ];
    foreach ( $rows as $i => $row ) {
        $bg = $i % 2 === 0 ? '#fafafa' : '#ffffff';
        $message .= '<tr style="background:' . $bg . ';">';
        $message .= '<td style="padding:10px 16px;font-size:13px;color:#888888;width:120px;border-bottom:1px solid #e8e8e8;">' . esc_html( $row[0] ) . '</td>';
        $message .= '<td style="padding:10px 16px;font-size:13px;color:#222222;border-bottom:1px solid #e8e8e8;"><strong>' . esc_html( $row[1] ) . '</strong></td>';
        $message .= '</tr>';
    }
    $message .= '</table>';

    // CTA button
    $message .= '<div style="margin:28px 0 0;text-align:center;">';
    $message .= '<a href="' . esc_url( $approve_url ) . '" style="display:inline-block;background:#1a1a1a;color:#ffffff;text-decoration:none;padding:13px 32px;border-radius:4px;font-size:14px;font-weight:bold;">Διαχείριση χρήστη &rarr;</a>';
    $message .= '</div>';

    $message .= '</td></tr>';

    // Footer
    $message .= '<tr><td style="background:#f4f4f4;padding:16px 32px;border-top:1px solid #e8e8e8;">';
    $message .= '<p style="margin:0;font-size:12px;color:#aaaaaa;">Αυτό το email στάλθηκε αυτόματα από το ' . esc_html( $site_name ) . '.</p>';
    $message .= '</td></tr>';

    $message .= '</table></td></tr></table></body></html>';

    $set_html_type = function() { return 'text/html'; };
    add_filter( 'wp_mail_content_type', $set_html_type );
    wp_mail( $admin_email, $subject, $message );

    // Email στον χρήστη: "Λάβαμε την αίτησή σας"
    $user_subject = sprintf( __( 'Λάβαμε την αίτησή σας — %s', 'shma' ), $site_name );
    $user_message  = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,sans-serif;">';
    $user_message .= '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:32px 0;">';
    $user_message .= '<tr><td align="center">';
    $user_message .= '<table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:6px;overflow:hidden;">';
    $user_message .= '<tr><td style="background:#1a1a1a;padding:24px 32px;">';
    $user_message .= '<p style="margin:0;color:#ffffff;font-size:20px;font-weight:bold;">' . esc_html( $site_name ) . '</p>';
    $user_message .= '<p style="margin:4px 0 0;color:#aaaaaa;font-size:13px;">Αίτηση εγγραφής</p>';
    $user_message .= '</td></tr>';
    $user_message .= '<tr><td style="padding:32px;">';
    $user_message .= '<p style="margin:0 0 16px;font-size:15px;color:#333333;">Καλωσήλθατε στη ΣΗΜΑ,</p>';
    $user_message .= '<p style="margin:0 0 16px;font-size:15px;color:#333333;">Λάβαμε την αίτησή σας για εγγραφή στην πλατφόρμα μας.</p>';
    $user_message .= '<p style="margin:0 0 24px;font-size:15px;color:#333333;">Η ομάδα μας θα επεξεργαστεί σύντομα το αίτημα εγγραφής σας. Μόλις ολοκληρωθεί η ενεργοποίηση του λογαριασμού σας, θα λάβετε σχετική ενημέρωση μέσω email.</p>';
    $user_message .= '<div style="background:#f8f8f8;border-left:3px solid #1a1a1a;padding:14px 18px;border-radius:0 4px 4px 0;font-size:13px;color:#555555;">';
    $user_message .= 'Μέχρι τότε ο λογαριασμός σας βρίσκεται σε αναμονή έγκρισης.';
    $user_message .= '</div>';
    $user_message .= '</td></tr>';
    $user_message .= '<tr><td style="background:#f4f4f4;padding:16px 32px;border-top:1px solid #e8e8e8;">';
    $user_message .= '<p style="margin:0;font-size:12px;color:#aaaaaa;">' . esc_html( $site_name ) . ' &mdash; Αυτόματη ειδοποίηση, παρακαλώ μην απαντάτε σε αυτό το email.</p>';
    $user_message .= '</td></tr>';
    $user_message .= '</table></td></tr></table></body></html>';

    wp_mail( $email, $user_subject, $user_message );
    remove_filter( 'wp_mail_content_type', $set_html_type );

    // 3. Επιστροφή JSON Success αλλά ΧΩΡΙΣ redirect (σταματάμε το flow εδώ)
    wp_send_json_success([
        'redirect'    => false,
        'html'        => '<div class="woocommerce-message">' . __( 'Η εγγραφή ολοκληρώθηκε! Ο λογαριασμός σας τελεί υπό έγκριση από τη διαχείριση. Θα λάβετε email μόλις ενεργοποιηθεί.', 'shma' ) . '</div>',
        'vat_valid'   => true, // Το θεωρούμε true για το UI αφού πέρασε το validation
        'vat_message' => __( 'Το ΑΦΜ καταχωρήθηκε επιτυχώς.', 'shma' ),
    ]);
}
