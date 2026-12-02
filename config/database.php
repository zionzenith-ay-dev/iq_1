<?php
/**
 * IQSkool — MariaDB connection settings (primary + optional read replica).
 * Spec: docs/DATABASE.md §1. Every connection runs in UTC (time_zone = '+00:00').
 */
declare(strict_types=1);

return [
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', '3306'),
    'name' => env('DB_NAME', 'iqskool'),
    'user' => env('DB_USER', 'iqskool'),
    'pass' => env('DB_PASS', ''),
    'replica' => env('DB_REPLICA_HOST', ''),
    // The AI database (embeddings, prompt templates, eval runs; step 2.3), on the same server: php scripts/db-migrate.php --ai
    'ai_name' => env('DB_AI_NAME', 'iqskool_ai'),
    'charset' => 'utf8mb4',
];
