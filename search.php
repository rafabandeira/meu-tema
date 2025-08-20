<?php get_header(); ?>

<div class="row">
    <div class="col-md-8">
        <header class="mb-4">
            <h1><?php printf( __( 'Resultados para: %s', 'meu-tema' ), '<span class="text-primary">' . get_search_query() . '</span>' ); ?></h1>
        </header>

        <?php if ( have_posts() ) : ?>
            <?php while ( have_posts() ) : the_post(); ?>
                <article <?php post_class('mb-4'); ?>>
                    <h2><a href="<?php the_permalink(); ?>" class="text-decoration-none"><?php the_title(); ?></a></h2>
                    <p class="text-muted small"><?php echo get_the_date(); ?> | <?php the_author_posts_link(); ?></p>
                    <div><?php the_excerpt(); ?></div>
                </article>
            <?php endwhile; ?>

            <nav class="mt-4"><?php the_posts_pagination(); ?></nav>
        <?php else : ?>
            <div class="alert alert-warning"><?php _e( 'Nenhum resultado encontrado.', 'meu-tema' ); ?></div>
            <?php get_search_form(); ?>
        <?php endif; ?>
    </div>

    <div class="col-md-4"><?php get_sidebar(); ?></div>
</div>

<?php get_footer(); ?>
