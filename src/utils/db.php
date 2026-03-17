<?php

/**
 * @throws Exception
 */
function auditLog(mysqli $db, int $reservationId, string $eventType, ?string $oldValue = null, ?string $newValue = null): void
{
    $sql = "INSERT INTO audit_log (reservation_id, event_type, old_value, new_value) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) {
        throw new Exception("Audit log prepare failed: " . mysqli_error($db));
    }
    mysqli_stmt_bind_param($stmt, 'isss', $reservationId, $eventType, $oldValue, $newValue);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Audit log execute failed: " . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
}

/**
 * @throws Exception
 */
function batchInsert($db, array $items, string $sql, string $types, callable $paramMapper): void
{
    $stmt = mysqli_prepare($db, $sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . mysqli_error($db));
    }

    mysqli_begin_transaction($db);
    try {
        foreach ($items as $item) {
            $params = $paramMapper($item);
            mysqli_stmt_bind_param($stmt, $types, ...$params);

            if (!mysqli_stmt_execute($stmt)) {
                error_log("Execute failed for item: " . json_encode($item) . " Error: " . mysqli_stmt_error($stmt));
            }
        }
        mysqli_commit($db);
    } catch (Exception $e) {
        mysqli_rollback($db);
        throw $e;
    } finally {
        mysqli_stmt_close($stmt);
    }
}