/**
 * Arquivo: assets/js/imc-calculator.js
 * * Lógica de Frontend para cálculo de IMC, classificação de peso (com ajuste para idosos) 
 * e análise de composição corporal (Músculo, Gordura, Visceral, BMR) na Meta Box de Bioimpedância.
 */
(function($) {
    $(document).ready(function() {
        
        // Variáveis globais para armazenar os dados do paciente
        var currentHeightCm = ImcData.initial_height_cm || 0;
        var currentRealAge = ImcData.initial_real_age || 0;
        var currentGender = ImcData.initial_gender || 'nao_informado'; // 🚨 NOVO: Gênero

        // Seletores de Input
        var $pesoInput = $('#_bioimpedancia_peso_total');
        var $massaMuscularInput = $('#_bioimpedancia_massa_magra'); // 2. Músculo
        var $gorduraCorporalInput = $('#_bioimpedancia_massa_gorda'); // 5. Gordura
        var $gorduraVisceralInput = $('#_bioimpedancia_gordura_visceral'); // 6. Visceral
        var $taxaMetabolicaInput = $('#_bioimpedancia_taxa_metabolica'); // 7. BMR
        var $idadeCorporalInput = $('#_bioimpedancia_idade_corporal');

        // Seletores de Display
        var $imcInput = $('#_bioimpedancia_imc');
        var $classificacaoDisplay = $('#peso_classificacao_display');
        var $pesoMinDisplay = $('#peso_ideal_min_display');
        var $pesoMaxDisplay = $('#peso_ideal_max_display');
        var $faixaImcLabelDisplay = $('#faixa_imc_label_display');
        var $idadeDiferencaDisplay = $('#idade_diferenca_display');
        var $pacienteSelect = $('#_paciente_id_bio');

        // Seletores de Classificação de Composição Corporal
        var $musculoClassificacaoDisplay = $('#massa_muscular_classificacao_display');
        var $gorduraClassificacaoDisplay = $('#gordura_corporal_classificacao_display');
        var $visceralClassificacaoDisplay = $('#gordura_visceral_classificacao_display');
        var $bmrClassificacaoDisplay = $('#taxa_metabolica_classificacao_display');


        // Inicializa a faixa de peso na tela com dados do PHP
        updateWeightRangeDisplays(
            ImcData.initial_peso_min, 
            ImcData.initial_peso_max,
            ImcData.initial_faixa_imc
        );
        
        // Chama o cálculo inicial (se houver dados)
        handleRecalculate();

        // ----------------------------------------------------
        // LÓGICA CORE: CLASSIFICAÇÃO DE COMPOSIÇÃO CORPORAL
        // ----------------------------------------------------

        /**
         * Retorna a classificação (e cor) para Músculo, Gordura, Visceral ou BMR.
         * @param {number} value - Valor medido.
         * @param {string} type - Tipo: 'smm', 'bf', 'vf', 'bmr'.
         * @param {string} gender - 'masculino' ou 'feminino'.
         * @param {number} age_years - Idade em anos.
         * @returns {object} { classificacao, color }
         */
        function analyzeBodyComposition(value, type, gender, age_years) {
            value = parseFloat(value) || 0;
            gender = gender.toLowerCase();
            age_years = parseInt(age_years) || 0;

            var result = { classificacao: 'N/A', color: '#f0f0f0' };

            if (value <= 0 || (gender !== 'masculino' && gender !== 'feminino')) {
                return result;
            }

            // 1. GORDURA VISCERAL (VF) - Mais simples, faixa fixa
            if (type === 'vf') {
                if (value >= 15) {
                    result.classificacao = 'Muito Alto';
                    result.color = '#f8d7da'; // Vermelho Claro
                } else if (value >= 10) {
                    result.classificacao = 'Alto (Risco)';
                    result.color = '#fff3cd'; // Amarelo Claro
                } else { // 1-9
                    result.classificacao = 'Normal';
                    result.color = '#d4edda'; // Verde Claro
                }
                return result;
            }
            
            // 2. Faixa Etária
            var ageKey = '';
            if (age_years < 40) {
                ageKey = '<40';
            } else if (age_years >= 40 && age_years < 60) {
                ageKey = '40-59';
            } else { // >= 60
                ageKey = '>=60';
            }
            
            // Tabela de Faixas (Mínimo, Máximo)
            var ranges = {
                'smm': { // Músculo Esquelético (%)
                    'feminino': { '<40': [24.3, 30.3], '40-59': [24.1, 30.1], '>=60': [23.9, 29.9] },
                    'masculino': { '<40': [33.3, 39.3], '40-59': [33.1, 39.1], '>=60': [32.9, 38.9] },
                },
                'bf': { // Gordura Corporal (%)
                    'feminino': { '<40': [21.0, 33.0], '40-59': [22.0, 34.0], '>=60': [23.0, 36.0] },
                    'masculino': { '<40': [8.0, 20.0], '40-59': [11.0, 22.0], '>=60': [13.0, 25.0] },
                },
                'bmr': { // Metabolismo Basal (Kcal)
                    'feminino': { '<40': [1200, 1500], '40-59': [1100, 1400], '>=60': [1000, 1300] },
                    'masculino': { '<40': [1500, 1800], '40-59': [1400, 1700], '>=60': [1300, 1600] },
                },
            };

            // Verifica se o tipo e a faixa de idade/gênero existem
            if (!ranges[type] || !ranges[type][gender] || !ranges[type][gender][ageKey]) {
                result.classificacao = 'Faixa não mapeada';
                result.color = '#f0f0f0';
                return result;
            }

            var min = ranges[type][gender][ageKey][0];
            var max = ranges[type][gender][ageKey][1];
            
            // 3. Classificação
            if (value < min) {
                result.classificacao = (type === 'bf') ? 'Baixa' : 'Baixa (Risco)';
                result.color = (type === 'smm' || type === 'bmr') ? '#f8d7da' : '#fff3cd'; // Músculo/BMR Baixo é ruim (Vermelho)
            
            } else if (value >= min && value <= max) {
                result.classificacao = 'Normal';
                result.color = '#d4edda'; // Verde
            
            } else { // value > max
                result.classificacao = 'Alto';
                
                if (type === 'bf') { 
                    // Ajuste para BF: se for Alto, é risco de obesidade.
                    if (value <= max + 4) {
                        result.classificacao = 'Sobrepeso (Alto)';
                        result.color = '#fff3cd'; // Amarelo
                    } else {
                        result.classificacao = 'Obesidade (Muito Alto)';
                        result.color = '#f8d7da'; // Vermelho
                    }
                } else if (type === 'smm' || type === 'bmr') {
                    // Músculo/BMR Alto é bom
                    result.classificacao = 'Alto (Ideal)';
                    result.color = '#d4edda'; // Verde
                } else {
                    result.color = '#fff3cd';
                }
            }
            
            return result;
        }

        /**
         * Calcula o IMC e retorna a análise de peso.
         */
        function calculateIMCAndAnalysis(peso, altura_cm, idade_anos) {
            peso = parseFloat(peso) || 0;
            altura_cm = parseFloat(altura_cm) || 0;
            idade_anos = parseInt(idade_anos) || 0;

            if (peso <= 0 || altura_cm <= 0) {
                return { imc: 0, classificacao: 'Dados Incompletos', faixa_imc_label: 'N/A', peso_ideal_min: 0, peso_ideal_max: 0 };
            }

            var altura_m = altura_cm / 100;
            var altura_m2 = altura_m * altura_m;
            var imc = (peso / altura_m2);
            var classificacao = 'Sem Classificação';

            // Faixas de IMC ideais
            var imcMinIdeal = 18.5;
            var imcMaxIdeal = 24.9;

            // Ajuste para idosos ( >= 65 anos )
            if (idade_anos >= 65) {
                imcMinIdeal = 22.0;
                imcMaxIdeal = 27.0; 
            }

            // Classificação de Peso por IMC
            if (imc < imcMinIdeal) {
                classificacao = 'Abaixo do Peso';
            } else if (imc >= imcMinIdeal && imc <= imcMaxIdeal) {
                classificacao = 'Peso Normal';
            } else if (imc > imcMaxIdeal && imc <= 29.9) {
                classificacao = 'Sobrepeso';
            } else if (imc >= 30.0 && imc <= 34.9) {
                classificacao = 'Obesidade Grau I';
            } else if (imc >= 35.0 && imc <= 39.9) {
                classificacao = 'Obesidade Grau II (Severa)';
            } else {
                classificacao = 'Obesidade Grau III (Mórbida)';
            }

            // Faixa de Peso Ideal
            var peso_ideal_min = imcMinIdeal * altura_m2;
            var peso_ideal_max = imcMaxIdeal * altura_m2;
            
            var faixa_imc_label = 'IMC Ideal: ' + imcMinIdeal.toFixed(1) + ' - ' + imcMaxIdeal.toFixed(1);

            return {
                imc: imc,
                classificacao: classificacao,
                faixa_imc_label: faixa_imc_label,
                peso_ideal_min: peso_ideal_min,
                peso_ideal_max: peso_ideal_max
            };
        }

        /**
         * Atualiza os displays HTML de faixa de peso ideal.
         */
        function updateWeightRangeDisplays(min, max, label) {
            $pesoMinDisplay.text(typeof min === 'number' && min > 0 ? min.toFixed(1) : min);
            $pesoMaxDisplay.text(typeof max === 'number' && max > 0 ? max.toFixed(1) : max);
            $faixaImcLabelDisplay.text('Faixa de Peso Ideal: ' + label);
        }

        /**
         * Atualiza o display de diferença de Idade Corporal.
         */
        function updateBodyAgeDisplay(idade_corporal, idade_real) {
            var diff = (parseFloat(idade_corporal) || 0) - (parseInt(idade_real) || 0);
            var display_text = '';
            var display_color = 'black';

            if (diff > 0) {
                display_text = '(' + diff.toFixed(0) + ' anos a mais)';
                display_color = 'red';
            } else if (diff < 0) {
                display_text = '(' + Math.abs(diff).toFixed(0) + ' anos a menos - Ótimo)';
                display_color = 'green';
            } else if (diff === 0 && idade_corporal > 0) {
                display_text = '(Idade compatível)';
                display_color = 'black';
            } else {
                 display_text = '';
            }
            
            $idadeDiferencaDisplay.text(display_text).css('color', display_color);
        }

        /**
         * Aplica a classificação e cor a um elemento de display.
         */
        function applyClassification(element, result) {
            var colorMap = {
                '#d4edda': '#155724', // Verde Claro -> Verde Escuro
                '#fff3cd': '#856404', // Amarelo Claro -> Amarelo Escuro
                '#f8d7da': '#721c24', // Vermelho Claro -> Vermelho Escuro
                '#f0f0f0': '#000'     // Cinza -> Preto
            };
            var bg_color = result.color || '#f0f0f0';
            var text_color = colorMap[bg_color] || 'black';

            element.text(result.classificacao)
                   .css({
                        'background-color': bg_color,
                        'color': text_color,
                        'font-weight': 'bold'
                    });
        }

        /**
         * Função principal para re-calcular todos os dados.
         */
        function handleRecalculate() {
            var peso = $pesoInput.val();
            var massaMuscular = $massaMuscularInput.val();
            var gorduraCorporal = $gorduraCorporalInput.val();
            var gorduraVisceral = $gorduraVisceralInput.val();
            var taxaMetabolica = $taxaMetabolicaInput.val();
            var idadeCorporal = $idadeCorporalInput.val();
            
            // 1. Cálculo de IMC e Peso
            var imc_analysis = calculateIMCAndAnalysis(peso, currentHeightCm, currentRealAge);

            $imcInput.val(imc_analysis.imc.toFixed(2));
            $classificacaoDisplay.text(imc_analysis.classificacao);
            
            // Cor para a Classificação de Peso
            var peso_bg_color;
            if (imc_analysis.classificacao === 'Peso Normal') {
                peso_bg_color = '#d4edda'; // Verde
            } else if (imc_analysis.classificacao === 'Abaixo do Peso' || imc_analysis.classificacao === 'Sobrepeso') {
                peso_bg_color = '#fff3cd'; // Amarelo
            } else if (imc_analysis.classificacao.startsWith('Obesidade')) {
                peso_bg_color = '#f8d7da'; // Vermelho
            } else {
                peso_bg_color = '#f0f0f0';
            }
            applyClassification($classificacaoDisplay, { classificacao: imc_analysis.classificacao, color: peso_bg_color });

            // Atualiza a faixa de peso ideal no display
            updateWeightRangeDisplays(
                imc_analysis.peso_ideal_min,
                imc_analysis.peso_ideal_max,
                imc_analysis.faixa_imc_label.split(': ')[1] // Pega só a faixa de IMC
            );

            // 2. Análise de Composição Corporal (SMM, BF, VF, BMR)
            applyClassification(
                $musculoClassificacaoDisplay,
                analyzeBodyComposition(massaMuscular, 'smm', currentGender, currentRealAge)
            );
            
            applyClassification(
                $gorduraCorporalInput,
                analyzeBodyComposition(gorduraCorporal, 'bf', currentGender, currentRealAge)
            );
            
            applyClassification(
                $visceralClassificacaoDisplay,
                analyzeBodyComposition(gorduraVisceral, 'vf', currentGender, currentRealAge)
            );
            
            applyClassification(
                $bmrClassificacaoDisplay,
                analyzeBodyComposition(taxaMetabolica, 'bmr', currentGender, currentRealAge)
            );

            // 3. Diferença de Idade Corporal
            updateBodyAgeDisplay(idadeCorporal, currentRealAge);
        }

        // ----------------------------------------------------
        // LISTENERS (Eventos)
        // ----------------------------------------------------

        // Liga o Recálculo a todos os inputs de dados relevantes
        $('.imc-input').on('input', handleRecalculate);
        
        // Liga o Recálculo e busca de dados à seleção do paciente
        $pacienteSelect.on('change', function() {
            var pacienteId = $(this).val();
            
            if (pacienteId) {
                // Requisição AJAX para buscar altura e idade do paciente selecionado
                $.ajax({
                    url: ImcData.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'get_paciente_data',
                        nonce: ImcData.nonce,
                        paciente_id: pacienteId
                    },
                    success: function(response) {
                        if (response.success) {
                            var data = response.data;
                            currentHeightCm = parseFloat(data.altura_cm) || 0;
                            currentRealAge = parseInt(data.idade_real_anos) || 0;
                            currentGender = data.genero || 'nao_informado';

                            // Recalcula tudo com os novos dados do paciente
                            handleRecalculate();
                        } else {
                            currentHeightCm = 0;
                            currentRealAge = 0;
                            currentGender = 'nao_informado';
                            updateWeightRangeDisplays('N/A', 'N/A', 'Altura/Gênero não encontrados.');
                            handleRecalculate();
                        }
                    },
                    error: function() {
                        currentHeightCm = 0;
                        currentRealAge = 0;
                        currentGender = 'nao_informado';
                        updateWeightRangeDisplays('Erro de comunicação', 'Erro de comunicação', 'Erro de comunicação');
                        handleRecalculate();
                    }
                });
            } else {
                // Ninguém selecionado
                currentHeightCm = 0;
                currentRealAge = 0;
                currentGender = 'nao_informado';
                updateWeightRangeDisplays('N/A', 'N/A', 'N/A');
                $classificacaoDisplay.text('Nenhum paciente selecionado');
                $classificacaoDisplay.css('background-color', '#f0f0f0');
                handleRecalculate();
            }
        });
        
        // Dispara a lógica ao carregar a página se um paciente já estiver selecionado
        if ($pacienteSelect.val()) {
            // A chamada inicial já foi feita via wp_localize_script, mas se o paciente mudar, a função acima será chamada.
            // Apenas garanto que o recalculate roda com os dados iniciais.
            handleRecalculate();
        }
    });
})(jQuery);

