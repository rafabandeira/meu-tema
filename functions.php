<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Inclui o Navwalker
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
        'publicly_queryable'    => false,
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
        'supports'              => [], // Remove Título e Editor
        'public'                => false,
        'show_ui'               => true,
        'show_in_menu'          => 'edit.php?post_type=avaliacao_corporal', // Submenu de Avaliações
        'publicly_queryable'    => false,
        'capability_type'       => 'post',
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
// 5. LÓGICA DE TÍTULO AUTOMÁTICO (AVALIAÇÃO CORPORAL) - CORRIGIDO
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
        // ✅ CORREÇÃO APLICADA: Usa APENAS o nome do paciente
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
// 6. COLUNAS ADMINISTRATIVAS CUSTOMIZADAS (PERIMETRIA E BIOIMPEDÂNCIA) - CORRIGIDO
// ======================================================================================

/**
 * 🚨 CORREÇÃO DE ERRO FATAL: As funções de colunas SÓ DEVEM RODAR no Painel Admin.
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
     *
     * Usa o hook 'wp_insert_post_data' para modificar o título antes de salvar.
     * @param array $data    Array de dados do post a serem salvos.
     * @param array $postarr Array de dados do post, proveniente do $_POST.
     * @return array O array de dados do post modificado.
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
// 7. METABOXES (CAMPOS PERSONALIZADOS) E RENDERIZAÇÃO - ATUALIZADO
// ======================================================================================

/**
 * 🚨 CORREÇÃO DE ERRO FATAL: As funções de Meta Boxes SÓ DEVEM RODAR no Painel Admin.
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
        
        <p class="description">Use ponto (`.`) como separador decimal (ex: 35.5).</p>
        <?php
    }

    /**
     * Renderiza a Meta Box da Bioimpedância. (NOVA VERSÃO COM ORDEM CORRETA E IMC AUTOMÁTICO)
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
        
        // CAMPOS EXISTENTES/ATUALIZADOS
        $peso_total          = get_post_meta( $post->ID, '_bioimpedancia_peso_total', true ); 
        $massa_muscular_esq  = get_post_meta( $post->ID, '_bioimpedancia_massa_magra', true ); 
        $gordura_corporal    = get_post_meta( $post->ID, '_bioimpedancia_massa_gorda', true ); 
        $taxa_metabolica     = get_post_meta( $post->ID, '_bioimpedancia_taxa_metabolica', true ); 
        
        // NOVOS CAMPOS
        $idade_corporal      = get_post_meta( $post->ID, '_bioimpedancia_idade_corporal', true ); 
        $imc                 = get_post_meta( $post->ID, '_bioimpedancia_imc', true ); 
        $gordura_visceral    = get_post_meta( $post->ID, '_bioimpedancia_gordura_visceral', true ); 
        
        ?>
        <table class="form-table">
            <tbody>
                <tr>
                    <th><label for="_paciente_id_bio">Paciente</label></th>
                    <td>
                        <select id="_paciente_id_bio" name="_paciente_id" style="width: 100%;">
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
                    <td><input type="number" step="0.1" id="_bioimpedancia_peso_total" name="_bioimpedancia_peso_total" value="<?php echo esc_attr( $peso_total ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_massa_magra">2. Músculo Esquelético (%)</label></th>
                    <td><input type="number" step="0.1" id="_bioimpedancia_massa_magra" name="_bioimpedancia_massa_magra" value="<?php echo esc_attr( $massa_muscular_esq ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_idade_corporal">3. Idade Corporal (anos)</label></th>
                    <td>
                        <input type="number" step="1" id="_bioimpedancia_idade_corporal" name="_bioimpedancia_idade_corporal" value="<?php echo esc_attr( $idade_corporal ); ?>" class="regular-text" style="width: 100px;">
                        <span id="idade_diferenca_display" style="margin-left: 10px; font-weight: bold;"></span>
                    </td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_imc">4. IMC (%)</label></th>
                    <td><input type="number" step="0.01" id="_bioimpedancia_imc" name="_bioimpedancia_imc" value="<?php echo esc_attr( $imc ); ?>" class="regular-text" style="width: 100px;" readonly></td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_massa_gorda">5. Gordura Corporal (%)</label></th>
                    <td><input type="number" step="0.1" id="_bioimpedancia_massa_gorda" name="_bioimpedancia_massa_gorda" value="<?php echo esc_attr( $gordura_corporal ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_gordura_visceral">6. Gordura Visceral</label></th>
                    <td><input type="number" step="1" id="_bioimpedancia_gordura_visceral" name="_bioimpedancia_gordura_visceral" value="<?php echo esc_attr( $gordura_visceral ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                <tr>
                    <th><label for="_bioimpedancia_taxa_metabolica">7. Metabolismo Basal (Kcal)</label></th>
                    <td><input type="number" step="1" id="_bioimpedancia_taxa_metabolica" name="_bioimpedancia_taxa_metabolica" value="<?php echo esc_attr( $taxa_metabolica ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
                
                <tr>
                    <th><label for="_bioimpedancia_agua_corporal">Água Corporal (%)</label></th>
                    <td><input type="number" step="0.1" id="_bioimpedancia_agua_corporal" name="_bioimpedancia_agua_corporal" value="<?php echo esc_attr( get_post_meta( $post->ID, '_bioimpedancia_agua_corporal', true ) ); ?>" class="regular-text" style="width: 100px;"></td>
                </tr>
            </tbody>
        </table>
        
        <p class="description">Use ponto (`.`) como separador decimal (ex: 35.5).</p>
        <?php
    }

    /**
     * Renderiza a Meta Box de Ações (Botões de Impressão/PDF).
     */
    function dev_wordpress_render_acoes_meta_box( $post ) {
        $print_url = add_query_arg( ['print_ficha' => 'true'], get_edit_post_link( $post->ID, '' ) );
        ?>
        <div style="display: flex; gap: 15px; padding: 10px 0;">
            <a href="<?php echo esc_url( $print_url ); ?>" target="_blank" class="button button-primary">
                <span class="dashicons dashicons-download" style="line-height: 1.6;"></span> Gerar Ficha para Impressão/PDF
            </a>
        </div>
        <p class="description">Este botão gera uma visualização limpa da ficha, formatada para impressão em papel timbrado. Na janela de impressão, selecione "Imprimir" ou "Salvar como PDF".</p>
        <?php
    }

    /**
     * Renderiza o conteúdo da Meta Box "Paciente". (ATUALIZADA com campo ALTURA)
     */
    function dev_wordpress_render_paciente_data_meta_box( $post ) {
        wp_nonce_field( AVALIACAO_CORPORAL_NONCE, 'avaliacao_corporal_nonce_field' );

        $nome        = get_post_meta( $post->ID, '_paciente_nome', true );
        $nascimento  = get_post_meta( $post->ID, '_paciente_nascimento', true );
        $altura      = get_post_meta( $post->ID, '_avaliacao_altura', true ); // NOVO CAMPO
        $profissao   = get_post_meta( $post->ID, '_paciente_profissao', true );
        $cpf         = get_post_meta( $post->ID, '_paciente_cpf', true );
        $contato     = get_post_meta( $post->ID, '_paciente_contato', true );
        $endereco    = get_post_meta( $post->ID, '_paciente_endereco', true );
        $email       = get_post_meta( $post->ID, '_paciente_email', true );

        // Cálculo inicial (em PHP) para o primeiro carregamento
        $idade_calculada_php = 'Aguardando data';
        if ( $nascimento ) {
            $data_nascimento = new DateTime( $nascimento );
            $hoje = new DateTime();
            $idade = $data_nascimento->diff( $hoje );
            $idade_calculada_php = sprintf( '%d anos, %d meses e %d dias', $idade->y, $idade->m, $idade->d );
        }

        ?>
        <table class="form-table">
            <tbody>
                <tr><th><label for="_paciente_nome">Nome</label></th>
                    <td><input type="text" id="_paciente_nome" name="_paciente_nome" value="<?php echo esc_attr( $nome ); ?>" class="regular-text" required></td></tr>
                <tr><th><label for="_paciente_nascimento">Data de Nascimento</label></th>
                    <td>
                        <input type="date" id="_paciente_nascimento" name="_paciente_nascimento" value="<?php echo esc_attr( $nascimento ); ?>" class="regular-text" onchange="dev_wordpress_calcular_idade();">
                    </td>
                </tr>
                <tr><th><label>Idade Calculada</label></th>
                    <td>
                        <strong id="idade_calculada"><?php echo esc_html( $idade_calculada_php ); ?></strong>
                        <p class="description">Calculado automaticamente a partir da Data de Nascimento.</p>
                    </td>
                </tr>
                <tr><th><label for="_avaliacao_altura">Altura (cm)</label></th>
                    <td>
                        <input type="number" step="0.1" id="_avaliacao_altura" name="_avaliacao_altura" value="<?php echo esc_attr( $altura ); ?>" class="regular-text" style="width: 100px;" required> cm
                        <p class="description">Altura em centímetros. Essencial para o cálculo do IMC.</p>
                    </td>
                </tr>
                <tr><th><label for="_paciente_profissao">Profissão</label></th>
                    <td><input type="text" id="_paciente_profissao" name="_paciente_profissao" value="<?php echo esc_attr( $profissao ); ?>" class="regular-text"></td></tr>
                <tr><th><label for="_paciente_cpf">CPF</label></th>
                    <td><input type="text" id="_paciente_cpf" name="_paciente_cpf" value="<?php echo esc_attr( $cpf ); ?>" class="regular-text"></td></tr>
                <tr><th><label for="_paciente_contato">Contato (Telefone)</label></th>
                    <td><input type="tel" id="_paciente_contato" name="_paciente_contato" value="<?php echo esc_attr( $contato ); ?>" class="regular-text"></td></tr>
                <tr><th><label for="_paciente_endereco">Endereço</label></th>
                    <td><input type="text" id="_paciente_endereco" name="_paciente_endereco" value="<?php echo esc_attr( $endereco ); ?>" class="regular-text"></td></tr>
                <tr><th><label for="_paciente_email">E-mail</label></th>
                    <td><input type="email" id="_paciente_email" name="_paciente_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text"></td></tr>
            </tbody>
        </table>
        
        <script>
        /**
         * Calcula a idade em anos, meses e dias baseada na data de nascimento.
         */
        function dev_wordpress_calcular_idade() {
            var nascimento_input = document.getElementById('_paciente_nascimento').value;
            var resultado_span = document.getElementById('idade_calculada');

            if (!nascimento_input) {
                resultado_span.innerText = 'Aguardando data';
                return;
            }

            var data_nasc = new Date(nascimento_input.replace(/-/g, '/')); // Corrige formatação para compatibilidade
            var hoje = new Date();

            if (isNaN(data_nasc.getTime()) || data_nasc > hoje) {
                resultado_span.innerText = 'Data inválida ou futura';
                return;
            }

            var anos = hoje.getFullYear() - data_nasc.getFullYear();
            var meses = hoje.getMonth() - data_nasc.getMonth();
            var dias = hoje.getDate() - data_nasc.getDate();

            if (dias < 0) {
                meses--;
                var ultimo_dia_mes_anterior = new Date(hoje.getFullYear(), hoje.getMonth(), 0).getDate();
                dias += ultimo_dia_mes_anterior;
            }

            if (meses < 0) {
                anos--;
                meses += 12;
            }

            resultado_span.innerText = anos + ' anos, ' + meses + ' meses e ' + dias + ' dias';
        }

        // Executa o cálculo ao carregar a página
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(dev_wordpress_calcular_idade, 100);
        });
        </script>
        <?php
    }

    /**
     * Renderiza o conteúdo da Meta Box "Anamnese".
     */
    function dev_wordpress_render_anamnese_data_meta_box( $post ) {
        $qp = get_post_meta( $post->ID, '_anamnese_qp', true );
        $hda = get_post_meta( $post->ID, '_anamnese_hda', true );
        ?>
        <table class="form-table">
            <tbody>
                <tr><th><label for="_anamnese_qp">Queixa Principal (Q.P.)</label></th>
                    <td><textarea id="_anamnese_qp" name="_anamnese_qp" rows="5" class="large-text"><?php echo esc_textarea( $qp ); ?></textarea></td></tr>
                <tr><th><label for="_anamnese_hda">Histórico da Doença Atual (H.D.A.)</label></th>
                    <td><textarea id="_anamnese_hda" name="_anamnese_hda" rows="5" class="large-text"><?php echo esc_textarea( $hda ); ?></textarea></td></tr>
            </tbody>
        </table>
        <?php
    }

    /**
     * Renderiza o conteúdo da Meta Box "Hábitos de Vida".
     */
    function dev_wordpress_render_habitos_data_meta_box( $post ) {
        $alcool = get_post_meta( $post->ID, '_habitos_alcool', true );
        $alcool_frequencia = get_post_meta( $post->ID, '_habitos_alcool_frequencia', true );
        $tabagista = get_post_meta( $post->ID, '_habitos_tabagista', true );
        $atividade_fisica = get_post_meta( $post->ID, '_habitos_atividade_fisica', true );
        $atividade_qual = get_post_meta( $post->ID, '_habitos_atividade_qual', true );
        $atividade_frequencia = get_post_meta( $post->ID, '_habitos_atividade_frequencia', true );
        $alimentacao_tipo = get_post_meta( $post->ID, '_habitos_alimentacao_tipo', true );
        $refeicoes_diarias = get_post_meta( $post->ID, '_habitos_refeicoes_diarias', true );
        $consumo_liquido = get_post_meta( $post->ID, '_habitos_consumo_liquido', true );
        $sono_qualidade = get_post_meta( $post->ID, '_habitos_sono_qualidade', true );
        $sono_dormir = get_post_meta( $post->ID, '_habitos_sono_dormir', true );
        $sono_acordar = get_post_meta( $post->ID, '_habitos_sono_acordar', true );
        $intestino = get_post_meta( $post->ID, '_habitos_intestino', true );

        $display_alcool = ( $alcool === 'sim' ) ? 'table-row' : 'none';
        $display_atividade = ( $atividade_fisica === 'sim' ) ? 'table-row' : 'none';
        ?>
        <table class="form-table">
            <tbody>
                <tr><th><label>Consome bebida alcoólica?</label></th>
                    <td>
                        <label><input type="radio" name="_habitos_alcool" value="sim" <?php checked( $alcool, 'sim' ); ?> onclick="document.getElementById('row_alcool_freq').style.display='table-row';"> Sim</label>
                        <label style="margin-left: 20px;"><input type="radio" name="_habitos_alcool" value="nao" <?php checked( $alcool, 'nao' ); ?> onclick="document.getElementById('row_alcool_freq').style.display='none';"> Não</label>
                    </td>
                </tr>
                <tr id="row_alcool_freq" style="display: <?php echo esc_attr( $display_alcool ); ?>;">
                    <th><label for="_habitos_alcool_frequencia">Frequência</label></th>
                    <td><input type="text" id="_habitos_alcool_frequencia" name="_habitos_alcool_frequencia" value="<?php echo esc_attr( $alcool_frequencia ); ?>" class="regular-text"></td>
                </tr>
                <tr><th><label>Tabagista?</label></th>
                    <td>
                        <label><input type="radio" name="_habitos_tabagista" value="sim" <?php checked( $tabagista, 'sim' ); ?>> Sim</label>
                        <label style="margin-left: 20px;"><input type="radio" name="_habitos_tabagista" value="nao" <?php checked( $tabagista, 'nao' ); ?>> Não</label>
                    </td>
                </tr>
                <tr><th><label>Pratica atividade física?</label></th>
                    <td>
                        <label><input type="radio" name="_habitos_atividade_fisica" value="sim" <?php checked( $atividade_fisica, 'sim' ); ?> onclick="document.getElementById('row_atividade_qual').style.display='table-row'; document.getElementById('row_atividade_freq').style.display='table-row';"> Sim</label>
                        <label style="margin-left: 20px;"><input type="radio" name="_habitos_atividade_fisica" value="nao" <?php checked( $atividade_fisica, 'nao' ); ?> onclick="document.getElementById('row_atividade_qual').style.display='none'; document.getElementById('row_atividade_freq').style.display='none';"> Não</label>
                    </td>
                </tr>
                <tr id="row_atividade_qual" style="display: <?php echo esc_attr( $display_atividade ); ?>;">
                    <th><label for="_habitos_atividade_qual">Qual atividade?</label></th>
                    <td><input type="text" id="_habitos_atividade_qual" name="_habitos_atividade_qual" value="<?php echo esc_attr( $atividade_qual ); ?>" class="regular-text"></td>
                </tr>
                <tr id="row_atividade_freq" style="display: <?php echo esc_attr( $display_atividade ); ?>;">
                    <th><label for="_habitos_atividade_frequencia">Frequência</label></th>
                    <td><input type="text" id="_habitos_atividade_frequencia" name="_habitos_atividade_frequencia" value="<?php echo esc_attr( $atividade_frequencia ); ?>" class="regular-text"></td>
                </tr>
                <tr><th><label for="_habitos_alimentacao_tipo">Tipo de alimentação</label></th>
                    <td><input type="text" id="_habitos_alimentacao_tipo" name="_habitos_alimentacao_tipo" value="<?php echo esc_attr( $alimentacao_tipo ); ?>" class="regular-text"></td>
                </tr>
                <tr><th><label for="_habitos_refeicoes_diarias">Refeições diárias</label></th>
                    <td><input type="number" step="1" id="_habitos_refeicoes_diarias" name="_habitos_refeicoes_diarias" value="<?php echo esc_attr( $refeicoes_diarias ); ?>" class="regular-text" style="width: 80px;"></td>
                </tr>
                <tr><th><label for="_habitos_consumo_liquido">Consumo de líquido (L/dia)</label></th>
                    <td><input type="number" step="0.1" id="_habitos_consumo_liquido" name="_habitos_consumo_liquido" value="<?php echo esc_attr( $consumo_liquido ); ?>" class="regular-text" style="width: 80px;"></td>
                </tr>
                <tr><th><label for="_habitos_sono_qualidade">Qualidade do Sono</label></th>
                    <td><input type="text" id="_habitos_sono_qualidade" name="_habitos_sono_qualidade" value="<?php echo esc_attr( $sono_qualidade ); ?>" class="regular-text"></td>
                </tr>
                <tr><th><label>Horário de Sono</label></th>
                    <td>
                        Dormir: <input type="time" id="_habitos_sono_dormir" name="_habitos_sono_dormir" value="<?php echo esc_attr( $sono_dormir ); ?>" style="width: 100px;">
                        Acordar: <input type="time" id="_habitos_sono_acordar" name="_habitos_sono_acordar" value="<?php echo esc_attr( $sono_acordar ); ?>" style="width: 100px;">
                    </td>
                </tr>
                <tr><th><label for="_habitos_intestino">Funcionamento do Intestino</label></th>
                    <td><input type="text" id="_habitos_intestino" name="_habitos_intestino" value="<?php echo esc_attr( $intestino ); ?>" class="regular-text"></td>
                </tr>
            </tbody>
        </table>
        <?php
    }

    /**
     * Renderiza o conteúdo da Meta Box "Patológicos".
     */
    function dev_wordpress_render_patologicos_data_meta_box( $post ) {
        $data = get_post_meta( $post->ID ); // Obtém todos os dados
        ?>
        <table class="form-table">
            <tbody>
                <tr><th colspan="2" style="padding-top: 15px; border-bottom: 1px solid #ccc;"><h5>Histórico Patológico Pessoal (HPP)</h5></th></tr>
                <?php
                $patologias = [
                    'HAS' => 'Hipertensão Arterial Sistêmica (HAS)', 
                    'DM' => 'Diabetes Mellitus (DM)', 
                    'dislipidemia' => 'Dislipidemia', 
                    'cardiacas' => 'Doenças Cardíacas', 
                    'endocrinas' => 'Doenças Endócrinas/Tireoideanas',
                    'outras_hpp' => 'Outras Doenças (HPP)',
                ];
                foreach ($patologias as $key => $label) :
                    $meta_key_sn = '_patologicos_' . $key . '_sn';
                    $meta_key_detalhe = '_patologicos_' . $key . '_detalhe';
                    $sn = $data[$meta_key_sn][0] ?? 'nao';
                    $detalhe = $data[$meta_key_detalhe][0] ?? '';
                    $display = ( $sn === 'sim' ) ? 'inline' : 'none';
                    ?>
                    <tr>
                        <th><label><?php echo esc_html( $label ); ?></label></th>
                        <td>
                            <label><input type="radio" name="<?php echo esc_attr( $meta_key_sn ); ?>" value="sim" <?php checked( $sn, 'sim' ); ?> onclick="document.getElementById('detalhe_<?php echo esc_attr( $key ); ?>').style.display='inline';"> Sim</label>
                            <label style="margin-left: 20px;"><input type="radio" name="<?php echo esc_attr( $meta_key_sn ); ?>" value="nao" <?php checked( $sn, 'nao' ); ?> onclick="document.getElementById('detalhe_<?php echo esc_attr( $key ); ?>').style.display='none';"> Não</label>
                            <span id="detalhe_<?php echo esc_attr( $key ); ?>" style="display: <?php echo esc_attr( $display ); ?>;">
                                (Qual/Detalhe: <input type="text" name="<?php echo esc_attr( $meta_key_detalhe ); ?>" value="<?php echo esc_attr( $detalhe ); ?>" class="regular-text" style="width: 250px;">)
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <tr><th colspan="2" style="padding-top: 25px; border-bottom: 1px solid #ccc;"><h5>Histórico Familiar (HMF)</h5></th></tr>
                <?php
                $familiares = [
                    'familia_has' => 'HAS (Família)', 
                    'familia_dm' => 'DM (Família)', 
                    'familia_cancer' => 'Câncer (Família)', 
                    'familia_obesidade' => 'Obesidade (Família)', 
                    'outras_hmf' => 'Outras Doenças (HMF)',
                ];
                foreach ($familiares as $key => $label) :
                    $meta_key_sn = '_patologicos_' . $key . '_sn';
                    $meta_key_detalhe = '_patologicos_' . $key . '_detalhe';
                    $sn = $data[$meta_key_sn][0] ?? 'nao';
                    $detalhe = $data[$meta_key_detalhe][0] ?? '';
                    $display = ( $sn === 'sim' ) ? 'inline' : 'none';
                    ?>
                    <tr>
                        <th><label><?php echo esc_html( $label ); ?></label></th>
                        <td>
                            <label><input type="radio" name="<?php echo esc_attr( $meta_key_sn ); ?>" value="sim" <?php checked( $sn, 'sim' ); ?> onclick="document.getElementById('detalhe_<?php echo esc_attr( $key ); ?>').style.display='inline';"> Sim</label>
                            <label style="margin-left: 20px;"><input type="radio" name="<?php echo esc_attr( $meta_key_sn ); ?>" value="nao" <?php checked( $sn, 'nao' ); ?> onclick="document.getElementById('detalhe_<?php echo esc_attr( $key ); ?>').style.display='none';"> Não</label>
                            <span id="detalhe_<?php echo esc_attr( $key ); ?>" style="display: <?php echo esc_attr( $display ); ?>;">
                                (Qual/Parentesco: <input type="text" name="<?php echo esc_attr( $meta_key_detalhe ); ?>" value="<?php echo esc_attr( $detalhe ); ?>" class="regular-text" style="width: 250px;">)
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                
                <tr><th colspan="2" style="padding-top: 25px; border-bottom: 1px solid #ccc;"><h5>Outras Informações</h5></th></tr>
                <tr><th><label for="_patologicos_medicamentos">Usa alguma medicação contínua?</label></th>
                    <td><textarea id="_patologicos_medicamentos" name="_patologicos_medicamentos" rows="3" class="large-text"><?php echo esc_textarea( $data['_patologicos_medicamentos'][0] ?? '' ); ?></textarea></td></tr>
                <tr><th><label for="_patologicos_cirurgias">Histórico de Cirurgias</label></th>
                    <td><textarea id="_patologicos_cirurgias" name="_patologicos_cirurgias" rows="3" class="large-text"><?php echo esc_textarea( $data['_patologicos_cirurgias'][0] ?? '' ); ?></textarea></td></tr>
            </tbody>
        </table>
        <?php
    }

    /**
     * Renderiza o conteúdo da Meta Box "Ginecológico".
     */
    function dev_wordpress_render_ginecologico_data_meta_box( $post ) {
        $data = get_post_meta( $post->ID );
        
        $menopausa_sn = $data['_gineco_menopausa_sn'][0] ?? 'nao';
        $medicamentos_sn = $data['_gineco_medicamentos_sn'][0] ?? 'nao';

        $display_menopausa = ( $menopausa_sn === 'sim' ) ? 'inline' : 'none';
        $display_medicamentos = ( $medicamentos_sn === 'sim' ) ? 'inline' : 'none';

        ?>
        <table class="form-table">
            <tbody>
                <tr><th><label for="_gineco_primeira_menstruacao">Primeira Menstruação (Idade)</label></th>
                    <td><input type="number" step="1" id="_gineco_primeira_menstruacao" name="_gineco_primeira_menstruacao" value="<?php echo esc_attr( $data['_gineco_primeira_menstruacao'][0] ?? '' ); ?>" style="width: 80px;"> anos</td></tr>
                <tr><th><label for="_gineco_ciclo_regular">Ciclo Menstrual é regular?</label></th>
                    <td>
                        <label><input type="radio" name="_gineco_ciclo_regular" value="sim" <?php checked( $data['_gineco_ciclo_regular'][0] ?? 'nao', 'sim' ); ?>> Sim</label>
                        <label style="margin-left: 20px;"><input type="radio" name="_gineco_ciclo_regular" value="nao" <?php checked( $data['_gineco_ciclo_regular'][0] ?? 'nao', 'nao' ); ?>> Não</label>
                    </td>
                </tr>
                <tr><th><label>Está na Menopausa?</label></th>
                    <td>
                        <label><input type="radio" name="_gineco_menopausa_sn" value="sim" <?php checked( $menopausa_sn, 'sim' ); ?> onclick="document.getElementById('row_menopausa_idade').style.display='table-row';"> Sim</label>
                        <label style="margin-left: 20px;"><input type="radio" name="_gineco_menopausa_sn" value="nao" <?php checked( $menopausa_sn, 'nao' ); ?> onclick="document.getElementById('row_menopausa_idade').style.display='none';"> Não</label>
                    </td>
                </tr>
                <tr id="row_menopausa_idade" style="display: <?php echo esc_attr( $display_menopausa ); ?>;">
                    <th><label for="_gineco_menopausa_idade">Idade que entrou na Menopausa</label></th>
                    <td><input type="number" step="1" id="_gineco_menopausa_idade" name="_gineco_menopausa_idade" value="<?php echo esc_attr( $data['_gineco_menopausa_idade'][0] ?? '' ); ?>" style="width: 80px;"> anos</td>
                </tr>
                <tr><th><label for="_gineco_num_gestacoes">Nº de Gestações</label></th>
                    <td><input type="number" step="1" id="_gineco_num_gestacoes" name="_gineco_num_gestacoes" value="<?php echo esc_attr( $data['_gineco_num_gestacoes'][0] ?? '' ); ?>" style="width: 80px;"></td></tr>
                <tr><th><label for="_gineco_num_filhos">Nº de Filhos</label></th>
                    <td><input type="number" step="1" id="_gineco_num_filhos" name="_gineco_num_filhos" value="<?php echo esc_attr( $data['_gineco_num_filhos'][0] ?? '' ); ?>" style="width: 80px;"></td></tr>
                <tr><th><label>Uso de Hormonais (Anticoncepcional/Outros)?</label></th>
                    <td>
                        <label><input type="radio" name="_gineco_medicamentos_sn" value="sim" <?php checked( $medicamentos_sn, 'sim' ); ?> onclick="document.getElementById('row_medicamentos_quais').style.display='table-row';"> Sim</label>
                        <label style="margin-left: 20px;"><input type="radio" name="_gineco_medicamentos_sn" value="nao" <?php checked( $medicamentos_sn, 'nao' ); ?> onclick="document.getElementById('row_medicamentos_quais').style.display='none';"> Não</label>
                    </td>
                </tr>
                <tr id="row_medicamentos_quais" style="display: <?php echo esc_attr( $display_medicamentos ); ?>;">
                    <th><label for="_gineco_medicamentos_quais">Quais?</label></th>
                    <td><input type="text" id="_gineco_medicamentos_quais" name="_gineco_medicamentos_quais" value="<?php echo esc_attr( $data['_gineco_medicamentos_quais'][0] ?? '' ); ?>" class="regular-text"></td>
                </tr>
            </tbody>
        </table>
        <?php
    }

