<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Base model dengan query dasar berbasis PDO prepared statement.
 * Model turunan wajib mendefinisikan $table.
 */
abstract class Model
{
    protected static string $table = '';

    protected static string $primaryKey = 'id';

    public static function table(): string
    {
        return static::$table;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int|string $id): ?array
    {
        return Database::selectOne(
            'SELECT * FROM `' . static::$table . '` WHERE `' . static::$primaryKey . '` = ? LIMIT 1',
            [$id],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBy(string $column, mixed $value): ?array
    {
        return Database::selectOne(
            'SELECT * FROM `' . static::$table . '` WHERE `' . $column . '` = ? LIMIT 1',
            [$value],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(string $orderBy = 'id ASC'): array
    {
        return Database::select('SELECT * FROM `' . static::$table . '` ORDER BY ' . $orderBy);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            static::$table,
            implode(', ', array_map(static fn (string $column): string => '`' . $column . '`', $columns)),
            $placeholders,
        );

        Database::execute($sql, array_values($data));

        return Database::lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function update(int|string $id, array $data): bool
    {
        if ($data === []) {
            return false;
        }

        $assignments = implode(', ', array_map(
            static fn (string $column): string => '`' . $column . '` = ?',
            array_keys($data),
        ));

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE `%s` = ?',
            static::$table,
            $assignments,
            static::$primaryKey,
        );

        $params = array_values($data);
        $params[] = $id;

        return Database::execute($sql, $params) > 0;
    }

    public static function delete(int|string $id): bool
    {
        return Database::execute(
            'DELETE FROM `' . static::$table . '` WHERE `' . static::$primaryKey . '` = ?',
            [$id],
        ) > 0;
    }
}