/**
 * Arquivo: assets/js/imc-calculator.js
 * * Este bloco deve ser executado no final do arquivo, após o DOM estar pronto,
 * e após as outras lógicas de cálculo de IMC/Composição existentes.
 */

(function($) {
    'use strict';

    // Garante que o Chart.js e os dados de histórico estão disponíveis
    if (typeof Chart === 'undefined' || !ImcData.history_data || ImcData.history_data.length === 0) {
        // Se não houver histórico, não há gráficos para exibir.
        return; 
    }

    const historyData = ImcData.history_data;
    const labels = historyData.map(data => data.data_medicao);
    const lastEntry = historyData[historyData.length - 1]; // Última avaliação


    // =========================================================================
    // GRÁFICO 1: Histórico de Peso Corporal (Linha)
    // =========================================================================
    const pesoData = historyData.map(data => data.peso_total);
    if (document.getElementById('chart-peso-corporal')) {
        new Chart(document.getElementById('chart-peso-corporal'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Peso Total (Kg)',
                    data: pesoData,
                    borderColor: 'rgb(235, 64, 52)',
                    backgroundColor: 'rgb(235, 64, 52)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    title: { display: false }
                },
                scales: { y: { beginAtZero: false } }
            }
        });
    }

    // =========================================================================
    // GRÁFICO 2: Composição Bi-Compartimental (Pizza/Doughnut) - Última Avaliação
    // =========================================================================
    if (document.getElementById('chart-composicao-pizza')) {
        new Chart(document.getElementById('chart-composicao-pizza'), {
            type: 'doughnut',
            data: {
                labels: ['Massa Gorda (%)', 'Músculo Esquelético (%)'],
                datasets: [{
                    label: 'Composição Corporal',
                    data: [lastEntry.gordura_corporal, lastEntry.massa_muscular],
                    backgroundColor: [
                        '#f5e100', //  Gordura
                        '#c87d14' //  Músculo
                    ],
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: `Última Avaliação: ${lastEntry.data_medicao}`
                    }
                }
            }
        });
    }
    
    // =========================================================================
    // GRÁFICO 3: Músculo e Gordura em Percentual (Barra) - Histórico
    // =========================================================================
    const gorduraData = historyData.map(data => data.gordura_corporal);
    const musculoData = historyData.map(data => data.massa_muscular);
    
    if (document.getElementById('chart-composicao-barra')) {
        new Chart(document.getElementById('chart-composicao-barra'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Gordura Corporal (%)',
                        data: gorduraData,
                        backgroundColor: '#f5e100',
                    },
                    {
                        label: 'Músculo Esquelético (%)',
                        data: musculoData,
                        backgroundColor: '#c87d14',
                    }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, max: 50 } } // Ajustar o max conforme a realidade
            }
        });
    }
    
    // =========================================================================
    // GRÁFICO 4: Idade Corporal vs. Idade Real (Barra - Histórico)
    // =========================================================================
    const idadeCorpData = historyData.map(data => data.idade_corporal);
    const idadeRealData = Array(historyData.length).fill(ImcData.initial_real_age); // Idade real é constante

    if (document.getElementById('chart-idade-barra')) {
        new Chart(document.getElementById('chart-idade-barra'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Idade Real (Anos)',
                        data: idadeRealData,
                        backgroundColor: '#00c3ff', 
                    },
                    {
                        label: 'Idade Corporal (Anos)',
                        data: idadeCorpData,
                        backgroundColor: '#026300', 
                    }
                ]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } } 
            }
        });
    }

})(jQuery);