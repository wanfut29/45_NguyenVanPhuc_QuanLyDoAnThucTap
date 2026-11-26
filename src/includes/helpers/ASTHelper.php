<?php

declare(strict_types=1);

/**
 * includes/helpers/ASTHelper.php
 * 
 * Helper giả lập Phân tích Cấu trúc Cây Cú pháp (AST).
 * Thực hiện chuẩn hóa mã nguồn bằng cách thay thế các định danh (identifiers) bằng các token trừu tượng.
 */

class ASTHelper
{
    /**
     * Chuyển đổi mã nguồn thành dạng Tokenized Structural String.
     * 
     * @param string $source Mã nguồn gốc.
     * @param string $lang Ngôn ngữ (php, js, python, ...).
     * @return string Chuỗi đã được chuẩn hóa cấu trúc.
     */
    public static function tokenize(string $source, string $lang = 'php'): string
    {
        if ($lang === 'php') {
            try {
                $tokens = @token_get_all($source);
                $output = '';
                foreach ($tokens as $token) {
                    if (is_array($token)) {
                        $id = $token[0];
                        // Loại bỏ comment và khoảng trắng
                        if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) {
                            continue;
                        }
                        
                        // Chuẩn hóa identifiers (biến, chuỗi, số)
                        if ($id === T_VARIABLE) {
                            $output .= '[V]';
                        } elseif ($id === T_CONSTANT_ENCAPSED_STRING) {
                            $output .= '[STR]';
                        } elseif (in_array($id, [T_DNUMBER, T_LNUMBER])) {
                            $output .= '[NUM]';
                        } else {
                            $output .= $token[1];
                        }
                    } else {
                        $output .= $token;
                    }
                }
                return strtolower($output);
            } catch (Throwable $e) {
                // Fallback nếu có lỗi parse gắt gao
                return strtolower(preg_replace('/\s+/', '', $source));
            }
        }

        // Fallback đơn giản cho các ngôn ngữ khác
        $source = preg_replace('!/\*.*?\*/!s', '', $source);
        $source = preg_replace('!//.*?\n!', "\n", $source);
        $source = preg_replace('/\s+/', '', $source);
        return strtolower($source);
    }
}
