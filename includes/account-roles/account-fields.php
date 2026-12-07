<?php
if (!defined('ABSPATH')) exit;

/**
 * Add custom fields in WooCommerce Account Details
 */
add_action('woocommerce_edit_account_form', function () {

    $user_id = get_current_user_id();
    $user    = wp_get_current_user();

    $phone = get_user_meta($user_id, 'phone', true);
    $vat   = get_user_meta($user_id, 'vat', true);
    // Stored as billing_address_1 so YITH's quote form autofills it natively
    $address = get_user_meta($user_id, 'billing_address_1', true);

    ?>

    <fieldset>
        <legend><?php esc_html_e('Επιπλέον Στοιχεία', 'shma'); ?></legend>
        <?php if (in_array('company', $user->roles)) :

            $company = get_user_meta($user_id, 'company_name', true);
            ?>

            <!-- Company Name -->
            <p class="woocommerce-form-row form-row form-row-wide">
                <label for="company_name"><?php esc_html_e('Επωνυμία Εταιρείας', 'shma'); ?></label>
                <input type="text"
                       name="company_name"
                       id="company_name"
                       value="<?php echo esc_attr($company); ?>">
            </p>

        <?php endif; ?>

        <?php if (in_array('municipality', $user->roles)) :

            $municipality = get_user_meta($user_id, 'municipality_name', true);
            ?>

            <!-- Municipality Name -->
            <p class="woocommerce-form-row form-row form-row-wide">
                <label for="municipality_name"><?php esc_html_e('Επωνυμία Φορέα', 'shma'); ?></label>
                <input type="text"
                       name="municipality_name"
                       id="municipality_name"
                       value="<?php echo esc_attr($municipality); ?>">
            </p>

        <?php endif; ?>

        <!-- Phone -->
        <p class="woocommerce-form-row form-row form-row-wide">
            <label for="phone"><?php esc_html_e('Τηλέφωνο', 'shma'); ?></label>
            <input type="text"
                   name="phone"
                   id="phone"
                   value="<?php echo esc_attr($phone); ?>">
        </p>

        <!-- Address -->
        <p class="woocommerce-form-row form-row form-row-wide">
            <label for="billing_address_1"><?php esc_html_e('Διεύθυνση', 'shma'); ?></label>
            <input type="text"
                   name="billing_address_1"
                   id="billing_address_1"
                   value="<?php echo esc_attr($address); ?>">
        </p>

        <!-- VAT (all roles; also prefills the quote form) -->
        <p class="woocommerce-form-row form-row form-row-wide">
            <label for="vat"><?php esc_html_e('ΑΦΜ', 'shma'); ?></label>
            <input type="text"
                   name="vat"
                   id="vat"
                   value="<?php echo esc_attr($vat); ?>">
        </p>



    </fieldset>

    <?php
});


/**
 * Save custom fields
 */
add_action('woocommerce_save_account_details', function ($user_id) {

    if (isset($_POST['phone'])) {
        update_user_meta($user_id, 'phone', sanitize_text_field($_POST['phone']));
    }

    if (isset($_POST['vat'])) {
        update_user_meta($user_id, 'vat', sanitize_text_field($_POST['vat']));
    }

    if (isset($_POST['billing_address_1'])) {
        update_user_meta($user_id, 'billing_address_1', sanitize_text_field($_POST['billing_address_1']));
    }

    if (isset($_POST['company_name'])) {
        update_user_meta($user_id, 'company_name', sanitize_text_field($_POST['company_name']));
    }

    if (isset($_POST['municipality_name'])) {
        update_user_meta($user_id, 'municipality_name', sanitize_text_field($_POST['municipality_name']));
    }

});

add_action('woocommerce_save_account_details_errors', function ($errors, $user) {

    $user_roles = ! empty($user->roles) ? $user->roles : get_userdata($user->ID)->roles;

    if (in_array('company', $user_roles)) {
        if (empty($_POST['vat'])) {
            $errors->add('vat_error', __('Το ΑΦΜ είναι υποχρεωτικό για εταιρείες.', 'shma'));
        }
    }

}, 10, 2);

