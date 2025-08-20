<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Inclui o Navwalker
require_once get_template_directory() . '/inc/class-wp-bootstrap-navwalker.php';

function meu_tema_scripts() {
    // Bootstrap CSS
    wp_enqueue_style( 'bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css', [], '5.3.2' );
    // Estilo principal do tema (obrigatório para identificação do WP)
    wp_enqueue_style( 'meu-tema-style', get_stylesheet_uri(), ['bootstrap-css'], wp_get_theme()->get('Version') );
    // CSS extra (separado do style.css)
    wp_enqueue_style( 'meu-tema-custom', get_template_directory_uri() . '/assets/css/mais.css', ['meu-tema-style'], wp_get_theme()->get('Version') );
    // Bootstrap JS
    wp_enqueue_script( 'bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', [], '5.3.2', true );
    // JS do tema
    wp_enqueue_script( 'meu-tema-js', get_template_directory_uri() . '/assets/js/main.js', ['bootstrap-js'], null, true );
}
add_action( 'wp_enqueue_scripts', 'meu_tema_scripts' );

// Configuração do tema
function meu_tema_setup() {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'html5', [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ] );
    register_nav_menus( [
        'menu-principal' => __( 'Menu Principal', 'meu-tema' ),
    ] );
}
add_action( 'after_setup_theme', 'meu_tema_setup' );

// Registra Sidebar
function meu_tema_widgets_init() {
    register_sidebar( [
        'name'          => __( 'Sidebar Principal', 'meu-tema' ),
        'id'            => 'sidebar-principal',
        'description'   => __( 'Adicione widgets aqui para aparecerem na barra lateral.', 'meu-tema' ),
        'before_widget' => '<div id="%1$s" class="widget %2$s mb-4">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title h5 mb-3">',
        'after_title'   => '</h3>',
    ] );
}
add_action( 'widgets_init', 'meu_tema_widgets_init' );
