<?php
/**
 * O template para exibir um único registro de Bioimpedância.
 *
 * Este arquivo é chamado automaticamente pelo WordPress para posts do 
 * Custom Post Type 'bioimpedancia', seguindo a hierarquia de templates.
 * single-{post_type}.php
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 */

// Adiciona as meta tags OpenGraph no head
function devwp_add_og_meta_tags() {
    if (!is_singular('bioimpedancia')) return;

    global $post;
    
    // Obtém os dados necessários
    $imc = get_post_meta($post->ID, '_bioimpedancia_imc', true);
    $paciente_id = get_post_meta($post->ID, '_paciente_id', true);
    $genero = get_post_meta($paciente_id, '_paciente_genero', true);
    $genero = $genero === 'feminino' ? 'feminino' : 'masculino';
    
    // Obtém a URL da imagem do avatar
    $og_image = devwp_get_avatar_og_image($imc, $genero);
    
    // Gera as meta tags
    ?>
    <meta property="og:title" content="<?php echo esc_attr(get_the_title()); ?> - Relatório de Bioimpedância">
    <meta property="og:description" content="Avaliação de Bioimpedância realizada em <?php echo get_the_date('d/m/Y'); ?>">
    <meta property="og:image" content="<?php echo esc_url($og_image); ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?php echo esc_url(get_permalink()); ?>">
    <?php
}
add_action('wp_head', 'devwp_add_og_meta_tags', 5);

get_header();

// Função auxiliar para obter e escapar meta data
if ( ! function_exists( 'devwp_get_bio_meta' ) ) {
    function devwp_get_bio_meta( $key, $post_id = null ) {
        if ( is_null( $post_id ) ) {
            $post_id = get_the_ID();
        }
        // get_post_meta sempre retorna string.
        $value = get_post_meta( $post_id, $key, true );
        // Usamos esc_html para números e textos simples que serão exibidos
        return esc_html( $value );
    }
}

?>

