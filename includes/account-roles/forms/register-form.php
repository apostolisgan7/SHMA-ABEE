<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'sigma_auth_register_form_inside_modal', 'sigma_auth_register_form' );

function sigma_auth_register_form() {
    ?>
    <form  method="post"
       class="woocommerce-form woocommerce-form-register register js-ajax-register-form">

        <?php do_action( 'woocommerce_register_form_start' ); ?>

        <input type="hidden"
               name="nonce"
               value="<?php echo wp_create_nonce( 'sigma-register' ); ?>">

        <!-- hidden role (αλλάζει από JS) -->
        <input type="hidden"
               name="sigma_customer_type"
               class="js-auth-role-input"
               value="customer">

        <?php 
    // Get the form type (company, municipality, or default to individual)
    $form_type = apply_filters('sigma_register_form_type', 'individual');
    $form_suffix = $form_type !== 'individual' ? '_' . $form_type : '';
    ?>
    
    <!-- ================= EMAIL ================= -->
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field">
        <input type="email"
               class="woocommerce-Input woocommerce-Input--text input-text"
               name="email"
               id="reg_email<?php echo esc_attr($form_suffix); ?>"
               autocomplete="email"
               placeholder=" "
               required>
        <label for="reg_email<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Email', 'ruined' ); ?></label>
    </p>

    <!-- ================= PASSWORD ================= -->
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field floating-field--password">
        <input class="woocommerce-Input woocommerce-Input--text input-text"
               type="password"
               name="password"
               id="register_password<?php echo esc_attr($form_suffix); ?>"
               autocomplete="new-password"
               placeholder=" "
               required />
        <label for="register_password<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Κωδικός Πρόσβασης', 'ruined' ); ?> </label>

        <button type="button"
                class="floating-field__toggle js-password-toggle"
                aria-label="<?php esc_attr_e( 'Εμφάνιση κωδικού', 'ruined' ); ?>">

            <!-- OPEN eye -->
            <span class="icon-eye icon-eye--open">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 5C5.63636 5 2 12 2 12C2 12 5.63636 19 12 19C18.3636 19 22 12 22 12C22 12 18.3636 5 12 5Z"
                      stroke="currentColor" stroke-width="1.5"
                      stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z"
                      stroke="currentColor" stroke-width="1.5"
                      stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>

            <!-- CLOSED eye -->
            <span class="icon-eye icon-eye--closed">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20 14.8335C21.3082 13.3317 22 12 22 12C22 12 18.3636 5 12 5C11.6588 5 11.3254 5.02013 11 5.05822C10.6578 5.09828 10.3244 5.15822 10 5.23552M12 9C12.3506 9 12.6872 9.06015 13 9.17071C13.8524 9.47199 14.528 10.1476 14.8293 11C14.9398 11.3128 15 11.6494 15 12M3 3L21 21M12 15C11.6494 15 11.3128 14.9398 11 14.8293C10.1476 14.528 9.47198 13.8524 9.1707 13C9.11386 12.8392 9.07034 12.6721 9.04147 12.5M4.14701 9C3.83877 9.34451 3.56234 9.68241 3.31864 10C2.45286 11.1282 2 12 2 12C2 12 5.63636 19 12 19C12.3412 19 12.6746 18.9799 13 18.9418"
                      stroke="currentColor" stroke-width="1.5"
                      stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>

        </button>

    <div class="password-strength" aria-live="polite" role="status">
        <div class="password-strength__bars">
            <span></span>
            <span></span>
            <span></span>
            <span></span>
        </div>
        <div class="password-strength__label"></div>
    </div>



    <!-- ================= ΟΝΟΜΑ / ΕΠΩΝΥΜΟ (ΟΛΟΙ) ================= -->
    <div class="sigma-auth-name-row">
        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field">
            <input type="text"
                   class="woocommerce-Input woocommerce-Input--text input-text"
                   name="first_name"
                   id="first_name<?php echo esc_attr($form_suffix); ?>"
                   placeholder=" "
                   required>
            <label for="first_name<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Όνομα', 'ruined' ); ?></label>
        </p>

        <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field">
            <input type="text"
                   class="woocommerce-Input woocommerce-Input--text input-text"
                   name="last_name"
                   id="last_name<?php echo esc_attr($form_suffix); ?>"
                   placeholder=" "
                   required>
            <label for="last_name<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Επώνυμο', 'ruined' ); ?></label>
        </p>
    </div>

    <!-- ================= ΕΠΩΝΥΜΙΑ ΕΤΑΙΡΕΙΑΣ ================= -->
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field js-company-name-field"
       style="display:none;">
        <input type="text"
               class="woocommerce-Input woocommerce-Input--text input-text"
               name="company_name"
               id="company_name<?php echo esc_attr($form_suffix); ?>"
               placeholder=" ">
        <label for="company_name<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Επωνυμία Εταιρείας', 'ruined' ); ?></label>
    </p>

    <!-- ================= ΔΗΜΟΣ ================= -->
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field js-municipality-name-field"
       style="display:none;">
        <input type="text"
               class="woocommerce-Input woocommerce-Input--text input-text"
               name="municipality_name"
               id="municipality_name<?php echo esc_attr($form_suffix); ?>"
               placeholder=" ">
        <label for="municipality_name<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Επωνυμία Φορέα', 'ruined' ); ?></label>
    </p>

    <!-- ================= ΤΗΛΕΦΩΝΟ (ΟΛΟΙ) ================= -->
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field">
        <input type="tel"
               class="woocommerce-Input woocommerce-Input--text input-text"
               name="phone"
               id="phone<?php echo esc_attr($form_suffix); ?>"
               placeholder=" "
               required>
        <label for="phone<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'Τηλέφωνο', 'ruined' ); ?></label>
    </p>

    <!-- ================= ΑΦΜ (ΕΤΑΙΡΕΙΑ / ΔΗΜΟΣ) ================= -->
    <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide floating-field js-vat-field"
       style="display:none;">
        <input type="text"
               class="woocommerce-Input woocommerce-Input--text input-text"
               name="vat"
               id="vat<?php echo esc_attr($form_suffix); ?>"
               placeholder=" ">
        <label for="vat<?php echo esc_attr($form_suffix); ?>"><?php esc_html_e( 'ΑΦΜ', 'ruined' ); ?></label>
    </p>

    <?php do_action( 'woocommerce_register_form' ); ?>

    <!-- ================= NEWSLETTER / ΟΡΟΙ ΧΡΗΣΗΣ ================= -->
    <div class="sigma-auth-consent">
        <label class="sigma-auth-checkbox">
            <input type="checkbox"
                   name="newsletter_optin"
                   id="newsletter_optin<?php echo esc_attr($form_suffix); ?>"
                   value="1">
            <span class="sigma-auth-checkbox__box" aria-hidden="true"></span>
            <span class="sigma-auth-checkbox__text"><?php esc_html_e( 'Επιθυμώ να εγγραφώ στο newsletter', 'ruined' ); ?></span>
        </label>

        <label class="sigma-auth-checkbox">
            <input type="checkbox"
                   name="accept_terms"
                   id="accept_terms<?php echo esc_attr($form_suffix); ?>"
                   value="1"
                   required>
            <span class="sigma-auth-checkbox__box" aria-hidden="true"></span>
            <span class="sigma-auth-checkbox__text"><?php esc_html_e( 'Αποδέχομαι τους όρους χρήσης', 'ruined' ); ?></span>
        </label>
    </div>

    <?php sigma_turnstile_widget(); ?>

    <p class="woocommerce-form-row form-row submit_btn_row">
        <?php
        rv_button_arrow( [
                'text'    => __( 'Ολοκλήρωση Εγγραφής', 'ruined' ),
                'variant' => 'black',
                'class'   => 'sigma-auth-submit sigma-auth-submit--register',
        ] );
        ?>
    </p>

    <?php do_action( 'woocommerce_register_form_end' ); ?>

    </form>
    <?php
}
