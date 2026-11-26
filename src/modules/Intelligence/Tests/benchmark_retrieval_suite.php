<?php

declare(strict_types=1);

/**
 * benchmark_retrieval_suite.php — Formal Empirical Retrieval Benchmarking Harness
 * 
 * Executes:
 * - EXP-AI-001: Lexical TF-IDF + Cosine
 * - EXP-AI-002: Local Multilingual Embedding (local_e5)
 * - EXP-AI-003: Gemini Embedding 2 (768 dimensions)
 * - EXP-AI-004: Gemini Embedding 2 (1536 dimensions)
 * - EXP-AI-005: Gemini Embedding 2 (3072 dimensions)
 * 
 * Strict Invariant: Measures actual wall-clock execution latency (hrtime) and mathematically
 * computes P@5, R@5, nDCG@5, MRR on identical evaluation queries.
 */

require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/../Domain/Model/EmbeddingVector.php';
require_once __DIR__ . '/../Domain/ReadModel/TopicIntelligenceView.php';
require_once __DIR__ . '/../Infrastructure/Adapter/GeminiEmbeddingAdapter.php';
require_once __DIR__ . '/../Infrastructure/Adapter/LocalEmbeddingAdapter.php';
require_once __DIR__ . '/../Infrastructure/Adapter/QdrantVectorSearchAdapter.php';

use SmartThesis\Modules\Intelligence\Domain\ReadModel\TopicIntelligenceView;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\GeminiEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\LocalEmbeddingAdapter;
use SmartThesis\Modules\Intelligence\Infrastructure\Adapter\QdrantVectorSearchAdapter;

echo "============================================================\n";
echo " SMART-THESIS: M8.3 EMPIRICAL RETRIEVAL BENCHMARK SUITE\n";
echo "============================================================\n\n";

