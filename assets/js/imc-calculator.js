/**
 * Script de Cálculo Automático de IMC e Diferença de Idade para o CPT Bioimpedância.
 * Local: /assets/js/imc-calculator.js
 * * ATUALIZAÇÃO: Correção da lógica de sinalização da Idade Corporal.
 */
jQuery(document).ready(function($) {

    // Dados localizados do PHP (Altura e Idade Real iniciais)
    let currentHeightCm = ImcData.initial_height_cm;
    let currentRealAge = ImcData.initial_real_age; // Idade real do paciente (anos)

    // Seletores dos campos
    const $pesoField = $('#_bioimpedancia_peso_total');
    const $imcField = $('#_bioimpedancia_imc'); 
    const $pacienteSelect = $('#_paciente_id_bio');
    const $idadeCorporalField = $('#_bioimpedancia_idade_corporal');
    const $idadeDiferencaDisplay = $('#idade_diferenca_display');

    /**
     * Função principal que calcula o IMC: Peso / (Altura * Altura)
     */
    function calculateImc(peso_kg, altura_cm) {
        if (peso_kg <= 0 || altura_cm <= 0 || isNaN(peso_kg) || isNaN(altura_cm)) {
            return '';
        }
        
        const altura_m = altura_cm / 100; 
        const imc = peso_kg / (altura_m * altura_m);
        
        // Retorna com 1 casa decimal
        return imc.toFixed(1); 
    }

    /**
     * Calcula e exibe a diferença entre a Idade Real e a Idade Corporal.
     * CÁLCULO: Idade Corporal - Idade Real.
     */
    function updateAgeDifferenceDisplay() {
        const idadeCorporal = parseInt($idadeCorporalField.val());
        
        // Validação se a Idade Real e a Idade Corporal são válidas
        if (currentRealAge <= 0 || isNaN(idadeCorporal) || idadeCorporal <= 0) {
            $idadeDiferencaDisplay.text('');
            return;
        }

        // NOVO CÁLCULO CORRIGIDO: Idade Corporal - Idade Real
        // Sinal Negativo = Bom (Corpo mais jovem); Sinal Positivo = Ruim (Corpo mais velho).
        const diferenca = idadeCorporal - currentRealAge;
            
        // Formata a saída:
        let displayText = '';
        let displayColor = '#333';

        if (diferenca < 0) {
            // NEGATIVO: Idade Corporal < Idade Real. RESULTADO BOM.
            displayText = diferenca + ' ano(s)'; // Ex: -2 ano(s)
            displayColor = 'green';
        } else if (diferenca > 0) {
            // POSITIVO: Idade Corporal > Idade Real. RESULTADO RUIM.
            // Adiciona o sinal '+' explicitamente
            displayText = '+' + diferenca + ' ano(s)'; // Ex: +2 ano(s)
            displayColor = 'red';
        } else {
            // ZERO: Idade Corporal == Idade Real.
            displayText = '0 ano(s)';
            displayColor = '#333';
        }
            
        $idadeDiferencaDisplay.text(displayText).css('color', displayColor);
    }


    /**
     * Atualiza o campo de IMC.
     */
    function updateImcField() {
        const peso = parseFloat($pesoField.val());
        
        if (currentHeightCm > 0 && !isNaN(peso) && peso > 0) {
            const imcResult = calculateImc(peso, currentHeightCm);
            $imcField.val(imcResult);
        } else {
            $imcField.val('');
        }
    }

    // 1. Evento: Quando o campo de Peso muda/é preenchido
    $pesoField.on('keyup change', updateImcField);

    // 2. Evento: Quando o campo de Idade Corporal muda/é preenchido
    $idadeCorporalField.on('keyup change', updateAgeDifferenceDisplay); 
    
    // 3. Evento: Quando o Paciente é alterado (busca a nova altura e idade real via AJAX)
    $pacienteSelect.on('change', function() {
        const pacienteId = $(this).val();
        currentHeightCm = 0; 
        currentRealAge = 0; 
        
        if (!pacienteId) {
            updateImcField();
            updateAgeDifferenceDisplay(); 
            return;
        }
        
        // Requisição AJAX
        $.ajax({
            url: ImcData.ajax_url,
            type: 'POST',
            data: {
                action: 'dev_wordpress_get_paciente_altura', 
                paciente_id: pacienteId,
            },
            success: function(response) {
                if (response.success) {
                    if (response.data.altura_cm) {
                        currentHeightCm = parseFloat(response.data.altura_cm);
                    }
                    if (response.data.idade_real_anos) {
                        currentRealAge = parseInt(response.data.idade_real_anos);
                    }
                } else {
                    console.warn("IMC: Altura ou Idade Real do paciente não encontrada no CPT Avaliação Corporal.");
                }
                updateImcField();
                updateAgeDifferenceDisplay(); 
            },
            error: function() {
                console.error("Erro na comunicação AJAX ao buscar dados do paciente.");
                updateImcField();
                updateAgeDifferenceDisplay();
            }
        });
    });

    // Executa os cálculos na carga inicial (para edição de posts existentes)
    updateImcField();
    updateAgeDifferenceDisplay();
});