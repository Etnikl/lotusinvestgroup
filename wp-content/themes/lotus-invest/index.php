<?php get_header(); ?>
<main class="wrap page-body">
  <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article><h1><?php the_title(); ?></h1><?php the_content(); ?></article>
  <?php endwhile; else : ?>
    <h1 data-en="Page not found">Faqja nuk u gjet</h1>
    <p><a href="<?php echo esc_url(home_url('/')); ?>" data-en="Back to the home page">Kthehu në faqen kryesore</a></p>
  <?php endif; ?>
</main>
<?php get_footer(); ?>
