/**
 * chart.js - Gestionnaire de graphiques pour le tableau de bord
 * Utilisation de Chart.js pour les visualisations de données
 */

class ChartManager {
    constructor() {
        this.charts = new Map();
        this.colors = {
            primary: '#667eea',
            success: '#48bb78',
            warning: '#ed8936',
            danger: '#f56565',
            info: '#4299e1',
            light: '#f7fafc',
            dark: '#2d3748'
        };
        this.init();
    }

    init() {
        this.loadChartJS().then(() => {
            this.initializeCharts();
            this.setupChartUpdates();
        });
    }

    /**
     * Chargement dynamique de Chart.js
     */
    async loadChartJS() {
        if (window.Chart) {
            return Promise.resolve();
        }

        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    /**
     * Initialisation des graphiques
     */
    initializeCharts() {
        // Graphique des commandes (tableau de bord admin)
        this.initOrdersChart();
        
        // Graphique des revenus (tableau de bord admin)
        this.initRevenueChart();
        
        // Graphique des produits populaires (tableau de bord admin)
        this.initProductsChart();
        
        // Graphique de l'activité utilisateur (mon compte)
        this.initUserActivityChart();
        
        // Graphique des dépenses (mon compte)
        this.initSpendingChart();
    }

    /**
     * Graphique des commandes
     */
    initOrdersChart() {
        const canvas = document.getElementById('ordersChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: this.getLast12Months(),
                datasets: [{
                    label: 'Commandes',
                    data: this.generateSampleData(50, 200),
                    borderColor: this.colors.primary,
                    backgroundColor: this.hexToRgba(this.colors.primary, 0.1),
                    tension: 0.4,
                    fill: true
                }]
            },
            options: this.getLineChartOptions('Évolution des commandes')
        });

