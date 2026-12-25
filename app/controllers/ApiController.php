<?php
/**
 * REST API. Маршрут в Router: GET /api/(.+) → Api::handle($route)
 * Авторизация: Bearer-токен (Authorization / X-Api-Token / ?token=).
 */
class ApiController
{
    public function handle(string $route): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $expected = defined('API_TOKEN') ? API_TOKEN : 'secret-token';
        $token    = $this->bearer();

        if ($token === null || !hash_equals($expected, $token)) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
            return;
        }

        switch ($route) {
            case 'parcels':
                $status = $_GET['status'] ?? null;
                if ($status === 'all') {
                    $status = null;
                }

                $parcels = (new Parcel())->getAll($status);
                $parcels = array_map(function (array $p): array {
                    $p['storage_days'] = (int)$p['storage_days'];
                    return $p;
                }, $parcels);

                echo json_encode(
                    ['data' => $parcels],
                    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
                );
                return;

            default:
                http_response_code(404);
                echo json_encode(['error' => 'Endpoint not found'], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Извлечение токена.
     * InfinityFree Apache срезает Authorization — есть fallback на X-Api-Token и ?token=.
     */
    private function bearer(): ?string
    {
        // 1) Стандартный Authorization
        $h = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? null;

        // 2) apache_request_headers() — на InfinityFree обычно пуст для Authorization
        if ($h === null && function_exists('apache_request_headers')) {
            foreach (apache_request_headers() as $k => $v) {
                if (strtolower($k) === 'authorization') {
                    $h = $v;
                    break;
                }
            }
        }

        // 3) Fallback InfinityFree: X-Api-Token
        if ($h === null) {
            $x = $_SERVER['HTTP_X_API_TOKEN'] ?? null;
            if (is_string($x) && $x !== '') {
                return trim($x);
            }
        }

        // 4) Fallback: ?token=...
        if ($h === null && isset($_GET['token'])) {
            return trim((string)$_GET['token']);
        }

        if (is_string($h) && preg_match('/Bearer\s+(.+)/i', $h, $m)) {
            return trim($m[1]);
        }

        return null;
    }
}
