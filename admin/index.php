<?php
require_once '../../includes/config.php';
require_once '../../includes/admin-auth.php';
require_once '../../includes/admin/ai-engine.php';

if (!function_exists('isAdminAuthenticated')) {
    /**
     * Basic fallback for isAdminAuthenticated to provide a default
     * session-based admin check when includes/admin-auth.php doesn't define it.
     *
     * @return bool
     */
    function isAdminAuthenticated(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return !empty($_SESSION['admin']) && $_SESSION['admin'] === true;
    }
}

if (!function_exists('requireAdmin')) {
    /**
     * Fallback requireAdmin implementation when includes/admin-auth.php
     * does not provide it; ensures session-based admin presence and redirects to login.
     */
    function requireAdmin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // If a dedicated helper exists, prefer it
        if (function_exists('isAdminAuthenticated')) {
            if (!isAdminAuthenticated()) {
                header('Location: /admin/login.php');
                exit;
            }
            return;
        }

        // Fallback: expect a session flag 'admin' set to true
        if (empty($_SESSION['admin']) || $_SESSION['admin'] !== true) {
            header('Location: /admin/login.php');
            exit;
        }
    }
}

requireAdmin();

// Données temps réel avec cache Redis
// Fournir des implémentations de secours si les fonctions ne sont pas définies
if (!function_exists('getRealTimeDashboardData')) {
    /**
     * Retourne des valeurs par défaut minimales pour éviter les erreurs
     * Remplacer par une implémentation réelle (Redis/DB) selon l'environnement.
     *
     * @return array
     */
    function getRealTimeDashboardData(): array
    {
        return [
            'revenue' => 0,
            'orders' => 0,
            'pending_orders' => 0,
            'new_customers' => 0,
            'conversion_rate' => 0,
            'low_stock' => 0,
        ];
    }
}

if (!function_exists('getAIDashboardInsights')) {
    /**
     * Retourne une liste vide d'insights IA par défaut.
     *
     * @return array
     */
    function getAIDashboardInsights(): array
    {
        return [];
    }
}

if (!function_exists('getPredictiveMetrics')) {
    /**
     * Retourne des métriques prédictives vides par défaut.
     *
     * @return array
     */
    function getPredictiveMetrics(): array
    {
        return [];
    }
}

// Petit utilitaire pour afficher une valeur monétaire formatée en €
// Défini seulement s'il n'existe pas déjà pour éviter les collisions.
if (!function_exists('formatCurrency')) {
    /**
     * Formate un montant en chaîne monétaire (français) avec le symbole €.
     *
     * @param mixed $amount
     * @return string
     */
    function formatCurrency($amount): string
    {
        if ($amount === null || $amount === '') {
            $amount = 0;
        }
        // Nombre avec 2 décimales, séparateur décimal ',' et espace pour milliers
        return number_format((float)$amount, 2, ',', ' ') . ' €';
    }
}

$realTimeData = getRealTimeDashboardData();
$aiInsights = getAIDashboardInsights();
$predictiveMetrics = getPredictiveMetrics();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Intelligent - Administration</title>
    
    <!-- Framework CSS moderne -->
    <link href="https://cdn.jsdelivr.net/npm/@shoelace-style/shoelace@2.11.2/dist/shoelace/shoelace.css" rel="stylesheet">
    <link rel="stylesheet" href="../../css/admin-modern.css">
    <link rel="stylesheet" href="../../css/admin-dashboard.css">
    
    <!-- Chart.js & Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>
