<?php
/**
 * Maintenance / Coming Soon mode.
 * Settings → Maintenance Mode. Logged-in users (or allowed IPs) see the normal site;
 * everyone else gets the waiting page with a 503.
 */

if (!defined('ABSPATH')) exit;

const RV_MM_OPT = 'rv_maintenance';

function rv_mm_opts() {
    return wp_parse_args(get_option(RV_MM_OPT, []), [
        'enabled' => 0,
        'title'   => 'Το νέο μας website <strong>έρχεται σύντομα</strong>',
        'text'    => '',
        'email'   => 'support@shma.gr',
        'bg_id'   => 0, // image or video attachment ID
        'ips'     => '',
        'overlay' => 1,
        'logo'    => 1,
    ]);
}

/* ── Settings page ── */
add_action('admin_menu', function () {
    add_options_page('Maintenance Mode', 'Maintenance Mode', 'manage_options', 'rv-maintenance', 'rv_mm_page');
});

add_action('admin_init', function () {
    register_setting('rv_mm', RV_MM_OPT, [
        'sanitize_callback' => function ($in) {
            return [
                'enabled' => empty($in['enabled']) ? 0 : 1,
                'title'   => wp_kses($in['title'] ?? '', ['strong' => [], 'br' => []]),
                'text'    => sanitize_textarea_field($in['text'] ?? ''),
                'email'   => sanitize_email($in['email'] ?? ''),
                'bg_id'   => absint($in['bg_id'] ?? 0),
                'ips'     => sanitize_textarea_field($in['ips'] ?? ''),
                'overlay' => empty($in['overlay']) ? 0 : 1,
                'logo'    => empty($in['logo']) ? 0 : 1,
            ];
        },
    ]);
});

// Toggling the mode must not leave stale cached pages for visitors.
add_action('update_option_' . RV_MM_OPT, function () {
    if (function_exists('wpfc_clear_all_cache')) wpfc_clear_all_cache(true); // shortcut: WP Fastest Cache only; others → click "Delete Cache"
});

add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook === 'settings_page_rv-maintenance') wp_enqueue_media();
});

function rv_mm_page() {
    $o = rv_mm_opts();
    $n = RV_MM_OPT;
    ?>
    <div class="wrap">
        <h1>Maintenance Mode</h1>
        <form method="post" action="options.php">
            <?php settings_fields('rv_mm'); ?>
            <table class="form-table" role="presentation">
                <tr><th>Ενεργό</th><td><label><input type="checkbox" name="<?= $n ?>[enabled]" value="1" <?php checked($o['enabled']); ?>> Οι επισκέπτες βλέπουν τη σελίδα αναμονής</label></td></tr>
                <tr><th>Τίτλος</th><td><input class="large-text" name="<?= $n ?>[title]" value="<?= esc_attr($o['title']); ?>"><p class="description">Το κομμάτι μέσα σε &lt;strong&gt;…&lt;/strong&gt; βγαίνει πράσινο· το &lt;br&gt; αλλάζει γραμμή.</p></td></tr>
                <tr><th>Μήνυμα (προαιρετικό)</th><td><textarea class="large-text" rows="3" name="<?= $n ?>[text]"><?= esc_textarea($o['text']); ?></textarea></td></tr>
                <tr><th>Email κουμπιού</th><td><input class="regular-text" name="<?= $n ?>[email]" value="<?= esc_attr($o['email']); ?>"></td></tr>
                <tr><th>Φόντο (εικόνα ή βίντεο)</th><td>
                    <input type="hidden" id="rv-mm-bg" name="<?= $n ?>[bg_id]" value="<?= (int) $o['bg_id']; ?>">
                    <button type="button" class="button" id="rv-mm-pick">Επιλογή</button>
                    <button type="button" class="button" id="rv-mm-clear">Αφαίρεση</button>
                    <span id="rv-mm-name"><?= $o['bg_id'] ? esc_html(get_the_title($o['bg_id'])) : ''; ?></span>
                </td></tr>
                <tr><th>Σκούρο overlay</th><td><label><input type="checkbox" name="<?= $n ?>[overlay]" value="1" <?php checked($o['overlay']); ?>> Σκούρο στρώμα πάνω από το φόντο (κλείστο για βίντεο χωρίς κείμενα)</label></td></tr>
                <tr><th>Λογότυπο</th><td><label><input type="checkbox" name="<?= $n ?>[logo]" value="1" <?php checked($o['logo']); ?>> Εμφάνιση λογοτύπου</label></td></tr>
                <tr><th>Επιτρεπόμενες IP</th><td>
                    <textarea class="large-text" rows="3" name="<?= $n ?>[ips]"><?= esc_textarea($o['ips']); ?></textarea>
                    <p class="description">Μία IP ανά γραμμή. Αυτές βλέπουν το κανονικό site χωρίς login. Η δική σας τώρα: <?= esc_html($_SERVER['REMOTE_ADDR'] ?? ''); ?></p>
                </td></tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <script>
    (function () {
        var f, id = document.getElementById('rv-mm-bg'), nm = document.getElementById('rv-mm-name');
        document.getElementById('rv-mm-pick').onclick = function () {
            f = f || wp.media({ multiple: false, library: { type: ['image', 'video'] } })
                .on('select', function () { var a = f.state().get('selection').first().toJSON(); id.value = a.id; nm.textContent = a.title; });
            f.open();
        };
        document.getElementById('rv-mm-clear').onclick = function () { id.value = 0; nm.textContent = ''; };
    })();
    </script>
    <?php
}