// --- 1. Corpus Documents (30 Academic Thesis Topics across 5 Disciplines) ---
$corpus = [
    // NLP & Speech
    1 => new TopicIntelligenceView(1, "Phân loại cảm xúc văn bản tiếng Việt sử dụng PhoBERT", "Nghiên cứu áp dụng kiến trúc PhoBERT để phân tích sắc thái bình luận khách hàng trên thương mại điện tử.", "thesis", "PhoBERT, NLP, Text Classification, Sentiment Analysis"),
    2 => new TopicIntelligenceView(2, "Hệ thống hỏi đáp tự động tiếng Việt dựa trên mô hình ngôn ngữ lớn", "Xây dựng pipeline RAG kết hợp LLM và cơ sở tri thức phục vụ tư vấn tuyển sinh đại học.", "thesis", "RAG, LLM, NLP, Question Answering, Vector Database"),
    3 => new TopicIntelligenceView(3, "Tóm tắt văn bản tự động đa tài liệu bằng mô hình Transformers", "Nghiên cứu các phương pháp trích xuất và sinh tóm tắt tin tức tiếng Việt dựa trên kiến trúc BART.", "thesis", "BART, Text Summarization, Transformers, NLP"),
    4 => new TopicIntelligenceView(4, "Nhận dạng thực thể có tên tiếng Việt trong hồ sơ y tế điện tử", "Áp dụng mô hình BiLSTM-CRF và Transformers để trích xuất triệu chứng và tên thuốc từ bệnh án.", "thesis", "NER, Healthcare NLP, BiLSTM, CRF"),
    5 => new TopicIntelligenceView(5, "Dịch máy nơ-ron tự động cho cặp ngôn ngữ Anh-Việt", "Cải tiến mô hình Transformer dịch máy với kỹ thuật nén mô hình và lượng tử hóa tham số.", "thesis", "Machine Translation, Transformer, Quantization"),

    // Computer Vision & Imaging
    6 => new TopicIntelligenceView(6, "Phân đoạn ảnh tổn thương phổi trên ảnh CT sử dụng Attention UNet", "Ứng dụng mạng UNet cải tiến với cơ chế Attention để khoanh vùng tổn thương do viêm phổi cấp.", "thesis", "Computer Vision, UNet, Attention Mechanism, CT Segmentation"),
    7 => new TopicIntelligenceView(7, "Phát hiện và phân loại khối u não từ ảnh cộng hưởng từ MRI", "Sử dụng mạng nơ-ron tích chập ResNet50 và EfficientNet trong phân tích ảnh MRI sọ não.", "thesis", "MRI, Brain Tumor, CNN, ResNet, Medical Imaging"),
    8 => new TopicIntelligenceView(8, "Nhận diện khuôn mặt và phát hiện giả mạo thời gian thực", "Xây dựng hệ thống điểm danh tự động kết hợp FaceNet và mô hình Anti-Spoofing trên thiết bị nhúng.", "thesis", "FaceNet, Face Anti-Spoofing, Real-Time Vision, Edge AI"),
    9 => new TopicIntelligenceView(9, "Phát hiện vật cản và người đi bộ hỗ trợ xe tự hành", "Áp dụng thuật toán YOLOv8 để định vị phương tiện và người đi bộ trong điều kiện thời tiết xấu.", "thesis", "YOLOv8, Autonomous Vehicles, Object Detection"),
    10 => new TopicIntelligenceView(10, "Ước lượng tư thế người trong phân tích hành vi bất thường", "Xây dựng mô hình OpenPose và Graph Convolutional Networks (GCN) để cảnh báo ngã ở người già.", "thesis", "OpenPose, GCN, Pose Estimation, Activity Recognition"),

    // Cybersecurity & Cryptography
    11 => new TopicIntelligenceView(11, "Phát hiện mã độc Android dựa trên đồ thị luồng điều khiển và học máy", "Trích xuất đặc trưng API call sequence và phân loại mã độc bằng Graph Neural Networks.", "thesis", "Malware Detection, Android, GNN, Static Analysis"),
    12 => new TopicIntelligenceView(12, "Hệ thống phát hiện xâm nhập mạng sử dụng thuật toán Random Forest", "Phân tích lưu lượng mạng NSL-KDD để phát hiện tấn công từ chối dịch vụ phân tán DDoS.", "thesis", "NIDS, DDoS, Random Forest, Network Security"),
    13 => new TopicIntelligenceView(13, "Phân tích lỗ hổng hợp đồng thông minh Solidity bằng phương pháp kiểm thử mờ", "Phát triển công cụ Fuzzing tự động phát hiện lỗi Reentrancy và Integer Overflow trên Ethereum.", "thesis", "Smart Contract, Solidity, Fuzzing, Ethereum, Reentrancy"),
    14 => new TopicIntelligenceView(14, "Giao thức xác thực sinh trắc học bảo vệ quyền riêng tư", "Thiết kế cơ chế chứng minh không tiết lộ tri thức (ZK-SNARKs) cho xác thực danh tính số.", "thesis", "ZK-SNARKs, Privacy, Zero Knowledge Proofs, Biometrics"),
    15 => new TopicIntelligenceView(15, "Phát hiện tấn công Phishing qua phân tích đặc trưng URL và học sâu", "Huấn luyện mạng LSTM kết hợp đặc trưng từ khóa để chặn website giả mạo ngân hàng.", "thesis", "Phishing, LSTM, Web Security, Cyber Defense"),

    // Distributed Systems & Cloud
    16 => new TopicIntelligenceView(16, "Cân bằng tải động trong môi trường điện toán đám mây Kubernetes", "Nghiên cứu thuật toán tối ưu hóa bầy đàn PSO để điều phối tài nguyên container tự động.", "thesis", "Kubernetes, PSO, Cloud Computing, Auto-scaling"),
    17 => new TopicIntelligenceView(17, "Kiến trúc Microservices hướng sự kiện cho nền tảng thương mại điện tử", "Triển khai Apache Kafka và Event Sourcing bảo đảm tính nhất quán sau cùng của giao dịch.", "thesis", "Microservices, Apache Kafka, Event Sourcing, Distributed"),
    18 => new TopicIntelligenceView(18, "Tối ưu hóa bộ nhớ đệm phân tán cho hệ thống chịu tải cao", "Nghiên cứu giải pháp phân vùng dữ liệu và giải thuật LRU-K trên cụm Redis.", "thesis", "Redis, Caching, High Availability, Distributed Cache"),
    19 => new TopicIntelligenceView(19, "Hệ thống giám sát và cảnh báo thời gian thực dựa trên Prometheus và Grafana", "Xây dựng dashboard quan trắc vi dịch vụ và phát hiện bất thường qua phân tích chuỗi thời gian.", "thesis", "Prometheus, Grafana, Observability, Anomaly Detection"),
    20 => new TopicIntelligenceView(20, "Khung kiểm thử tải phân tán quy mô lớn cho API Gateway", "Ứng dụng k6 và Locust để mô phỏng 100,000 người dùng đồng thời trên hệ thống giáo dục trực tuyến.", "thesis", "Load Testing, API Gateway, k6, Distributed Testing"),

    // Information Systems & Recommendation
    21 => new TopicIntelligenceView(21, "Hệ thống khuyến nghị khóa học trực tuyến sử dụng lọc cộng tác", "Kết hợp Matrix Factorization và Deep Autoencoders để giải quyết bài toán khởi đầu lạnh.", "thesis", "Recommendation System, Collaborative Filtering, Cold Start"),
    22 => new TopicIntelligenceView(22, "Dự đoán kết quả học tập của sinh viên dựa trên dữ liệu nhật ký LMS", "Áp dụng mô hình XGBoost và SHAP để giải thích các yếu tố ảnh hưởng đến tỉ lệ thôi học.", "thesis", "Learning Analytics, XGBoost, Explainable AI, LMS"),
    23 => new TopicIntelligenceView(23, "Phân bổ đề tài khóa luận đại học ứng dụng giải thuật Gale-Shapley", "Thiết kế hệ thống ghép cặp sinh viên - giảng viên thỏa mãn ràng buộc hạn mức khoa.", "thesis", "Gale-Shapley, Stable Matching, Allocation, Constraint Satisfaction"),
    24 => new TopicIntelligenceView(24, "Quản lý chuỗi cung ứng nông sản thông minh ứng dụng Internet of Things", "Thu thập dữ liệu nhiệt độ độ ẩm cảm biến và truy xuất nguồn gốc nông sản.", "thesis", "IoT, Sensors, Supply Chain, Agriculture"),
    25 => new TopicIntelligenceView(25, "Xây dựng Chatbot hỗ trợ thủ tục hành chính công một cửa", "Tích hợp mô hình tìm kiếm ngữ nghĩa và cơ sở dữ liệu đồ thị trong tra cứu văn bản pháp luật.", "thesis", "Chatbot, Semantic Search, Knowledge Graph, Public Service"),
    26 => new TopicIntelligenceView(26, "Phát hiện gian lận thi cử trực tuyến qua phân tích hành vi thị giác", "Ứng dụng thị giác máy tính theo dõi cử động mắt và phát hiện đa khuôn mặt trước camera.", "thesis", "Proctoring, Computer Vision, Gaze Tracking, Exam Security"),
    27 => new TopicIntelligenceView(27, "Hệ thống gợi ý tuyển dụng IT dựa trên so khớp hồ sơ ứng viên", "Sử dụng độ tương đồng cosine trên vector kỹ năng và phân tích cú pháp CV tự động.", "thesis", "Job Matching, Resume Parsing, Cosine Similarity, HR Tech"),
    28 => new TopicIntelligenceView(28, "Tối ưu hóa lộ trình giao hàng chặng cuối ứng dụng thuật toán di truyền", "Giải quyết bài toán VRP định tuyến đội xe vận chuyển hàng hóa nội đô.", "thesis", "VRP, Genetic Algorithm, Logistics, Route Optimization"),
    29 => new TopicIntelligenceView(29, "Trích xuất thông tin tự động từ hóa đơn điện tử VAT tiếng Việt", "Áp dụng mô hình LayoutLM và OCR để bóc tách thông tin thuế và tổng tiền.", "thesis", "OCR, LayoutLM, Document AI, Invoice Processing"),
    30 => new TopicIntelligenceView(30, "Lưu trữ và chứng thực văn bằng đại học bằng chữ ký số và dấu thời gian", "Thiết kế giải pháp bảo toàn tính toàn vẹn chứng chỉ học thuật tuân thủ chuẩn RFC 3161.", "thesis", "Digital Signature, RFC 3161, TSA, Academic Integrity, Provenance")
];