<body class="admin-body">
    <!-- Navigation latérale avancée -->
    <?php include '../../includes/admin/sidebar-navigation.php'; ?>

    <main class="admin-main">
        <!-- Header intelligent -->
        <header class="dashboard-header">
            <div class="header-left">
                <h1>Tableau de Bord Intelligent</h1>
                <div class="ai-status" id="aiStatus">
                    <span class="status-dot"></span>
                    IA Active - Analyse en temps réel
                </div>
            </div>
            <div class="header-right">
                <div class="quick-actions">
                    <button class="btn-ai" onclick="openAIAssistant()">
                        <i class="icon-ai"></i> Assistant IA
                    </button>
                    <button class="btn-alert" id="alertButton">
                        <i class="icon-alert"></i> Alertes
                    </button>
                </div>
            </div>
        </header>

        <!-- Widgets KPIs en temps réel -->
        <section class="kpi-grid">
            <div class="kpi-card sales">
                <div class="kpi-header">
                    <h3>Chiffre d'Affaires</h3>
                    <div class="kpi-trend up">+12%</div>
                </div>
                <div class="kpi-value"><?= formatCurrency($realTimeData['revenue']) ?></div>
                <div class="kpi-chart-mini">
                    <canvas id="revenueChartMini"></canvas>
                </div>
            </div>

            <div class="kpi-card orders">
                <div class="kpi-header">
                    <h3>Commandes</h3>
                    <div class="kpi-trend up">+8%</div>
                </div>
                <div class="kpi-value"><?= $realTimeData['orders'] ?></div>
                <div class="kpi-detail">En attente: <?= $realTimeData['pending_orders'] ?></div>
            </div>

            <div class="kpi-card customers">
                <div class="kpi-header">
                    <h3>Nouveaux Clients</h3>
                    <div class="kpi-trend up">+15%</div>
                </div>
                <div class="kpi-value"><?= $realTimeData['new_customers'] ?></div>
                <div class="kpi-detail">Taux conversion: <?= $realTimeData['conversion_rate'] ?>%</div>
            </div>

            <div class="kpi-card inventory">
                <div class="kpi-header">
                    <h3>Stock Alert</h3>
                    <div class="kpi-trend down">-3%</div>
                </div>
                <div class="kpi-value"><?= $realTimeData['low_stock'] ?> produits</div>
                <div class="kpi-detail">À réapprovisionner</div>
            </div>
        </section>

        <!-- Graphiques principaux -->
        <section class="charts-grid">
            <div class="chart-card">
                <div class="chart-header">
                    <h3>Performance des Ventes</h3>
                    <div class="chart-controls">
                        <select id="salesPeriod">
                            <option value="7d">7 jours</option>
                            <option value="30d">30 jours</option>
                            <option value="90d">90 jours</option>
                        </select>
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header">
                    <h3>Top Produits</h3>
                    <div class="ai-insight-badge">
                        <i class="icon-ai"></i> Recommandations IA
                    </div>
                </div>
                <div class="chart-container">
                    <canvas id="productsChart"></canvas>
                </div>
            </div>
        </section>

        <!-- Insights IA -->
        <section class="ai-insights">
            <div class="insights-header">
                <h3>📈 Insights Intelligents</h3>
                <button class="btn-refresh" onclick="refreshAIInsights()">
                    Actualiser les insights
                </button>
            </div>
            <div class="insights-grid">
                <?php foreach ($aiInsights as $insight): ?>
                <div class="insight-card <?= $insight['priority'] ?>">
                    <div class="insight-icon"><?= $insight['icon'] ?></div>
                    <div class="insight-content">
                        <h4><?= $insight['title'] ?></h4>
                        <p><?= $insight['description'] ?></p>
                        <div class="insight-actions">
                            <button class="btn-action" onclick="<?= $insight['action'] ?>">
                                <?= $insight['action_text'] ?>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Activité récente avec mise à jour temps réel -->
        <section class="realtime-activity">
            <div class="activity-header">
                <h3>Activité en Temps Réel</h3>
                <div class="live-indicator">
                    <span class="pulse"></span> EN DIRECT
                </div>
            </div>
            <div class="activity-feed" id="activityFeed">
                <!-- Mise à jour via WebSocket -->
            </div>
        </section>
    </main>

    <!-- Assistant IA Modal -->
    <div id="aiAssistantModal" class="modal ai-modal">
        <div class="modal-content">
            <div class="ai-assistant-header">
                <h3>Assistant IA - Optimisation Boutique</h3>
                <span class="close">&times;</span>
            </div>
            <div class="ai-chat-container">
                <div class="ai-messages" id="aiMessages"></div>
                <div class="ai-input-container">
                    <input type="text" id="aiQuery" placeholder="Demandez à l'IA comment améliorer vos ventes...">
                    <button onclick="sendAIQuery()">➤</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts avancés -->
    <script src="../../js/admin-modern.js"></script>
    <script src="../../js/admin-dashboard.js"></script>
    <script src="../../js/admin-ai.js"></script>
    <script src="../../js/admin-realtime.js"></script>
    
    <!-- Service Worker pour PWA -->
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw-admin.js');
        }
    </script>
</body>
</html>