<div id="primary" class="content-area">
    <main id="main" class="site-main py-5">
        <?php
        while ( have_posts() ) :
            the_post();

            // 1. Coleta dos Dados do Registro Atual
            $data_exame        = devwp_get_bio_meta( '_bioimpedancia_data' );
            $peso_total        = devwp_get_bio_meta( '_bioimpedancia_peso_total' );
            $massa_magra       = devwp_get_bio_meta( '_bioimpedancia_massa_magra' );
            $massa_gorda       = devwp_get_bio_meta( '_bioimpedancia_massa_gorda' );
            $imc               = devwp_get_bio_meta( '_bioimpedancia_imc' );
            $taxa_metabolica   = devwp_get_bio_meta( '_bioimpedancia_taxa_metabolica' );
            $idade_corporal    = devwp_get_bio_meta( '_bioimpedancia_idade_corporal' );
            $gordura_visceral  = devwp_get_bio_meta( '_bioimpedancia_gordura_visceral' ); 
            $observacoes       = wp_kses_post( get_post_meta( get_the_ID(), '_bioimpedancia_observacoes', true ) );

            // 2. Formata a Data para exibição
            if ( ! empty( $data_exame ) ) {
                $data_formatada = date( 'd/m/Y', strtotime( $data_exame ) );
            } else {
                $data_formatada = get_the_date( 'd/m/Y' );
            }
            
            ?>
            <div class="container">
                <div class="row mb-5">
                    <div class="col-12">
                        <h1 class="display-4 text-center text-primary"><?php the_title(); ?></h1>
                        <p class="lead text-center text-muted">Relatório de Bioimpedância - Data: <strong><?php echo $data_formatada; ?></strong>
                        </p>
                        <hr>
                    </div>
                </div>

                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4 mb-5 text-center">
                    
                    <?php
                    // Função para gerar um card de métrica de forma segura
                    function devwp_print_metric_card($title, $value, $unit, $color = 'primary') {
                        // Não exibe se o valor estiver vazio ou zero (opcional: ajuste para permitir 0)
                        if (empty($value) && $value !== '0') return; 
                        ?>
                        <div class="col">
                            <div class="card shadow-sm border-<?php echo esc_attr($color); ?> h-100">
                                <div class="card-body">
                                    <h5 class="card-title text-<?php echo esc_attr($color); ?> fw-bold mb-2"><?php echo esc_html($title); ?></h5>
                                    <p class="display-6 fw-bold mb-0"><?php echo esc_html($value); ?><small class="fs-5 text-muted"><?php echo esc_html($unit); ?></small></p>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                    
                    // Exibe os cards principais
                    devwp_print_metric_card('Peso Total', $peso_total, ' kg', 'info');
                    devwp_print_metric_card('Índice de Massa Corporal (IMC)', $imc, '', 'warning');
                    devwp_print_metric_card('Massa Gorda', $massa_gorda, ' %', 'danger');
                    devwp_print_metric_card('Massa Magra', $massa_magra, ' kg', 'success');
                    devwp_print_metric_card('Gordura Visceral', $gordura_visceral, '', 'secondary');
                    devwp_print_metric_card('Idade Corporal', $idade_corporal, ' Anos', 'dark');
                    devwp_print_metric_card('Taxa Metabólica Basal', $taxa_metabolica, ' Kcal', 'primary');

                    ?>
                </div>

                <?php if (!empty($observacoes)) : ?>
                <h2 class="h4 text-center my-4 text-secondary">Observações</h2>
                <div class="row justify-content-center mb-5">
                    <div class="col-md-8">
                        <div class="alert alert-light border shadow-sm p-4" role="alert">
                           <?php echo $observacoes; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <h2 class="h4 text-center my-4 text-secondary">Histórico e Comparativo Gráfico</h2>
                
                <?php
                // Calcular idade real baseada na data de nascimento do paciente
                $paciente_id = get_post_meta(get_the_ID(), '_paciente_id', true);
                $data_nascimento = get_post_meta($paciente_id, '_paciente_nascimento', true);
                $idade_real = 0;
                
                if ($data_nascimento) {
                    $nascimento = new DateTime($data_nascimento);
                    $hoje = new DateTime();
                    $idade_real = $nascimento->diff($hoje)->y;
                }
                ?>
                
                <!-- Dados para os gráficos e avatares -->
                <?php
                // Busca o gênero do paciente
                $paciente_id = get_post_meta(get_the_ID(), '_paciente_id', true);
                $genero = get_post_meta($paciente_id, '_paciente_genero', true);
                $genero = $genero === 'feminino' ? 'feminino' : 'masculino'; // fallback para masculino
                ?>
                <div id="bio-data" 
                    data-imc="<?php echo esc_attr($imc); ?>"
                    data-massa-gorda="<?php echo esc_attr($massa_gorda); ?>"
                    data-massa-magra="<?php echo esc_attr($massa_magra); ?>"
                    data-taxa-metabolica="<?php echo esc_attr($taxa_metabolica); ?>"
                    data-idade-corporal="<?php echo esc_attr($idade_corporal); ?>"
                    data-idade-real="<?php echo esc_attr($idade_real); ?>"
                    data-genero="<?php echo esc_attr($genero); ?>">
                </div>

                <!-- Container dos Avatares -->
                <div class="row mb-5">
                    <div class="col-12">
                        <h3 class="h4 text-center mb-4">Classificação Visual</h3>
                        <div id="bio-avatares" class="avatar-container"></div>
                    </div>
                </div>
                
                <div class="row mb-5">
                    <div class="col-md-6 mb-4">
                        <h3 class="h5 text-center">Evolução do IMC</h3>
                        <div style="height: 300px;">
                            <canvas id="chart-imc-line"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <h3 class="h5 text-center">Composição Corporal</h3>
                        <div style="height: 300px;">
                            <canvas id="chart-composicao-barra"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <h3 class="h5 text-center">Taxa Metabólica Basal</h3>
                        <div style="height: 300px;">
                            <canvas id="chart-taxa-metabolica-barra"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <h3 class="h5 text-center">Idade Corporal vs. Idade Real</h3>
                        <div style="height: 300px;">
                            <canvas id="chart-idade-barra"></canvas>
                        </div>
                    </div>
                </div>

            </div><?php
        endwhile; // Fim do loop principal do WordPress
        ?>
    </main></div><?php
get_footer();