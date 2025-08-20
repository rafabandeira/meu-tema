<?php get_header(); ?>

<div class="row justify-content-center">
    <div class="col-md-8 text-center py-5">
        <h1 class="display-3 text-danger">404</h1>
        <h2 class="mb-4"><?php _e( 'Página não encontrada', 'meu-tema' ); ?></h2>
        <p class="mb-4"><?php _e( 'A página que você procura pode ter sido removida, renomeada ou nunca existiu.', 'meu-tema' ); ?></p>

        <a href="<?php echo esc_url( home_url('/') ); ?>" class="btn btn-primary">← <?php _e( 'Voltar para a página inicial', 'meu-tema' ); ?></a>

        <div class="mt-4"><?php get_search_form(); ?></div>
    </div>
</div>

<?php get_footer(); ?>
