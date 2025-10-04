<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Inclui o Navwalker (necessário apenas se estiver usando o Bootstrap Navwalker)
// Se você não está usando esta classe, pode comentar ou remover a linha abaixo.
require_once get_template_directory() . '/inc/class-wp-bootstrap-navwalker.php';

// ======================================================================================
// 0. CONFIGURAÇÃO BÁSICA DO TEMA
// ======================================================================================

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


// ======================================================================================
// 1. CONSTANTES E CONFIGURAÇÕES DE SEGURANÇA
// ======================================================================================

// Define o nonce para segurança no salvamento dos dados
if ( ! defined( 'AVALIACAO_CORPORAL_NONCE' ) ) {
    define( 'AVALIACAO_CORPORAL_NONCE', 'avaliacao_corporal_save_data_nonce' );
}

// ======================================================================================
// 1.1. ENQUEUES E AJAX ADMINISTRATIVOS (Bioimpedância)
// ======================================================================================
if ( is_admin() ) :
    
    /**
     * Enqueue de CSS customizado para os relatórios do Admin.
     */
    function dev_wordpress_admin_report_styles() {
        // Estilos para o relatório de comparação e display de análise
        $css = "
            .dev-report-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
                font-size: 13px;
            }
            .dev-report-table th, .dev-report-table td {
                border: 1px solid #ddd;
                padding: 8px 10px;
                text-align: left;
            }
            .dev-report-table th {
                background-color: #f8f8f8;
                font-weight: 600;
                width: 30%;
            }
            .dev-report-table .current-data {
                background-color: #e6f7ff; /* Azul claro */
                font-weight: 700;
            }
            .analise-display {
                display: inline-block;
                padding: 2px 8px;
                border-radius: 4px;
                font-size: 0.9em;
                font-weight: bold;
                margin-left: 10px;
                border: 1px solid #ccc;
            }
            .analise-title {
                font-size: 1.1em;
                font-weight: bold;
                margin-top: 15px;
                padding-bottom: 5px;
                border-bottom: 1px solid #eee;
            }
            .campo-input-group {
                display: flex;
                align-items: center;
            }
            .campo-input-group input {
                flex-shrink: 0;
                width: 100px;
            }
        ";
        wp_add_inline_style( 'wp-admin', $css );
    }
    add_action( 'admin_enqueue_scripts', 'dev_wordpress_admin_report_styles' );

    /**
     * Enqueue e Localização do script de cálculo de IMC/Composição.
     */
    function dev_wordpress_enqueue_admin_scripts( $hook ) {
        global $post;

        // Apenas carrega na tela de edição do CPT 'bioimpedancia'
        if ( $hook === 'post.php' || $hook === 'post-new.php' ) {
            if ( isset( $post ) && $post->post_type === 'bioimpedancia' ) {
                
                wp_enqueue_script( 'jquery' ); 

                // 1. Enfileira a biblioteca Chart.js (CDN)
                wp_enqueue_script( 
                    'chart-js', 
                    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', 
                    [], 
                    '4.4.1', 
                    true 
                );

                // 2. Enfileira o script de cálculo (Deve estar em /assets/js/imc-calculator.js no seu tema)
                wp_enqueue_script( 
                    'imc-calculator-js', 
                    get_template_directory_uri() . '/assets/js/imc-calculator.js', 
                    [ 'jquery', 'chart-js' ], // Adicionado 'chart-js' como dependência
                    '1.0.0', 
                    true 
                );

                // 3. Localiza dados iniciais (se estiver editando um post existente)
                $paciente_id = get_post_meta( $post->ID, '_paciente_id', true );
                $altura_cm = 0;
                $idade_real_anos = 0; 
                $genero = 'nao_informado';

                if ( $paciente_id ) {
                    $paciente_id = absint($paciente_id);
                    $altura_cm = floatval( get_post_meta( $paciente_id, '_avaliacao_altura', true ) );
                    $genero = sanitize_text_field( get_post_meta( $paciente_id, '_paciente_genero', true ) ); 
                    $data_nascimento_str = get_post_meta( $paciente_id, '_paciente_nascimento', true );

                    if ($data_nascimento_str) {
                        $data_nascimento = new DateTime($data_nascimento_str);
                        $hoje = new DateTime();
                        $idade_real_anos = $data_nascimento->diff($hoje)->y;
                    }
                }

                // Busca todo o histórico para os gráficos
                $history_data = dev_wordpress_get_bioimpedancia_history( $paciente_id ); 

                $data_array = [
                    'ajax_url'            => admin_url( 'admin-ajax.php' ),
                    'nonce'               => wp_create_nonce( 'bioimpedancia_ajax_nonce' ),
                    'initial_paciente_id'   => $paciente_id,
                    'initial_height_cm'     => $altura_cm,
                    'initial_real_age'      => $idade_real_anos,
                    'initial_gender'        => $genero,
                    'history_data'          => $history_data, // DADOS PARA GRÁFICOS
                ];

                wp_localize_script( 'imc-calculator-js', 'ImcData', $data_array );
            }
        }
    }
    add_action( 'admin_enqueue_scripts', 'dev_wordpress_enqueue_admin_scripts' );

    /**
     * Endpoint AJAX para buscar a altura, idade e gênero do paciente selecionado.
     * Usado pelo JS para os cálculos de IMC/Composição.
     */
    function dev_wordpress_ajax_get_paciente_bioimpedancia_info() {
        // 1. Verifica Nonce e Permissão
        check_ajax_referer( 'bioimpedancia_ajax_nonce', 'nonce' );

        // Verifica permissão (apenas usuários logados no admin)
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( [ 'message' => 'Permissão negada.' ] );
        }

        // 2. Sanitiza a entrada
        $paciente_id = absint( $_POST['paciente_id'] ?? 0 );

        if ( ! $paciente_id ) {
            wp_send_json_error( [ 'message' => 'ID do paciente inválido.' ] );
        }

        // 3. Busca o Altura, Gênero e Data de Nascimento
        $altura_cm = floatval( get_post_meta( $paciente_id, '_avaliacao_altura', true ) );
        $genero = sanitize_text_field( get_post_meta( $paciente_id, '_paciente_genero', true ) ); 
        $data_nascimento_str = get_post_meta( $paciente_id, '_paciente_nascimento', true );
        
        // Calcula a Idade Real em anos
        $idade_real_anos = 0;
        if ($data_nascimento_str) {
            $data_nascimento = new DateTime($data_nascimento_str);
            $hoje = new DateTime();
            $idade_real_anos = $data_nascimento->diff($hoje)->y; // Obtém apenas os anos
        }

        // 4. Envia o JSON de sucesso
        wp_send_json_success( [ 
            'altura_cm'       => $altura_cm,
            'idade_real_anos' => $idade_real_anos,
            'genero'          => $genero,
        ] );
    }
    // Conecta o AJAX para usuários logados e não-logados (Admin Only)
    add_action( 'wp_ajax_get_paciente_bioimpedancia_info', 'dev_wordpress_ajax_get_paciente_bioimpedancia_info' );

endif; // Fim da Seção 1.1


// ======================================================================================
// 2. REGISTRO DO CUSTOM POST TYPE: AVALIAÇÃO CORPORAL (Principal)
// ======================================================================================

function dev_wordpress_register_avaliacao_corporal_cpt() {
    $labels = [
        'name'                  => _x( 'Avaliações Corporais', 'Post Type General Name', 'meu-tema' ),
        'singular_name'         => _x( 'Avaliação Corporal', 'Post Type Singular Name', 'meu-tema' ),
        'menu_name'             => __( 'Avaliações', 'meu-tema' ),
        'all_items'             => __( 'Todas as Avaliações', 'meu-tema' ),
        'add_new_item'          => __( 'Adicionar Nova Avaliação', 'meu-tema' ),
        'add_new'               => __( 'Adicionar Nova', 'meu-tema' ),
        'edit_item'             => __( 'Editar Avaliação', 'meu-tema' ),
        'new_item'              => __( 'Nova Avaliação', 'meu-tema' ),
    ];
    $args = [
        'labels'                => $labels,
        'supports'              => [], // 🚨 Remove Título e Editor
        'hierarchical'          => false,
        'public'                => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'menu_position'         => 5,
        'menu_icon'             => 'dashicons-clipboard',
        'publicly_queryable'    => false,
        'capability_type'       => 'post',
    ];
    register_post_type( 'avaliacao_corporal', $args );
}
add_action( 'init', 'dev_wordpress_register_avaliacao_corporal_cpt', 0 );


