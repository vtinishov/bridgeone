<?php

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