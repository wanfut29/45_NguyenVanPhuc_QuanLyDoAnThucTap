<?php
/**
 * Core API Communication Gateway
 * Handles robust streaming and paginated communication with external Edu/ERP servers.
 */

class CoreApiGateway
{
    private string $baseUrl = '';
    private bool $sslVerify;
    private bool $useLocalMock = false;
    private string $sourceMode = 'UNCONFIGURED';
    private string $userAgent = 'CTUT-Thesis-Gateway/1.0 (Integration Hub)';

    public function __construct(?string $manualUrl = null)
    {
        $configuredUrl = trim((string)($manualUrl ?: (getenv('ERP_API_URL') ?: ($_ENV['ERP_API_URL'] ?? ''))));
        $appEnv = strtolower(trim((string)(getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? ''))));

        if ($configuredUrl !== '') {
            $this->baseUrl = $configuredUrl;
            $this->sourceMode = 'REAL_ERP';
            $this->useLocalMock = false;
        } elseif ($appEnv === 'test' || php_sapi_name() === 'cli') {
            $this->sourceMode = 'TEST_MOCK';
            $this->useLocalMock = true;
        } else {
            $this->sourceMode = 'UNCONFIGURED';
            $this->useLocalMock = false;
        }

        $this->sslVerify = ($this->sourceMode === 'REAL_ERP');
    }

    public function getSourceMode(): string
    {
        return $this->sourceMode;
    }

    public function setMockMode(bool $mode)
    {
        $this->useLocalMock = $mode;
        if ($mode) {
            $this->sourceMode = 'TEST_MOCK';
        } elseif ($this->baseUrl !== '') {
            $this->sourceMode = 'REAL_ERP';
        } else {
            $this->sourceMode = 'UNCONFIGURED';
        }
    }

    /**
     * Generator Pattern: Thiết lập luồng lấy metadata SV theo từng đợt (Chunk)
     */
    public function getStudentStream(int $limit = 500, int $offset = 0)
    {
        $url = $this->baseUrl . "?type=students&limit={$limit}&offset={$offset}";
        return $this->callApi($url);
    }

    /**
     * Generator Pattern: Lấy danh sách Giảng viên theo đợt
     */
    public function getLecturerStream(int $limit = 100, int $offset = 0)
    {
        $url = $this->baseUrl . "?type=lecturers&limit={$limit}&offset={$offset}";
        return $this->callApi($url);
    }

    /**
     * Logic lõi cURL Gateway
     */
    private function callApi(string $url)
    {
        if ($this->useLocalMock) {
            require_once __DIR__ . '/../api_mock/ErpMockProvider.php';
            $provider = new ErpMockProvider();
            
            // Phân tích URL để lấy type, limit, offset
            $parts = parse_url($url);
            parse_str($parts['query'] ?? '', $query);
            
            return $provider->getData(
                $query['type'] ?? 'students',
                (int)($query['limit'] ?? 100),
                (int)($query['offset'] ?? 0)
            );
        }

        if ($this->baseUrl === '') {
            throw new Exception("Cổng ERP/Edu chính thức (ERP_API_URL) chưa được cấu hình cho môi trường vận hành.");
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $this->sslVerify);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $this->sslVerify ? 2 : 0);
        curl_setopt($ch, CURLOPT_USERAGENT, $this->userAgent);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            throw new Exception("Lỗi Cổng Gateway (cURL): {$err}");
        }

        if ($httpCode !== 200) {
            throw new Exception("Máy chủ Edu phản hồi lỗi: HTTP {$httpCode}");
        }

        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Định dạng dữ liệu Edu Server không hợp lệ (Phải là JSON)");
        }

        return $result;
    }
}