// ======================================================================================
// 3. REGISTRO DOS CUSTOM POST TYPES RELACIONADOS: PERIMETRIA E BIOIMPEDÂNCIA (Submenus)
// ======================================================================================

function dev_wordpress_register_perimetria_cpt() {
    $labels = [
        'name'                  => _x( 'Perimetrias', 'Post Type General Name', 'meu-tema' ),
        'singular_name'         => _x( 'Perimetria', 'Post Type Singular Name', 'meu-tema' ),
        'menu_name'             => __( 'Perimetria', 'meu-tema' ),
        'all_items'             => __( 'Todas as Perimetrias', 'meu-tema' ),
        'add_new_item'          => __( 'Adicionar Nova Perimetria', 'meu-tema' ),
        'add_new'               => __( 'Adicionar Nova', 'meu-tema' ),
        'edit_item'             => __( 'Editar Perimetria', 'meu-tema' ),
    ];
    $args = [
        'labels'                => $labels,
        'supports'              => [], // Remove Título e Editor
        'public'                => false,
        'show_ui'               => true,
        'show_in_menu'          => 'edit.php?post_type=avaliacao_corporal', // Submenu de Avaliações
        'publicly_queryable'    => true,
        'capability_type'       => 'post',
    ];
    register_post_type( 'perimetria', $args );
}
add_action( 'init', 'dev_wordpress_register_perimetria_cpt', 0 );


function dev_wordpress_register_bioimpedancia_cpt() {
    $labels = [
        'name'                  => _x( 'Bioimpedâncias', 'Post Type General Name', 'meu-tema' ),
        'singular_name'         => _x( 'Bioimpedância', 'Post Type Singular Name', 'meu-tema' ),
        'menu_name'             => __( 'Bioimpedância', 'meu-tema' ),
        'all_items'             => __( 'Todas as Bioimpedâncias', 'meu-tema' ),
        'add_new_item'          => __( 'Adicionar Nova Bioimpedância', 'meu-tema' ),
        'add_new'               => __( 'Adicionar Nova', 'meu-tema' ),
        'edit_item'             => __( 'Editar Bioimpedância', 'meu-tema' ),
    ];
    $args = [
        'labels'                => $labels,
        'supports'              => [], 
        'hierarchical'          => false,
        'public'                => true, // Essencial para ser visível
        'show_ui'               => true,
        'show_in_menu'          => 'edit.php?post_type=avaliacao_corporal',
        'menu_position'         => 5,
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => true,
        'can_export'            => true,
        'has_archive'           => false, // Não precisamos de uma página de arquivo para todos os relatórios
        'exclude_from_search'   => true,  // Impede que relatórios apareçam em buscas no site
        'publicly_queryable'    => true,  // Essencial para que a URL funcione
        'capability_type'       => 'post',
        'rewrite'               => [ 'slug' => 'bioimpedancia', 'with_front' => false ], // Garante a URL base correta
    ];
    register_post_type( 'bioimpedancia', $args );
}
add_action( 'init', 'dev_wordpress_register_bioimpedancia_cpt', 0 );


// ======================================================================================
// 4. FORÇA REMOÇÃO DE SUPORTE (TITULO E EDITOR)
// ======================================================================================

/**
 * Garante que o suporte a Título e Editor seja removido para todos os CPTs de medição.
 */
function dev_wordpress_force_remove_editor_support() {
    remove_post_type_support( 'avaliacao_corporal', 'title' );
    remove_post_type_support( 'avaliacao_corporal', 'editor' );
    remove_post_type_support( 'perimetria', 'title' );
    remove_post_type_support( 'perimetria', 'editor' );
    remove_post_type_support( 'bioimpedancia', 'title' );
    remove_post_type_support( 'bioimpedancia', 'editor' );
}
add_action( 'admin_init', 'dev_wordpress_force_remove_editor_support' );


// ======================================================================================
// 5. LÓGICA DE TÍTULO AUTOMÁTICO (AVALIAÇÃO CORPORAL)
// ======================================================================================

/**
 * Define o post_title da Avaliação Corporal com base no Nome do Paciente.
 *
 * @param int $post_id O ID do post que está sendo salvo.
 */
function dev_wordpress_auto_set_avaliacao_corporal_title( $post_id ) {
    // Verifica se é o CPT correto
    if ( get_post_type( $post_id ) !== 'avaliacao_corporal' ) {
        return;
    }
    // Verifica se não estamos em um autosave ou revisão
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    // Obtém o nome do paciente da Meta Data
    $nome_paciente = get_post_meta( $post_id, '_paciente_nome', true );
    $clean_name = sanitize_text_field( $nome_paciente );

    if ( empty( $clean_name ) ) {
        // Fallback
        $new_title = 'Avaliação sem nome (ID: ' . $post_id . ')';
    } else {
        $new_title = $clean_name; 
    }

    // Impede o loop infinito
    remove_action( 'save_post', 'dev_wordpress_auto_set_avaliacao_corporal_title', 99 );

    // Atualiza o Título do post no banco de dados
    wp_update_post( [
        'ID'         => $post_id,
        'post_title' => $new_title,
    ] );

    // Re-adiciona a ação
    add_action( 'save_post', 'dev_wordpress_auto_set_avaliacao_corporal_title', 99 );
}
add_action( 'save_post', 'dev_wordpress_auto_set_avaliacao_corporal_title', 99 );


// ======================================================================================
// 6. COLUNAS ADMINISTRATIVAS CUSTOMIZADAS (PERIMETRIA E BIOIMPEDÂNCIA)
// ======================================================================================

/**
 * As funções de colunas SÓ DEVEM RODAR no Painel Admin.
 */
if ( is_admin() ) :

    /**
     * FILTRO: Remove colunas e reordena.
     */
    function dev_wordpress_set_custom_admin_columns( $columns ) {
        unset( $columns['id'] );
        unset( $columns['date'] );
        
        $new_columns = [];
        $new_columns['cb'] = $columns['cb']; 
        $new_columns['title'] = __( 'Avaliação', 'meu-tema' );
        
        $new_columns['paciente_id'] = __( 'Paciente', 'meu-tema' );
        $new_columns['data_medicao'] = __( 'Data da Medição', 'meu-tema' );
        $new_columns['date'] = __( 'Data de Criação', 'meu-tema' );

        return $new_columns;
    }
    add_filter( 'manage_perimetria_posts_columns', 'dev_wordpress_set_custom_admin_columns' );
    add_filter( 'manage_bioimpedancia_posts_columns', 'dev_wordpress_set_custom_admin_columns' );

    /**
     * AÇÃO: Exibe o conteúdo nas colunas.
     */
    function dev_wordpress_render_custom_admin_column_content( $column, $post_id ) {
        $post_type = get_post_type( $post_id ); // Obtém o CPT atual
        
        switch ( $column ) {
            case 'paciente_id': 
                // Obtém o ID da Avaliação Corporal vinculada (salvo via Meta Box)
                $avaliacao_id = get_post_meta( $post_id, '_paciente_id', true ); 
                
                if ( $avaliacao_id ) {
                    // Obtém o título do post de Avaliação Corporal e faz o escape
                    $paciente_nome = get_the_title( absint( $avaliacao_id ) );
                    
                    if ( ! empty( $paciente_nome ) ) {
                        // Exibe o nome com link para edição do CPT principal
                        echo '<a href="' . esc_url( get_edit_post_link( absint( $avaliacao_id ) ) ) . '">' . esc_html( $paciente_nome ) . '</a>';
                    } else {
                        echo esc_html__( 'Avaliação ID: ', 'meu-tema' ) . absint( $avaliacao_id );
                    }
                } else {
                    echo esc_html__( 'Não Vinculado', 'meu-tema' );
                }
                break;
            case 'data_medicao':
                $meta_key = ( $post_type === 'perimetria' ) ? '_perimetria_data' : '_bioimpedancia_data'; // Define a chave correta
                echo esc_html( get_post_meta( $post_id, $meta_key, true ) ); 
                break;
        }
    }
    add_action( 'manage_perimetria_posts_custom_column', 'dev_wordpress_render_custom_admin_column_content', 10, 2 );
    add_action( 'manage_bioimpedancia_posts_custom_column', 'dev_wordpress_render_custom_admin_column_content', 10, 2 );

    /**
     * Define automaticamente o título de um post de Perimetria ou Bioimpedância no formato "Paciente - Data da Medição".
     */
    function dev_wordpress_auto_set_relatorio_title( $data, $postarr ) {
        $cpt_type = $data['post_type'];

        // 1. Verifica se estamos lidando com um dos CPTs de relatório.
        if ( ! in_array( $cpt_type, [ 'perimetria', 'bioimpedancia' ] ) ) {
            return $data;
        }

        // Ignora se for autosave, revisão ou se o formulário não foi enviado corretamente.
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return $data;
        }
        
        // 2. Obtém o ID do paciente (Avaliação Corporal) do formulário e sanitiza.
        $paciente_id = absint( $_POST['_paciente_id'] ?? 0 );
        
        // 3. Define a meta key da data de medição com base no CPT
        $data_meta_key = ( $cpt_type === 'perimetria' ) ? '_perimetria_data' : '_bioimpedancia_data';
        
        // 4. Obtém a data da medição da Meta Box e sanitiza.
        $data_medicao_raw = sanitize_text_field( $_POST[ $data_meta_key ] ?? '' ); 

        // Continua somente se o paciente ID e a data da medição existirem.
        if ( $paciente_id && ! empty( $data_medicao_raw ) ) {
            
            // 5. Busca o nome do paciente (título do CPT principal).
            $paciente_nome = get_the_title( $paciente_id );
            
            if ( ! empty( $paciente_nome ) ) {
                
                // 6. Formata a DATA DA MEDIÇÃO.
                $data_formatada = date_i18n( 'd/m/Y', strtotime( $data_medicao_raw ) );
                
                // 7. Constrói o novo título: "Paciente - Data da Medição"
                $novo_titulo = $paciente_nome . ' - ' . $data_formatada;

                // 8. Atualiza o título e o slug nos dados que serão salvos, garantindo segurança.
                $data['post_title'] = wp_strip_all_tags( $novo_titulo );
                $data['post_name'] = sanitize_title( $novo_titulo );
            }
        }
        
        return $data;
    }
    add_filter( 'wp_insert_post_data', 'dev_wordpress_auto_set_relatorio_title', 99, 2 );

