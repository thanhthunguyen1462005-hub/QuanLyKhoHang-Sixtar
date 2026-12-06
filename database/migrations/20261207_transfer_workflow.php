<?php

require_once getcwd() . '/config/database.php';

$pdo = Database::getConnection();

if (!$pdo instanceof PDO) {
    throw new RuntimeException('Cannot connect database.');
}

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function addTransferColumn(
    PDO $pdo,
    string $table,
    string $column,
    string $definition
): void {

    $q = $pdo->prepare(
        "SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?"
    );

    $q->execute([$table, $column]);

    if (!(int)$q->fetchColumn()) {

        $pdo->exec(
            "ALTER TABLE `$table`
             ADD COLUMN `$column` $definition"
        );

        echo "ADDED: $table.$column\n";
    }
}

function makeTransferNullable(
    PDO $pdo,
    string $table,
    string $column
): void {

    $q = $pdo->prepare(
        "SELECT COLUMN_TYPE, IS_NULLABLE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?"
    );

    $q->execute([$table, $column]);
    $row = $q->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        throw new RuntimeException("Missing $table.$column");
    }

    if ($row['IS_NULLABLE'] === 'NO') {

        $pdo->exec(
            "ALTER TABLE `$table`
             MODIFY COLUMN `$column` "
             . $row['COLUMN_TYPE'] . " NULL"
        );
    }
}

makeTransferNullable(
    $pdo,
    'stock_transfers',
    'to_warehouse_id'
);

makeTransferNullable(
    $pdo,
    'stock_transfer_items',
    'to_location_id'
);

$columns = [
    'requested_product_id' => 'INT NULL',
    'requested_quantity' => 'DECIMAL(18,3) NULL',
    'dispatched_by' => 'INT NULL',
    'received_by' => 'INT NULL',
    'received_at' => 'DATETIME NULL',
    'resolution_note' => 'TEXT NULL'
];

foreach ($columns as $column => $definition) {

    addTransferColumn(
        $pdo,
        'stock_transfers',
        $column,
        $definition
    );
}

addTransferColumn(
    $pdo,
    'stock_transfer_items',
    'received_quantity',
    'DECIMAL(18,3) NULL'
);

echo "TRANSFER MIGRATION SUCCESS\n";