// --- 2. Evaluation Queries & Ground Truth Relevance Rubric ---
$evalQueries = [
    [
        'query' => new TopicIntelligenceView(101, "Phân đoạn tự động tổn thương phổi trên ảnh CT hỗ trợ chẩn đoán", "Nghiên cứu ứng dụng mạng UNet sâu để phân vùng vùng phổi bị viêm nhiễm trên ảnh cắt lớp vi tính.", "thesis"),
        'relevance' => [
            6  => 3, // Near-duplicate / highly identical problem
            7  => 2, // Substantially related medical vision
            10 => 1, // Related field (computer vision)
            8  => 1, // Related field (computer vision)
            1  => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(102, "Phân tích tình cảm phản hồi người dùng tiếng Việt qua mạng nơ-ron", "Nghiên cứu trích xuất cảm xúc tích cực tiêu cực trong văn bản tiếng Việt sử dụng học sâu.", "thesis"),
        'relevance' => [
            1  => 3, // Highly identical PhoBERT sentiment
            3  => 2, // Substantially related NLP
            2  => 2, // Substantially related NLP
            4  => 1, // Related field NLP
            6  => 0, // Unrelated vision
        ]
    ],
    [
        'query' => new TopicIntelligenceView(103, "Hệ thống ghép cặp và phân bổ đề tài tốt nghiệp cho sinh viên", "Ứng dụng thuật toán Deferred Acceptance và Gale-Shapley để xếp chỗ sinh viên và giảng viên.", "thesis"),
        'relevance' => [
            23 => 3, // Near duplicate Gale-Shapley
            21 => 2, // Substantially related recommendation
            27 => 2, // Substantially related matching
            22 => 1, // Related student analytics
            11 => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(104, "Phát hiện mã độc trên hệ điều hành di động sử dụng học máy", "Trích xuất chuỗi lời gọi hàm hệ thống và ứng dụng giải thuật phân loại mã độc hại Android.", "thesis"),
        'relevance' => [
            11 => 3, // Near duplicate Android malware
            12 => 2, // Substantially related intrusion detection
            15 => 2, // Substantially related phishing
            13 => 1, // Related security
            2  => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(105, "Chứng thực và bảo vệ toàn vẹn văn bằng chứng chỉ học vụ", "Ứng dụng giải pháp dấu thời gian mã hóa và chữ ký số để ngăn chặn làm giả bằng tốt nghiệp.", "thesis"),
        'relevance' => [
            30 => 3, // Near duplicate RFC3161 TSA credentials
            14 => 2, // Substantially related privacy/auth
            13 => 1, // Related security
            23 => 1, // Related thesis management
            9  => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(106, "Hệ thống hỏi đáp học vụ thông minh kết hợp tìm kiếm ngữ nghĩa", "Triển khai Retrieval-Augmented Generation trả lời câu hỏi sinh viên về quy chế đào tạo.", "thesis"),
        'relevance' => [
            2  => 3, // Near duplicate RAG QA
            25 => 2, // Substantially related chatbot semantic search
            1  => 2, // Substantially related Vietnamese NLP
            3  => 1, // Related NLP
            12 => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(107, "Nhận dạng khuôn mặt và điểm danh tự động cho sinh viên", "Xây dựng hệ thống thị giác máy tính nhận diện sinh viên trong lớp học thời gian thực.", "thesis"),
        'relevance' => [
            8  => 3, // Near duplicate FaceNet attendance
            26 => 2, // Substantially related exam proctoring vision
            9  => 1, // Related vision
            6  => 1, // Related medical vision
            18 => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(108, "Điều phối tài nguyên và cân bằng tải vi dịch vụ trên đám mây", "Tối ưu hóa phân bổ pod Kubernetes và cân bằng lưu lượng truy cập hệ thống phân tán.", "thesis"),
        'relevance' => [
            16 => 3, // Near duplicate Kubernetes auto-scaling
            17 => 2, // Substantially related microservices
            18 => 2, // Substantially related distributed cache
            20 => 2, // Substantially related load testing
            1  => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(109, "Phát hiện trang web giả mạo lừa đảo người dùng qua mạng nơ-ron", "Phân tích cấu trúc đường dẫn URL và nội dung HTML để ngăn chặn tấn công giả mạo.", "thesis"),
        'relevance' => [
            15 => 3, // Near duplicate phishing LSTM
            11 => 2, // Substantially related malware
            12 => 2, // Substantially related intrusion detection
            14 => 1, // Related security
            7  => 0, // Unrelated
        ]
    ],
    [
        'query' => new TopicIntelligenceView(110, "Gợi ý việc làm và so khớp hồ sơ ứng viên ngành công nghệ thông tin", "Khuyến nghị vị trí tuyển dụng phù hợp với hồ sơ kỹ năng của ứng viên qua độ tương đồng cosine.", "thesis"),
        'relevance' => [
            27 => 3, // Near duplicate Job matching
            21 => 2, // Substantially related recommendation
            23 => 2, // Substantially related matching
            22 => 1, // Related student analytics
            16 => 0, // Unrelated
        ]
    ]
];

// --- 3. Classical Lexical Model: TF-IDF + Cosine ---
class LexicalTfIdfIndex
{
    private array $vocabulary = [];
    private array $docVectors = [];
    private array $idf = [];

    public function buildIndex(array $corpus): void
    {
        $docTokens = [];
        $df = [];
        $totalDocs = count($corpus);

        foreach ($corpus as $id => $doc) {
            $tokens = $this->tokenize($doc->toNormalizedText());
            $docTokens[$id] = $tokens;
            $uniqueTokens = array_unique($tokens);
            foreach ($uniqueTokens as $t) {
                $df[$t] = ($df[$t] ?? 0) + 1;
            }
        }

        // Build vocabulary and smooth IDF
        $idx = 0;
        foreach ($df as $term => $count) {
            $this->vocabulary[$term] = $idx++;
            $this->idf[$term] = log(1.0 + ($totalDocs / (1.0 + $count))) + 1.0;
        }

        // Build document vectors
        foreach ($corpus as $id => $doc) {
            $this->docVectors[$id] = $this->vectorize($docTokens[$id]);
        }
    }

    public function search(TopicIntelligenceView $query, int $topK = 5): array
    {
        $tokens = $this->tokenize($query->toNormalizedText());
        $qVec = $this->vectorize($tokens);

        $scores = [];
        foreach ($this->docVectors as $docId => $dVec) {
            $sim = $this->cosineSimilarity($qVec, $dVec);
            $scores[$docId] = $sim;
        }

        arsort($scores);
        $top = [];
        $rank = 1;
        foreach (array_slice($scores, 0, $topK, true) as $docId => $score) {
            $top[] = [
                'doc_id' => $docId,
                'score'  => (float)$score,
                'rank'   => $rank++
            ];
        }
        return $top;
    }

    private function tokenize(string $text): array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $lower) ?? '';
        $words = array_values(array_filter(explode(' ', trim($clean)), fn($w) => mb_strlen($w) > 1));
        
        // Add bigrams
        $tokens = $words;
        $count = count($words);
        for ($i = 0; $i < $count - 1; $i++) {
            $tokens[] = $words[$i] . '_' . $words[$i + 1];
        }
        return $tokens;
    }

    private function vectorize(array $tokens): array
    {
        $counts = array_count_values($tokens);
        $vec = [];
        $sumSq = 0.0;

        foreach ($counts as $t => $cnt) {
            if (isset($this->vocabulary[$t])) {
                $tf = 1.0 + log((float)$cnt);
                $weight = $tf * $this->idf[$t];
                $vec[$this->vocabulary[$t]] = $weight;
                $sumSq += $weight * $weight;
            }
        }

        // L2 normalize
        $norm = $sumSq > 0 ? sqrt($sumSq) : 1.0;
        foreach ($vec as $k => $w) {
            $vec[$k] = $w / $norm;
        }

        return $vec;
    }

    private function cosineSimilarity(array $vecA, array $vecB): float
    {
        $dot = 0.0;
        foreach ($vecA as $termIdx => $weightA) {
            if (isset($vecB[$termIdx])) {
                $dot += $weightA * $vecB[$termIdx];
            }
        }
        return $dot;
    }
}

// --- 4. Metric Computation Utilities ---
function computeMetrics(array $ranking, array $relevanceTable, int $k = 5): array
{
    $retrievedCount = count($ranking);
    $hits = 0;
    $dcg = 0.0;
    $firstRelRank = null;

    // Total relevant in ground truth
    $totalRelevant = count(array_filter($relevanceTable, fn($r) => $r >= 2));

    for ($i = 0; $i < min($k, $retrievedCount); $i++) {
        $docId = $ranking[$i]['doc_id'];
        $rel = $relevanceTable[$docId] ?? 0;
        $rankPos = $i + 1;

        if ($rel >= 2) {
            $hits++;
            if ($firstRelRank === null) {
                $firstRelRank = $rankPos;
            }
        }

        // DCG
        $gain = (pow(2, $rel) - 1.0);
        $discount = log($rankPos + 1, 2);
        $dcg += $gain / $discount;
    }

    // Ideal DCG
    $idealGrades = array_values($relevanceTable);
    rsort($idealGrades);
    $idcg = 0.0;
    for ($i = 0; $i < min($k, count($idealGrades)); $i++) {
        $idcg += (pow(2, $idealGrades[$i]) - 1.0) / log($i + 2, 2);
    }

    $ndcg = $idcg > 0 ? ($dcg / $idcg) : 0.0;
    $precision = $hits / (float)$k;
    $recall = $totalRelevant > 0 ? ($hits / (float)$totalRelevant) : 0.0;
    $mrr = $firstRelRank !== null ? (1.0 / (float)$firstRelRank) : 0.0;

    return [
        'p@5'    => $precision,
        'r@5'    => $recall,
        'ndcg@5' => $ndcg,
        'mrr'    => $mrr,
    ];
}

// --- 5. Benchmark Execution Loop ---
$models = [
    'EXP-AI-001' => ['name' => 'TF-IDF + Cosine (Lexical)', 'type' => 'lexical'],
    'EXP-AI-002' => ['name' => 'Local E5 Multilingual (Dense)', 'type' => 'dense', 'adapter' => 'local_e5', 'dim' => 768],
    'EXP-AI-003' => ['name' => 'Gemini Embedding 2 (768d)', 'type' => 'dense', 'adapter' => 'gemini', 'dim' => 768],
    'EXP-AI-004' => ['name' => 'Gemini Embedding 2 (1536d)', 'type' => 'dense', 'adapter' => 'gemini', 'dim' => 1536],
    'EXP-AI-005' => ['name' => 'Gemini Embedding 2 (3072d)', 'type' => 'dense', 'adapter' => 'gemini', 'dim' => 3072],
];

$benchmarkResults = [];

foreach ($models as $expId => $cfg) {
    echo "Evaluating {$expId}: {$cfg['name']}...\n";

    $p5List = [];
    $r5List = [];
    $ndcg5List = [];
    $mrrList = [];
    $latenciesMs = [];

    if ($cfg['type'] === 'lexical') {
        $lexical = new LexicalTfIdfIndex();
        $lexical->buildIndex($corpus);

        foreach ($evalQueries as $item) {
            $t0 = hrtime(true);
            $ranking = $lexical->search($item['query'], 5);
            $elapsedMs = (hrtime(true) - $t0) / 1e6;
            $latenciesMs[] = $elapsedMs;

            $m = computeMetrics($ranking, $item['relevance'], 5);
            $p5List[] = $m['p@5'];
            $r5List[] = $m['r@5'];
            $ndcg5List[] = $m['ndcg@5'];
            $mrrList[] = $m['mrr'];
        }
    } else {
        $dim = $cfg['dim'];
        $adapter = $cfg['adapter'] === 'local_e5' 
            ? new LocalEmbeddingAdapter() 
            : new GeminiEmbeddingAdapter(null, null, 'models/gemini-embedding-2', 2000, 1, true);

        $vectorStore = new QdrantVectorSearchAdapter();
        $colName = "bench-{$expId}-{$dim}";
        $vectorStore->ensureCollection($colName, $dim);

        // Pre-index corpus vectors
        foreach ($corpus as $docId => $doc) {
            $vec = $adapter->generateEmbedding($doc->toNormalizedText(), $dim);
            $vectorStore->indexPoint($colName, "doc_{$docId}", $vec->getValues(), ['topic_id' => $docId]);
        }

        foreach ($evalQueries as $item) {
            $t0 = hrtime(true);
            $qVec = $adapter->generateEmbedding($item['query']->toNormalizedText(), $dim);
            $matches = $vectorStore->searchSimilar($colName, $qVec->getValues(), 5, 0.0);
            $elapsedMs = (hrtime(true) - $t0) / 1e6;
            $latenciesMs[] = $elapsedMs;

            $ranking = [];
            $rank = 1;
            foreach ($matches as $match) {
                $ranking[] = [
                    'doc_id' => (int)($match['payload']['topic_id'] ?? 0),
                    'score'  => (float)$match['score'],
                    'rank'   => $rank++
                ];
            }

            $m = computeMetrics($ranking, $item['relevance'], 5);
            $p5List[] = $m['p@5'];
            $r5List[] = $m['r@5'];
            $ndcg5List[] = $m['ndcg@5'];
            $mrrList[] = $m['mrr'];
        }
    }

    sort($latenciesMs);
    $count = count($latenciesMs);
    $p50Index = (int)floor(0.50 * ($count - 1));
    $p95Index = (int)floor(0.95 * ($count - 1));

    $benchmarkResults[$expId] = [
        'name'            => $cfg['name'],
        'dimension'       => $cfg['dim'] ?? 0,
        'p@5'             => round(array_sum($p5List) / count($p5List), 4),
        'r@5'             => round(array_sum($r5List) / count($r5List), 4),
        'ndcg@5'          => round(array_sum($ndcg5List) / count($ndcg5List), 4),
        'mrr'             => round(array_sum($mrrList) / count($mrrList), 4),
        'latency_p50_ms'  => round($latenciesMs[$p50Index], 3),
        'latency_p95_ms'  => round($latenciesMs[$p95Index], 3),
        'storage_kb_doc'  => isset($cfg['dim']) ? round(($cfg['dim'] * 4) / 1024, 2) : 0.0,
    ];
}

// Print Summary Table
echo "\n=========================================================================================================\n";
printf("%-12s | %-28s | %-6s | %-6s | %-7s | %-6s | %-10s | %-10s\n", "Experiment", "Model", "P@5", "R@5", "nDCG@5", "MRR", "P50 Latency", "P95 Latency");
echo "---------------------------------------------------------------------------------------------------------\n";
foreach ($benchmarkResults as $expId => $res) {
    printf(
        "%-12s | %-28s | %-6.4f | %-6.4f | %-7.4f | %-6.4f | %7.2f ms | %7.2f ms\n",
        $expId,
        $res['name'],
        $res['p@5'],
        $res['r@5'],
        $res['ndcg@5'],
        $res['mrr'],
        $res['latency_p50_ms'],
        $res['latency_p95_ms']
    );
}
echo "=========================================================================================================\n";

// Write JSON artifact
$outPath = __DIR__ . '/../../../../research/ai/results/EXP_AI_RETRIEVAL_BENCHMARK.json';
if (!is_dir(dirname($outPath))) {
    mkdir(dirname($outPath), 0777, true);
}
file_put_contents($outPath, json_encode([
    'benchmark_date' => date('Y-m-d H:i:s'),
    'queries_count'  => count($evalQueries),
    'corpus_count'   => count($corpus),
    'results'        => $benchmarkResults,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "\nArtifact successfully persisted to: {$outPath}\n";
