<?php

global $db;
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../utils/auth.php';
require_once __DIR__ . '/../utils/db.php';

$pkey = auth();

function generateSlug($text): string
{
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $text), '-'));
}

try {
    $roomsResp = hsApi('/api/room/data/rooms', ['key' => $pkey, 'id_properties' => HS_PROPERTY_ID, 'type' => 1]);

    if (!empty($roomsResp['data'])) {
        $sqlRooms = "INSERT INTO rooms (hs_room_id, room_uid, name, shortname) 
                     VALUES (?, ?, ?, ?) 
                     ON DUPLICATE KEY UPDATE name = VALUES(name), shortname = VALUES(shortname), room_uid = VALUES(room_uid)";

        batchInsert($db, $roomsResp['data'], $sqlRooms, "isss", function($room) {
            $id = (int)($room['id_room_types'] ?? 0);
            $slug = generateSlug($room['name'] ?? '');
            return [$id, "HS-{$id}-{$slug}", $room['name'] ?? '', $room['shortname'] ?? ''];
        });
        echo "Rooms synced." . PHP_EOL;
    }

    $plansResp = hsApi('/api/pricingPlan/data/pricing_plans', ['key' => $pkey, 'id_properties' => HS_PROPERTY_ID]);

    if (!empty($plansResp['data'])) {
        $sqlPlans = "INSERT INTO price_plans (hs_plan_id, plan_uid, meal_plan) 
                     VALUES (?, ?, ?) 
                     ON DUPLICATE KEY UPDATE plan_uid = VALUES(plan_uid), meal_plan = VALUES(meal_plan)";

        batchInsert($db, $plansResp['data'], $sqlPlans, "iss", function($plan) {
            $id = (int)($plan['id_pricing_plans'] ?? 0);
            $meal = $plan['first_meal'] ?? '';
            return [$id, "HS-{$id}-{$meal}", $meal];
        });
        echo "Plans synced." . PHP_EOL;
    }

} catch (Exception $e) {
    error_log("Global Sync Error: " . $e->getMessage());
    exit("Sync failed. Check logs.");
}