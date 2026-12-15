<?php
/**
 * Auth Modal (Login / Signup)
 * Template Part
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div id="sigma-auth-overlay" class="sigma-auth-overlay" aria-hidden="true" role="dialog" aria-modal="true"
     aria-label="<?php esc_attr_e('Αναδυόμενο παράθυρο σύνδεσης', 'shma'); ?>">
    <div class="sigma-auth-backdrop js-auth-close" tabindex="-1"
         aria-label="<?php esc_attr_e('Κλείσιμο', 'shma'); ?>"></div>

    <div id="sigma-auth-modal" class="sigma-auth-modal" data-auth-mode="login" data-auth-role="individual"
         role="document">

        <!-- Close -->
        <button type="button" class="sigma-auth-close js-auth-close"
                aria-label="<?php esc_attr_e('Κλείσιμο', 'shma'); ?>"
                aria-controls="sigma-auth-modal">
            <span aria-hidden="true">✕</span>
        </button>

        <!-- Header -->
        <div class="sigma-auth-header">
            <div class="sigma-auth-logo-wrap">
                <?= get_custom_logo(); ?>
                <div class="sigma-auth-logo-text">
                </div>

            </div>

            <h2 class="sigma-auth-title sigma-auth-title--login">
                <?php _e('Σύνδεση Λογαριασμού', 'shma'); ?>
            </h2>
            <h2 class="sigma-auth-title sigma-auth-title--signup">
                <?php _e('Δημιουργία Λογαριασμού', 'shma'); ?>
            </h2>

            <p class="sigma-auth-subtitle sigma-auth-subtitle--login">
                <?php _e('Συνδεθείτε με το email και τον κωδικό σας για να έχετε πρόσβαση στον λογαριασμό σας.', 'shma'); ?>
            </p>

        </div>

        <!-- Role tabs -->
        <div class="sigma-auth-roles">
            <div class="sigma-auth-roles-inner" role="tablist"
                 aria-label="<?php esc_attr_e('Επιλογή τύπου λογαριασμού', 'shma'); ?>">
                <div class="sigma-auth-roles-pill" role="presentation"></div>
                <button type="button"
                        class="sigma-auth-role-btn"
                        data-role="municipality"
                        role="tab"
                        id="tab-municipality"
                        aria-selected="false"
                        tabindex="-1"
                        aria-controls="panel-municipality">
                    <?php _e('Φορείς Δημοσίου', 'shma'); ?>
                </button>
                <button type="button"
                        class="sigma-auth-role-btn"
                        data-role="customer"
                        role="tab"
                        id="tab-individual"
                        aria-selected="false"
                        tabindex="-1"
                        aria-controls="panel-individual">
                    <?php _e('Κατασκευαστικός Κλάδος', 'shma'); ?>
                </button>
                <button type="button"
                        class="sigma-auth-role-btn"
                        data-role="company"
                        role="tab"
                        id="tab-company"
                        aria-selected="false"
                        tabindex="-1"
                        aria-controls="panel-company">
                    <?php _e('Εταιρείες', 'shma'); ?>
                </button>

            </div>
        </div>

        <!-- Body -->
        <div class="sigma-auth-body" data-lenis-prevent>


            <div id="panel-individual" class="sigma-auth-panel sigma-auth-pane--login is-active" role="tabpanel"
                 aria-labelledby="tab-individual" tabindex="0">
                <?php
                do_action('sigma_auth_login_form_inside_modal');
                ?>
            </div>

            <div id="panel-company" class="sigma-auth-panel sigma-auth-pane--signup" role="tabpanel"
                 aria-labelledby="tab-company" tabindex="0" hidden>
                <?php
                // Add a filter to set the form type to company before loading the form
                add_filter('sigma_register_form_type', function () {
                    return 'company';
                });
                do_action('sigma_auth_register_form_inside_modal');
                remove_filter('sigma_register_form_type', function () {
                    return 'company';
                });
                ?>
            </div>

            <div id="panel-municipality" class="sigma-auth-panel sigma-auth-pane--signup" role="tabpanel"
                 aria-labelledby="tab-municipality" tabindex="0" hidden>
                <?php
                // Add a filter to set the form type to municipality before loading the form
                add_filter('sigma_register_form_type', function () {
                    return 'municipality';
                });
                do_action('sigma_auth_register_form_inside_modal');
                remove_filter('sigma_register_form_type', function () {
                    return 'municipality';
                });
                ?>
            </div>

        </div>

        <!-- Footer -->
        <div class="sigma-auth-footer">
            <div class="sigma-auth-footer-left">
                <a class="sigma-auth-toggle js-auth-toggle">
                    <span class="sigma-auth-toggle-login">
                        <?php _e('Δημιουργία Λογαριασμού', 'shma'); ?>
                    </span>
                    <span class="sigma-auth-toggle-signup">
                        <?php _e('Έχετε ήδη λογαριασμό; Σύνδεση', 'shma'); ?>
                    </span>
                </a>

                <a class="sigma-auth-forgot js-auth-forgot"
                   href="<?php echo esc_url(wp_lostpassword_url()); ?>">
                    <?php _e('Ξεχάσατε τον κωδικό σας;', 'shma'); ?>
                </a>

            </div>

            <span class="sigma-auth-footer-brand">
           © 2026 ΣΗΜΑ Α.Β.Ε.Ε.
            </span>
        </div>

    </div>
</div>


<script>
    document.addEventListener('click', (e) => {
        const toggle = e.target.closest('.js-password-toggle');
        if (!toggle) return;

        const wrapper = toggle.closest('.floating-field--password');
        if (!wrapper) return;

        const input = wrapper.querySelector('input');
        if (!input) return;

        e.preventDefault();

        if (input.type === 'password') {
            input.type = 'text';
            toggle.classList.add('is-visible');
        } else {
            input.type = 'password';
            toggle.classList.remove('is-visible');
        }
    });

</script>
