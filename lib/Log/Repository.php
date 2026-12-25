<?php

namespace Oleg4cy\RequestGuard\Log;

use Bitrix\Main\Application;
use RuntimeException;

class Repository
{
    public const TABLE = 'b_oleg4cy_requestguard_log';

    public static function createTable(): void
    {
        $connection = Application::getConnection();
        if ($connection->isTableExists(self::TABLE)) {
            $fields = $connection->getTableFields(self::TABLE);
            $availableColumns = [];
            foreach ($fields as $key => $field) {
                $availableColumns[] = is_string($key) ? strtoupper($key) : strtoupper((string) $field);
            }
            $requiredColumns = ['ID', 'CREATED_AT', 'PROFILE_ID', 'PROFILE_NAME', 'EVENT', 'IP', 'URI', 'DETAILS'];
            $missingColumns = array_diff($requiredColumns, $availableColumns);
            if ($missingColumns !== []) {
                throw new RuntimeException('Logging table is missing columns: ' . implode(', ', $missingColumns));
            }
            return;
        }

        $connection->queryExecute(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` ('
            . '`ID` BIGINT NOT NULL AUTO_INCREMENT, '
            . '`CREATED_AT` BIGINT UNSIGNED NOT NULL, '
            . '`PROFILE_ID` VARCHAR(64) NOT NULL, '
            . '`PROFILE_NAME` TEXT NOT NULL, '
            . '`EVENT` VARCHAR(64) NOT NULL, '
            . '`IP` VARCHAR(45) NOT NULL, '
            . '`URI` TEXT NOT NULL, '
            . '`DETAILS` TEXT NOT NULL, '
            . 'PRIMARY KEY (`ID`), KEY `IX_RG_LOG_CREATED_ID` (`CREATED_AT`, `ID`)'
            . ') ENGINE=InnoDB'
        );
    }

    public function insert(array $record): void
    {
        Application::getConnection()->add(self::TABLE, $record);
    }

    public function getPage(?int $beforeId, int $limit): array
    {
        if ($limit < 1 || $limit > 51 || ($beforeId !== null && $beforeId < 1)) {
            throw new RuntimeException('Invalid log page request.');
        }
        $sql = 'SELECT `ID`, `CREATED_AT`, `PROFILE_ID`, `PROFILE_NAME`, `EVENT`, `IP`, `URI`, `DETAILS` '
            . 'FROM `' . self::TABLE . '` ';
        $parameters = [];
        if ($beforeId !== null) {
            $sql .= 'WHERE `ID` < :before_id ';
            $parameters['before_id'] = $beforeId;
        }
        $sql .= 'ORDER BY `ID` DESC LIMIT ' . $limit;
        return Application::getConnection()->query($sql, $parameters)->fetchAll();
    }

    public function deleteExpiredBatch(int $threshold): int
    {
        $connection = Application::getConnection();
        $connection->queryExecute(
            'DELETE FROM `' . self::TABLE . '` WHERE `CREATED_AT` < ' . max(0, $threshold)
            . ' ORDER BY `CREATED_AT`, `ID` LIMIT 1000'
        );
        return $connection->getAffectedRowsCount();
    }

    public static function tableExists(): bool
    {
        return Application::getConnection()->isTableExists(self::TABLE);
    }
}