/* ── Front-end gate ── */
function rv_mm_blocked() {
    $o = rv_mm_opts();
    if (!$o['enabled']) return false;
    if (is_user_logged_in()) return false;
    if (wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) return false;
    if (in_array($GLOBALS['pagenow'] ?? '', ['wp-login.php'], true)) return false;

    $ips = array_filter(array_map('trim', preg_split('/\R/', $o['ips'])));
    return !in_array($_SERVER['REMOTE_ADDR'] ?? '', $ips, true);
}

add_action('template_redirect', function () {
    if (!rv_mm_blocked()) return;

    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    status_header(503);
    nocache_headers();
    header('Retry-After: 3600');

    $o   = rv_mm_opts();
    $bg  = $o['bg_id'] ? wp_get_attachment_url($o['bg_id']) : '';
    $vid = $bg && str_starts_with((string) get_post_mime_type($o['bg_id']), 'video');
    $logo = $o['logo'] ? wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'full') : '';
    ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= esc_html(wp_strip_all_tags($o['title'])); ?> – <?php bloginfo('name'); ?></title>
    <style>
        @font-face{font-family:'Aeonik Pro';src:url('<?= esc_url(get_template_directory_uri()); ?>/src/fonts/AeonikPro/AeonikProRegular.woff2') format('woff2');font-weight:400;font-display:swap}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:#000100;color:#fff;font-family:'Aeonik Pro',system-ui,sans-serif;font-weight:400;position:relative;overflow:hidden}
        .bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
        .ov{position:absolute;inset:0;background:radial-gradient(ellipse at center,rgba(0,0,0,.8) 0,rgba(0,0,0,.55) 70%)}
        .wrap{position:relative;min-height:100vh;display:flex;flex-direction:column;padding:28px 52px 5vh}
        main{flex:1;display:flex;flex-direction:column;justify-content:center}
        .logo{display:block;align-self:flex-start;height:44px;width:auto;margin-bottom:2.5rem;filter:brightness(0) invert(1)}
        h1{font-size:clamp(2.6rem,4.5vw,5rem);font-weight:400;line-height:1.05;margin:0 0 1.5rem;max-width:900px}
        h1 strong{color:rgb(0,171,69);font-weight:400}
        p{font-size:clamp(15px,4vw,1.1rem);line-height:1.25;margin:0 0 2rem;max-width:520px;text-wrap:balance}
        h1+.btn{margin-top:1.5rem}
        .btns{display:flex;flex-wrap:wrap;gap:20px 40px}
        .btn{display:inline-flex;align-items:center;gap:1.2rem;color:#f8f8f8;text-decoration:none;font-size:17px;font-weight:400;line-height:1}
        .btn i{width:42px;height:42px;border:1px solid rgb(0,171,69);border-radius:4px;display:grid;place-items:center;transition:background .3s}
        .btn svg{width:7px;height:9px}
        .btn:hover i,.btn:focus-visible i{background:rgb(0,171,69)}
        .btn:focus-visible{outline:2px solid #fff;outline-offset:4px}
        @media(max-width:600px){.wrap{padding:20px 16px 40px}.btns{flex-wrap:nowrap;gap:10px}.btn{font-size:13px;gap:.6rem;white-space:nowrap}.btn i{width:34px;height:34px}}
    </style>
</head>
<body>
    <?php if ($bg && $vid): ?>
        <video class="bg" src="<?= esc_url($bg); ?>" autoplay muted loop playsinline></video>
    <?php elseif ($bg): ?>
        <img class="bg" src="<?= esc_url($bg); ?>" alt="">
    <?php endif; ?>
    <?php if ($o['overlay']): ?><div class="ov"></div><?php endif; ?>
    <div class="wrap">
        <main>
            <?php if ($logo): ?><img class="logo" src="<?= esc_url($logo); ?>" alt="<?= esc_attr(get_bloginfo('name')); ?>"><?php endif; ?>
            <h1><?= wp_kses($o['title'], ['strong' => [], 'br' => []]); ?></h1>
            <?php if ($o['text']): ?><p><?= nl2br(esc_html($o['text'])); ?></p><?php endif; ?>
            <?php if ($o['email']): ?>
                <a class="btn" href="mailto:<?= esc_attr($o['email']); ?>"><i><svg viewBox="0 0 7 9"><path d="M.98.98l4.15 3.5L.98 8" stroke="#fff" stroke-width="1.95" stroke-linecap="round" fill="none"/></svg></i>Επικοινωνήστε μαζί μας</a>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
    <?php
    exit;
}, 0);
