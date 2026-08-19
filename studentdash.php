<?php
include 'db_connect.php';
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['name']);
    $new_contact_email = trim($_POST['email']);
    $new_password = trim($_POST['password']);

    try {
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update = $conn->prepare("UPDATE student SET name = ?, contact_email = ?, password = ? WHERE student_id = ?");
            $update->bind_param("sssi", $new_name, $new_contact_email, $hashed_password, $student_id);
        } else {
            $update = $conn->prepare("UPDATE student SET name = ?, contact_email = ? WHERE student_id = ?");
            $update->bind_param("ssi", $new_name, $new_contact_email, $student_id);
        }

        if ($update->execute()) {
            $success = "Profile updated successfully!";
        } else {
            $error = "Failed to update profile.";
        }
        $update->close();
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// RESTORED QUERY STRUCT: Grabbing course name and parent department names directly
$stmt = $conn->prepare("
    SELECT s.*, c.department_name AS course_name, p.department_name AS department_name 
    FROM student s 
    LEFT JOIN department c ON s.course_id = c.department_id 
    LEFT JOIN department p ON c.parent_id = p.department_id
    WHERE s.student_id = ?
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

$student_name = $student['name'];
$student_number = $student['student_number'];
$student_email = $student['contact_email'] ?? '';
$student_course = $student['course_name'] ?? 'General Program';
$student_section = $student['section'] ?? 'Unassigned';
$student_year = $student['year_level'] ?? '1';
$qr_code = $student['qr_code'] ?? ("STU-" . $student_number);

$att_stmt = $conn->prepare("SELECT a.*, e.event_name FROM attendance a LEFT JOIN event e ON a.event_id = e.event_id WHERE a.student_id = ? ORDER BY a.attendance_date DESC");
$att_stmt->bind_param("i", $student_id);
$att_stmt->execute();
$attendance_result = $att_stmt->get_result();

$attended = $attendance_result->num_rows;
?>
<!DOCTYPE html>
<html lang="en" data-dark-mode="false">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Terminal — AttendX</title>
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs/qrcode.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f0f2f5; --panel: #ffffff; --text: #1c1e21; --subtext: #606770; --maroon: #800000; --border: #e4e6eb;
        }
        [data-dark-mode="true"] {
            --bg: #18191a; --panel: #242526; --text: #e4e6eb; --subtext: #b0b3b8; --border: #3a3b3c;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DM Sans', sans-serif; }
        body { background: var(--bg); color: var(--text); padding: 30px; display: flex; justify-content: center; }
        .dashboard-container { width: 100%; max-width: 1000px; display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }
        .card { background: var(--panel); border: 1px solid var(--border); padding: 24px; border-radius: 12px; }
        .qr-section { display: flex; flex-direction: column; align-items: center; text-align: center; }
        #qrcode { margin: 20px 0; padding: 10px; background: #fff; border-radius: 8px; }
        .btn { padding: 10px 20px; background: var(--maroon); color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; text-decoration: none; display: inline-block; }
        .table-container { margin-top: 20px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 12px; border-bottom: 1px solid var(--border); }
        th { color: var(--subtext); font-weight: 500; }
        .badge { padding: 4px 8px; border-radius: 20px; font-size: 12px; font-weight: 700; background: #e4e6eb; color: var(--text); }
        .header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; grid-column: 1 / -1; }
        .alert { padding: 12px; margin-bottom: 15px; border-radius: 6px; font-size: 14px; }
        .alert.success { background: #e2f9e1; color: #1e7e34; }
        .alert.error { background: #fff0f0; color: #d93025; }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="header-row">
        <div>
            <h2>Welcome, <?php echo htmlspecialchars($student_name); ?></h2>
            <p style="color:var(--subtext); font-size:14px; margin-top:4px;"><?php echo htmlspecialchars($student_course); ?> — Year <?php echo htmlspecialchars($student_year); ?>, Section <?php echo htmlspecialchars($student_section); ?></p>
        </div>
        <button class="btn" onclick="toggleTheme()">Toggle Theme</button>
    </div>
    
    <div class="card qr-section">
        <h3>Your Access Token</h3>
        <p style="color: var(--subtext); font-size: 13px;">Present this to the gate terminal camera scanner</p>
        <div id="qrcode"></div>
        <p style="font-weight:700; margin-bottom:15px;"><?php echo htmlspecialchars($student_number); ?></p>
        <button class="btn" onclick="downloadQR()">Download QR</button>
    </div>

    <div class="card">
        <h3>Profile Management & History</h3>
        <?php if($success): ?><div class="alert success"><?php echo $success; ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert error"><?php echo $error; ?></div><?php endif; ?>
        
        <form method="POST" style="margin-bottom:30px; margin-top:15px;">
            <input type="hidden" name="update_profile" value="1">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:15px;">
                <input type="text" name="name" class="btn" style="background:var(--bg); color:var(--text); text-align:left; border:1px solid var(--border);" value="<?php echo htmlspecialchars($student_name); ?>" required>
                <input type="email" name="email" class="btn" style="background:var(--bg); color:var(--text); text-align:left; border:1px solid var(--border);" value="<?php echo htmlspecialchars($student_email); ?>" placeholder="Email Address">
            </div>
            <div style="margin-bottom:15px;">
                <input type="password" name="password" class="btn" style="background:var(--bg); color:var(--text); text-align:left; border:1px solid var(--border); width:100%;" placeholder="Leave blank to retain current password">
            </div>
            <button type="submit" class="btn">Update Profile Details</button>
        </form>

        <h4>Attendance Overview Summary (Total: <?php echo $attended; ?> logs)</h4>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Event Log</th>
                        <th>Date</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Status Badge</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $attendance_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['event_name'] ?? 'General Event'); ?></td>
                        <td><?php echo htmlspecialchars($row['attendance_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['time_in'] ?? '--:--:--'); ?></td>
                        <td><?php echo htmlspecialchars($row['time_out'] ?? '--:--:--'); ?></td>
                        <td><span class="badge"><?php echo htmlspecialchars($row['status']); ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const qrValue = "<?php echo $qr_code; ?>";
new QRCode(document.getElementById("qrcode"), { text: qrValue, width: 180, height: 180 });

function downloadQR() {
    const img = document.querySelector("#qrcode img");
    if (img) {
        const a = document.createElement("a");
        a.href = img.src;
        a.download = "AttendX_Token.png";
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
}

function toggleTheme() {
    const el = document.documentElement;
    const current = el.getAttribute("data-dark-mode") === "true";
    el.setAttribute("data-dark-mode", !current);
}
</script>
</body>
</html>