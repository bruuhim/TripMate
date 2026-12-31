<?php
// ============================================================
// crud.php: generic functions for a single table.
// CRUD = Create, Read, Update, Delete.
//
// All follow the same steps:
// 1. write the SQL query with "?" placeholders instead of values
// 2. prepare(): prepare the query
// 3. execute(): run it with the values
//
// Warning: column names must be written explicitly in code.
// Never pass $_POST directly to these functions.
// ============================================================

require_once __DIR__ . '/connection.php';

// Allowlist: only these tables are accepted.
function tableIsAllowed($table)
{
    $allowedTables = [
        'users',
        'destinations',
        'excursions',
        'excursion_destinations',
        'reservations',
    ];

    return in_array($table, $allowedTables);
}

// Reads multiple rows.
// select('destinations')                         => SELECT * FROM destinations
// select('excursions', ['organizer_id' => 2])    => ... WHERE organizer_id = ?
function select($table, $conditions = [])
{
    if (!tableIsAllowed($table)) {
        return [];
    }

    $sql = "SELECT * FROM $table";
    $values = [];

    if (!empty($conditions)) {
        $whereParts = [];
        foreach ($conditions as $column => $value) {
            $whereParts[] = "$column = ?";
            $values[] = $value;
        }
        // ['a = ?', 'b = ?'] becomes 'a = ? AND b = ?'
        $sql .= ' WHERE ' . implode(' AND ', $whereParts);
    }

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement->fetchAll();
}

// Reads a single row by its id. Returns null if not found.
function findById($table, $id)
{
    $rows = select($table, ['id' => $id]);

    if (empty($rows)) {
        return null;
    }

    return $rows[0];
}

// Inserts a row and returns its id.
// create('destinations', ['name' => 'Rabat', ...])
function create($table, $data)
{
    if (!tableIsAllowed($table) || empty($data)) {
        return false;
    }

    $columns = [];
    $placeholders = [];
    $values = [];

    foreach ($data as $column => $value) {
        $columns[] = $column;
        $placeholders[] = '?';
        $values[] = $value;
    }

    $columnList = implode(', ', $columns);
    $placeholderList = implode(', ', $placeholders);

    // RETURNING * asks PostgreSQL to return the newly created row.
    $sql = "INSERT INTO $table ($columnList) VALUES ($placeholderList) RETURNING *";

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);
    $newRow = $statement->fetch();

    // The excursion_destinations join table has no id column.
    if (!isset($newRow['id'])) {
        return true;
    }

    return (int) $newRow['id'];
}

// Updates rows that match the conditions.
// update('reservations', ['status' => 'annulee'], ['id' => 5])
function update($table, $data, $conditions)
{
    // Refuse to run without conditions, otherwise the whole table would be updated.
    if (!tableIsAllowed($table) || empty($data) || empty($conditions)) {
        return false;
    }

    $setParts = [];
    $whereParts = [];
    $values = [];

    foreach ($data as $column => $value) {
        $setParts[] = "$column = ?";
        $values[] = $value;
    }

    foreach ($conditions as $column => $value) {
        $whereParts[] = "$column = ?";
        $values[] = $value;
    }

    $setSql = implode(', ', $setParts);
    $whereSql = implode(' AND ', $whereParts);
    $sql = "UPDATE $table SET $setSql WHERE $whereSql";

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    // true if at least one row was modified.
    return $statement->rowCount() > 0;
}

// Deletes rows that match the conditions.
// delete('destinations', ['id' => 10])
function delete($table, $conditions)
{
    // Refuse to run without conditions, otherwise the whole table would be emptied.
    if (!tableIsAllowed($table) || empty($conditions)) {
        return false;
    }

    $whereParts = [];
    $values = [];

    foreach ($conditions as $column => $value) {
        $whereParts[] = "$column = ?";
        $values[] = $value;
    }

    $sql = "DELETE FROM $table WHERE " . implode(' AND ', $whereParts);

    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement->rowCount() > 0;
}

// Runs a custom SELECT query and returns all rows.
// queryAll('SELECT * FROM users WHERE id = ?', [2])
function queryAll($sql, $values = [])
{
    $pdo = getDbConnection();
    $statement = $pdo->prepare($sql);
    $statement->execute($values);

    return $statement->fetchAll();
}

// Same as queryAll, but returns only the first row or null.
function queryOne($sql, $values = [])
{
    $rows = queryAll($sql, $values);

    if (empty($rows)) {
        return null;
    }

    return $rows[0];
}
