<?php
session_start();
include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // This now safely accepts the scanned student_number (e.g. 123456 from STU-123456)
    $student_number = $_POST['student_id'] ?? ''; 
    $event_id = $_POST['event_id'] ?? '';

    if (empty($student_number) || empty($event_id)) {
        echo "INVALID REQUEST";
        exit;
    }

    // FIX: Look up the student using student_number instead of the internal ID
    $check = $conn->prepare("
        SELECT student_id, name
        FROM student
        WHERE student_number = ?
    ");

    $check->bind_param("s", $student_number);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows == 0) {
        echo "STUDENT NOT FOUND";
        exit;
    }

    $student = $result->fetch_assoc();
    $student_id = $student['student_id']; // Use the real internal integer ID for attendance relations

    $today = date("Y-m-d");
    $current_time = date("H:i:s");

    // Check for an existing attendance log for this specific student + event today
    $attendance_check = $conn->prepare("
        SELECT
            attendance_id,
            time_in,
            time_out
        FROM attendance
        WHERE student_id=?
        AND event_id=?
        AND attendance_date=?
    ");

    $attendance_check->bind_param("iis", $student_id, $event_id, $today);
    $attendance_check->execute();
    $attendance_result = $attendance_check->get_result();

    // If no record exists, process a Time In
    if ($attendance_result->num_rows == 0) {

        $status = "Present";

        $insert = $conn->prepare("
            INSERT INTO attendance
            (
                student_id,
                event_id,
                attendance_date,
                time_in,
                status
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $insert->bind_param("iisss", $student_id, $event_id, $today, $current_time, $status);

        if ($insert->execute()) {
            echo "TIME IN RECORDED for " . htmlspecialchars($student['name']);
        } else {
            echo "SCAN FAILED";
        }

        exit;
    }

    $attendance = $attendance_result->fetch_assoc();

    if (!empty($attendance['time_out'])) {
        echo "ALREADY TIMED OUT";
        exit;
    }

    // Standard 10-minute cooldown validation between check-in and check-out
    $timeInTimestamp = strtotime($attendance['time_in']);
    $currentTimestamp = strtotime($current_time);
    $minutesPassed = ($currentTimestamp - $timeInTimestamp) / 60;

    if ($minutesPassed < 10) {
        echo "WAIT 10 MINUTES BEFORE TIME OUT";
        exit;
    }

    // Process a Time Out
    $update = $conn->prepare("
        UPDATE attendance
        SET time_out=?
        WHERE attendance_id=?
    ");

    $update->bind_param("si", $current_time, $attendance['attendance_id']);

    if ($update->execute()) {
        echo "TIME OUT RECORDED for " . htmlspecialchars($student['name']);
    } else {
        echo "SCAN FAILED";
    }

    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AttendX QR Scanner</title>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0f1117;
            --panel: #1a1d26;
            --border: #2a2f3d;
            --maroon: #800000;
            --text: #ffffff;
            --success: #00c853;
            --error: #ff1744;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'DM Sans', sans-serif;
        }

        body {
            background: var(--bg);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .scanner-shell {
            width: 100%;
            max-width: 700px;
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
        }

        .scanner-title {
            text-align: center;
            margin-bottom: 25px;
        }

        .scanner-title h1 {
            color: var(--maroon);
            font-size: 38px;
            margin-bottom: 10px;
        }

        .scanner-title p {
            color: #b0b3b8;
        }

        .event-select {
            width: 100%;
            padding: 14px;
            margin-bottom: 20px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #222734;
            color: white;
            font-size: 15px;
            outline: none;
        }

        #reader {
            width: 100%;
            overflow: hidden;
            border-radius: 15px;
            border: 2px solid var(--border);
        }

        .status-feedback-node {
            margin-top: 20px;
            background: #222734;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .status-feedback-node.success {
            background: rgba(0,200,83,0.15);
            color: var(--success);
            border: 1px solid var(--success);
        }

        .status-feedback-node.error {
            background: rgba(255,23,68,0.15);
            color: var(--error);
            border: 1px solid var(--error);
        }
    </style>
</head>
<body>

<div class="scanner-shell">

    <div class="scanner-title">
        <h1>AttendX Scanner</h1>
        <p>Select an event before scanning QR codes</p>
    </div>

    <select id="eventSelect" class="event-select">
        <option value="">Select Event</option>
        <?php
        $events = $conn->query("
            SELECT *
            FROM event
            ORDER BY event_date DESC
        ");
        while ($event = $events->fetch_assoc()): ?>
            <option value="<?= $event['event_id'] ?>">
                <?= htmlspecialchars($event['event_name']) ?> - <?= htmlspecialchars($event['event_date']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <div id="reader"></div>

    <div id="result" class="status-feedback-node">
        SYSTEM ARMED: AWAITING INPUT
    </div>

</div>

<script>
let scanning = true;

function onScanSuccess(decodedText) {
    if (!scanning) return;
    scanning = false;

    const resultNode = document.getElementById("result");
    resultNode.className = "status-feedback-node";
    resultNode.innerText = "PROCESSING QR...";

    let parsedStudentValue = null;

    try {
        const selectedEvent = document.getElementById("eventSelect").value;

        if (!selectedEvent) {
            resultNode.className = "status-feedback-node error";
            resultNode.innerText = "SELECT EVENT FIRST";
            scanning = true;
            return;
        }

        // Properly parse out the student string identification tokens
        if (decodedText.startsWith("STU-")) {
            let parts = decodedText.split("-");
            if (parts.length >= 2) {
                parsedStudentValue = parts[1]; // Extracts the pure student_number string
            }
        } else if (!isNaN(decodedText)) {
            parsedStudentValue = decodedText;
        }

        if (!parsedStudentValue) {
            throw new Error("INVALID QR FORMAT");
        }

        let formData = new FormData();
        formData.append("student_id", parsedStudentValue); // Transmits student_number to backend controller
        formData.append("event_id", selectedEvent);

        fetch("scanner.php", {
            method: "POST",
            body: formData
        })
        .then(res => res.text())
        .then(data => {
            if (data.includes("TIME IN RECORDED") || data.includes("TIME OUT RECORDED")) {
                resultNode.className = "status-feedback-node success";
            } else {
                resultNode.className = "status-feedback-node error";
            }

            resultNode.innerText = data;

            setTimeout(() => {
                resultNode.className = "status-feedback-node";
                resultNode.innerText = "SYSTEM ARMED: AWAITING INPUT";
                scanning = true;
            }, 3000);
        })
        .catch(() => {
            resultNode.className = "status-feedback-node error";
            resultNode.innerText = "SERVER CONNECTION ERROR";
            scanning = true;
        });

    } catch(err) {
        resultNode.className = "status-feedback-node error";
        resultNode.innerText = err.message;
        scanning = true;
    }
}

const scanner = new Html5Qrcode("reader");
scanner.start(
    { facingMode: "environment" },
    { fps: 20, qrbox: 250 },
    onScanSuccess
).catch(() => {
    document.getElementById("result").innerText = "CAMERA ACCESS FAILED";
});
</script>

</body>
</html>