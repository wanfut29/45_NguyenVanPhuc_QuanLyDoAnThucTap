<?php
/**
 * tests/TestAssistant.php
 * 
 * Helper đơn giản để chạy test và hiển thị kết quả màu sắc trên CLI.
 */

class TestAssistant {
    public static function assert(bool $condition, string $message): void {
        if ($condition) {
            echo "✅ [PASSED] $message\n";
        } else {
            echo "❌ [FAILED] $message\n";
            // Không die() để tiếp tục chạy các test khác
        }
    }

    public static function section(string $title): void {
        echo "\n" . str_repeat('=', 50) . "\n";
        echo "🔹 SECTION: $title\n";
        echo str_repeat('=', 50) . "\n";
    }

    public static function log(string $msg): void {
        echo "ℹ️ $msg\n";
    }
}
