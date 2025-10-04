/**
 * Arquivo: assets/js/bio-avatares.js
 * Controla a lógica de exibição dos avatares na página de bioimpedância
 */
document.addEventListener('DOMContentLoaded', function() {
    // Configuração das classificações IMC
    const classificacaoIMC = {
        abaixo: { min: 0, max: 18.49, nome: 'Abaixo' },
        normal: { min: 18.5, max: 24.99, nome: 'Normal' },
        acima1: { min: 25, max: 29.99, nome: 'Acima 1' },
        acima2: { min: 30, max: 34.99, nome: 'Acima 2' },
        acima3: { min: 35, max: 39.99, nome: 'Acima 3' },
        alto1: { min: 40, max: 44.99, nome: 'Alto 1' },
        alto2: { min: 45, max: 49.99, nome: 'Alto 2' },
        alto3: { min: 50, max: 999, nome: 'Alto 3' }
    };

    function getIMCClassificacao(imc) {
        for (const [classe, range] of Object.entries(classificacaoIMC)) {
            if (imc >= range.min && imc <= range.max) {
                return {
                    classe: classe,
                    nome: range.nome
                };
            }
        }
        return { classe: 'normal', nome: 'Peso Normal' }; // Fallback
    }

    function criarAvatares(genero, imcAtual) {
        const container = document.getElementById('bio-avatares');
        if (!container) return;

        // Limpa o container
        container.innerHTML = '';

        // Cria elementos para cada classificação
        Object.entries(classificacaoIMC).forEach(([classe, info]) => {
            const div = document.createElement('div');
            div.className = 'avatar-item';
            
            // Adiciona classe base do avatar
            div.classList.add(`avatar-${classe}`);
            
            // Adiciona classes selected e estado visual se for a classificação atual
            const classificacaoAtual = getIMCClassificacao(imcAtual);
            if (classe === classificacaoAtual.classe) {
                div.classList.add('selected');
            }

            // Cria a estrutura do avatar
            div.innerHTML = `
                <img src="${themeUri}/assets/images/avatares/${genero}-${classe}.png" 
                     alt="Avatar ${info.nome}"
                     onerror="this.src='${themeUri}/assets/images/avatares/placeholder.png'">
                <p class="avatar-title">${info.nome}</p>
            `;

            container.appendChild(div);
        });
    }

    // Inicializa os avatares
    function inicializarAvatares() {
        const bioData = document.querySelector('#bio-data');
        if (!bioData) return;

        const imc = parseFloat(bioData.dataset.imc) || 0;
        const genero = bioData.dataset.genero || 'masculino';

        criarAvatares(genero, imc);
    }

    // Inicia o sistema de avatares
    inicializarAvatares();
});