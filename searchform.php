<form role="search" method="get" class="search-form d-flex" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <input type="search" class="form-control me-2" placeholder="<?php echo esc_attr_x( 'Pesquisar...', 'placeholder', 'meu-tema' ); ?>" value="<?php echo get_search_query(); ?>" name="s" aria-label="<?php esc_attr_e( 'Pesquisar', 'meu-tema' ); ?>" />
    <button type="submit" class="btn btn-outline-primary"><?php esc_html_e( 'Buscar', 'meu-tema' ); ?></button>
</form>