endif; // Fim da correção is_admin() para Colunas


// ======================================================================================
// 7. LÓGICAS DE ANÁLISE E UTILIDADE (Bioimpedância)
// ======================================================================================
    /**
     * Busca todo o histórico de bioimpedância de um paciente para a geração de gráficos.
     *
     * @param int $paciente_id O ID do CPT principal (avaliacao_corporal).
     * @return array Um array com os dados históricos mapeados.
     */
    function dev_wordpress_get_bioimpedancia_history( $paciente_id ) {
        if ( ! $paciente_id ) {
            return [];
        }

        // Busca todas as avaliações de bioimpedância para este paciente, ordenadas pela data da medição.
        $args = [
            'post_type'      => 'bioimpedancia',
            'posts_per_page' => -1, // Todos os posts
            'orderby'        => 'meta_value', 
            'meta_key'       => '_bioimpedancia_data', // Ordena pela data da medição
            'order'          => 'ASC', // Do mais antigo ao mais recente
            'meta_query'     => [
                [
                    'key'     => '_paciente_id',
                    'value'   => absint( $paciente_id ),
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ],
            ],
            'post_status'    => 'publish', 
            'fields'         => 'ids', // Apenas IDs para otimizar
        ];

        $post_ids = get_posts( $args );

        $history_data = [];
        foreach ( $post_ids as $post_id ) {
            $data_raw = get_post_meta( $post_id, '_bioimpedancia_data', true );
            
            $history_data[] = [
                'data_medicao'          => date_i18n( 'd/m/Y', strtotime( $data_raw ) ),
                'peso_total'            => floatval( get_post_meta( $post_id, '_bioimpedancia_peso_total', true ) ),
                'massa_muscular'        => floatval( get_post_meta( $post_id, '_bioimpedancia_massa_magra', true ) ),
                'gordura_corporal'      => floatval( get_post_meta( $post_id, '_bioimpedancia_massa_gorda', true ) ),
                'idade_corporal'        => absint( get_post_meta( $post_id, '_bioimpedancia_idade_corporal', true ) ),
                'imc'                   => floatval( get_post_meta( $post_id, '_bioimpedancia_imc', true ) ),
            ];
        }

        return $history_data;
    }

