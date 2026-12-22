<?php

declare(strict_types=1);

/**
 * Migration runner.
 *
 * Pemakaian:
 *   php database/migrate.php
 */

use App\Core\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::connection();

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        migration VARCHAR(190) NOT NULL,
        batch INT UNSIGNED NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

$batch = (int) $pdo->query('SELECT COALESCE(MAX(batch), 0) + 1 FROM schema_migrations')->fetchColumn();

$files = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files);

if ($files === []) {
    fwrite(STDOUT, "Tidak ada file migration.\n");
    exit(0);
}

$executed = 0;

foreach ($files as $file) {
    $name = basename($file);

    if (in_array($name, $applied, true)) {
        fwrite(STDOUT, "[skip]    {$name}\n");

        continue;
    }

    fwrite(STDOUT, "[migrate] {$name}\n");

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

    $insert = $pdo->prepare('INSERT INTO schema_migrations (migration, batch) VALUES (?, ?)');
    $insert->execute([$name, $batch]);

    $executed++;
}

fwrite(STDOUT, "\nSelesai. {$executed} migration baru diterapkan.\n");