        this.charts.set('orders', chart);
    }

    /**
     * Graphique des revenus
     */
    initRevenueChart() {
        const canvas = document.getElementById('revenueChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: this.getLast12Months(),
                datasets: [{
                    label: 'Revenus (k FCFA)',
                    data: this.generateSampleData(100, 500),
                    backgroundColor: this.colors.success,
                    borderColor: this.colors.success,
                    borderWidth: 1
                }]
            },
            options: this.getBarChartOptions('Revenus mensuels')
        });

        this.charts.set('revenue', chart);
    }

    /**
     * Graphique des produits populaires
     */
    initProductsChart() {
        const canvas = document.getElementById('productsChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Sport Homme', 'Talons', 'Chaussures Ville', 'Sport Femme', 'Enfant'],
                datasets: [{
                    data: [25, 20, 18, 22, 15],
                    backgroundColor: [
                        this.colors.primary,
                        this.colors.success,
                        this.colors.warning,
                        this.colors.danger,
                        this.colors.info
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: this.getDoughnutChartOptions('Produits populaires')
        });

        this.charts.set('products', chart);
    }

    /**
     * Graphique de l'activité utilisateur
     */
    initUserActivityChart() {
        const canvas = document.getElementById('userActivityChart');
        if (!canvas) return;

        // Données simulées pour l'activité utilisateur
        const activityData = {
            labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
            datasets: [{
                label: 'Pages vues',
                data: [12, 19, 8, 15, 12, 25, 18],
                borderColor: this.colors.primary,
                backgroundColor: this.hexToRgba(this.colors.primary, 0.1),
                tension: 0.4,
                fill: true
            }, {
                label: 'Produits consultés',
                data: [8, 12, 6, 10, 15, 20, 14],
                borderColor: this.colors.success,
                backgroundColor: this.hexToRgba(this.colors.success, 0.1),
                tension: 0.4,
                fill: true
            }]
        };

        const ctx = canvas.getContext('2d');
        const chart = new Chart(ctx, {
            type: 'line',
            data: activityData,
            options: this.getLineChartOptions('Votre activité cette semaine')
        });

        this.charts.set('userActivity', chart);
    }

    /**
     * Graphique des dépenses utilisateur
     */
    initSpendingChart() {
        const canvas = document.getElementById('spendingChart');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        const chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun'],
                datasets: [{
                    label: 'Dépenses (k FCFA)',
                    data: [45, 60, 35, 80, 55, 70],
                    backgroundColor: this.colors.info,
                    borderColor: this.colors.info,
                    borderWidth: 1
                }]
            },
            options: this.getBarChartOptions('Vos dépenses mensuelles')
        });

        this.charts.set('spending', chart);
    }

    /**
     * Options pour les graphiques en ligne
     */
    getLineChartOptions(title) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: title,
                    font: {
                        size: 16,
                        weight: '600'
                    },
                    padding: 20
                },
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'nearest'
            },
            elements: {
                point: {
                    radius: 4,
                    hoverRadius: 6,
                    backgroundColor: '#ffffff',
                    borderWidth: 2
                }
            }
        };
    }

    /**
     * Options pour les graphiques en barres
     */
    getBarChartOptions(title) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: title,
                    font: {
                        size: 16,
                        weight: '600'
                    },
                    padding: 20
                },
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                }
            }
        };
    }

    /**
     * Options pour les graphiques en doughnut
     */
    getDoughnutChartOptions(title) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                title: {
                    display: true,
                    text: title,
                    font: {
                        size: 16,
                        weight: '600'
                    },
                    padding: 20
                },
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        boxWidth: 12
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((value / total) * 100);
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            }
        };
    }

    /**
     * Génération des 12 derniers mois
     */
    getLast12Months() {
        const months = [];
        const date = new Date();
        
        for (let i = 11; i >= 0; i--) {
            const d = new Date(date.getFullYear(), date.getMonth() - i, 1);
            months.push(d.toLocaleDateString('fr-FR', { month: 'short' }));
        }
        
        return months;
    }

    /**
     * Génération de données d'exemple
     */
    generateSampleData(min, max) {
        const data = [];
        for (let i = 0; i < 12; i++) {
            data.push(Math.floor(Math.random() * (max - min + 1)) + min);
        }
        return data;
    }

    /**
     * Conversion hex vers rgba
     */
    hexToRgba(hex, alpha) {
        const r = parseInt(hex.slice(1, 3), 16);
        const g = parseInt(hex.slice(3, 5), 16);
        const b = parseInt(hex.slice(5, 7), 16);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    /**
     * Mise à jour des graphiques
     */
    setupChartUpdates() {
        // Mise à jour périodique des données
        setInterval(() => {
            this.updateChartsWithRealData();
        }, 30000); // Toutes les 30 secondes

        // Mise à jour lors du changement d'onglet
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.updateChartsWithRealData();
            }
        });
    }

    /**
     * Mise à jour avec des données réelles
     */
    async updateChartsWithRealData() {
        try {
            const response = await fetch('/api/chart-data');
            const data = await response.json();
            
            this.updateChartData('orders', data.orders);
            this.updateChartData('revenue', data.revenue);
            this.updateChartData('products', data.products);
            
        } catch (error) {
            console.warn('Impossible de mettre à jour les graphiques:', error);
        }
    }

    /**
     * Mise à jour des données d'un graphique
     */
    updateChartData(chartName, newData) {
        const chart = this.charts.get(chartName);
        if (chart && newData) {
            chart.data.datasets.forEach((dataset, i) => {
                if (newData[i]) {
                    dataset.data = newData[i];
                }
            });
            chart.update('none');
        }
    }

    /**
     * Export des graphiques
     */
    exportChart(chartName, format = 'png') {
        const chart = this.charts.get(chartName);
        if (chart) {
            const link = document.createElement('a');
            link.download = `graphique-${chartName}-${new Date().toISOString().split('T')[0]}.${format}`;
            link.href = chart.toBase64Image();
            link.click();
        }
    }

    /**
     * Destruction d'un graphique
     */
    destroyChart(chartName) {
        const chart = this.charts.get(chartName);
        if (chart) {
            chart.destroy();
            this.charts.delete(chartName);
        }
    }

    /**
     * Destruction de tous les graphiques
     */
    destroyAllCharts() {
        this.charts.forEach((chart, name) => {
            chart.destroy();
        });
        this.charts.clear();
    }
}

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    window.chartManager = new ChartManager();
});