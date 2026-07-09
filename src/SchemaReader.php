<?php

declare(strict_types=1);

namespace RichardIu\SchemaDiff;

use PDO;

final class SchemaReader
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<string, array{columns: array<string, string>, indexes: array<string, string>}> */
    public function read(string $database): array
    {
        $tables = [];
        $stmt = $this->pdo->query('SHOW TABLES FROM `' . str_replace('`', '``', $database) . '`');
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $table) {
            $tables[$table] = [
                'columns' => $this->readColumns($database, $table),
                'indexes' => $this->readIndexes($database, $table),
            ];
        }
        ksort($tables);
        return $tables;
    }

    /** @return array<string, string> column => normalized definition */
    private function readColumns(string $database, string $table): array
    {
        $cols = [];
        $stmt = $this->pdo->query(
            'SHOW FULL COLUMNS FROM `' . str_replace('`', '``', $database) . '`.`' . str_replace('`', '``', $table) . '`'
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cols[$row['Field']] = $this->normalizeColumn($row);
        }
        return $cols;
    }

    private function normalizeColumn(array $row): string
    {
        $def = $row['Type'];
        if (($row['Collation'] ?? null) && stripos($row['Type'], 'char') !== false) {
            $def .= ' COLLATE ' . $row['Collation'];
        }
        $def .= ($row['Null'] === 'NO') ? ' NOT NULL' : ' NULL';
        if ($row['Default'] !== null) {
            $def .= ' DEFAULT ' . (strtoupper((string) $row['Default']) === 'CURRENT_TIMESTAMP'
                ? 'CURRENT_TIMESTAMP'
                : $this->pdo->quote((string) $row['Default']));
        } elseif ($row['Null'] === 'YES') {
            $def .= ' DEFAULT NULL';
        }
        if (!empty($row['Extra'])) {
            $def .= ' ' . strtoupper($row['Extra']);
        }
        return $def;
    }

    /** @return array<string, string> indexName => definition */
    private function readIndexes(string $database, string $table): array
    {
        $indexes = [];
        $stmt = $this->pdo->query(
            'SHOW INDEX FROM `' . str_replace('`', '``', $database) . '`.`' . str_replace('`', '``', $table) . '`'
        );
        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $name = $row['Key_name'];
            $grouped[$name]['unique'] = ($row['Non_unique'] == 0);
            $grouped[$name]['columns'][] = $row['Column_name'];
        }
        foreach ($grouped as $name => $info) {
            if ($name === 'PRIMARY') {
                $indexes[$name] = 'PRIMARY KEY (`' . implode('`,`', $info['columns']) . '`)';
            } else {
                $type = $info['unique'] ? 'UNIQUE KEY' : 'KEY';
                $indexes[$name] = $type . ' `' . $name . '` (`' . implode('`,`', $info['columns']) . '`)';
            }
        }
        return $indexes;
    }
}
