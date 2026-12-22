<?php

declare(strict_types=1);

/**
 * Seeder runner.
 *
 * Pemakaian:
 *   php database/seed.php
 *
 * Semua seeder bersifat idempotent (ON DUPLICATE KEY UPDATE),
 * sehingga aman dijalankan berulang.
 */

use App\Core\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::connection();

$files = glob(__DIR__ . '/seeds/*.sql') ?: [];
sort($files);

if ($files === []) {
    fwrite(STDOUT, "Tidak ada file seeder.\n");
    exit(0);
}

foreach ($files as $file) {
    fwrite(STDOUT, '[seed] ' . basename($file) . "\n");

    $sql = (string) file_get_contents($file);
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    foreach ($statements as $statement) {
        $statement = trim($statement);

        if ($statement === '') {
            continue;
        }

        $pdo->exec($statement);
    }
}

fwrite(STDOUT, "\nSeeder selesai.\n");