endif; // Fim da correção is_admin() para Meta Boxes


// ======================================================================================
// 8. SALVAMENTO DOS DADOS DAS METABOXES - ATUALIZADO
// ======================================================================================

/**
 * Salva todos os dados das Meta Boxes de CPTs de avaliação e relatórios.
 * @param int $post_id O ID do post que está sendo salvo.
 */
function dev_wordpress_save_related_cpt_meta_data( $post_id ) {
    // 1. Verificações de segurança
    if ( ! isset( $_POST['avaliacao_corporal_nonce_field'] ) || ! wp_verify_nonce( $_POST['avaliacao_corporal_nonce_field'], AVALIACAO_CORPORAL_NONCE ) ) {
        return $post_id;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return $post_id;
    }
    if ( wp_is_post_revision( $post_id ) ) {
        return $post_id;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return $post_id;
    }

    $post_type = get_post_type( $post_id );

    /**
     * Array associativo de meta keys e suas funções de sanitização.
     * Os nomes das meta keys devem ser os mesmos dos campos 'name' no HTML.
     */
    $all_fields = [
        // CAMPOS DO PACIENTE (CPT: avaliacao_corporal)
        '_paciente_nome'                  => 'sanitize_text_field',
        '_paciente_nascimento'            => 'sanitize_text_field', // Data (mantém como string de data)
        '_avaliacao_altura'               => 'floatval', // NOVO: Altura (cm) para cálculo do IMC
        '_paciente_profissao'             => 'sanitize_text_field',
        '_paciente_cpf'                   => 'sanitize_text_field',
        '_paciente_contato'               => 'sanitize_text_field',
        '_paciente_endereco'              => 'sanitize_text_field',
        '_paciente_email'                 => 'sanitize_email',
        // CAMPOS DA ANAMNESE (CPT: avaliacao_corporal)
        '_anamnese_qp'                    => 'wp_kses_post', // Permite HTML simples
        '_anamnese_hda'                   => 'wp_kses_post',
        // CAMPOS DOS HÁBITOS (CPT: avaliacao_corporal)
        '_habitos_alcool'                 => 'sanitize_text_field',
        '_habitos_alcool_frequencia'      => 'sanitize_text_field',
        '_habitos_tabagista'              => 'sanitize_text_field',
        '_habitos_atividade_fisica'       => 'sanitize_text_field',
        '_habitos_atividade_qual'         => 'sanitize_text_field',
        '_habitos_atividade_frequencia'   => 'sanitize_text_field',
        '_habitos_alimentacao_tipo'       => 'sanitize_text_field',
        '_habitos_refeicoes_diarias'      => 'absint',
        '_habitos_consumo_liquido'        => 'floatval',
        '_habitos_sono_qualidade'         => 'sanitize_text_field',
        '_habitos_sono_dormir'            => 'sanitize_text_field', // Time (HH:MM)
        '_habitos_sono_acordar'           => 'sanitize_text_field', // Time (HH:MM)
        '_habitos_intestino'              => 'sanitize_text_field',
        // CAMPOS PATOLÓGICOS (CPT: avaliacao_corporal) - Exemplo parcial, incluir todos os _sn e _detalhe
        '_patologicos_HAS_sn'             => 'sanitize_text_field', 
        '_patologicos_HAS_detalhe'        => 'sanitize_text_field',
        '_patologicos_DM_sn'              => 'sanitize_text_field', 
        '_patologicos_DM_detalhe'         => 'sanitize_text_field',
        '_patologicos_dislipidemia_sn'    => 'sanitize_text_field', 
        '_patologicos_dislipidemia_detalhe' => 'sanitize_text_field',
        '_patologicos_cardiacas_sn'       => 'sanitize_text_field', 
        '_patologicos_cardiacas_detalhe'  => 'sanitize_text_field',
        '_patologicos_endocrinas_sn'      => 'sanitize_text_field', 
        '_patologicos_endocrinas_detalhe' => 'sanitize_text_field',
        '_patologicos_outras_hpp_sn'      => 'sanitize_text_field', 
        '_patologicos_outras_hpp_detalhe' => 'sanitize_text_field',
        '_patologicos_familia_has_sn'     => 'sanitize_text_field',
        '_patologicos_familia_has_detalhe' => 'sanitize_text_field',
        '_patologicos_familia_dm_sn'      => 'sanitize_text_field',
        '_patologicos_familia_dm_detalhe' => 'sanitize_text_field',
        '_patologicos_familia_cancer_sn'  => 'sanitize_text_field',
        '_patologicos_familia_cancer_detalhe' => 'sanitize_text_field',
        '_patologicos_familia_obesidade_sn' => 'sanitize_text_field',
        '_patologicos_familia_obesidade_detalhe' => 'sanitize_text_field',
        '_patologicos_outras_hmf_sn'      => 'sanitize_text_field',
        '_patologicos_outras_hmf_detalhe' => 'sanitize_text_field',
        '_patologicos_medicamentos'       => 'wp_kses_post',
        '_patologicos_cirurgias'          => 'wp_kses_post',
        // CAMPOS GINECOLÓGICOS (CPT: avaliacao_corporal)
        '_gineco_primeira_menstruacao'    => 'absint',
        '_gineco_ciclo_regular'           => 'sanitize_text_field',
        '_gineco_menopausa_sn'            => 'sanitize_text_field',
        '_gineco_menopausa_idade'         => 'absint',
        '_gineco_num_gestacoes'           => 'absint',
        '_gineco_num_filhos'              => 'absint',
        '_gineco_medicamentos_sn'         => 'sanitize_text_field',
        '_gineco_medicamentos_quais'      => 'sanitize_text_field',

        // CAMPOS DE PERIMETRIA (CPT: perimetria)
        '_perimetria_data'                => 'sanitize_text_field',
        '_perimetria_braco_d'             => 'floatval',
        '_perimetria_braco_e'             => 'floatval',
        '_perimetria_cintura'             => 'floatval',
        '_perimetria_abdomen'             => 'floatval',
        '_perimetria_quadril'             => 'floatval',
        '_perimetria_observacoes'         => 'wp_kses_post',

        // CAMPOS DE BIOIMPEDÂNCIA (CPT: bioimpedancia)
        '_bioimpedancia_data'             => 'sanitize_text_field',
        '_bioimpedancia_peso_total'       => 'floatval',
        '_bioimpedancia_massa_gorda'      => 'floatval', 
        '_bioimpedancia_massa_magra'      => 'floatval', 
        '_bioimpedancia_agua_corporal'    => 'floatval',
        '_bioimpedancia_taxa_metabolica'  => 'absint', 
        '_bioimpedancia_idade_corporal'   => 'absint', 
        '_bioimpedancia_imc'              => 'floatval', // Salva o valor calculado do JS
        '_bioimpedancia_gordura_visceral' => 'absint', 

        // CAMPO DE RELACIONAMENTO (Comum a Perimetria e Bioimpedância)
        '_paciente_id'                    => 'absint', // O ID da Avaliação Corporal vinculada.
    ];

    // Itera sobre todos os campos e salva/atualiza o post meta
    foreach ( $all_fields as $meta_key => $sanitization_func ) {
        // Verifica se o campo existe no $_POST (formulário)
        if ( isset( $_POST[ $meta_key ] ) ) {
            // Sanitiza o valor
            $new_value = call_user_func( $sanitization_func, $_POST[ $meta_key ] );

            // Atualiza/Salva
            if ( $new_value || $new_value === 0 ) { // Salva zero ou valor
                update_post_meta( $post_id, $meta_key, $new_value );
            } else { // Deleta se estiver vazio (melhor para performance e limpeza)
                delete_post_meta( $post_id, $meta_key );
            }
        } elseif ( in_array( $post_type, ['perimetria', 'bioimpedancia'] ) && $meta_key === '_paciente_id' ) {
            // Exceção: O campo _paciente_id (select) pode não vir se for 'Nenhum paciente selecionado'
            delete_post_meta( $post_id, $meta_key );
        }
    }
}
add_action( 'save_post', 'dev_wordpress_save_related_cpt_meta_data' );


