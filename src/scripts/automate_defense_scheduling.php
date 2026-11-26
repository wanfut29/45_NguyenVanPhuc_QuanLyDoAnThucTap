<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("404 Not Found\n");
}

require_once 'config/db.php';
require_once 'services/CouncilScheduler.php';

echo "--- COUNCIL SCHEDULER AUTOMATION STARTING ---\n";

// Clear previous results for demo
execute("DELETE FROM council_members");
execute("DELETE FROM defense_councils");
execute("DELETE FROM defense_schedules");
echo "Cleared existing schedules.\n";
$registrations = fetchAll("SELECT id, lecturer_id FROM registrations WHERE status = 'approved' AND final_submission_status = 'approved'");
$regIds = array_column($registrations, 'id');

if (empty($regIds)) {
    die("No eligible students found for defense.\n");
}
echo "Found " . count($regIds) . " eligible students.\n";

// 2. Get available lecturers
$lecturers = fetchAll("SELECT id FROM users WHERE role = 'lecturer' AND is_active = 1");
$lecIds = array_column($lecturers, 'id');

// 3. Define Resources
$rooms = ['Phòng 701 (K.CNTT)', 'Phòng 702 (K.CNTT)', 'Phòng Lab 1', 'Phòng Hội thảo 1'];
$timeSlots = [];
$days = ['2026-06-15', '2026-06-16', '2026-06-17'];
$hours = ['08:00', '09:30', '14:00', '15:30'];

foreach ($days as $day) {
    foreach ($hours as $hour) {
        $timeSlots[] = "$day $hour:00";
    }
}

// 4. Run Scheduler
$scheduler = new CouncilScheduler();
$results = $scheduler->autoSchedule($regIds, $lecIds, $rooms, $timeSlots);

echo "Scheduler finished. Generated " . count($results) . " assignments.\n";

// 5. Save to Database
foreach ($results as $index => $res) {
    try {
        // Create Council Entry (Corrected table name and columns)
        execute(
            "INSERT INTO defense_councils (council_name, defense_date, room, status) VALUES (?, ?, ?, 'scheduled')",
            ["Hội đồng chấm KLTN Nhóm " . ($index + 1), substr($res['slot'], 0, 10), $res['room']]
        );
        $councilId = lastId();

        // Assign Members (Roles: president, secretary, examiner)
        $roles = ['president', 'secretary', 'examiner'];
        foreach ($res['members'] as $i => $mId) {
            execute(
                "INSERT INTO council_members (council_id, lecturer_id, role_in_council) VALUES (?, ?, ?)",
                [$councilId, $mId, $roles[$i]]
            );
        }

        // Create Defense Schedule Entry
        $memberNames = fetchAll("SELECT full_name FROM users WHERE id IN (" . implode(',', $res['members']) . ")");
        $memberList = implode(', ', array_column($memberNames, 'full_name'));
        
        execute(
            "INSERT INTO defense_schedules (registration_id, defense_date, location, council_members) VALUES (?, ?, ?, ?)",
            [$res['registration_id'], $res['slot'], $res['room'], $memberList]
        );

        echo "✔ Scheduled: Reg #{$res['registration_id']} at {$res['slot']} in {$res['room']}\n";
    } catch (Exception $e) {
        echo "✘ Error scheduling Reg #{$res['registration_id']}: " . $e->getMessage() . "\n";
    }
}

echo "--- SCHEDULING COMPLETED ---\n";
