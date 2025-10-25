<?php
use GuzzleHttp\Client;

class AIEngine {
    private $apiKey;
    private $cache;
    
    public function __construct() {
        $this->apiKey = $_ENV['OPENAI_API_KEY'];

        // Use Redis if available, otherwise provide a lightweight fallback cache implementation.
        $redisClass = 'Redis';
        if (class_exists($redisClass)) {
            try {
                $this->cache = new $redisClass();
                $this->cache->connect('127.0.0.1', 6379);
            } catch (\Exception $e) {
                // If connection fails, fall back to the simple cache below.
                $this->cache = new class {
                    private $store = [];
                    public function get($k) { return $this->store[$k] ?? false; }
                    public function setex($k, $ttl, $v) { $this->store[$k] = $v; return true; }
                };
            }
        } else {
            // Simple in-memory fallback cache (no TTL enforcement) to keep behavior consistent when Redis is absent.
            $this->cache = new class {
                private $store = [];
                public function get($k) { return $this->store[$k] ?? false; }
                public function setex($k, $ttl, $v) { $this->store[$k] = $v; return true; }
            };
        }
    }
    
    /**
     * Analyse les données de vente pour générer des insights
     */
    public function generateSalesInsights($period = '30d') {
        $cacheKey = "ai_insights_{$period}_" . date('Y-m-d');
        
        // Vérifier le cache
        if ($cached = $this->cache->get($cacheKey)) {
            return json_decode($cached, true);
        }
        
        $salesData = $this->getSalesData($period);
        $customerData = $this->getCustomerBehavior($period);
        $productData = $this->getProductPerformance($period);
        
        $prompt = $this->buildAnalysisPrompt($salesData, $customerData, $productData);
        $insights = $this->callAIApi($prompt);
        
        // Cache pour 1 heure
        $this->cache->setex($cacheKey, 3600, json_encode($insights));
        
        return $insights;
    }
    
    /**
     * Prédit les ventes futures
     */
    public function predictSales($days = 30) {
        $historicalData = $this->getHistoricalSales(365); // 1 an d'historique
        $seasonality = $this->analyzeSeasonality($historicalData);
        $trends = $this->detectTrends($historicalData);
        
        return $this->calculatePredictions($historicalData, $seasonality, $trends, $days);
    }
    
    /**
     * Recommandations produits intelligentes
     */
    public function getProductRecommendations() {
        $products = $this->getAllProducts();
        $salesData = $this->getSalesData('90d');
        $customerBehavior = $this->getCustomerBehavior('90d');
        
        return $this->analyzeProductOpportunities($products, $salesData, $customerBehavior);
    }
    
    /**
     * Détection d'anomalies
     */
    public function detectAnomalies() {
        $realTimeData = $this->getRealTimeMetrics();
        $expectedPatterns = $this->getExpectedPatterns();
        
        return $this->findDeviations($realTimeData, $expectedPatterns);
    }
    
    private function callAIApi($prompt) {
        // Intégration avec OpenAI GPT-4 ou équivalent
        $client = new GuzzleHttp\Client();
        
        try {
            $response = $client->post('https://api.openai.com/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => 'gpt-4',
                    'messages' => [
                        ['role' => 'system', 'content' => 'Vous êtes un expert en e-commerce et analyse de données.'],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'max_tokens' => 1000,
                    'temperature' => 0.7
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            return $this->parseAIResponse($data['choices'][0]['message']['content']);
            
        } catch (Exception $e) {
            // Fallback vers une analyse basique
            return $this->generateBasicInsights();
        }
    }
    
    private function buildAnalysisPrompt($sales, $customers, $products) {
        return "
        En tant qu'expert e-commerce, analyse ces données et fournis des insights actionnables :
        
        DONNÉES VENTES :
        - Chiffre d'affaires: {$sales['revenue']}
        - Commandes: {$sales['orders']}
        - Panier moyen: {$sales['avg_cart']}
        - Tendance: {$sales['trend']}
        
        COMPORTEMENT CLIENT :
        - Nouveaux clients: {$customers['new']}
        - Clients récurrents: {$customers['returning']}
        - Taux de conversion: {$customers['conversion']}%
        
        PERFORMANCE PRODUITS :
        - Top vendeurs: " . implode(', ', array_slice($products['top_sellers'], 0, 3)) . "
        - Produits lents: " . implode(', ', array_slice($products['slow_movers'], 0, 3)) . "
        
        Donne 3-5 recommandations spécifiques, actionnables et prioritaires pour améliorer les performances.
        Inclus des insights sur les opportunités de croissance et les risques potentiels.
        ";
    }

    /**
     * Génère des insights basiques en fallback lorsque l'API AI échoue.
     *
     * Retourne un tableau structuré similaire à ce que l'IA fournirait,
     * pour permettre une utilisation cohérente dans le code appelant.
     */
    private function generateBasicInsights() {
        return [
            'summary' => 'Analyse basique générée en mode fallback : données insuffisantes pour une analyse avancée.',
            'metrics' => [
                'revenue_trend' => 'stable',
                'orders_trend' => 'stable',
                'avg_cart' => null
            ],
            'recommendations' => [
                'Vérifier les sources de trafic et prioriser les canaux à forte conversion.',
                'Mettre en avant les top vendeurs avec des promotions ciblées.',
                'Analyser les pages produits lentes et améliorer les descriptions et images.',
            ],
            'note' => 'Ces recommandations sont génériques; exécuter une analyse complète lorsque l’API est disponible.'
        ];
    }
}

// Fonctions helper globales
function getAIDashboardInsights() {
    $ai = new AIEngine();
    return $ai->generateSalesInsights('30d');
}

function getPredictiveMetrics() {
    $ai = new AIEngine();
    return $ai->predictSales(30);
}

function getAIProductRecommendations() {
    $ai = new AIEngine();
    return $ai->getProductRecommendations();
}
?>