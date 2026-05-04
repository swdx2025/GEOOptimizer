<?php

class App {
    private static $instance = null;
    private $dbFile = null;
    private $data = [];

    private function __construct() {
        $this->dbFile = __DIR__ . '/../data/geo.json';
        if (!file_exists(dirname($this->dbFile))) {
            mkdir(dirname($this->dbFile), 0777, true);
        }
        $this->loadData();
        $this->handleRequest();
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadData(): void {
        if (file_exists($this->dbFile)) {
            $content = file_get_contents($this->dbFile);
            $this->data = json_decode($content, true) ?: $this->getDefaultData();
        } else {
            $this->data = $this->getDefaultData();
            $this->saveData();
        }
    }

    private function getDefaultData(): array {
        return [
            'brands' => [],
            'accounts' => [],
            'keywords' => [],
            'vocabularies' => [],
            'knowledge_base' => [],
            'contents' => [],
            'publish_plans' => []
        ];
    }

    private function saveData(): void {
        file_put_contents($this->dbFile, json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function handleRequest(): void {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $method = $_SERVER['REQUEST_METHOD'];

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');

        if ($method === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        if ($uri === '/' || $uri === '/index.html') {
            $html = file_get_contents(__DIR__ . '/../public/index.html');
            header('Content-Type: text/html');
            echo $html;
            return;
        }

        if ($uri === '/api/dashboard/stats' && $method === 'GET') {
            $stats = [
                'brands' => count($this->data['brands']),
                'queries' => count($this->data['keywords']),
                'platforms' => 8,
                'visibility' => $this->getAverageVisibility()
            ];
            header('Content-Type: application/json');
            echo json_encode($stats);
            return;
        }

        if ($uri === '/api/brands' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['brands']);
            return;
        }

        if ($uri === '/api/brands' && $method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $brand = [
                'id' => count($this->data['brands']) + 1,
                'name' => $input['name'] ?? '',
                'domain' => $input['domain'] ?? '',
                'description' => $input['description'] ?? '',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $this->data['brands'][] = $brand;
            $this->saveData();
            header('Content-Type: application/json');
            echo json_encode(['id' => $brand['id'], 'success' => true]);
            return;
        }

        if ($uri === '/api/accounts' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['accounts']);
            return;
        }

        if ($uri === '/api/accounts' && $method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $account = [
                'id' => count($this->data['accounts']) + 1,
                'brand_id' => $input['brand_id'] ?? null,
                'platform' => $input['platform'] ?? '',
                'account_name' => $input['account_name'] ?? '',
                'account_type' => $input['account_type'] ?? '',
                'status' => 'active',
                'followers' => 0,
                'last_sync' => null,
                'created_at' => date('Y-m-d H:i:s')
            ];
            $this->data['accounts'][] = $account;
            $this->saveData();
            header('Content-Type: application/json');
            echo json_encode(['id' => $account['id'], 'success' => true]);
            return;
        }

        if ($uri === '/api/keywords' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['keywords']);
            return;
        }

        if ($uri === '/api/keywords' && $method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $keyword = [
                'id' => count($this->data['keywords']) + 1,
                'brand_id' => $input['brand_id'] ?? null,
                'keyword' => $input['keyword'] ?? '',
                'platform' => $input['platform'] ?? '',
                'rank' => $input['rank'] ?? 0,
                'change_count' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $this->data['keywords'][] = $keyword;
            $this->saveData();
            header('Content-Type: application/json');
            echo json_encode(['id' => $keyword['id'], 'success' => true]);
            return;
        }

        if ($uri === '/api/vocabularies' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['vocabularies']);
            return;
        }

        if ($uri === '/api/knowledge-base' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['knowledge_base']);
            return;
        }

        if ($uri === '/api/contents' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['contents']);
            return;
        }

        if ($uri === '/api/publish-plans' && $method === 'GET') {
            header('Content-Type: application/json');
            echo json_encode($this->data['publish_plans']);
            return;
        }

        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
    }

    private function getAverageVisibility(): float {
        $keywords = $this->data['keywords'];
        if (empty($keywords)) return 0;
        $totalRank = 0;
        $count = 0;
        foreach ($keywords as $k) {
            if (isset($k['rank']) && $k['rank'] > 0) {
                $totalRank += $k['rank'];
                $count++;
            }
        }
        if ($count === 0) return 0;
        $avgRank = $totalRank / $count;
        return round((10 / $avgRank) * 100, 1);
    }

    public function run(): void {}
}

App::getInstance()->run();