<?php
    // AiService - Google Gemini native AI service with deterministic mock mode.
    //
    // Supports:
    // - Google Gemini (native API)
    // - Deterministic mock mode (AI_PROVIDER=mock)
    //
    // Configuration via .env file or environment variables.
    // No dependencies on Smart-Thesis framework.

    require_once __DIR__ . '/../config/env.php';
    require_once __DIR__ . '/../services/AiExternalProcessingPolicy.php';

    class AiService {

        private string $apiKey;
        private string $provider;
        private string $model;
        private string $embeddingModel;
        private string $baseUrl;

        public function __construct() {
            $this->initializeProvider();
        }

        private function initializeProvider(): void {
            $geminiKey = env('GEMINI_API_KEY', '');
            $providerEnv = strtolower(trim((string)env('AI_PROVIDER', '')));

            if ($providerEnv === 'mock' || env('AI_MOCK') === 'true' || env('AI_MOCK') === true) {
                $this->provider = 'mock';
                $this->apiKey = 'mock-key';
                $this->baseUrl = 'http://localhost/mock/';
                $this->model = 'mock-model';
                $this->embeddingModel = 'mock-embedding';
                return;
            }

            if ($providerEnv !== '' && $providerEnv !== 'gemini') {
                throw new RuntimeException("Unsupported AI_PROVIDER '{$providerEnv}'. Supported providers: gemini, mock.");
            }

            if (!empty($geminiKey)) {
                $this->provider = 'gemini';
                $this->apiKey = $geminiKey;
                $this->baseUrl = rtrim(env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta/'), '/') . '/';
                $this->model = env('GEMINI_MODEL', 'models/gemini-2.5-flash');
                $this->embeddingModel = env('GEMINI_EMBEDDING_MODEL', 'models/gemini-embedding-2');
            } else {
                throw new RuntimeException('No AI API key configured. Set GEMINI_API_KEY in .env');
            }
        }

        public function getProvider(): string {
            return $this->provider;
        }

        public function getModels(): array {
            if ($this->provider === 'mock') {
                return [
                    ['id' => 'mock-model', 'name' => 'Mock AI Model', 'tier' => 'FREE'],
                    ['id' => 'mock-embedding', 'name' => 'Mock Embedding Model', 'tier' => 'FREE']
                ];
            }
            return $this->getGeminiModels();
        }

        /**
         * Deterministically sanitize AI-generated text before returning to callers/UI.
         * Strips code fences, Markdown markup noise, HTML/script tags, control bytes,
         * and collapses redundant blank lines while preserving Vietnamese text & snake_case.
         */
        public static function cleanOutputText(?string $text): string {
            if ($text === null || $text === '') {
                return '';
            }

            $cleaned = str_replace(["\r\n", "\r"], "\n", $text);
            $cleaned = preg_replace('/^\x{FEFF}/u', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $cleaned) ?? $cleaned;

            // Remove script/style blocks and HTML comments before stripping tags
            $cleaned = preg_replace('/<!--[\s\S]*?-->|<script\b[^>]*>[\s\S]*?<\/script>|<style\b[^>]*>[\s\S]*?<\/style>/is', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/<\/?[a-zA-Z][a-zA-Z0-9:\-]*(?:\s+[^>]*)?\/?>/u', '', $cleaned) ?? $cleaned;
            $decoded = html_entity_decode($cleaned, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cleaned = preg_replace('/<!--[\s\S]*?-->|<script\b[^>]*>[\s\S]*?<\/script>|<style\b[^>]*>[\s\S]*?<\/style>/is', '', $decoded) ?? $decoded;
            $cleaned = preg_replace('/<\/?[a-zA-Z][a-zA-Z0-9:\-]*(?:\s+[^>]*)?\/?>/u', '', $cleaned) ?? $cleaned;

            // Strip Markdown code fences & inline code ticks
            $cleaned = preg_replace('/^[ \t]*```[a-zA-Z0-9_+\-]*[ \t]*$/m', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/`([^`\n]+)`/u', '$1', $cleaned) ?? $cleaned;

            // Strip Markdown structural noise while keeping readable numbered/bulleted points
            $cleaned = preg_replace('/^[ \t]*#{1,6}[ \t]+/m', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/^[ \t]*(?:[-*_]){3,}[ \t]*$/m', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/^[ \t]*>[ \t]?/m', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/^[ \t]*[\*\-•][ \t]+/mu', '- ', $cleaned) ?? $cleaned;

            // Unwrap bold/italic emphasis without corrupting snake_case tokens
            $cleaned = preg_replace('/\*\*([^\*\n]+)\*\*/u', '$1', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/__([^_\n]+)__/u', '$1', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/(?<!\*)\*([^\*\s][^\*\n]*?[^\*\s]|[^\*\s])\*(?!\*)/u', '$1', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/(^|[\s(>"\'])_([^_\s][^_\n]*?[^_\s]|[^_\s])_(?=[\s.,;:!?<)"\']|$)/u', '$1$2', $cleaned) ?? $cleaned;

            // Trim whitespace per line and normalize vertical spacing
            $cleaned = preg_replace('/^[ \t]+|[ \t]+$/m', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/[ \t]{2,}/u', ' ', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\n{3,}/', "\n\n", $cleaned) ?? $cleaned;

            return trim($cleaned);
        }

        public function getEmbedding($text) {
            AiExternalProcessingPolicy::requireAllowed('legacy_embedding');
            if (empty($text)) return null;

            if ($this->provider === 'mock') {
                $hash = hash('sha256', (string)$text);
                $vec = [];
                for ($i = 0; $i < 768; $i++) {
                    $sub = substr($hash, ($i * 2) % 60, 4);
                    $val = (hexdec($sub) / 65535.0) * 2.0 - 1.0;
                    $vec[] = round($val, 6);
                }
                $sumSq = array_sum(array_map(fn($v) => $v * $v, $vec));
                $norm = $sumSq > 0 ? sqrt($sumSq) : 1.0;
                return array_map(fn($v) => round($v / $norm, 6), $vec);
            }

            $text = mb_substr($text, 0, 2000);

            $modelPath = $this->normalizeModelPath($this->embeddingModel);
            $data = [
                "model" => $modelPath,
                "content" => ["parts" => [["text" => $text]]]
            ];

            $result = $this->callApi($this->baseUrl . $modelPath . ':embedContent', $data);
            return $result['embedding']['values'] ?? null;
        }

        public function getBatchEmbeddings(array $texts) {
            AiExternalProcessingPolicy::requireAllowed('batch_embedding');
            if (empty($texts)) return [];

            if ($this->provider === 'mock') {
                return array_map(fn($t) => $this->getEmbedding($t), $texts);
            }

            $modelPath = $this->normalizeModelPath($this->embeddingModel);
            $requests = [];
            foreach ($texts as $text) {
                $requests[] = [
                    "model" => $modelPath,
                    "content" => ["parts" => [["text" => mb_substr($text ?? '', 0, 2000)]]]
                ];
            }

            $data = ["requests" => $requests];
            $result = $this->callApi($this->baseUrl . $modelPath . ':batchEmbedContents', $data);

            $embeddings = [];
            if (isset($result['embeddings'])) {
                foreach ($result['embeddings'] as $item) {
                    $embeddings[] = $item['values'] ?? null;
                }
            }
            return $embeddings;
        }

        public function getChatCompletion(array $messages, array $options = []) {
            AiExternalProcessingPolicy::requireAllowed('generative_chat');
            if ($this->provider === 'mock') {
                $mockText = self::cleanOutputText('Mock AI: Nội dung đề cương đạt chuẩn và cấu trúc hợp lý.');
                return [
                    'choices' => [
                        ['message' => ['content' => $mockText, 'role' => 'assistant']]
                    ]
                ];
            }

            $contents = [];
            foreach ($messages as $msg) {
                $role = ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
                $contents[] = [
                    "role" => $role,
                    "parts" => [["text" => (string)($msg['content'] ?? '')]]
                ];
            }

            $temperature = $options['temperature'] ?? 0.7;
            $maxTokens = $options['max_tokens'] ?? 500;

            $data = [
                "contents" => $contents,
                "generationConfig" => [
                    "temperature" => $temperature,
                    "maxOutputTokens" => $maxTokens
                ]
            ];

            $textOut = $this->generateGeminiTextWithFallback($data);
            if ($textOut !== null) {
                $cleaned = self::cleanOutputText($textOut);
                if ($cleaned !== '') {
                    return ['choices' => [['message' => ['content' => $cleaned, 'role' => 'assistant']]]];
                }
            }
            return [];
        }

        public function streamChatCompletion(array $messages, array $options = []): array {
            AiExternalProcessingPolicy::requireAllowed('generative_chat');
            $result = $this->getChatCompletion($messages, $options);
            if ($result && isset($result['choices'][0]['message']['content'])) {
                $text = self::cleanOutputText((string)$result['choices'][0]['message']['content']);
                if ($text === '') {
                    return [];
                }
                $chunkSize = 16;
                $totalLen = mb_strlen($text, 'UTF-8');
                $chunks = [];
                for ($i = 0; $i < $totalLen; $i += $chunkSize) {
                    $chunks[] = mb_substr($text, $i, $chunkSize, 'UTF-8');
                }
                return $chunks ? ['choices' => [['message' => ['content' => self::cleanOutputText(implode('', $chunks)), 'role' => 'assistant']]]] : [];
            }
            return [];
        }

        public function analyzeDocument($text, string $capability = 'outline_analysis') {
            AiExternalProcessingPolicy::requireAllowed($capability);
            if (empty($text)) return "No content to analyze.";

            if ($this->provider === 'mock') {
                return self::cleanOutputText("Báo cáo phân tích tính liêm chính: Văn phong học thuật chuẩn mực, bố cục rõ ràng, không phát hiện dấu hiệu vi phạm tính liêm chính nghiên cứu.");
            }

            $prompt = "Bạn là chuyên gia thẩm định đề tài học thuật đại học. Hãy phân tích ngắn gọn tên đề tài và mô tả dưới đây bằng tiếng Việt chuẩn mực, trình bày dạng văn bản thuần theo đúng 3 mục đánh số (không dùng ký tự Markdown như ###, **, dấu nháy ngược ``` hay thẻ HTML):\n"
                . "1. Tính mới và thực tiễn: nêu 1-2 câu đánh giá ngắn gọn.\n"
                . "2. Mức độ phù hợp chuẩn đầu ra đại học: đánh giá sơ bộ phạm vi và độ khả thi.\n"
                . "3. Khuyến nghị hoàn thiện: nêu 1-2 điểm chỉnh sửa cụ thể nếu cần.\n\n"
                . "Nội dung: " . mb_substr((string)$text, 0, 3000);

        $data = [
            "contents" => [
                ["parts" => [["text" => $prompt]]]
            ],
            "generationConfig" => [
                "temperature" => 0.7,
                "maxOutputTokens" => 700,
                "thinkingConfig" => ["thinkingBudget" => 0]
            ]
        ];

        $rawOut = $this->generateGeminiTextWithFallback($data);
        if ($rawOut === null) {
            return "System cannot generate analysis report at this time.";
        }
        $cleaned = self::cleanOutputText($rawOut);
        return $cleaned !== '' ? $cleaned : "System cannot generate analysis report at this time.";
    }

    /** Call Gemini generateContent with ordered fallback models to tolerate deprecated aliases or transient 503s. */
    private const TOTAL_BUDGET_SECONDS = 15;
    private const CURL_REQUEST_TIMEOUT_SECONDS = 9;
    private const CURL_CONNECT_TIMEOUT_SECONDS = 4;

    private function generateGeminiTextWithFallback(array $data): ?string {
        $configuredModel = $this->normalizeModelPath($this->model);
        $candidates = in_array($configuredModel, ['models/gemini-2.5-flash', 'models/gemini-2.0-flash'], true)
            ? ['models/gemini-3.1-flash-lite', 'models/gemini-3.1-flash-lite-preview', 'models/gemini-flash-lite-latest', 'models/gemini-3-flash-preview', $configuredModel]
            : [$configuredModel, 'models/gemini-3.1-flash-lite', 'models/gemini-flash-lite-latest', 'models/gemini-3-flash-preview'];
        $uniqueCandidates = array_slice(array_values(array_unique($candidates)), 0, 3);
        $deadlineNs = hrtime(true) + (self::TOTAL_BUDGET_SECONDS * 1_000_000_000);

        foreach ($uniqueCandidates as $idx => $modelPath) {
            if (hrtime(true) >= $deadlineNs) {
                error_log('AiService: Total Gemini fallback budget (15s) exhausted.');
                break;
            }
            $payload = $data;
            if (str_contains($modelPath, 'flash-lite-latest')) {
                unset($payload['generationConfig']['thinkingConfig']);
            }
            $retries = ($idx < count($uniqueCandidates) - 1) ? 0 : 1;
            $result = $this->callApi($this->baseUrl . $modelPath . ':generateContent', $payload, 'POST', $retries, $deadlineNs);
            $textOut = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if (is_string($textOut) && trim($textOut) !== '') {
                return $textOut;
            }
        }

        return null;
    }

    public function cosineSimilarity($vecA, $vecB) {
        if (!$vecA || !$vecB || count($vecA) !== count($vecB)) return 0;

        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        foreach ($vecA as $i => $val) {
            $dotProduct += $val * $vecB[$i];
            $normA += $val * $val;
            $normB += $vecB[$i] * $vecB[$i];
        }

        return ($normA == 0 || $normB == 0) ? 0 : $dotProduct / (sqrt($normA) * sqrt($normB));
    }

    public function cosineSimilarityMatrix(array $sourceVector, array $targetMatrix) {
        if (empty($sourceVector) || empty($targetMatrix)) return [];

        $results = [];
        $normA = 0;
        foreach ($sourceVector as $val) $normA += $val * $val;
        $sqrtNormA = sqrt($normA);

        if ($sqrtNormA == 0) return array_fill(0, count($targetMatrix), 0);

        foreach ($targetMatrix as $vecB) {
            if (!is_array($vecB) || empty($vecB)) {
                $results[] = 0;
                continue;
            }

            $dotProduct = 0;
            $normB = 0;
            $count = min(count($sourceVector), count($vecB));
            for ($i = 0; $i < $count; $i++) {
                $vA = (float)($sourceVector[$i] ?? 0);
                $vB = (float)($vecB[$i] ?? 0);
                $dotProduct += $vA * $vB;
                $normB += $vB * $vB;
            }

            $sqrtNormB = sqrt($normB);
            $results[] = ($sqrtNormB == 0) ? 0 : $dotProduct / ($sqrtNormA * $sqrtNormB);
        }

        return $results;
    }

    public function getRecommendedModels(bool $includePaid = false): array {
        $all = $this->getModels();
        if (!$includePaid) {
            $all = array_filter($all, function($m) {
                $tier = strtoupper($m['tier'] ?? 'PAID');
                return $tier !== 'PAID';
            });
        }
        return array_values($all);
    }

    public function health(): array {
        try {
            $start = microtime(true);
            $this->getModels();
            $duration = microtime(true) - $start;
            return ['status' => 'healthy', 'latency' => $duration];
        } catch (Exception $e) {
            return ['status' => 'unhealthy', 'error' => $e->getMessage()];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    public function buildAuthenticatedUrl(string $url): string {
        // Security invariant: never embed API keys in URL query strings (use x-goog-api-key header instead).
        return $url;
    }

    public function buildAuthHeaders(): array {
        $headers = ['Content-Type: application/json'];
        if ($this->provider === 'gemini' && $this->apiKey !== '') {
            $headers[] = 'x-goog-api-key: ' . $this->apiKey;
        }
        return $headers;
    }

    public function normalizeModelPath(string $model): string {
        $trimmed = trim($model);
        return str_starts_with($trimmed, 'models/') ? $trimmed : ('models/' . $trimmed);
    }

    private function callApi(string $url, array $data, string $method = 'POST', int $maxRetries = 1, ?int $deadlineNs = null): ?array {
        $authenticatedUrl = $this->buildAuthenticatedUrl($url);
        $effectiveDeadlineNs = $deadlineNs ?? (hrtime(true) + (self::TOTAL_BUDGET_SECONDS * 1_000_000_000));
        $maxRetries = max(0, min($maxRetries, 1));
        $retries = 0;
        $delay = 1;

        while ($retries <= $maxRetries) {
            $remainingSec = ($effectiveDeadlineNs - hrtime(true)) / 1_000_000_000;
            if ($remainingSec <= 0.5) {
                error_log('AiService: Request aborted before execution (deadline <= 0.5s).');
                break;
            }

            $connectTimeout = min(self::CURL_CONNECT_TIMEOUT_SECONDS, max(1, (int)floor($remainingSec)));
            $requestTimeout = min(self::CURL_REQUEST_TIMEOUT_SECONDS, max(1, (int)floor($remainingSec)));

            $ch = curl_init($authenticatedUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            if ($method === 'POST') {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            } else {
                curl_setopt($ch, CURLOPT_HTTPGET, true);
            }

            curl_setopt($ch, CURLOPT_HTTPHEADER, $this->buildAuthHeaders());

            $sslEnv = env('SSL_VERIFY', 'true');
            $sslVerify = ($sslEnv === true || $sslEnv === 'true' || $sslEnv === '1');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $sslVerify);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $sslVerify ? 2 : 0);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connectTimeout);
            curl_setopt($ch, CURLOPT_TIMEOUT, $requestTimeout);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($httpCode === 200) {
                $result = json_decode($response, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    error_log("AiService: Invalid JSON response from API");
                    return null;
                }
                return $result;
            }

            if ($httpCode === 429 || $httpCode >= 500 || !$response) {
                $retries++;
                if ($retries > $maxRetries) {
                    error_log("AiService: Max retries exceeded for HTTP {$httpCode}");
                    break;
                }
                $sleepSec = min($delay, 1);
                $remainingAfterSleep = (($effectiveDeadlineNs - hrtime(true)) / 1_000_000_000) - $sleepSec;
                if ($remainingAfterSleep < 1.5) {
                    error_log("AiService: Skipping retry after HTTP {$httpCode} due to 15s deadline budget.");
                    break;
                }
                error_log("AiService: HTTP {$httpCode}, retry {$retries}/{$maxRetries} after {$sleepSec}s");
                sleep($sleepSec);
                $delay *= 2;
                continue;
            }

            $this->handleFatalError($httpCode, $response);
            return null;
        }

        return null;
    }

    private function getGeminiModels(): array {
        return [
            ['id' => 'models/gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash', 'tier' => 'FREE'],
            ['id' => 'models/gemini-3.1-flash-lite', 'name' => 'Gemini 3.1 Flash Lite', 'tier' => 'FREE'],
            ['id' => 'models/gemini-embedding-2', 'name' => 'Gemini Embedding 2', 'tier' => 'FREE'],
        ];
    }

    private function handleFatalError(int $httpCode, ?string $response): void {
        $messages = [
            400 => 'Invalid request (400). Check parameters.',
            401 => 'Unauthorized (401). Check API key.',
            402 => 'Payment required / quota depleted (402). Check account billing.',
            403 => 'Forbidden (403). Check account limits.',
            404 => 'Not found (404). Check model name or endpoint.',
            408 => 'Timeout (408). Try again later.',
            422 => 'Invalid input data (422).',
            429 => 'Too many requests / rate limited (429). Try again later.',
        ];

        $msg = $messages[$httpCode] ?? "API Error ({$httpCode}).";
        if ($response === null || $response === '') {
            $sanitizedResponse = 'empty';
        } else {
            $patterns = [
                '/(key=)[a-zA-Z0-9_\-]+/i' => '$1[REDACTED]',
                '/(apiKey=)[a-zA-Z0-9_\-]+/i' => '$1[REDACTED]',
                '/(token=)[a-zA-Z0-9_\-]+/i' => '$1[REDACTED]',
                '/(Bearer\s+)[a-zA-Z0-9_\.\-]+/i' => '$1[REDACTED]',
                '/(Authorization:\s*(?:Bearer\s+)?)[a-zA-Z0-9_\.\-]+/i' => '$1[REDACTED]',
            ];
            $sanitizedResponse = preg_replace(array_keys($patterns), array_values($patterns), $response);
        }
        error_log("AiService: {$msg} Response: " . $sanitizedResponse);
    }
}
