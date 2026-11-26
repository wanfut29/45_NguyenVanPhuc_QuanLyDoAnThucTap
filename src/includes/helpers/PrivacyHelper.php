<?php

declare(strict_types=1);

/**
 * includes/helpers/PrivacyHelper.php
 * 
 * Chứa các biểu thức chính quy (Regex) mạnh mẽ để nhận diện PII (Personally Identifiable Information).
 * Tuân thủ chuẩn PSR-12.
 */

class PrivacyHelper
{
    /**
     * Regex cho Email (Tuân thủ RFC 5322 cơ bản).
     */
    public const EMAIL_PATTERN = '/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i';

    /**
     * Regex cho Mã số sinh viên (MSSV).
     * Ví dụ: SV20210001, B1706633, MS99999.
     */
    public const STUDENT_ID_PATTERN = '/\b(SV|MS|B|D|C)\d{5,10}\b/i';

    /**
     * Regex cho Số điện thoại Việt Nam (10-11 số).
     */
    public const PHONE_PATTERN = '/\b(0|84|\+84)(3|5|7|8|9|1[2689])([0-9]{8})\b/';

    /**
     * Regex cho Số CCCD/CMND (9 hoặc 12 chữ số).
     */
    public const ID_CARD_PATTERN = '/\b\d{9}(\d{3})?\b/';

    /**
     * Danh sách các nhãn (tags) thay thế cho PII.
     */
    public const REDACTED_LABELS = [
        'email' => '[REDACTED_EMAIL]',
        'id'    => '[REDACTED_ID]',
        'phone' => '[REDACTED_PHONE]',
        'name'  => '[REDACTED_NAME]',
        'cccd'  => '[REDACTED_CCCD]',
    ];
}