if ( is_admin() ) : // As funções de cálculo e análise rodam apenas no Admin para Meta Box e AJAX

    /**
     * Calcula o IMC e define a faixa de peso ideal com base no peso, altura e idade.
     *
     * @param float $peso_kg Peso atual em kg.
     * @param float $altura_cm Altura em cm.
     * @param int $idade_anos Idade real em anos.
     * @return array
     */
    function dev_wordpress_calculate_imc_and_range( $peso_kg, $altura_cm, $idade_anos ) {
        if ( $altura_cm <= 0 || $peso_kg <= 0 ) {
            return [
                'imc' => 0,
                'classificacao' => 'Dados Insuficientes',
                'faixa_imc' => 'N/A',
                'peso_ideal_min' => 'N/A',
                'peso_ideal_max' => 'N/A',
            ];
        }

        $altura_m = $altura_cm / 100;
        $imc = $peso_kg / ( $altura_m * $altura_m );
        $imc = round( $imc, 2 );

        // 1. Definição da Faixa de IMC (Ajuste para Idosos > 65 anos)
        if ( $idade_anos > 65 ) {
            // Faixa para idosos (WHO - 2020)
            $imc_min = 22.0;
            $imc_max = 27.0;
            $faixa_imc_label = '22.0 - 27.0';
        } else {
            // Faixa padrão para adultos
            $imc_min = 18.5;
            $imc_max = 24.9;
            $faixa_imc_label = '18.5 - 24.9';
        }

        // 2. Cálculo do Peso Ideal (massa ideal = IMC * altura^2)
        $peso_ideal_min = round( $imc_min * ( $altura_m * $altura_m ), 1 );
        $peso_ideal_max = round( $imc_max * ( $altura_m * $altura_m ), 1 );

        // 3. Classificação
        $classificacao = '';
        if ( $imc < $imc_min ) {
            $classificacao = ( $idade_anos > 65 ) ? 'Baixo Peso (Risco)' : 'Baixo Peso';
        } elseif ( $imc >= $imc_min && $imc <= $imc_max ) {
            $classificacao = ( $idade_anos > 65 ) ? 'Eutrofia (Peso Normal)' : 'Peso Normal';
        } elseif ( $imc > $imc_max && $imc < 29.9 ) {
            $classificacao = 'Sobrepeso';
        } elseif ( $imc >= 30.0 && $imc < 34.9 ) {
            $classificacao = 'Obesidade Grau I';
        } elseif ( $imc >= 35.0 && $imc < 39.9 ) {
            $classificacao = 'Obesidade Grau II';
        } else {
            $classificacao = 'Obesidade Grau III';
        }

        return [
            'imc' => $imc,
            'classificacao' => $classificacao,
            'faixa_imc' => $faixa_imc_label,
            'peso_ideal_min' => number_format( $peso_ideal_min, 1, ',', '.' ),
            'peso_ideal_max' => number_format( $peso_ideal_max, 1, ',', '.' ),
        ];
    }

    /**
     * Retorna a classificação de diferentes parâmetros de composição corporal.
     *
     * @param float $value O valor da medição (em % ou nível).
     * @param string $type O tipo de medição ('bf' - body fat, 'smm' - skeletal muscle mass, 'vf' - visceral fat, 'bmr' - basal metabolic rate).
     * @param string $gender O gênero ('masculino', 'feminino').
     * @param int $age A idade.
     * @return array
     */
    function dev_wordpress_get_body_composition_analysis( $value, $type, $gender, $age ) {
        $value = floatval( $value );
        $age = absint( $age );
        $genero_norm = ( $gender === 'masculino' ) ? 'M' : 'F';
        $classificacao = 'N/A';
        $faixa_label = '';

        if ( $value <= 0 ) {
            return ['classificacao' => 'Não Informado', 'faixa_label' => 'N/A'];
        }

        switch ( $type ) {
            case 'bf': // Body Fat (%)
                if ( $genero_norm === 'M' ) {
                    if ( $age <= 30 ) { $faixa_ref = [10.0, 20.0]; } elseif ( $age <= 50 ) { $faixa_ref = [12.0, 22.0]; } else { $faixa_ref = [14.0, 25.0]; }
                } else { // Feminino
                    if ( $age <= 30 ) { $faixa_ref = [18.0, 28.0]; } elseif ( $age <= 50 ) { $faixa_ref = [20.0, 30.0]; } else { $faixa_ref = [22.0, 32.0]; }
                }
                $faixa_label = "{$faixa_ref[0]}% - {$faixa_ref[1]}%";
                if ( $value < $faixa_ref[0] ) { $classificacao = 'Muito Baixa'; } elseif ( $value <= $faixa_ref[1] ) { $classificacao = 'Normal'; } else { $classificacao = 'Alta'; }
                break;
            
            case 'smm': // Skeletal Muscle Mass (%)
                if ( $genero_norm === 'M' ) {
                    if ( $age <= 30 ) { $faixa_ref = [40.0, 48.0]; } elseif ( $age <= 50 ) { $faixa_ref = [38.0, 46.0]; } else { $faixa_ref = [36.0, 44.0]; }
                } else { // Feminino
                    if ( $age <= 30 ) { $faixa_ref = [34.0, 42.0]; } elseif ( $age <= 50 ) { $faixa_ref = [32.0, 40.0]; } else { $faixa_ref = [30.0, 38.0]; }
                }
                $faixa_label = "{$faixa_ref[0]}% - {$faixa_ref[1]}%";
                if ( $value < $faixa_ref[0] ) { $classificacao = 'Baixa'; } elseif ( $value <= $faixa_ref[1] ) { $classificacao = 'Normal'; } else { $classificacao = 'Alta'; }
                break;

            case 'vf': // Visceral Fat (Level)
                $faixa_label = '1 - 9';
                if ( $value <= 9 ) { $classificacao = 'Normal'; } elseif ( $value <= 14 ) { $classificacao = 'Alto'; } else { $classificacao = 'Muito Alto'; }
                break;

            case 'bmr': // Basal Metabolic Rate (Kcal) - Valores de referência aproximados e simplificados
                if ( $genero_norm === 'M' ) {
                    if ( $age <= 30 ) { $faixa_ref = [1600, 2000]; } elseif ( $age <= 50 ) { $faixa_ref = [1500, 1900]; } else { $faixa_ref = [1400, 1800]; }
                } else { // Feminino
                    if ( $age <= 30 ) { $faixa_ref = [1200, 1600]; } elseif ( $age <= 50 ) { $faixa_ref = [1100, 1500]; } else { $faixa_ref = [1000, 1400]; }
                }
                $faixa_label = "{$faixa_ref[0]} - {$faixa_ref[1]} Kcal";
                if ( $value < $faixa_ref[0] ) { $classificacao = 'Baixa'; } elseif ( $value <= $faixa_ref[1] ) { $classificacao = 'Ideal'; } else { $classificacao = 'Alta'; }
                break;
        }

        return ['classificacao' => $classificacao, 'faixa_label' => $faixa_label];
    }

    /**
     * Busca os dados da Bioimpedância mais antiga (por data) para comparação.
     *
     * @param int $paciente_id O ID do CPT principal (avaliacao_corporal).
     * @param int $current_post_id O ID do CPT bioimpedancia atual.
     * @return array|null Os dados da avaliação anterior ou null.
     */
    function dev_wordpress_get_previous_bioimpedancia_data( $paciente_id, $current_post_id ) {
        if ( ! $paciente_id || $current_post_id === 0 ) {
            return null;
        }

        $current_data_meta = get_post_meta( $current_post_id, '_bioimpedancia_data', true );
        
        $args = [
            'post_type'      => 'bioimpedancia',
            'posts_per_page' => 1,
            'orderby'        => 'meta_value', 
            'meta_key'       => '_bioimpedancia_data', 
            'order'          => 'DESC', // Pega a mais recente
            'meta_query'     => [
                'relation' => 'AND',
                [
                    'key'     => '_paciente_id',
                    'value'   => absint( $paciente_id ),
                    'compare' => '=',
                    'type'    => 'NUMERIC',
                ],
            ],
            'post_status'    => 'publish', // Apenas posts publicados
        ];

        // Se estiver editando e houver data, busca o post anterior mais recente
        if ( ! empty( $current_data_meta ) ) {
             $args['meta_query'][] = [ 
                'key'     => '_bioimpedancia_data', 
                'compare' => '<',
                'value'   => $current_data_meta, // Data anterior à atual
            ];
            $args['post__not_in'] = [ absint( $current_post_id ) ];
        } else {
             // Se for novo ou sem data, busca o mais recente de todos para o paciente
             $args['post__not_in'] = [ absint( $current_post_id ) ]; // Exclui o post atual se for edição
        }

        $previous_posts = get_posts( $args );

        if ( empty( $previous_posts ) ) {
            return null;
        }
        
        $previous_post_id = $previous_posts[0]->ID;
        
        // Mapeia e retorna apenas os dados necessários
        $meta_keys = [
            'data'                  => '_bioimpedancia_data',
            'peso'                  => '_bioimpedancia_peso_total',
            'massa_muscular'        => '_bioimpedancia_massa_magra',
            'gordura_corporal'      => '_bioimpedancia_massa_gorda',
            'taxa_metabolica'       => '_bioimpedancia_taxa_metabolica',
            'idade_corporal'        => '_bioimpedancia_idade_corporal',
            'imc'                   => '_bioimpedancia_imc',
            'gordura_visceral'      => '_bioimpedancia_gordura_visceral',
        ];

        $data = [];
        foreach ( $meta_keys as $key => $meta_key ) {
            $data[ $key ] = get_post_meta( $previous_post_id, $meta_key, true );
        }

        $data['post_id'] = $previous_post_id;

        return $data;
    }


    /**
     * Renderiza a tabela de comparação da Bioimpedância.
     *
     * @param array $current_data Dados da avaliação atual.
     * @param array|null $previous_data Dados da avaliação anterior (se houver).
     */
    function dev_wordpress_render_bioimpedancia_comparison_table( $current_data, $previous_data ) {
        
        // Verifica se há dados atuais e anteriores para comparação
        if ( empty( $current_data['data'] ) ) {
            echo '<p>' . esc_html__( 'Para ver a comparação, preencha a data e o paciente no formulário acima e salve o rascunho.', 'meu-tema' ) . '</p>';
            return;
        }

        if ( ! $previous_data ) {
            echo '<p>' . esc_html__( 'Não há avaliações de Bioimpedância anteriores para este paciente.', 'meu-tema' ) . '</p>';
            return;
        }
        
        $prev_data_label = date_i18n( 'd/m/Y', strtotime( $previous_data['data'] ) ); 
        $current_data_label = date_i18n( 'd/m/Y', strtotime( $current_data['data'] ) );

        // Título e sublinhado
        echo '<div class="analise-title">' . esc_html__( 'Comparação com Avaliação Anterior', 'meu-tema' ) . '</div>';

        // Tabela de comparação
        echo '<table class="dev-report-table">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Medida', 'meu-tema' ) . '</th>';
        echo '<th>' . esc_html__( 'Avaliação Anterior', 'meu-tema' ) . ' (' . esc_html( $prev_data_label ) . ')</th>';
        echo '<th class="current-data">' . esc_html__( 'Avaliação Atual (Valor e Diferença)', 'meu-tema' ) . ' (' . esc_html( $current_data_label ) . ')</th>'; // Nome da coluna alterado
        echo '</tr></thead>';
        echo '<tbody>';

        // Lista de campos para comparação (Chave da Meta Box => Label)
        $fields_to_compare = [
            'peso'               => 'Peso (kg)',
            'massa_muscular'     => 'Músculo Esquelético (%)',
            'gordura_corporal'   => 'Gordura Corporal (%)',
            'gordura_visceral'   => 'Gordura Visceral (Nível)',
            'taxa_metabolica'    => 'Metabolismo Basal (Kcal)',
            'idade_corporal'     => 'Idade Corporal (anos)',
            'imc'                => 'IMC',
        ];

        foreach ( $fields_to_compare as $key => $label ) {
            
            $current_val = floatval( $current_data[ $key ] ?? 0 );
            $previous_val = floatval( $previous_data[ $key ] ?? 0 );

            // Display dos valores
            $current_display = ( $current_val > 0 ) ? number_format( $current_val, ( in_array( $key, ['peso', 'massa_muscular', 'gordura_corporal', 'imc'] ) ? 2 : 0 ), ',', '.' ) : '0';
            $previous_display = ( $previous_val > 0 ) ? number_format( $previous_val, ( in_array( $key, ['peso', 'massa_muscular', 'gordura_corporal', 'imc'] ) ? 2 : 0 ), ',', '.' ) : 'N/A';
            
            $diff_value = $current_val - $previous_val;
            $diff_display = 'N/A';
            $diff_style = '';
            
            // Lógica para cálculo e formatação da diferença
            $current_cell_content = esc_html( $current_display ); // Inicializa o conteúdo da célula atual: o valor atual
            
            if ( $current_val > 0 && $previous_val > 0 ) {
                $diff_display_raw = number_format( abs( $diff_value ), ( in_array( $key, ['peso', 'massa_muscular', 'gordura_corporal', 'imc'] ) ? 2 : 0 ), ',', '.' );
                
                // Lógica de cor da diferença (Ex: Perder gordura é bom, ganhar músculo é bom)
                if ( in_array( $key, ['peso', 'gordura_corporal', 'gordura_visceral', 'idade_corporal', 'imc'] ) ) {
                    // Quanto menor, melhor (↓ verde / ↑ vermelho)
                    if ( $diff_value < 0 ) {
                        $diff_style = 'style="color: green; font-weight: bold;"';
                        $diff_indicator = '↓';
                    } elseif ( $diff_value > 0 ) {
                        $diff_style = 'style="color: red; font-weight: bold;"';
                        $diff_indicator = '↑';
                    } else {
                        $diff_style = 'style="color: #666; font-weight: bold;"';
                        $diff_indicator = '↔';
                    }
                } elseif ( in_array( $key, ['massa_muscular', 'taxa_metabolica'] ) ) {
                    // Quanto maior, melhor (↑ verde / ↓ vermelho)
                    if ( $diff_value > 0 ) {
                        $diff_style = 'style="color: green; font-weight: bold;"';
                        $diff_indicator = '↑';
                    } elseif ( $diff_value < 0 ) {
                        $diff_style = 'style="color: red; font-weight: bold;"';
                        $diff_indicator = '↓';
                    } else {
                        $diff_style = 'style="color: #666; font-weight: bold;"';
                        $diff_indicator = '↔';
                    }
                }
                
                // CONTEÚDO FINAL DA CÉLULA ATUAL: APENAS O VALOR ATUAL e a DIFERENÇA
                $current_cell_content = esc_html( $current_display ) . ' <span ' . $diff_style . '>(' . esc_html( $diff_indicator . ' ' . $diff_display_raw ) . ')</span>';
                
            } else {
                // Se não houver comparação ou dados, apenas mostra o valor atual
                 $current_cell_content = esc_html( $current_display ) . ' <span style="color: #666;">(N/A)</span>';
            }

            // Cria a linha da tabela
            echo '<tr>';
            echo '<th>' . esc_html( $label ) . '</th>';
            echo '<td>' . esc_html( $previous_display ) . '</td>';
            // A coluna atual agora contém o valor + a diferença entre parênteses
            echo '<td class="current-data">' . $current_cell_content . '</td>'; 
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
    }
