<?php

function computePayloadHash(array $reservation): string
{
    return md5(json_encode($reservation));
}

/**
 * @throws Exception
 */
function batchInsertOrUpdateReservations(mysqli $db, array $reservations, string|null $currency): void
{
    $resSql = "INSERT INTO reservations (hs_reservation_id, lock_id, guest_name, arrival_date, departure_date, total_amount, currency, status, payload_hash) 
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) 
           ON DUPLICATE KEY UPDATE 
               guest_name = VALUES(guest_name),
               arrival_date = VALUES(arrival_date),
               departure_date = VALUES(departure_date),
               total_amount = VALUES(total_amount),
               status = VALUES(status),
               payload_hash = VALUES(payload_hash)";

    batchInsert(
        $db,
        $reservations,
        $resSql,
        'issssdsss',
        function ($res) use ($currency) {
            return [
                $res['id_reservations'],
                "LOCK-{$res['id_reservations']}-{$res['date_arrival']}",
                $res['first_name'] . ' ' . $res['last_name'],
                $res['date_arrival'],
                $res['date_departure'],
                $res['total_price'],
                $currency ?? 'EUR',
                $res['status'],
                computePayloadHash($res)
            ];
        }
    );

    $allItems = [];
    foreach ($reservations as $res) {
        foreach ($res['rooms'] as $room) {
            $allItems[] = [
                'res_id' => $res['id_reservations'],
                'room_type_id' => $room['id_room_types'],
                'rate_plan_id' => $res['id_pricing_plans'],
                'price' => $room['total_price']
            ];
        }
    }

    $idsToClear = array_unique(array_column($allItems, 'res_id'));

    if (!empty($idsToClear)) {
        $placeholders = implode(',', array_fill(0, count($idsToClear), '?'));
        $stmt = mysqli_prepare($db, "DELETE FROM reservation_items WHERE reservation_id IN ($placeholders)");

        $types = str_repeat('i', count($idsToClear));
        mysqli_stmt_bind_param($stmt, $types, ...$idsToClear);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    $itemSql = "INSERT INTO reservation_items (reservation_id, room_type_id, rate_plan_id, price_per_item) 
            VALUES (?, ?, ?, ?)";

    batchInsert($db, $allItems, $itemSql, 'iiid', function ($item) {
        return [
            $item['res_id'],
            $item['room_type_id'],
            $item['rate_plan_id'],
            $item['price']
        ];
    });
}
