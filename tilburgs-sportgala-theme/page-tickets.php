<?php
/**
 * Template Name: Tickets
 * Template Post Type: page
 */

defined('ABSPATH') || exit;

$css_path = '/assets/css/terugblik.css';
$css_file = get_template_directory() . $css_path;

wp_enqueue_style(
    'tsg-terugblik',
    get_template_directory_uri() . $css_path,
    ['tsg-theme'],
    file_exists($css_file) ? (string) filemtime($css_file) : null
);

$tickets = tsg_tickets();
$hero_image = get_the_post_thumbnail_url(get_queried_object_id(), 'full') ?: tsg_c_img('hero_image', 'full');
$photos = tsg_c_rows('photos');

get_header(null, ['hero_overlay' => true]);
?>

<main class="tsg-recap tsg-stemmen tsg-tickets" id="main">
  <section
    class="tsg-recap-hero tsg-inner-hero"
    aria-labelledby="tsg-recap-title"
    style="--recap-hero-image: <?php
      echo $hero_image ? 'url(' . esc_url($hero_image) . ')' : 'none';
    ?>;"
  >
    <div class="container tsg-recap-hero__inner tsg-hero-reveal">
      <h1 id="tsg-recap-title" class="tsg-hero-title">
        <?php echo esc_html(tsg_c('hero_title')); ?>
        <span class="tsg-hero-title-spark" aria-hidden="true"></span>
      </h1>

      <p class="tsg-recap-hero__intro tsg-hero-description"><?php echo tsg_c_text('hero_intro'); ?></p>

      <?php if ($tickets['open']) : ?>
        <div class="hero-actions tsg-recap-hero__actions">
          <a class="button button-gold" href="<?php echo esc_url($tickets['url']); ?>">
            <?php echo esc_html($tickets['label']); ?>
          </a>
        </div>
      <?php endif; ?>
    </div>
    <a class="tsg-hero-scroll" href="#tickets-bestellen">
      <span class="tsg-hero-scroll-track" aria-hidden="true">
        <span class="tsg-hero-scroll-spark"></span>
      </span>
      <span><?php echo esc_html(tsg_c('hero_scroll')); ?></span>
    </a>
  </section>

  <section
    id="tickets-bestellen"
    class="tsg-recap-section tsg-ticket-section"
    aria-labelledby="tickets-bestellen-title"
  >
    <div class="container tsg-recap-content">
      <header class="tsg-recap-heading">
        <h2 id="tickets-bestellen-title"><?php echo esc_html(tsg_c('tickets_title', 'planning')); ?></h2>
        <p><?php echo tsg_c_text('tickets_text', 'planning'); ?></p>
      </header>

      <div class="tsg-ticket">
        <div class="tsg-ticket__main">
          <p class="tsg-ticket__event"><?php echo esc_html(tsg_c('footer_event_title', 'global')); ?></p>
          <p class="tsg-ticket__date"><?php echo esc_html(tsg_c('event_date_label', 'global')); ?></p>

          <dl class="tsg-ticket__facts">
            <div>
              <dt><?php echo esc_html(tsg_c('time_label')); ?></dt>
              <dd><?php echo esc_html(tsg_c('event_time', 'global')); ?></dd>
            </div>
            <div>
              <dt><?php echo esc_html(tsg_c('venue_label')); ?></dt>
              <dd>
                <?php echo esc_html(tsg_c('venue_name', 'global')); ?>
                <span><?php echo tsg_c_text('venue_address', 'global'); ?></span>
                <?php if (tsg_c('venue_map_url', 'global') !== '') : ?>
                  <a href="<?php echo esc_url(tsg_c('venue_map_url', 'global')); ?>"><?php echo esc_html(tsg_c('footer_map_label', 'global')); ?></a>
                <?php endif; ?>
              </dd>
            </div>
          </dl>
        </div>

        <div class="tsg-ticket__stub">
          <p class="tsg-ticket__price">
            <span><?php echo esc_html(tsg_c('price_label')); ?></span>
            <strong><?php echo esc_html(tsg_c('price')); ?></strong>
          </p>

          <?php if ($tickets['open']) : ?>
            <div class="tsg-stemmen-content">
              <a class="wp-block-button__link" href="<?php echo esc_url($tickets['url']); ?>">
                <?php echo esc_html($tickets['label']); ?>
              </a>
            </div>
          <?php elseif ($tickets['status'] === 'upcoming') : ?>
            <p class="tsg-ticket__status"><?php echo nl2br(esc_html(tsg_fill(tsg_c('tickets_upcoming_text', 'planning'), [
                'start' => wp_date('j F Y', $tickets['start']->getTimestamp(), $tickets['start']->getTimezone()),
            ])), false); ?></p>
          <?php else : ?>
            <p class="tsg-ticket__status"><?php echo tsg_c_text('tickets_closed_text', 'planning'); ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <?php if ($photos) : ?>
  <section class="tsg-recap-section tsg-recap-section--photos" aria-labelledby="tickets-avond-title">
    <div class="container tsg-recap-content">
      <header class="tsg-recap-heading">
        <h2 id="tickets-avond-title"><?php echo esc_html(tsg_c('evening_title')); ?></h2>
        <p><?php echo tsg_c_text('evening_text'); ?></p>
      </header>

      <ul class="tsg-ticket-photos">
        <?php foreach ($photos as $photo) : ?>
          <li>
            <figure>
              <?php echo tsg_image_tag($photo['image'] ?? '', 'large', ['alt' => $photo['alt'] ?? '', 'loading' => 'lazy', 'decoding' => 'async']); ?>
              <figcaption><?php echo esc_html($photo['caption'] ?? ''); ?></figcaption>
            </figure>
          </li>
        <?php endforeach; ?>
      </ul>

      <?php if (tsg_c('evening_button') !== '' && tsg_c('evening_url') !== '') : ?>
        <div class="hero-actions">
          <a class="button button-outline" href="<?php echo esc_url(tsg_link(tsg_c('evening_url'))); ?>">
            <?php echo esc_html(tsg_c('evening_button')); ?>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php while (have_posts()) : the_post(); ?>
    <?php if (trim(get_the_content()) !== '') : ?>
      <section class="tsg-recap-section">
        <div class="container tsg-recap-content">
          <?php the_content(); ?>
        </div>
      </section>
    <?php endif; ?>
  <?php endwhile; ?>
</main>

<?php get_footer(); ?>
