<?php
/**
 * Resets the employee ID sequence only when no records remain.
 * Returns false if the table cannot be checked or ALTER is not permitted.
 */
function resetEmployeeAutoIncrementIfEmpty($link) {
    $result = mysqli_query($link, 'SELECT id FROM employees LIMIT 1');
    if ($result === false) {
        return false;
    }

    $isEmpty = mysqli_num_rows($result) === 0;
    mysqli_free_result($result);
    if (!$isEmpty) {
        return true;
    }

    $status = mysqli_query($link, "SHOW TABLE STATUS LIKE 'employees'");
    if ($status === false) {
        return false;
    }
    $statusRow = mysqli_fetch_assoc($status);
    mysqli_free_result($status);
    $nextId = (int) ($statusRow['Auto_increment'] ?? 1);
    if ($nextId <= 1) {
        return true;
    }

    return mysqli_query($link, 'ALTER TABLE employees AUTO_INCREMENT = 1') !== false;
}
?>