// ======================================================================================
// 9. LÓGICA DE CÁLCULO DE IMC E AJAX (NOVAS FUNÇÕES)
// ======================================================================================

/**
 * Enfileira o script de cálculo do IMC apenas na tela de Bioimpedância.
 * Também localiza a altura do paciente no script.
 */
function dev_wordpress_enqueue_imc_calculator_script( $hook ) {
    global $post;

    // Apenas carrega na tela de edição (post.php ou post-new.php) e para o CPT 'bioimpedancia'
    if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ] ) || ( $post->post_type ?? '' ) !== 'bioimpedancia' ) {
        return;
    }

    // 1. Enfileira o JavaScript
    wp_enqueue_script( 
        'imc-calculator-js', 
        get_template_directory_uri() . '/assets/js/imc-calculator.js', 
        [ 'jquery' ], 
        '1.0', 
        true 
    );

    // 2. Tenta obter a altura do paciente e a idade real
    $altura_cm = 0;
    $idade_real_anos = 0; // Inicializa a idade real
    
    $paciente_id = get_post_meta( $post->ID, '_paciente_id', true );
    
    if ( $paciente_id ) {
        // Busca a Altura salva
        $altura_cm = floatval( get_post_meta( $paciente_id, '_avaliacao_altura', true ) ); 
        
        // Busca a Data de Nascimento e calcula a idade real em anos (integer)
        $data_nascimento_str = get_post_meta( $paciente_id, '_paciente_nascimento', true );
        if ($data_nascimento_str) {
             $data_nascimento = new DateTime($data_nascimento_str);
             $hoje = new DateTime();
             // Obtém apenas os anos (y)
             $idade_real_anos = $data_nascimento->diff($hoje)->y; 
        }
    }

    // 3. Localiza variáveis no script JS
    wp_localize_script( 
        'imc-calculator-js', 
        'ImcData', 
        [
            'initial_height_cm' => $altura_cm,
            'initial_real_age'  => $idade_real_anos, // NOVO: Idade Real em anos
            'ajax_url'          => admin_url( 'admin-ajax.php' ), 
        ]
    );
}
add_action( 'admin_enqueue_scripts', 'dev_wordpress_enqueue_imc_calculator_script' );


/**
 * AJAX: Busca a altura de um CPT 'avaliacao_corporal' para cálculo de IMC.
 * O Javascript chama esta função quando o paciente é alterado.
 */
function dev_wordpress_get_paciente_altura_ajax() {
    // 1. Verifica permissão (apenas usuários logados no admin)
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_send_json_error( [ 'message' => 'Permissão negada.' ] );
    }

    // 2. Sanitiza a entrada
    $paciente_id = absint( $_POST['paciente_id'] ?? 0 );

    if ( ! $paciente_id ) {
        wp_send_json_error( [ 'message' => 'ID do paciente inválido.' ] );
    }

    // 3. Busca o Altura (meta key: _avaliacao_altura) e a Data de Nascimento
    $altura_cm = floatval( get_post_meta( $paciente_id, '_avaliacao_altura', true ) );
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
        'idade_real_anos' => $idade_real_anos, // NOVO: Retorna a Idade Real
    ] );

    // Termina a execução do script AJAX
    wp_die();
}add_action( 'wp_ajax_dev_wordpress_get_paciente_altura', 'dev_wordpress_get_paciente_altura_ajax' );

// ======================================================================================
// FIM DO FUNCTIONS.PHP
// ======================================================================================