endif; // Fim da Seção 7 (Lógicas de Análise)


// ======================================================================================
// 8. METABOXES (CAMPOS PERSONALIZADOS) E RENDERIZAÇÃO
// ======================================================================================

/**
 * As funções de Meta Boxes SÓ DEVEM RODAR no Painel Admin.
 */
if ( is_admin() ) :

    /**
     * Adiciona as Meta Boxes no CPT 'avaliacao_corporal'.
     */
    function dev_wordpress_add_avaliacao_corporal_meta_boxes() {
        // 0. AÇÕES (BOTÕES DE IMPRESSÃO/PDF)
        add_meta_box(
            'avaliacao_acoes',
            __( 'Ações', 'meu-tema' ),
            'dev_wordpress_render_acoes_meta_box',
            'avaliacao_corporal',
            'normal',
            'default'
        );
        // 1. PACIENTE
        add_meta_box( 'avaliacao_paciente_data', __( '1. Paciente', 'meu-tema' ), 'dev_wordpress_render_paciente_data_meta_box', 'avaliacao_corporal', 'normal', 'high' );
        // 2. ANAMNESE
        add_meta_box( 'avaliacao_anamnese_data', __( '2. Anamnese', 'meu-tema' ), 'dev_wordpress_render_anamnese_data_meta_box', 'avaliacao_corporal', 'normal', 'high' );
        // 3. HÁBITOS
        add_meta_box( 'avaliacao_habitos_data', __( '3. Hábitos de Vida', 'meu-tema' ), 'dev_wordpress_render_habitos_data_meta_box', 'avaliacao_corporal', 'normal', 'high' );
        // 4. PATOLÓGICOS
        add_meta_box( 'avaliacao_patologicos_data', __( '4. Antecedentes Patológicos e Familiares', 'meu-tema' ), 'dev_wordpress_render_patologicos_data_meta_box', 'avaliacao_corporal', 'normal', 'high' );
        // 5. GINECOLÓGICO
        add_meta_box( 'avaliacao_ginecologico_data', __( '5. Histórico Ginecológico', 'meu-tema' ), 'dev_wordpress_render_ginecologico_data_meta_box', 'avaliacao_corporal', 'normal', 'high' );
    }
    add_action( 'add_meta_boxes', 'dev_wordpress_add_avaliacao_corporal_meta_boxes' );

    /**
     * Adiciona as Meta Boxes no CPT 'perimetria'.
     */
    function dev_wordpress_add_perimetria_meta_boxes() {
        add_meta_box(
            'perimetria_dados',
            __( 'Dados da Perimetria', 'meu-tema' ),
            'dev_wordpress_render_perimetria_data_meta_box',
            'perimetria', // <--- CPT 'perimetria'
            'normal',
            'high'
        );
    }
    add_action( 'add_meta_boxes', 'dev_wordpress_add_perimetria_meta_boxes' );

    /**
     * Adiciona as Meta Boxes no CPT 'bioimpedancia'.
     */
    function dev_wordpress_add_bioimpedancia_meta_boxes() {
        add_meta_box(
            'bioimpedancia_dados',
            __( 'Dados da Bioimpedância', 'meu-tema' ),
            'dev_wordpress_render_bioimpedancia_data_meta_box', // <-- Atualizada
            'bioimpedancia', // <--- CPT 'bioimpedancia'
            'normal',
            'high'
        );
    }
    add_action( 'add_meta_boxes', 'dev_wordpress_add_bioimpedancia_meta_boxes' );

    /**
     * Renderiza a Meta Box da Perimetria.
     */
    function dev_wordpress_render_perimetria_data_meta_box( $post ) {
        // Reutiliza o mesmo nome do campo nonce para simplificar a função de salvamento
        wp_nonce_field( AVALIACAO_CORPORAL_NONCE, 'avaliacao_corporal_nonce_field' ); 
        
        // Obtém todas as avaliações corporais
        $avaliacoes = get_posts( [
            'post_type'   => 'avaliacao_corporal',
            'numberposts' => -1,
            'post_status' => 'publish',
        ] );

        // Campos de Perimetria
        $data_medicao    = get_post_meta( $post->ID, '_perimetria_data', true );
        $braco_direito   = get_post_meta( $post->ID, '_perimetria_braco_d', true );
        $braco_esquerdo  = get_post_meta( $post->ID, '_perimetria_braco_e', true );
        $cintura         = get_post_meta( $post->ID, '_perimetria_cintura', true );
        $abdomen         = get_post_meta( $post->ID, '_perimetria_abdomen', true );
        $quadril         = get_post_meta( $post->ID, '_perimetria_quadril', true );
        $observacoes     = get_post_meta( $post->ID, '_perimetria_observacoes', true );
        $paciente_id     = get_post_meta( $post->ID, '_paciente_id', true ); 
        ?>
        <table class="form-table">
            <tbody>
                <tr>
                    <th><label for="_paciente_id_peri">Paciente</label></th>
                    <td>
                        <select id="_paciente_id_peri" name="_paciente_id" style="width: 100%;">
                            <option value=""><?php _e( 'Nenhum paciente selecionado', 'meu-tema' ); ?></option>
                            <?php foreach ( $avaliacoes as $avaliacao ) : ?>
                                <option value="<?php echo esc_attr( $avaliacao->ID ); ?>" <?php selected( $paciente_id, $avaliacao->ID ); ?>>
                                    <?php echo esc_html( $avaliacao->post_title ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="_perimetria_data">Data da Medição</label></th>
                    <td><input type="date" id="_perimetria_data" name="_perimetria_data" value="<?php echo esc_attr( $data_medicao ); ?>" class="regular-text" required></td>
                </tr>
                <tr>
                    <th><label for="_perimetria_braco_d">Braço Direito (cm)</label></th>
                    <td><input type="number" step="0.1" id="_perimetria_braco_d" name="_perimetria_braco_d" value="<?php echo esc_attr( $braco_direito ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_perimetria_braco_e">Braço Esquerdo (cm)</label></th>
                    <td><input type="number" step="0.1" id="_perimetria_braco_e" name="_perimetria_braco_e" value="<?php echo esc_attr( $braco_esquerdo ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_perimetria_cintura">Cintura (cm)</label></th>
                    <td><input type="number" step="0.1" id="_perimetria_cintura" name="_perimetria_cintura" value="<?php echo esc_attr( $cintura ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_perimetria_abdomen">Abdômen (cm)</label></th>
                    <td><input type="number" step="0.1" id="_perimetria_abdomen" name="_perimetria_abdomen" value="<?php echo esc_attr( $abdomen ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_perimetria_quadril">Quadril (cm)</label></th>
                    <td><input type="number" step="0.1" id="_perimetria_quadril" name="_perimetria_quadril" value="<?php echo esc_attr( $quadril ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_perimetria_observacoes">Observações</label></th>
                    <td><textarea id="_perimetria_observacoes" name="_perimetria_observacoes" rows="3" class="large-text"><?php echo esc_textarea( $observacoes ); ?></textarea></td>
                </tr>
            </tbody>
        </table>
        
        <?php
    }

    /**
     * Renderiza a Meta Box da Bioimpedância. (VERSÃO COMPLETA COM ANÁLISE, COMPARAÇÃO E GRÁFICOS)
     */
    function dev_wordpress_render_bioimpedancia_data_meta_box( $post ) {
        // Nonce Field: Proteção contra CSRF
        wp_nonce_field( AVALIACAO_CORPORAL_NONCE, 'avaliacao_corporal_nonce_field' ); 
        
        // Obtém todas as avaliações corporais (para o dropdown de paciente)
        $avaliacoes = get_posts( [
            'post_type'   => 'avaliacao_corporal',
            'numberposts' => -1,
            'post_status' => 'publish',
        ] );

        // CAMINHOS - Obtém os valores atuais dos campos
        $data_medicao        = get_post_meta( $post->ID, '_bioimpedancia_data', true );
        $paciente_id         = get_post_meta( $post->ID, '_paciente_id', true ); 
        
        // CAMPOS
        $peso_total          = get_post_meta( $post->ID, '_bioimpedancia_peso_total', true ); 
        $massa_muscular_esq  = get_post_meta( $post->ID, '_bioimpedancia_massa_magra', true ); 
        $gordura_corporal    = get_post_meta( $post->ID, '_bioimpedancia_massa_gorda', true ); 
        $taxa_metabolica     = get_post_meta( $post->ID, '_bioimpedancia_taxa_metabolica', true ); 
        $idade_corporal      = get_post_meta( $post->ID, '_bioimpedancia_idade_corporal', true ); 
        $imc                 = get_post_meta( $post->ID, '_bioimpedancia_imc', true ); // Valor salvo, será atualizado pelo JS
        $gordura_visceral    = get_post_meta( $post->ID, '_bioimpedancia_gordura_visceral', true ); 
        
        // Dados do Paciente (para análise interna)
        $altura_cm = 0;
        $idade_real_anos = 0; 
        $genero = 'nao_informado';

        if ( $paciente_id ) {
            $altura_cm = floatval( get_post_meta( $paciente_id, '_avaliacao_altura', true ) ); 
            $genero = sanitize_text_field( get_post_meta( $paciente_id, '_paciente_genero', true ) ); 
            $data_nascimento_str = get_post_meta( $paciente_id, '_paciente_nascimento', true );

            if ($data_nascimento_str) {
                 $data_nascimento = new DateTime($data_nascimento_str);
                 $hoje = new DateTime();
                 $idade_real_anos = $data_nascimento->diff($hoje)->y;
            }
        }

        // =====================================================================
        // ANÁLISE ATUAL (Em PHP, para renderização inicial)
        // =====================================================================
        $analise_peso = dev_wordpress_calculate_imc_and_range( 
            floatval( $peso_total ), 
            floatval( $altura_cm ),
            absint( $idade_real_anos ) 
        );

        $analise_musculo = dev_wordpress_get_body_composition_analysis( floatval( $massa_muscular_esq ), 'smm', $genero, absint( $idade_real_anos ) );
        $analise_gordura = dev_wordpress_get_body_composition_analysis( floatval( $gordura_corporal ), 'bf', $genero, absint( $idade_real_anos ) );
        $analise_visceral = dev_wordpress_get_body_composition_analysis( absint( $gordura_visceral ), 'vf', $genero, absint( $idade_real_anos ) );
        $analise_bmr = dev_wordpress_get_body_composition_analysis( absint( $taxa_metabolica ), 'bmr', $genero, absint( $idade_real_anos ) );

        $classificacao_peso = $analise_peso['classificacao'];
        $faixa_imc_label    = $analise_peso['faixa_imc'];
        $peso_min           = $analise_peso['peso_ideal_min'];
        $peso_max           = $analise_peso['peso_ideal_max'];
        $imc_calculado_php  = $analise_peso['imc']; 
        // O campo IMC exibido é o calculado, se houver altura. Caso contrário, usa o valor salvo.
        $imc_value = ( $altura_cm > 0 ) ? esc_attr( $imc_calculado_php ) : esc_attr( $imc );

        // Função de ajuda para definir a cor do display de classificação
        $get_color = function($classification) {
            if (in_array($classification, ['Peso Normal', 'Eutrofia (Peso Normal)', 'Normal', 'Ideal'])) {
                return '#d4edda'; // Verde claro
            } elseif (in_array($classification, ['Sobrepeso', 'Baixo Peso', 'Baixo Peso (Risco)', 'Baixa', 'Alto', 'Risco', 'Muito Baixa'])) {
                return '#fff3cd'; // Amarelo claro
            } elseif (strpos($classification, 'Obesidade') !== false || $classification === 'Muito Alto' || $classification === 'Alta') {
                return '#f8d7da'; // Vermelho claro
            }
            return '#f0f0f0'; // Cinza padrão (Não Informado / Dados Insuficientes)
        };
        
        $cor_peso = $get_color($classificacao_peso);
        $cor_musculo = $get_color($analise_musculo['classificacao']);
        $cor_gordura = $get_color($analise_gordura['classificacao']);
        $cor_visceral = $get_color($analise_visceral['classificacao']);
        $cor_bmr = $get_color($analise_bmr['classificacao']);


        // =====================================================================
        // RENDERIZAÇÃO
        // =====================================================================
        ?>
        <table class="form-table">
            <tbody>
                <tr>
                    <th style="width: 20%;"><label for="_paciente_id_bio">Paciente</label></th>
                    <td>
                        <select id="_paciente_id_bio" name="_paciente_id" style="width: 100%;">
                            <option value=""><?php _e( 'Nenhum paciente selecionado', 'meu-tema' ); ?></option>
                            <?php foreach ( $avaliacoes as $avaliacao ) : ?>
                                <option value="<?php echo esc_attr( $avaliacao->ID ); ?>" <?php selected( $paciente_id, $avaliacao->ID ); ?>>
                                    <?php echo esc_html( $avaliacao->post_title ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">Altura do Paciente: <strong id="paciente_altura_display"><?php echo esc_html( $altura_cm ); ?></strong> cm. Idade Real: <strong id="paciente_idade_display"><?php echo esc_html( $idade_real_anos ); ?></strong> anos.</p>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_data">Data da Medição</label></th>
                    <td><input type="date" id="_bioimpedancia_data" name="_bioimpedancia_data" value="<?php echo esc_attr( $data_medicao ); ?>" class="regular-text" required></td>
                </tr>
            </tbody>
        </table>

        <h3 style="margin-top: 20px; border-bottom: 1px solid #ccc; padding-bottom: 5px;">Medidas de Bioimpedância</h3>
        <table class="form-table">
            <tbody>
                <tr>
                    <th><label for="_bioimpedancia_peso_total">1. Peso (kg)</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="0.01" id="_bioimpedancia_peso_total" name="_bioimpedancia_peso_total" value="<?php echo esc_attr( $peso_total ); ?>" class="regular-text" style="width: 100px;">
                            <span id="peso_classificacao_display" class="analise-display" style="background-color: <?php echo esc_attr($cor_peso); ?>;">
                                <?php echo esc_html( $classificacao_peso ); ?>
                            </span>
                        </div>
                        <p class="description"> 
                            Peso Ideal (IMC <strong id="faixa_imc_label_display"><?php echo esc_html( $faixa_imc_label ); ?></strong>): 
                            <strong id="peso_ideal_min_display"><?php echo esc_html( $peso_min ); ?></strong> kg a 
                            <strong id="peso_ideal_max_display"><?php echo esc_html( $peso_max ); ?></strong> kg 
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_imc">2. IMC</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="0.01" id="_bioimpedancia_imc" name="_bioimpedancia_imc" value="<?php echo $imc_value; ?>" class="regular-text" style="width: 100px;" readonly>
                            <p class="description" id="imc_note_display" style="margin-left: 10px;">(Calculado automaticamente com base na altura e peso)</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_massa_magra">3. Músculo Esquelético (%)</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="0.1" id="_bioimpedancia_massa_magra" name="_bioimpedancia_massa_magra" value="<?php echo esc_attr( $massa_muscular_esq ); ?>" class="regular-text" style="width: 100px;">
                            <span id="massa_muscular_classificacao_display" class="analise-display" style="background-color: <?php echo esc_attr($cor_musculo); ?>;">
                                <?php echo esc_html( $analise_musculo['classificacao'] ); ?>
                            </span>
                            <p class="description" id="massa_muscular_faixa_display" style="margin-left: 10px;">(Ref: <?php echo esc_html( $analise_musculo['faixa_label'] ); ?>)</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_gordura_corporal">4. Gordura Corporal (%)</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="1" id="_bioimpedancia_massa_gorda" name="_bioimpedancia_massa_gorda" value="<?php echo esc_attr( $gordura_corporal ); ?>" class="regular-text" style="width: 100px;">
                            <span id="gordura_corporal_classificacao_display" class="analise-display" style="background-color: <?php echo esc_attr($cor_gordura); ?>;">
                                <?php echo esc_html( $analise_gordura['classificacao'] ); ?>
                            </span>
                            <p class="description" id="gordura_corporal_faixa_display" style="margin-left: 10px;">(Ref: <?php echo esc_html( $analise_gordura['faixa_label'] ); ?>)</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_gordura_visceral">5. Gordura Visceral</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="1" id="_bioimpedancia_gordura_visceral" name="_bioimpedancia_gordura_visceral" value="<?php echo esc_attr( $gordura_visceral ); ?>" class="regular-text" style="width: 100px;">
                            <span id="gordura_visceral_classificacao_display" class="analise-display" style="background-color: <?php echo esc_attr($cor_visceral); ?>;">
                                <?php echo esc_html( $analise_visceral['classificacao'] ); ?>
                            </span>
                            <p class="description" id="gordura_visceral_faixa_display" style="margin-left: 10px;">(Ref: <?php echo esc_html( $analise_visceral['faixa_label'] ); ?>)</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_taxa_metabolica">6. Metabolismo Basal (Kcal)</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="1" id="_bioimpedancia_taxa_metabolica" name="_bioimpedancia_taxa_metabolica" value="<?php echo esc_attr( $taxa_metabolica ); ?>" class="regular-text" style="width: 100px;">
                            <span id="taxa_metabolica_classificacao_display" class="analise-display" style="background-color: <?php echo esc_attr($cor_bmr); ?>;">
                                <?php echo esc_html( $analise_bmr['classificacao'] ); ?>
                            </span>
                            <p class="description" id="taxa_metabolica_faixa_display" style="margin-left: 10px;">(Ref: <?php echo esc_html( $analise_bmr['faixa_label'] ); ?>)</p>
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_idade_corporal">7. Idade Corporal (anos)</label></th>
                    <td>
                        <div class="campo-input-group">
                            <input type="number" step="1" id="_bioimpedancia_idade_corporal" name="_bioimpedancia_idade_corporal" value="<?php echo esc_attr( $idade_corporal ); ?>" class="regular-text" style="width: 100px;">
                            <span id="idade_diferenca_display" style="margin-left: 10px; font-weight: bold;">
                            <?php 
                                if ( $idade_real_anos > 0 && $idade_corporal > 0 ) {
                                    $diff = $idade_corporal - $idade_real_anos;
                                    $text = ( $diff < 0 ) ? 'Mais Jovem' : ( ( $diff > 0 ) ? 'Mais Velha' : 'Igual' );
                                    $color = ( $diff < 0 ) ? 'green' : ( ( $diff > 0 ) ? 'red' : 'inherit' );
                                    echo '<span style="color: ' . esc_attr( $color ) . ';"> (' . abs( $diff ) . ' anos ' . esc_html( $text ) . ')</span>';
                                }
                            ?>
                            </span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        
        <?php
        // =====================================================================
        // TABELA DE COMPARAÇÃO
        // =====================================================================
        $current_data_arr = [
            'data'              => $data_medicao,
            'peso'              => $peso_total,
            'massa_muscular'    => $massa_muscular_esq,
            'gordura_corporal'  => $gordura_corporal,
            'taxa_metabolica'   => $taxa_metabolica,
            'idade_corporal'    => $idade_corporal,
            'imc'               => $imc_value,
            'gordura_visceral'  => $gordura_visceral,
        ];
        
        // Função de busca que pega o post anterior mais recente
        $previous_data = dev_wordpress_get_previous_bioimpedancia_data( $paciente_id, $post->ID );
        
        // Renderiza a tabela de comparação
        dev_wordpress_render_bioimpedancia_comparison_table( $current_data_arr, $previous_data );
        
        // =====================================================================
        // ÁREA DOS GRÁFICOS (Adicionado para a visualização Chart.js)
        // =====================================================================
        ?>
        <h3 style="margin-top: 30px; border-bottom: 1px solid #ccc; padding-bottom: 5px;"><?php esc_html_e( 'Relatório Gráfico (Histórico)', 'meu-tema' ); ?></h3>

        <h4 class="analise-title"><?php esc_html_e( 'Histórico de Peso Corporal (Kg)', 'meu-tema' ); ?></h4>
        <canvas id="chart-peso-corporal" style="max-height: 350px;"></canvas>
        
        <h4 class="analise-title"><?php esc_html_e( 'Composição Bi-Compartimental (%)', 'meu-tema' ); ?></h4>
        <canvas id="chart-composicao-pizza" style="max-height: 350px;"></canvas>

        <h4 class="analise-title" style="margin-top: 20px;"><?php esc_html_e( 'Percentual de Músculo Esquelético e Gordura Corporal (%)', 'meu-tema' ); ?></h4>
        <canvas id="chart-composicao-barra" style="max-height: 400px;"></canvas>

        <h4 class="analise-title" style="margin-top: 20px;"><?php esc_html_e( 'Idade Corporal vs. Idade Real (Anos)', 'meu-tema' ); ?></h4>
        <canvas id="chart-idade-barra" style="max-height: 400px;"></canvas>

        <?php
    }

endif; // Fim da Seção 8 (Meta Boxes)


// ======================================================================================
// 9. LÓGICA DE SALVAMENTO DE METADADOS
// ======================================================================================

/**
 * Salva os dados das Meta Boxes de Perimetria e Bioimpedância.
 *
 * @param int $post_id O ID do post que está sendo salvo.
 */
function dev_wordpress_save_relatorio_meta_data( $post_id ) {
    
    // Verifica se estamos salvando um dos CPTs de relatório
    $cpt_type = get_post_type( $post_id );
    if ( ! in_array( $cpt_type, [ 'perimetria', 'bioimpedancia' ] ) ) {
        return;
    }

    // 1. Verificações de segurança
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( ! isset( $_POST['avaliacao_corporal_nonce_field'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['avaliacao_corporal_nonce_field'], AVALIACAO_CORPORAL_NONCE ) ) return;

    // 2. Define o array de campos e sanitiza o valor (textos/números)
    $fields_to_save = [];
    
    // Campo Comum
    $fields_to_save['_paciente_id'] = absint( $_POST['_paciente_id'] ?? 0 );

    if ( $cpt_type === 'perimetria' ) {
        $fields_to_save['_perimetria_data'] = sanitize_text_field( $_POST['_perimetria_data'] ?? '' );
        $fields_to_save['_perimetria_braco_d'] = floatval( $_POST['_perimetria_braco_d'] ?? 0 );
        $fields_to_save['_perimetria_braco_e'] = floatval( $_POST['_perimetria_braco_e'] ?? 0 );
        $fields_to_save['_perimetria_cintura'] = floatval( $_POST['_perimetria_cintura'] ?? 0 );
        $fields_to_save['_perimetria_abdomen'] = floatval( $_POST['_perimetria_abdomen'] ?? 0 );
        $fields_to_save['_perimetria_quadril'] = floatval( $_POST['_perimetria_quadril'] ?? 0 );
        $fields_to_save['_perimetria_observacoes'] = sanitize_textarea_field( $_POST['_perimetria_observacoes'] ?? '' );

    } elseif ( $cpt_type === 'bioimpedancia' ) {
        $fields_to_save['_bioimpedancia_data'] = sanitize_text_field( $_POST['_bioimpedancia_data'] ?? '' );
        $fields_to_save['_bioimpedancia_peso_total'] = floatval( $_POST['_bioimpedancia_peso_total'] ?? 0 );
        $fields_to_save['_bioimpedancia_massa_magra'] = floatval( $_POST['_bioimpedancia_massa_magra'] ?? 0 );
        $fields_to_save['_bioimpedancia_massa_gorda'] = floatval( $_POST['_bioimpedancia_massa_gorda'] ?? 0 );
        $fields_to_save['_bioimpedancia_taxa_metabolica'] = absint( $_POST['_bioimpedancia_taxa_metabolica'] ?? 0 );
        $fields_to_save['_bioimpedancia_idade_corporal'] = absint( $_POST['_bioimpedancia_idade_corporal'] ?? 0 );
        $fields_to_save['_bioimpedancia_imc'] = floatval( $_POST['_bioimpedancia_imc'] ?? 0 ); // Recebido do JS
        $fields_to_save['_bioimpedancia_gordura_visceral'] = absint( $_POST['_bioimpedancia_gordura_visceral'] ?? 0 );
    }

    // 3. Salva os dados
    foreach ( $fields_to_save as $key => $value ) {
        update_post_meta( $post_id, $key, $value );
    }
}
add_action( 'save_post', 'dev_wordpress_save_relatorio_meta_data' );







if ( is_admin() ) :

    /**
     * Adiciona um link "Ver Relatório" na lista de posts do CPT 'bioimpedancia'.
     */
    function devwp_add_view_link_to_bioimpedancia_list( $actions, $post ) {
        // Verifica se estamos no CPT correto e se o post está publicado
        if ( $post->post_type === 'bioimpedancia' && $post->post_status === 'publish' ) {
            // Cria o novo link
            $view_link = get_permalink( $post->ID );
            $actions['view_report'] = '<a href="' . esc_url( $view_link ) . '" target="_blank" rel="noopener">Ver Relatório</a>';
        }
        return $actions;
    }
    add_filter( 'post_row_actions', 'devwp_add_view_link_to_bioimpedancia_list', 10, 2 );

    /**
     * Adiciona uma Meta Box de Ações na tela de edição da Bioimpedância.
     */
    function devwp_add_bioimpedancia_actions_meta_box() {
        add_meta_box(
            'bioimpedancia_acoes',
            __( 'Ações do Relatório', 'meu-tema' ),
            'devwp_render_bioimpedancia_actions_meta_box_content',
            'bioimpedancia', // CPT alvo
            'side',          // Posição: na barra lateral
            'high'           // Prioridade: no topo
        );
    }
    add_action( 'add_meta_boxes', 'devwp_add_bioimpedancia_actions_meta_box' );

    /**
     * Renderiza o conteúdo da Meta Box de Ações.
     */
    function devwp_render_bioimpedancia_actions_meta_box_content( $post ) {
        // O link só existe se o post estiver publicado
        if ( get_post_status( $post ) === 'publish' ) {
            $public_link = get_permalink( $post->ID );
            echo '<p><a href="' . esc_url( $public_link ) . '" class="button button-secondary" target="_blank" rel="noopener noreferrer">Ver Relatório Público</a></p>';
            echo '<p class="description">Use este link para visualizar a versão final do relatório para o paciente.</p>';
        } else {
            echo '<p>' . esc_html__( 'Publique este relatório para gerar o link público.', 'meu-tema' ) . '</p>';
        }
    }

endif; // Fim do is_admin() para os links





// ======================================================================================
// 10. ENFILEIRAMENTO DE SCRIPTS E ESTILOS (FRONT-END)
// ======================================================================================
/**
 * Enqueue de scripts e estilos para o front-end (página pública do relatório).
 */
/**
 * Gera a imagem do avatar para OpenGraph
 */
function devwp_get_avatar_og_image($imc, $genero) {
    // Determina a classificação baseada no IMC
    $classe = 'normal'; // padrão

    if ($imc < 18.5) {
        $classe = 'abaixo';
    } elseif ($imc >= 18.5 && $imc < 25) {
        $classe = 'normal';
    } elseif ($imc >= 25 && $imc < 30) {
        $classe = 'acima1';
    } elseif ($imc >= 30 && $imc < 35) {
        $classe = 'acima2';
    } elseif ($imc >= 35 && $imc < 40) {
        $classe = 'acima3';
    } elseif ($imc >= 40 && $imc < 45) {
        $classe = 'alto1';
    } elseif ($imc >= 45 && $imc < 50) {
        $classe = 'alto2';
    } else {
        $classe = 'alto3';
    }

    // Define o caminho da imagem
    $avatar_path = "/assets/images/avatares/{$genero}-{$classe}.png";
    $avatar_url = get_template_directory_uri() . $avatar_path;

    return $avatar_url;
}

function devwp_enqueue_frontend_bio_scripts() {

    // 1. Condição: Carregar scripts SOMENTE na página de um post 'bioimpedancia'
    if ( is_singular( 'bioimpedancia' ) ) {
        // Enfileira estilos
        wp_enqueue_style( 'bio-avatares', get_template_directory_uri() . '/assets/css/avatares.css', [], '1.0' );
        
        // Enfileira o Chart.js da CDN
        wp_enqueue_script( 'chartjs', 'https://cdn.jsdelivr.net/npm/chart.js', [], '4.4.0', true );
        
        // Enfileira nossos scripts
        wp_enqueue_script( 'bio-charts', get_template_directory_uri() . '/assets/js/bio-charts.js', ['chartjs'], '1.0', true );
        wp_enqueue_script( 'bio-avatares', get_template_directory_uri() . '/assets/js/bio-avatares.js', [], '1.0', true );
        
        // Passa a URL do tema para o JavaScript
        wp_localize_script( 'bio-avatares', 'themeUri', get_template_directory_uri() );
        
        // 2. Enfileira a biblioteca Chart.js (CDN)
        wp_enqueue_script( 
            'chart-js', 
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', 
            [], 
            '4.4.1', 
            true 
        );

        // 3. Enfileira o seu script principal que renderiza os gráficos
        wp_enqueue_script( 
            'imc-calculator-js', 
            get_template_directory_uri() . '/assets/js/imc-calculator.js', 
            [ 'chart-js' ], // Define que o Chart.js deve ser carregado antes
            '1.0.0', 
            true 
        );

        // 4. Passa os dados do PHP para o JavaScript
        // Precisamos buscar o histórico do paciente para que o JS possa construir os gráficos.
        $paciente_id = get_post_meta( get_the_ID(), '_paciente_id', true );
        $history_data = [];
        $idade_real_anos = 0;

        if ( $paciente_id ) {
            $paciente_id = absint($paciente_id);
            // Reutiliza a função que já busca todo o histórico
            $history_data = dev_wordpress_get_bioimpedancia_history( $paciente_id ); 

            // Busca a idade real para o gráfico comparativo
            $data_nascimento_str = get_post_meta( $paciente_id, '_paciente_nascimento', true );
            if ($data_nascimento_str) {
                $data_nascimento = new DateTime($data_nascimento_str);
                $hoje = new DateTime();
                $idade_real_anos = $data_nascimento->diff($hoje)->y;
            }
        }

        $data_for_js = [
            'history_data'   => $history_data, // Todo o histórico para os gráficos de evolução
            'initial_real_age' => $idade_real_anos, // Idade real do paciente
        ];

        // Disponibiliza os dados para o 'imc-calculator-js' na variável `ImcData`
        wp_localize_script( 'imc-calculator-js', 'ImcData', $data_for_js );
    }
}
add_action( 'wp_enqueue_scripts', 'devwp_enqueue_frontend_bio_scripts' );