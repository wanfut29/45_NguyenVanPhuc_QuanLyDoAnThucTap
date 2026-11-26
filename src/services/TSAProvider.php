<?php

declare(strict_types=1);

/**
 * services/TSAProvider.php
 * 
 * Legacy timestamp compatibility service.
 *
 * This class may receive an RFC 3161-shaped HTTP response, but it does not
 * cryptographically validate TimeStampResp. Such a response is therefore
 * UNVERIFIED_TSA_RESPONSE. New trusted timestamp flows must use the modular
 * OpenSslRfc3161Provider and its configured trust anchors.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers/CryptoHelper.php';

class TSAProvider
{
    private string $tsaKey;

    public function __construct()
    {
        // Khóa định danh của Server TSA (giả định lấy từ cấu hình bảo mật hệ thống)
        $this->tsaKey = defined('SECRET_SALT') ? SECRET_SALT : 'TSA_MASTER_SECURE_KEY';
    }

    /**
     * Produce a legacy local integrity proof and optionally retain an
     * unverified external TSA response for compatibility.
     */
    public function certify(int $regId, string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("Tệp tin không tồn tại để xác thực.");
        }

        $fileHash = hash_file('sha256', $filePath);
        $tsaUrl = 'https://freetsa.org/tsr'; // Public TSA (RFC 3161)
        
        $tsaToken = null;
        $status = 'local_integrity_proof';
        $verificationStatus = 'FAILED';
        $timestamp = date('Y-m-d H:i:s');

        // 1. Gửi yêu cầu TSA (RFC 3161) qua cURL
        try {
            $tsq = $this->createTSQ($fileHash);
            $tsr = $this->callTSA($tsaUrl, $tsq);
            
            if ($tsr) {
                $tsaToken = base64_encode($tsr);
                $status = 'unverified_tsa_response';
                $verificationStatus = 'UNVERIFIED';
            }
        } catch (Exception $e) {
            error_log("TSA RFC 3161 Error: " . $e->getMessage() . ". Switching to local.");
        }

        // 2. Tạo Chữ ký nội bộ (Local Proof)
        $payload = $fileHash . '|' . $timestamp;
        $signature = CryptoHelper::sign($payload, $this->tsaKey);

        // 3. Lưu vào Database (Bảng chuẩn hóa tsa_records)
        try {
            $sql = "INSERT INTO tsa_records (registration_id, file_hash, timestamp_token, proof_signature, created_at) 
                    VALUES (?, ?, ?, ?, ?)";
            execute($sql, [
                $regId, 
                $fileHash, 
                $tsaToken ?? 'local_signature',
                $signature,
                $timestamp
            ]);
        } catch (Exception $e) {
            error_log("TSA DB Record insertion notice: " . $e->getMessage());
        }

        return [
            'status' => $status,
            'file_hash' => $fileHash,
            'hash' => $fileHash,
            'timestamp' => $timestamp,
            'proof_signature' => $signature,
            'signature' => $signature,
            'rfc3161' => false,
            'verification_status' => $verificationStatus,
        ];
    }

    /**
     * Alias method for issuing timestamp certificate
     */
    public function issueTimestamp(int $regId, string $filePath): array
    {
        return $this->certify($regId, $filePath);
    }


    /**
     * Create a legacy TimeStampQuery for SHA-256.
     *
     * A syntactically valid query does not make the returned response trusted.
     */
    private function createTSQ(string $hash): string
    {
        // Đây là mã nhị phân tối giản cho một TSQ yêu cầu SHA-256 hash.
        // Trong thực tế, có thể dùng lệnh: openssl ts -query -digest <hash> -sha256
        // Ở đây ta giả lập một gói tin TSQ hợp lệ hoặc dùng shell_exec nếu có openssl.
        
        $hashBin = hex2bin($hash);
        // ASN.1 structure for TSQ (Simplified)
        // 30 21 30 09 06 05 2b 0e 03 02 1a 05 00 04 14 ...
        // Lưu ý: Đây là phần phức tạp, nếu không có thư viện chuyên dụng, 
        // ta nên dùng shell_exec('openssl ts -query...') nếu server cho phép.
        
        if (function_exists('shell_exec')) {
            $tmpFile = tempnam(sys_get_temp_dir(), 'tsq');
            file_put_contents($tmpFile, $hashBin);
            $cmd = "openssl ts -query -digest " . escapeshellarg($hash) . " -sha256 -cert";
            $tsq = shell_exec($cmd);
            if ($tsq) return $tsq;
        }
        
        return ""; // Trả về rỗng nếu không tạo được TSQ chuẩn
    }

    private function callTSA(string $url, string $tsq): ?string
    {
        if (empty($tsq)) {
            return null;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/timestamp-query']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $tsq);
        curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $curlErrno = curl_errno($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($curlErrno !== 0) {
            error_log("[TSA TLS Error] cURL failed (errno {$curlErrno}): {$curlError}");
            return null;
        }

        return ($httpCode === 200 && is_string($response) && $response !== '') ? $response : null;
    }

    public function verify(string $fileHash, string $timestamp, string $signature): bool
    {
        $payload = $fileHash . '|' . $timestamp;
        return CryptoHelper::verify($payload, $signature, $this->tsaKey);
    }

    public function verifyProof(string $fileHash, string $timestamp, string $signature): bool
    {
        return $this->verify($fileHash, $timestamp, $signature);
    }
}
