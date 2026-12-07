<?php
// ACF fields
$image = get_field('image');
$video_field = get_field('video');
$title = get_field('title');
$sub_texts = get_field('sub_texts');
$hero_boxes = get_field('hero_box');

// Normalize video field to a plain URL string regardless of ACF field type
// (File/Image field types return an array, URL/Text/oEmbed return a string)
$video_url = '';
if (is_array($video_field)) {
    $video_url = $video_field['url'] ?? '';
} elseif (is_string($video_field)) {
    $video_url = $video_field;
}
$video_url = trim((string) $video_url);

// detect video platform
$video_type = '';
$video_embed = '';

if ($video_url) {

    // Self-hosted video
    if (preg_match('/\.(mp4|webm|ogg)$/i', $video_url)) {
        $video_type = 'self';
        $video_embed = '
            <video class="hero-video" autoplay muted loop playsinline>
                <source src="' . esc_url($video_url) . '" type="video/mp4">
            </video>';
    } // YouTube
    elseif (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
        $video_type = 'youtube';

        preg_match('/(youtu\.be\/|v=)([^&]+)/', $video_url, $matches);
        $youtube_id = $matches[2] ?? '';

        $video_embed = '
            <iframe
                class="hero-video"
                src="https://www.youtube.com/embed/' . $youtube_id . '?autoplay=1&mute=1&controls=0&loop=1&playlist=' . $youtube_id . '&playsinline=1&modestbranding=1&rel=0"
                frameborder="0"
                allow="autoplay; fullscreen"
                allowfullscreen>
            </iframe>';
    } // Vimeo
    elseif (strpos($video_url, 'vimeo.com') !== false) {
        $video_type = 'vimeo';

        preg_match('/vimeo\.com\/(\d+)/', $video_url, $matches);
        $vimeo_id = $matches[1] ?? '';

        $video_embed = '
            <iframe
                class="hero-video"
                src="https://player.vimeo.com/video/' . $vimeo_id . '?background=1&autoplay=1&loop=1&muted=1"
                frameborder="0"
                allowfullscreen>
            </iframe>';
    }
}
?>

<div class="service-hero section-full-width
    <?= esc_attr($block['className'] ?? ''); ?>
    <?= !empty($block['align']) ? 'align' . esc_attr($block['align']) : ''; ?>">

    <?php if (!empty($image['url'])): ?>
        <!-- ✅ LCP Image Fix -->
        <img
                class="service-hero__bg"
                src="<?= esc_url($image['url']); ?>"
                alt=""
                loading="eager"
                decoding="async"
                fetchpriority="high"
        >
    <?php endif; ?>

    <?php if ($video_url && $video_type): ?>
        <!-- Video Background -->
        <div class="service-hero__video-wrapper">
            <?= $video_embed; ?>
        </div>
    <?php endif; ?>

    <!-- Overlay -->
    <div class="service-hero__overlay"></div>

    <!-- Content -->
    <div class="service-hero__inner container sec_padding">
        <div class="service-hero__content">

            <div class="breadcumbs_title">
                <?php
                if (function_exists('rank_math_the_breadcrumbs')) {
                    echo '<div class="rv-breadcrumbs">';
                    rank_math_the_breadcrumbs();
                    echo '</div>';
                }
                ?>

                <?php if (!empty($title)): ?>
                    <h1 class="service-hero__title" data-animate="title-reveal" data-animate-trigger="load">
                        <?= wp_kses_post($title); ?>
                    </h1>
                <?php endif; ?>
            </div>

            <div class="bottom_content" data-animate="fade-up" data-animate-trigger="load" data-animate-delay="0.4">

                <?php if (!empty($sub_texts['sub_title'])): ?>
                    <div class="service-hero__subtitle">
                        <?= esc_html($sub_texts['sub_title']); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($sub_texts['sub_text'])): ?> <p class="service-hero__text">
                    <?= esc_html($sub_texts['sub_text']); ?>
                </p>
                <?php endif; ?>

                <?php
                $button = $sub_texts['button_link'] ?? null;

                if (!empty($button)) {
                    rv_button_arrow([
                            'text' => $button['title'] ?? __('Επικοινωνήστε μαζί μας', 'shma'),
                            'url' => $button['url'] ?? '#',
                            'target' => $button['target'] ?? '_self',
                            'variant' => 'white',
                            'icon_position' => 'left',
                    ]);
                }
                ?>

            </div>
        </div>

        <?php if ($hero_boxes): ?>
            <div class="service-hero__boxes" data-animate="stagger-fade" data-animate-trigger="load" data-animate-delay="0.6">
                <?php foreach ($hero_boxes as $box): ?>
                    <?php $box_link = $box['link'] ?? []; ?>
                    <article class="hero-box">

                        <a class="hero__link"
                           href="<?= esc_url($box_link['url'] ?? '#'); ?>"
                           target="<?= esc_attr($box_link['target'] ?? '_self'); ?>">
                        </a>

                        <?php if (!empty($box['image'])): ?>
                            <div class="hero-box__image">
                                <img
                                        src="<?= esc_url($box['image']['url']); ?>"
                                        alt="<?= esc_attr($box['title']); ?>"
                                        loading="lazy">
                            </div>
                        <?php endif; ?>

                        <div class="hero-box__content">
                            <span class="related_title">
                                <?= __('ΣΧΕΤΙΚΟ ΑΡΘΡΟ', 'shma'); ?>
                            </span>

                            <h3 class="hero-box__title">
                                <?= esc_html($box['title']); ?>
                            </h3>

                            <div class="hero-box__link">
                                <?= esc_html($box_link['title'] ?? '' ?: __('Διάβασε περισσότερα', 'shma')); ?>

                                <span class="hero-box__icon">
                                    <svg width="7" height="9" viewBox="0 0 7 9">
                                        <path
                                                d="M0.977505 0.977581L5.12476 4.48757L0.977504 7.99756"
                                                stroke="white"
                                                stroke-width="1.95503"
                                                stroke-linecap="round"/>
                                    </svg>
                                </span>
                            </div>
                        </div>

                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>