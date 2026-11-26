<?php

declare(strict_types=1);

/**
 * src/classes/CsrfManager.php — Global Namespace Compatibility Bridge
 *
 * Bridges legacy calls to the canonical CsrfManager implementation
 * in SmartThesis\Shared\Infrastructure\Security\CsrfManager.
 */

require_once __DIR__ . '/../shared/Infrastructure/Security/CsrfManager.php';

if (!class_exists('CsrfManager', false)) {
    class_alias(\SmartThesis\Shared\Infrastructure\Security\CsrfManager::class, 'CsrfManager');
}
