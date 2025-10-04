/**
 * Arquivo: assets/js/bio-charts.js
 * Renderiza os gráficos na página pública de bioimpedância usando Chart.js
 */
document.addEventListener('DOMContentLoaded', function() {
    // Debug: Verifica se o Chart.js está carregado
    if (typeof Chart === 'undefined') {
        console.error('Chart.js não foi carregado!');
        return;
    }

    // Função auxiliar para pegar dados do PHP via data attributes
    function getChartData() {
        const bioData = document.querySelector('#bio-data');
        if (!bioData) {
            console.error('Elemento #bio-data não encontrado');
            return null;
        }

        // Log dos dados brutos para debug
        console.log('Dataset bruto:', bioData.dataset);

        const data = {
            imc: parseFloat(bioData.dataset.imc) || 0,
            massaGorda: parseFloat(bioData.dataset.massaGorda) || 0,
            massaMagra: parseFloat(bioData.dataset.massaMagra) || 0,
            taxaMetabolica: parseFloat(bioData.dataset.taxaMetabolica) || 0,
            idadeCorporal: parseFloat(bioData.dataset.idadeCorporal) || 0,
            idadeReal: parseFloat(bioData.dataset.idadeReal) || 0
        };

        // Log dos dados convertidos para debug
        console.log('Dados convertidos:', data);
        return data;
    }

    // Configurações comuns dos gráficos
    const commonOptions = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'bottom'
            }
        }
    };

    // Debug: Tenta obter os dados
    const chartData = getChartData();
    if (!chartData) {
        console.error('Não foi possível obter os dados para os gráficos');
        return;
    }

    // 1. Gráfico de IMC
    const ctxImc = document.getElementById('chart-imc-line');
    if (ctxImc) {
        console.log('Renderizando gráfico de IMC...');
        new Chart(ctxImc, {
            type: 'line',
            data: {
                labels: ['IMC Atual', 'IMC Ideal Min', 'IMC Ideal Max'],
                datasets: [{
                    label: 'IMC',
                    data: [chartData.imc, 18.5, 24.9],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1,
                    fill: true
                }]
            },
            options: {
                ...commonOptions,
                scales: {
                    y: {
                        beginAtZero: false,
                        min: Math.min(chartData.imc, 18.5) - 2,
                        max: Math.max(chartData.imc, 24.9) + 2
                    }
                }
            }
        });
    }

    // 2. Gráfico de Composição Corporal
    const ctxComposicao = document.getElementById('chart-composicao-barra');
    if (ctxComposicao) {
        console.log('Renderizando gráfico de composição corporal...');
        new Chart(ctxComposicao, {
            type: 'doughnut',
            data: {
                labels: ['Massa Gorda (%)', 'Músculo Esquelético (%)'],
                datasets: [
                    {
                        label: 'Massa Magra (%)',
                        data: [chartData.massaMagra, chartData.massaGorda],
                        backgroundColor: [
                            '#f5e100', //  Gordura
                            '#c87d14' //  Músculo
                        ],
                    },
                ]
            },
            options: {
                ...commonOptions,
            }
        });
    }

    // 3. Gráfico de Taxa Metabólica
    const ctxTaxaMetabolica = document.getElementById('chart-taxa-metabolica-barra');
    if (ctxTaxaMetabolica) {
        console.log('Renderizando gráfico de taxa metabólica...');
        new Chart(ctxTaxaMetabolica, {
            type: 'bar',
            data: {
                labels: ['Taxa Metabólica Basal'],
                datasets: [{
                    label: 'Kcal/dia',
                    data: [chartData.taxaMetabolica],
                    backgroundColor: 'rgb(54, 162, 235)'
                }]
            },
            options: {
                ...commonOptions,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // 4. Gráfico de Idade Corporal vs Real
    const ctxIdade = document.getElementById('chart-idade-barra');
    if (ctxIdade) {
        console.log('Renderizando gráfico de idade...');
        new Chart(ctxIdade, {
            type: 'bar',
            data: {
                labels: ['Comparativo de Idade'],
                datasets: [
                    {
                        label: 'Idade Real',
                        data: [chartData.idadeReal],
                        backgroundColor: 'rgb(75, 192, 192)'
                    },
                    {
                        label: 'Idade Corporal',
                        data: [chartData.idadeCorporal],
                        backgroundColor: '#026300'
                    }
                ]
            },
            options: {
                scales: { y: { beginAtZero: true } }
            }
        });
    }
});