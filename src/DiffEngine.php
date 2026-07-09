<?php

declare(strict_types=1);

namespace RichardIu\SchemaDiff;

final class DiffEngine
{
    /**
     * @param array<string, array{columns: array<string, string>, indexes: array<string, string>}> $source
     * @param array<string, array{columns: array<string, string>, indexes: array<string, string>}> $target
     * @return list<string> SQL statements to transform source → target
     */
    public function diff(array $source, array $target): array
    {
        $sql = [];

        foreach ($target as $table => $targetDef) {
            if (!isset($source[$table])) {
                $sql[] = $this->createTable($table, $targetDef);
                continue;
            }
            $sql = array_merge($sql, $this->diffTable($table, $source[$table], $targetDef));
        }

        foreach ($source as $table => $_) {
            if (!isset($target[$table])) {
                $sql[] = 'DROP TABLE `' . str_replace('`', '``', $table) . '`;';
            }
        }

        return $sql;
    }

    private function createTable(string $table, array $def): string
    {
        $parts = [];
        foreach ($def['columns'] as $col => $type) {
            $parts[] = '  `' . str_replace('`', '``', $col) . '` ' . $type;
        }
        foreach ($def['indexes'] as $idx) {
            $parts[] = '  ' . $idx;
        }
        return 'CREATE TABLE `' . str_replace('`', '``', $table) . "` (\n" . implode(",\n", $parts) . "\n);";
    }

    /** @return list<string> */
    private function diffTable(string $table, array $source, array $target): array
    {
        $sql = [];
        $t = '`' . str_replace('`', '``', $table) . '`';

        foreach ($target['columns'] as $col => $def) {
            $c = '`' . str_replace('`', '``', $col) . '`';
            if (!isset($source['columns'][$col])) {
                $sql[] = "ALTER TABLE {$t} ADD COLUMN {$c} {$def};";
            } elseif ($source['columns'][$col] !== $def) {
                $sql[] = "ALTER TABLE {$t} MODIFY COLUMN {$c} {$def};";
            }
        }

        foreach ($source['columns'] as $col => $_) {
            if (!isset($target['columns'][$col])) {
                $c = '`' . str_replace('`', '``', $col) . '`';
                $sql[] = "ALTER TABLE {$t} DROP COLUMN {$c};";
            }
        }

        foreach ($target['indexes'] as $name => $def) {
            if (!isset($source['indexes'][$name])) {
                if ($name === 'PRIMARY') {
                    $sql[] = "ALTER TABLE {$t} ADD {$def};";
                } else {
                    $sql[] = "ALTER TABLE {$t} ADD {$def};";
                }
            }
        }

        foreach ($source['indexes'] as $name => $_) {
            if (!isset($target['indexes'][$name])) {
                if ($name === 'PRIMARY') {
                    $sql[] = "ALTER TABLE {$t} DROP PRIMARY KEY;";
                } else {
                    $sql[] = 'ALTER TABLE ' . $t . ' DROP INDEX `' . str_replace('`', '``', $name) . '`;';
                }
            }
        }

        return $sql;
    }
}
