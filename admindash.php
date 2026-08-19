<?php
include 'db_connect.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

/* ==============================================
   AJAX HANDLER — returns JSON for all CRUD ops
============================================== */
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'] ?? '';

    /* ---------- STUDENTS ---------- */
    if ($action === 'get_students') {
        $dept   = $_GET['dept'] ?? '';
        $section = $_GET['section'] ?? '';
        $sql = "
            SELECT s.student_id, s.student_number, s.name,
                   s.contact_email, c.course, c.section, c.year_level, c.class_id,
                   d.department_name
            FROM student s
            LEFT JOIN class c ON s.class_id = c.class_id
            LEFT JOIN department d ON c.department_id = d.department_id
            WHERE 1=1
        ";
        $params = []; $types = '';
        if ($dept) { $sql .= " AND d.department_id=?"; $params[] = $dept; $types .= 'i'; }
        if ($section) { $sql .= " AND c.class_id=?"; $params[] = $section; $types .= 'i'; }
        $sql .= " ORDER BY s.name ASC";
        $stmt = $conn->prepare($sql);
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if ($action === 'add_student') {
        $d = json_decode(file_get_contents('php://input'), true);
        $pw = password_hash($d['password'], PASSWORD_DEFAULT);
        $qr = 'STU-' . $d['student_number'];
        $stmt = $conn->prepare("INSERT INTO student (student_number,name,contact_email,password,class_id,qr_code) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssis", $d['student_number'], $d['name'], $d['email'], $pw, $d['class_id'], $qr);
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'update_student') {
        $d = json_decode(file_get_contents('php://input'), true);
        if (!empty($d['password'])) {
            $pw = password_hash($d['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE student SET name=?,contact_email=?,class_id=?,password=? WHERE student_id=?");
            $stmt->bind_param("ssisi", $d['name'], $d['email'], $d['class_id'], $pw, $d['student_id']);
        } else {
            $stmt = $conn->prepare("UPDATE student SET name=?,contact_email=?,class_id=? WHERE student_id=?");
            $stmt->bind_param("ssii", $d['name'], $d['email'], $d['class_id'], $d['student_id']);
        }
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'delete_student') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("DELETE FROM student WHERE student_id=?");
        $stmt->bind_param("i", $d['student_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    /* ---------- CLASSES ---------- */
    if ($action === 'get_classes') {
        $dept = $_GET['dept'] ?? '';
        $sql = "
            SELECT c.class_id, c.course, c.section, c.year_level,
                   d.department_name, d.department_id
            FROM class c
            LEFT JOIN department d ON c.department_id = d.department_id
            WHERE 1=1
        ";
        $params = []; $types = '';
        if ($dept) { $sql .= " AND d.department_id=?"; $params[] = $dept; $types .= 'i'; }
        $sql .= " ORDER BY d.department_name, c.course, c.section";
        $stmt = $conn->prepare($sql);
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if ($action === 'add_class') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("INSERT INTO class (course, section, year_level, department_id) VALUES (?,?,?,?)");
        $stmt->bind_param("ssii", $d['course'], $d['section'], $d['year_level'], $d['department_id']);
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'update_class') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("UPDATE class SET course=?,section=?,year_level=?,department_id=? WHERE class_id=?");
        $stmt->bind_param("ssiii", $d['course'], $d['section'], $d['year_level'], $d['department_id'], $d['class_id']);
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'delete_class') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("DELETE FROM class WHERE class_id=?");
        $stmt->bind_param("i", $d['class_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    /* ---------- DEPARTMENTS ---------- */
    if ($action === 'get_departments') {
        $result = $conn->query("SELECT * FROM department ORDER BY department_name");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if ($action === 'add_department') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("INSERT INTO department (department_name) VALUES (?)");
        $stmt->bind_param("s", $d['department_name']);
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'update_department') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("UPDATE department SET department_name=? WHERE department_id=?");
        $stmt->bind_param("si", $d['department_name'], $d['department_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    if ($action === 'delete_department') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("DELETE FROM department WHERE department_id=?");
        $stmt->bind_param("i", $d['department_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    /* ---------- EVENTS ---------- */
    if ($action === 'get_events') {
        $result = $conn->query("SELECT * FROM event ORDER BY event_date DESC");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if ($action === 'add_event') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("INSERT INTO event (event_name, location, event_date) VALUES (?,?,?)");
        $stmt->bind_param("sss", $d['event_name'], $d['location'], $d['event_date']);
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'update_event') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("UPDATE event SET event_name=?,location=?,event_date=? WHERE event_id=?");
        $stmt->bind_param("sssi", $d['event_name'], $d['location'], $d['event_date'], $d['event_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    if ($action === 'delete_event') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("DELETE FROM event WHERE event_id=?");
        $stmt->bind_param("i", $d['event_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    /* ---------- EVENT ATTENDANCE ---------- */
    if ($action === 'get_event_attendance') {
        $event_id = $_GET['event_id'] ?? 0;
        $sql = "
            SELECT
                a.attendance_id, a.attendance_date, a.time_in, a.time_out,
                a.status,
                s.name AS student_name, s.student_number,
                c.course, c.section,
                d.department_name,
                adm.username AS recorded_by
            FROM attendance a
            JOIN student s ON a.student_id = s.student_id
            LEFT JOIN class c ON s.class_id = c.class_id
            LEFT JOIN department d ON c.department_id = d.department_id
            LEFT JOIN admin adm ON a.admin_id = adm.admin_id
            WHERE a.event_id = ?
            ORDER BY c.section, s.name
        ";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $event_id);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if ($action === 'update_attendance') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("UPDATE attendance SET status=?,time_in=?,time_out=? WHERE attendance_id=?");
        $stmt->bind_param("sssi", $d['status'], $d['time_in'], $d['time_out'], $d['attendance_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    if ($action === 'delete_attendance') {
        $d = json_decode(file_get_contents('php://input'), true);
        $stmt = $conn->prepare("DELETE FROM attendance WHERE attendance_id=?");
        $stmt->bind_param("i", $d['attendance_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    /* ---------- ADMINS ---------- */
    if ($action === 'get_admins') {
        $result = $conn->query("SELECT admin_id, username, email FROM admin ORDER BY username");
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
        exit;
    }

    if ($action === 'add_admin') {
        $d = json_decode(file_get_contents('php://input'), true);
        $pw = password_hash($d['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admin (username, email, password) VALUES (?,?,?)");
        $stmt->bind_param("sss", $d['username'], $d['email'], $pw);
        echo json_encode(['ok' => $stmt->execute(), 'error' => $conn->error]);
        exit;
    }

    if ($action === 'update_admin') {
        $d = json_decode(file_get_contents('php://input'), true);
        if (!empty($d['password'])) {
            $pw = password_hash($d['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin SET username=?,email=?,password=? WHERE admin_id=?");
            $stmt->bind_param("sssi", $d['username'], $d['email'], $pw, $d['admin_id']);
        } else {
            $stmt = $conn->prepare("UPDATE admin SET username=?,email=? WHERE admin_id=?");
            $stmt->bind_param("ssi", $d['username'], $d['email'], $d['admin_id']);
        }
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    if ($action === 'delete_admin') {
        $d = json_decode(file_get_contents('php://input'), true);
        if ($d['admin_id'] == $admin_id) { echo json_encode(['ok'=>false,'error'=>'Cannot delete yourself']); exit; }
        $stmt = $conn->prepare("DELETE FROM admin WHERE admin_id=?");
        $stmt->bind_param("i", $d['admin_id']);
        echo json_encode(['ok' => $stmt->execute()]);
        exit;
    }

    echo json_encode(['error' => 'Unknown action']);
    exit;
}

/* ==============================================
   DASHBOARD DATA
============================================== */
$event_sql = "SELECT * FROM event ORDER BY event_date DESC LIMIT 1";
$event = $conn->query($event_sql)->fetch_assoc();

$registered = $conn->query("SELECT COUNT(*) AS total FROM student")->fetch_assoc()['total'];
$present    = $conn->query("SELECT COUNT(*) AS total FROM attendance WHERE status='Present' OR status='Completed'")->fetch_assoc()['total'];
$absent     = $registered - $present;

$scan_result = $conn->query("
    SELECT s.name, a.time_in, a.status
    FROM attendance a
    JOIN student s ON a.student_id = s.student_id
    ORDER BY a.attendance_id DESC
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — AttendX</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<style>
:root {
  --bg-light: #f0f2f5;
  --panel-light: #ffffff;
  --text-light: #1c1e21;
  --subtext-light: #606770;
  --maroon: #800000;
  --border-light: #e4e6eb;
  --sidebar-w: 260px;
  --bg: var(--bg-light);
  --panel: var(--panel-light);
  --text: var(--text-light);
  --subtext: var(--subtext-light);
  --border: var(--border-light);
}
[data-dark-mode="true"] {
  --bg: #18191a; --panel: #242526;
  --text: #e4e6eb; --subtext: #b0b3b8; --border: #3a3b3c;
}
* { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DM Sans', sans-serif; }
body { background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

/* SIDEBAR */
.sidebar { width: var(--sidebar-w); background: var(--panel); border-right: 1px solid var(--border); display: flex; flex-direction: column; position: fixed; top: 0; bottom: 0; left: 0; overflow-y: auto; }
.sidebar-header { padding: 24px 16px; font-size: 24px; font-weight: 700; color: var(--maroon); border-bottom: 1px solid var(--border); }
.sidebar-menu { padding: 16px 8px; flex: 1; }
.menu-item { display: flex; align-items: center; gap: 12px; padding: 12px; border-radius: 8px; color: var(--text); text-decoration: none; font-weight: 500; margin-bottom: 4px; cursor: pointer; border: none; background: none; width: 100%; text-align: left; font-size: 14px; }
.menu-item:hover, .menu-item.active { background: rgba(128,0,0,0.08); color: var(--maroon); }
.menu-item a { color: inherit; text-decoration: none; display: block; width: 100%; }

/* MAIN */
.main-shell { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
.topbar { height: 56px; background: var(--panel); border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; padding: 0 24px; position: sticky; top: 0; z-index: 500; }

/* PAGES */
.page { display: none; padding: 32px; max-width: 1300px; margin: 0 auto; width: 100%; flex-direction: column; gap: 32px; }
.page.active { display: flex; }

/* STATS */
.stats-matrix { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.metric-card { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; padding: 24px; }
.metric-card h3 { font-size: 14px; color: var(--subtext); }
.metric-card h1 { font-size: 36px; color: var(--maroon); }

/* CONTENT ROW */
.content-row { display: grid; grid-template-columns: 1fr 400px; gap: 32px; }
.data-panel { background: var(--panel); border: 1px solid var(--border); border-radius: 8px; padding: 24px; }
.panel-title { font-size: 18px; font-weight: 700; margin-bottom: 16px; }

/* TABLE */
.modern-table-container { overflow-x: auto; border: 1px solid var(--border); border-radius: 8px; }
.modern-table { width: 100%; border-collapse: collapse; }
.modern-table th { background: var(--bg); padding: 12px; font-size: 13px; color: var(--subtext); text-align: left; }
.modern-table td { padding: 12px; border-top: 1px solid var(--border); font-size: 14px; }
.modern-table tr:hover td { background: rgba(128,0,0,0.03); }

/* BADGES */
.badge { padding: 4px 8px; border-radius: 12px; font-size: 12px; }
.badge-present { background: #e3fcef; color: #006644; }
.badge-absent { background: #ffebe6; color: #bf2600; }

/* BUTTONS */
.action-btn-ctrl { background: none; border: none; font-size: 18px; cursor: pointer; }
.btn-primary { background: var(--maroon); color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: 500; }
.btn-sm { padding: 4px 10px; font-size: 12px; border-radius: 4px; cursor: pointer; border: none; }
.btn-edit { background: rgba(128,0,0,0.1); color: var(--maroon); }
.btn-delete { background: rgba(255,23,68,0.1); color: #ff1744; }
.btn-view { background: rgba(0,100,200,0.1); color: #0064c8; }

/* EXPORT BUTTONS */
.btn-excel { background: #1d6f42; }
.btn-print { background: #4b5563; }

/* TOOLBAR */
.page-toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
.filter-row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.filter-select { padding: 8px 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--panel); color: var(--text); font-size: 14px; }

/* SECTION GROUP */
.section-group { margin-bottom: 24px; }
.section-label { font-size: 15px; font-weight: 700; color: var(--maroon); margin-bottom: 10px; padding: 8px 12px; background: rgba(128,0,0,0.06); border-radius: 6px; border-left: 3px solid var(--maroon); }

/* MODAL */
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center; }
.modal-overlay.open { display: flex; }
.modal-box { background: var(--panel); border-radius: 12px; padding: 28px; width: 100%; max-width: 480px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
.modal-title { font-size: 18px; font-weight: 700; margin-bottom: 20px; color: var(--maroon); }
.modal-field { margin-bottom: 14px; }
.modal-field label { display: block; font-size: 13px; color: var(--subtext); margin-bottom: 5px; }
.modal-field input, .modal-field select { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid var(--border); background: var(--bg); color: var(--text); font-size: 14px; }
.modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
.btn-cancel { background: var(--bg); color: var(--text); border: 1px solid var(--border); padding: 8px 16px; border-radius: 6px; cursor: pointer; }

/* ALERT */
.alert { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
.alert-success { background: rgba(0,200,83,0.12); color: #00a844; border: 1px solid #00c853; }
.alert-error { background: rgba(255,23,68,0.12); color: #d0001c; border: 1px solid #ff1744; }
</style>
</head>
<body>

<div class="sidebar">
  <div class="sidebar-header">AttendX Admin</div>
  <div class="sidebar-menu">
    <button class="menu-item active" onclick="showPage('dashboard', this)">📊 Dashboard</button>
    <button class="menu-item" onclick="showPage('students', this)">🎓 Students</button>
    <button class="menu-item" onclick="showPage('classes', this)">🏫 Classes</button>
    <button class="menu-item" onclick="showPage('departments', this)">🏢 Departments</button>
    <button class="menu-item" onclick="showPage('events', this)">📅 Events</button>
    <button class="menu-item" onclick="showPage('admins', this)">🔐 Admins</button>
    <button class="menu-item" onclick="location.href='scanner.php'">📷 Scanner</button>
    <button class="menu-item" onclick="location.href='logout.php'">🚪 Logout</button>
  </div>
</div>

<div class="main-shell">

  <div class="topbar">
    <div style="font-weight:600;" id="topbar-title">Operations Control Tower</div>
    <button class="action-btn-ctrl" onclick="toggleTheme()">🌓</button>
  </div>

  <div class="page active" id="page-dashboard">

    <div class="stats-matrix">
      <div class="metric-card">
        <h3>Enrolled Population</h3>
        <h1><?php echo $registered; ?></h1>
      </div>
      <div class="metric-card">
        <h3>Present Captures</h3>
        <h1><?php echo $present; ?></h1>
      </div>
      <div class="metric-card">
        <h3>Absent / Unverified</h3>
        <h1><?php echo $absent; ?></h1>
      </div>
    </div>

    <div class="content-row">
      <div class="data-panel">
        <div class="panel-title">Real-Time Access Log</div>
        <div id="log-container" class="modern-table-container">
          <table class="modern-table">
            <thead><tr><th>Name</th><th>Time</th><th>Status</th></tr></thead>
            <tbody>
              <?php while($row = $scan_result->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['time_in']); ?></td>
                <td>
                  <span class="badge <?php echo (strtolower($row['status'])=='present'||strtolower($row['status'])=='completed')?'badge-present':'badge-absent'; ?>">
                    <?php echo htmlspecialchars($row['status']); ?>
                  </span>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="data-panel">
        <div class="panel-title">Latest Event</div>
        <?php if($event): ?>
          <p><b><?php echo htmlspecialchars($event['event_name']); ?></b></p>
          <p style="margin-top:6px;color:var(--subtext);"><?php echo htmlspecialchars($event['location']); ?></p>
          <p style="margin-top:4px;color:var(--subtext);"><?php echo htmlspecialchars($event['event_date']); ?></p>
        <?php else: ?>
          <p>No event found.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="page" id="page-students">
    <div class="page-toolbar">
      <div class="panel-title">Students</div>
      <div class="filter-row">
        <button class="btn-primary btn-excel" onclick="exportTableToCSV('students-data-table', 'Student_Directory.csv')">📥 Excel</button>
        <button class="btn-primary btn-print" onclick="printTable('students-data-table')">🖨️ Print</button>
        
        <select class="filter-select" id="student-dept-filter" onchange="loadStudentSections()">
          <option value="">All Departments</option>
        </select>
        <select class="filter-select" id="student-section-filter" onchange="loadStudents()">
          <option value="">All Classes & Sections</option>
        </select>
        <button class="btn-primary" onclick="openStudentModal(null)">+ Add Student</button>
      </div>
    </div>
    <div id="student-alert"></div>
    <div class="data-panel">
      <div class="modern-table-container">
        <table class="modern-table" id="students-data-table">
          <thead>
            <tr>
              <th>Student No.</th><th>Name</th><th>Email</th>
              <th>Course</th><th>Year Level</th><th>Section</th><th>Department</th><th class="action-col">Actions</th>
            </tr>
          </thead>
          <tbody id="students-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="page" id="page-classes">
    <div class="page-toolbar">
      <div class="panel-title">Classes</div>
      <div class="filter-row">
        <select class="filter-select" id="class-dept-filter" onchange="loadClasses()">
          <option value="">All Departments</option>
        </select>
        <button class="btn-primary" onclick="openModal('class', null)">+ Add Class</button>
      </div>
    </div>
    <div id="class-alert"></div>
    <div id="classes-container"></div>
    
    <div id="class-students-section" style="display:none; margin-top: 32px;">
      <div class="page-toolbar">
        <div class="panel-title" id="class-students-title">Class Students</div>
        <button class="btn-primary" onclick="openStudentModal(null, currentViewClassId)">+ Add Student to Class</button>
      </div>
      <div class="data-panel">
        <div class="modern-table-container">
          <table class="modern-table">
            <thead>
              <tr>
                <th>Student No.</th><th>Name</th><th>Email</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="class-students-tbody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="page" id="page-departments">
    <div class="page-toolbar">
      <div class="panel-title">Departments</div>
      <button class="btn-primary" onclick="openModal('department', null)">+ Add Department</button>
    </div>
    <div id="dept-alert"></div>
    <div class="data-panel">
      <div class="modern-table-container">
        <table class="modern-table">
          <thead><tr><th>Department Name</th><th>Actions</th></tr></thead>
          <tbody id="departments-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="page" id="page-events">
    <div class="page-toolbar">
      <div class="panel-title">Events</div>
      <button class="btn-primary" onclick="openModal('event', null)">+ Add Event</button>
    </div>
    <div id="event-alert"></div>
    <div class="data-panel">
      <div class="modern-table-container">
        <table class="modern-table">
          <thead>
            <tr><th>Event Name</th><th>Location</th><th>Date</th><th>Actions</th></tr>
          </thead>
          <tbody id="events-tbody"></tbody>
        </table>
      </div>
    </div>

    <div id="event-attendance-section" style="display:none;">
      <div class="page-toolbar">
        <div class="panel-title" id="attendance-event-title">Attendance</div>
      </div>
      <div id="attendance-alert"></div>
      <div id="attendance-by-section"></div>
    </div>
  </div>

  <div class="page" id="page-admins">
    <div class="page-toolbar">
      <div class="panel-title">Administrators</div>
      <button class="btn-primary" onclick="openModal('admin', null)">+ Add Admin</button>
    </div>
    <div id="admin-alert"></div>
    <div class="data-panel">
      <div class="modern-table-container">
        <table class="modern-table">
          <thead><tr><th>Username</th><th>Email</th><th>Actions</th></tr></thead>
          <tbody id="admins-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

</div><div class="modal-overlay" id="modal-student">
  <div class="modal-box">
    <div class="modal-title" id="student-modal-title">Add Student</div>
    <input type="hidden" id="student-id">
    <div class="modal-field"><label>Student Number</label><input type="text" id="student-number"></div>
    <div class="modal-field"><label>Full Name</label><input type="text" id="student-name"></div>
    <div class="modal-field"><label>Email</label><input type="email" id="student-email"></div>
    <div class="modal-field"><label>Class / Section</label>
      <select id="student-class"></select>
    </div>
    <div class="modal-field"><label>Password <small>(leave blank to keep)</small></label><input type="password" id="student-password"></div>
    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeModal('student')">Cancel</button>
      <button class="btn-primary" onclick="saveStudent()">Save</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-class">
  <div class="modal-box">
    <div class="modal-title" id="class-modal-title">Add Class</div>
    <input type="hidden" id="class-id">
    <div class="modal-field"><label>Course</label><input type="text" id="class-course"></div>
    <div class="modal-field"><label>Section</label><input type="text" id="class-section"></div>
    <div class="modal-field"><label>Year Level</label><input type="number" id="class-year" min="1" max="6"></div>
    <div class="modal-field"><label>Department</label><select id="class-dept-select"></select></div>
    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeModal('class')">Cancel</button>
      <button class="btn-primary" onclick="saveClass()">Save</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-department">
  <div class="modal-box">
    <div class="modal-title" id="dept-modal-title">Add Department</div>
    <input type="hidden" id="dept-id">
    <div class="modal-field"><label>Department Name</label><input type="text" id="dept-name"></div>
    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeModal('department')">Cancel</button>
      <button class="btn-primary" onclick="saveDepartment()">Save</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-event">
  <div class="modal-box">
    <div class="modal-title" id="event-modal-title">Add Event</div>
    <input type="hidden" id="event-id">
    <div class="modal-field"><label>Event Name</label><input type="text" id="event-name"></div>
    <div class="modal-field"><label>Location</label><input type="text" id="event-location"></div>
    <div class="modal-field"><label>Date</label><input type="date" id="event-date"></div>
    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeModal('event')">Cancel</button>
      <button class="btn-primary" onclick="saveEvent()">Save</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-attendance">
  <div class="modal-box">
    <div class="modal-title">Edit Attendance</div>
    <input type="hidden" id="att-id">
    <div class="modal-field"><label>Status</label>
      <select id="att-status">
        <option value="Present">Present</option>
        <option value="Absent">Absent</option>
        <option value="Completed">Completed</option>
      </select>
    </div>
    <div class="modal-field"><label>Time In</label><input type="time" id="att-timein"></div>
    <div class="modal-field"><label>Time Out</label><input type="time" id="att-timeout"></div>
    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeModal('attendance')">Cancel</button>
      <button class="btn-primary" onclick="saveAttendance()">Save</button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="modal-admin">
  <div class="modal-box">
    <div class="modal-title" id="admin-modal-title">Add Admin</div>
    <input type="hidden" id="admin-id">
    <div class="modal-field"><label>Username</label><input type="text" id="admin-username"></div>
    <div class="modal-field"><label>Email</label><input type="email" id="admin-email"></div>
    <div class="modal-field"><label>Password <small>(leave blank to keep)</small></label><input type="password" id="admin-password"></div>
    <div class="modal-actions">
      <button class="btn-cancel" onclick="closeModal('admin')">Cancel</button>
      <button class="btn-primary" onclick="saveAdmin()">Save</button>
    </div>
  </div>
</div>

<script>

/* ---- NAVIGATION ---- */
function showPage(name, btn) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.menu-item').forEach(m => m.classList.remove('active'));
  document.getElementById('page-' + name).classList.add('active');
  btn.classList.add('active');
  const titles = {
    dashboard: 'Operations Control Tower',
    students: 'Student Management',
    classes: 'Class Management',
    departments: 'Department Management',
    events: 'Event Management',
    admins: 'Admin Management'
  };
  document.getElementById('topbar-title').textContent = titles[name] || '';

  if (name === 'students') { loadDeptFilters(); loadStudents(); }
  if (name === 'classes')  { loadDeptFilters(); loadClasses(); }
  if (name === 'departments') loadDepartments();
  if (name === 'events')   loadEvents();
  if (name === 'admins')   loadAdmins();
}

/* ---- THEME ---- */
function toggleTheme() {
  const cur = document.documentElement.getAttribute('data-dark-mode');
  const next = cur === 'true' ? 'false' : 'true';
  document.documentElement.setAttribute('data-dark-mode', next);
  localStorage.setItem('attendx-dark', next);
}
if (localStorage.getItem('attendx-dark') === 'true') {
  document.documentElement.setAttribute('data-dark-mode', 'true');
}

/* ---- MODAL HELPERS ---- */
function openModal(type, data) {
  document.getElementById('modal-' + type).classList.add('open');
  if (type === 'class')   prefillClassModal(data);
  if (type === 'department') prefillDeptModal(data);
  if (type === 'event')   prefillEventModal(data);
  if (type === 'attendance') prefillAttModal(data);
  if (type === 'admin')   prefillAdminModal(data);
}
function closeModal(type) {
  document.getElementById('modal-' + type).classList.remove('open');
}

/* ---- ALERT ---- */
function showAlert(id, msg, type) {
  const el = document.getElementById(id);
  el.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
  setTimeout(() => el.innerHTML = '', 3000);
}

/* ============================================================
   DEPARTMENTS
============================================================ */
let allDepts = [];

async function loadDepartments() {
  const res = await fetch('?ajax=1&action=get_departments');
  allDepts = await res.json();
  const tb = document.getElementById('departments-tbody');
  tb.innerHTML = allDepts.map(d => `
    <tr>
      <td>${esc(d.department_name)}</td>
      <td>
        <button class="btn-sm btn-edit" onclick='openModal("department", ${JSON.stringify(d)})'>Edit</button>
        <button class="btn-sm btn-delete" onclick="deleteDepartment(${d.department_id})">Delete</button>
      </td>
    </tr>
  `).join('');
}

function prefillDeptModal(d) {
  document.getElementById('dept-modal-title').textContent = d ? 'Edit Department' : 'Add Department';
  document.getElementById('dept-id').value = d ? d.department_id : '';
  document.getElementById('dept-name').value = d ? d.department_name : '';
}

async function saveDepartment() {
  const id = document.getElementById('dept-id').value;
  const name = document.getElementById('dept-name').value.trim();
  if (!name) return;
  const action = id ? 'update_department' : 'add_department';
  const body = id ? { department_id: id, department_name: name } : { department_name: name };
  const res = await fetch('?ajax=1&action=' + action, { method:'POST', body: JSON.stringify(body) });
  const data = await res.json();
  if (data.ok) { closeModal('department'); loadDepartments(); showAlert('dept-alert','Saved successfully','success'); }
  else showAlert('dept-alert', data.error || 'Error', 'error');
}

async function deleteDepartment(id) {
  if (!confirm('Delete this department?')) return;
  const res = await fetch('?ajax=1&action=delete_department', { method:'POST', body: JSON.stringify({ department_id: id }) });
  const data = await res.json();
  if (data.ok) { loadDepartments(); showAlert('dept-alert','Deleted','success'); }
}

/* ============================================================
   DEPT FILTER LOADER (shared)
============================================================ */
async function loadDeptFilters() {
  if (!allDepts.length) {
    const res = await fetch('?ajax=1&action=get_departments');
    allDepts = await res.json();
  }
  const opts = `<option value="">All Departments</option>` + allDepts.map(d =>
    `<option value="${d.department_id}">${esc(d.department_name)}</option>`
  ).join('');

  const sf = document.getElementById('student-dept-filter');
  const cf = document.getElementById('class-dept-filter');
  const cd = document.getElementById('class-dept-select');

  if (sf) sf.innerHTML = opts;
  if (cf) cf.innerHTML = opts;
  if (cd) cd.innerHTML = allDepts.map(d =>
    `<option value="${d.department_id}">${esc(d.department_name)}</option>`
  ).join('');
}

/* ============================================================
   CLASSES
============================================================ */
// Tracks which class students are currently being viewed
let currentViewClassId = null;
let currentViewClassTitle = '';

async function loadClasses() {
  const dept = document.getElementById('class-dept-filter').value;
  const res = await fetch(`?ajax=1&action=get_classes&dept=${dept}`);
  const classes = await res.json();

  document.getElementById('class-students-section').style.display = 'none';

  // Group by department
  const groups = {};
  classes.forEach(c => {
    const key = c.department_name || 'No Department';
    if (!groups[key]) groups[key] = [];
    groups[key].push(c);
  });

  const container = document.getElementById('classes-container');
  if (!classes.length) { container.innerHTML = '<div class="data-panel">No classes found.</div>'; return; }

  container.innerHTML = Object.entries(groups).map(([dept, rows]) => `
    <div class="section-group">
      <div class="section-label">🏢 ${esc(dept)}</div>
      <div class="data-panel">
        <div class="modern-table-container">
          <table class="modern-table">
            <thead><tr><th>Course</th><th>Section</th><th>Year Level</th><th>Actions</th></tr></thead>
            <tbody>
              ${rows.map(c => `
                <tr>
                  <td>${esc(c.course)}</td>
                  <td>${esc(c.section)}</td>
                  <td>${esc(c.year_level)}</td>
                  <td>
                    <button class="btn-sm btn-view" onclick="viewClassStudents(${c.class_id}, '${esc(c.course)} - Year ${esc(c.year_level)} - ${esc(c.section)}')">Students</button>
                    <button class="btn-sm btn-edit" onclick='openClassModal(${JSON.stringify(c)})'>Edit</button>
                    <button class="btn-sm btn-delete" onclick="deleteClass(${c.class_id})">Delete</button>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  `).join('');
}

function openClassModal(data) {
  loadDeptFilters().then(() => openModal('class', data));
}

function prefillClassModal(d) {
  document.getElementById('class-modal-title').textContent = d ? 'Edit Class' : 'Add Class';
  document.getElementById('class-id').value = d ? d.class_id : '';
  document.getElementById('class-course').value = d ? d.course : '';
  document.getElementById('class-section').value = d ? d.section : '';
  document.getElementById('class-year').value = d ? d.year_level : '';
  if (d) {
    const sel = document.getElementById('class-dept-select');
    [...sel.options].forEach(o => { if (o.value == d.department_id) o.selected = true; });
  }
}

async function saveClass() {
  const id = document.getElementById('class-id').value;
  const body = {
    class_id: id,
    course: document.getElementById('class-course').value.trim(),
    section: document.getElementById('class-section').value.trim(),
    year_level: document.getElementById('class-year').value,
    department_id: document.getElementById('class-dept-select').value
  };
  const action = id ? 'update_class' : 'add_class';
  const res = await fetch('?ajax=1&action=' + action, { method:'POST', body: JSON.stringify(body) });
  const data = await res.json();
  if (data.ok) { closeModal('class'); loadClasses(); showAlert('class-alert','Saved','success'); }
  else showAlert('class-alert', data.error || 'Error','error');
}

async function deleteClass(id) {
  if (!confirm('Delete this class?')) return;
  const res = await fetch('?ajax=1&action=delete_class', { method:'POST', body: JSON.stringify({ class_id: id }) });
  const data = await res.json();
  if (data.ok) { loadClasses(); showAlert('class-alert','Deleted','success'); }
}

/* ============================================================
   CLASS STUDENTS SUB-VIEW
============================================================ */
async function viewClassStudents(classId, title) {
  currentViewClassId = classId;
  currentViewClassTitle = title;
  
  document.getElementById('class-students-section').style.display = 'block';
  document.getElementById('class-students-title').textContent = `Students in ${title}`;
  const tb = document.getElementById('class-students-tbody');
  tb.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--subtext)">Loading...</td></tr>';
  
  document.getElementById('class-students-section').scrollIntoView({ behavior: 'smooth' });

  // Reusing the get_students ajax endpoint which handles section filtering beautifully
  const res = await fetch(`?ajax=1&action=get_students&section=${classId}`);
  const students = await res.json();

  if (!students.length) {
    tb.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--subtext)">No students registered in this class yet.</td></tr>';
    return;
  }

  tb.innerHTML = students.map(s => `
    <tr>
      <td>${esc(s.student_number)}</td>
      <td>${esc(s.name)}</td>
      <td>${esc(s.contact_email||'')}</td>
      <td class="action-col">
        <button class="btn-sm btn-edit" onclick='openStudentModal(${JSON.stringify(s)})'>Edit</button>
        <button class="btn-sm btn-delete" onclick="deleteStudent(${s.student_id})">Delete</button>
      </td>
    </tr>
  `).join('');
}


/* ============================================================
   STUDENTS
============================================================ */
async function loadStudentSections() {
  const dept = document.getElementById('student-dept-filter').value;
  const res = await fetch(`?ajax=1&action=get_classes&dept=${dept}`);
  const classes = await res.json();
  const sel = document.getElementById('student-section-filter');
  sel.innerHTML = '<option value="">All Classes & Sections</option>' + classes.map(c =>
    `<option value="${c.class_id}">${esc(c.course)} - Year ${esc(c.year_level)} - ${esc(c.section)}</option>`
  ).join('');
  loadStudents();
}

async function loadStudents() {
  const dept = document.getElementById('student-dept-filter').value;
  const section = document.getElementById('student-section-filter').value;
  const res = await fetch(`?ajax=1&action=get_students&dept=${dept}&section=${section}`);
  const students = await res.json();
  const tb = document.getElementById('students-tbody');
  
  if (!students.length) { 
    tb.innerHTML = '<tr><td colspan="8" style="text-align:center;color:var(--subtext)">No students found.</td></tr>'; 
    return; 
  }
  
  tb.innerHTML = students.map(s => `
    <tr>
      <td>${esc(s.student_number)}</td>
      <td>${esc(s.name)}</td>
      <td>${esc(s.contact_email||'')}</td>
      <td>${esc(s.course||'')}</td>
      <td>${esc(s.year_level||'')}</td>
      <td>${esc(s.section||'')}</td>
      <td>${esc(s.department_name||'')}</td>
      <td class="action-col">
        <button class="btn-sm btn-edit" onclick='openStudentModal(${JSON.stringify(s)})'>Edit</button>
        <button class="btn-sm btn-delete" onclick="deleteStudent(${s.student_id})">Delete</button>
      </td>
    </tr>
  `).join('');
}

async function loadClassOptions() {
  const res = await fetch('?ajax=1&action=get_classes');
  const classes = await res.json();
  const sel = document.getElementById('student-class');
  sel.innerHTML = classes.map(c =>
    `<option value="${c.class_id}">${esc(c.course)} - Year ${esc(c.year_level)} - ${esc(c.section)}</option>`
  ).join('');
  return classes;
}

// Updated to accept a default class ID so adding from the class view auto-selects the right class
function openStudentModal(data, defaultClassId = null) {
  loadClassOptions().then(classes => {
    document.getElementById('modal-student').classList.add('open');
    prefillStudentModal(data);
    
    if (data) {
      const sel = document.getElementById('student-class');
      [...sel.options].forEach(o => { if (o.value == data.class_id) o.selected = true; });
    } else if (defaultClassId) {
      const sel = document.getElementById('student-class');
      [...sel.options].forEach(o => { if (o.value == defaultClassId) o.selected = true; });
    }
  });
}

function prefillStudentModal(d) {
  document.getElementById('student-modal-title').textContent = d ? 'Edit Student' : 'Add Student';
  document.getElementById('student-id').value = d ? d.student_id : '';
  document.getElementById('student-number').value = d ? d.student_number : '';
  document.getElementById('student-name').value = d ? d.name : '';
  document.getElementById('student-email').value = d ? d.contact_email||'' : '';
  document.getElementById('student-password').value = '';
}

async function saveStudent() {
  const id = document.getElementById('student-id').value;
  const body = {
    student_id: id,
    student_number: document.getElementById('student-number').value.trim(),
    name: document.getElementById('student-name').value.trim(),
    email: document.getElementById('student-email').value.trim(),
    class_id: document.getElementById('student-class').value,
    password: document.getElementById('student-password').value
  };
  const action = id ? 'update_student' : 'add_student';
  const res = await fetch('?ajax=1&action=' + action, { method:'POST', body: JSON.stringify(body) });
  const data = await res.json();
  
  if (data.ok) { 
    closeModal('student'); 
    loadStudents(); 
    showAlert('student-alert','Saved','success'); 
    
    // Also refresh the class view if we are currently looking at it
    if (currentViewClassId && document.getElementById('page-classes').classList.contains('active')) {
      viewClassStudents(currentViewClassId, currentViewClassTitle);
    }
  } else {
    showAlert('student-alert', data.error || 'Error','error');
  }
}

async function deleteStudent(id) {
  if (!confirm('Delete this student?')) return;
  const res = await fetch('?ajax=1&action=delete_student', { method:'POST', body: JSON.stringify({ student_id: id }) });
  const data = await res.json();
  if (data.ok) { 
    loadStudents(); 
    showAlert('student-alert','Deleted','success'); 
    
    // Refresh nested class view if open
    if (currentViewClassId && document.getElementById('page-classes').classList.contains('active')) {
      viewClassStudents(currentViewClassId, currentViewClassTitle);
    }
  }
}


/* ============================================================
   EXPORT AND PRINT HELPERS
============================================================ */
function exportTableToCSV(tableId, filename) {
  let csv = [];
  let rows = document.querySelectorAll('#' + tableId + ' tr');
  
  for (let i = 0; i < rows.length; i++) {
    let row = [], cols = rows[i].querySelectorAll('td, th');
    
    for (let j = 0; j < cols.length; j++) {
      if (cols[j].classList.contains('action-col')) continue;
      let text = cols[j].innerText.replace(/"/g, '""');
      row.push('"' + text + '"');
    }
    csv.push(row.join(','));
  }

  let csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
  let downloadLink = document.createElement('a');
  downloadLink.download = filename;
  downloadLink.href = window.URL.createObjectURL(csvFile);
  downloadLink.style.display = 'none';
  document.body.appendChild(downloadLink);
  downloadLink.click();
  document.body.removeChild(downloadLink);
}

function printTable(tableId) {
  let tableHTML = document.getElementById(tableId).outerHTML;
  let printWindow = window.open('', '', 'height=800,width=1000');
  
  let style = `
    <style>
      body { font-family: 'DM Sans', Arial, sans-serif; padding: 20px; }
      h2 { color: #800000; }
      table { width: 100%; border-collapse: collapse; margin-top: 20px; }
      th, td { border: 1px solid #ddd; padding: 10px; text-align: left; font-size: 14px; }
      th { background-color: #f2f2f2; }
      .action-col { display: none !important; }
    </style>
  `;
  
  printWindow.document.write('<html><head><title>Print Report</title>');
  printWindow.document.write(style);
  printWindow.document.write('</head><body>');
  printWindow.document.write('<h2>Filtered Student Report Overview</h2>');
  printWindow.document.write(tableHTML);
  printWindow.document.write('</body></html>');
  
  printWindow.document.close();
  printWindow.focus();
  
  setTimeout(() => {
    printWindow.print();
    printWindow.close();
  }, 250);
}


/* ============================================================
   EVENTS
============================================================ */
async function loadEvents() {
  const res = await fetch('?ajax=1&action=get_events');
  const events = await res.json();
  const tb = document.getElementById('events-tbody');
  document.getElementById('event-attendance-section').style.display = 'none';
  tb.innerHTML = events.map(e => `
    <tr>
      <td>${esc(e.event_name)}</td>
      <td>${esc(e.location)}</td>
      <td>${esc(e.event_date)}</td>
      <td>
        <button class="btn-sm btn-view" onclick="viewEventAttendance(${e.event_id}, '${esc(e.event_name)}')">Attendance</button>
        <button class="btn-sm btn-edit" onclick='openModal("event", ${JSON.stringify(e)})'>Edit</button>
        <button class="btn-sm btn-delete" onclick="deleteEvent(${e.event_id})">Delete</button>
      </td>
    </tr>
  `).join('');
}

function prefillEventModal(d) {
  document.getElementById('event-modal-title').textContent = d ? 'Edit Event' : 'Add Event';
  document.getElementById('event-id').value = d ? d.event_id : '';
  document.getElementById('event-name').value = d ? d.event_name : '';
  document.getElementById('event-location').value = d ? d.location : '';
  document.getElementById('event-date').value = d ? d.event_date : '';
}

async function saveEvent() {
  const id = document.getElementById('event-id').value;
  const body = {
    event_id: id,
    event_name: document.getElementById('event-name').value.trim(),
    location: document.getElementById('event-location').value.trim(),
    event_date: document.getElementById('event-date').value
  };
  const action = id ? 'update_event' : 'add_event';
  const res = await fetch('?ajax=1&action=' + action, { method:'POST', body: JSON.stringify(body) });
  const data = await res.json();
  if (data.ok) { closeModal('event'); loadEvents(); showAlert('event-alert','Saved','success'); }
  else showAlert('event-alert', data.error || 'Error','error');
}

async function deleteEvent(id) {
  if (!confirm('Delete this event and all its attendance records?')) return;
  const res = await fetch('?ajax=1&action=delete_event', { method:'POST', body: JSON.stringify({ event_id: id }) });
  const data = await res.json();
  if (data.ok) { loadEvents(); showAlert('event-alert','Deleted','success'); }
}

/* ---- EVENT ATTENDANCE ---- */
async function viewEventAttendance(eventId, eventName) {
  document.getElementById('event-attendance-section').style.display = 'block';
  document.getElementById('attendance-event-title').textContent = `Attendance — ${eventName}`;
  document.getElementById('attendance-by-section').innerHTML = '<p style="padding:12px;color:var(--subtext)">Loading...</p>';

  const res = await fetch(`?ajax=1&action=get_event_attendance&event_id=${eventId}`);
  const records = await res.json();

  // Scroll to attendance
  document.getElementById('event-attendance-section').scrollIntoView({ behavior: 'smooth' });

  if (!records.length) {
    document.getElementById('attendance-by-section').innerHTML = '<div class="data-panel">No attendance records for this event.</div>';
    return;
  }

  // Group by section
  const groups = {};
  records.forEach(r => {
    const key = (r.course || 'Unknown') + ' - ' + (r.section || 'Unknown');
    if (!groups[key]) groups[key] = [];
    groups[key].push(r);
  });

  document.getElementById('attendance-by-section').innerHTML = Object.entries(groups).map(([sec, rows]) => `
    <div class="section-group">
      <div class="section-label">📚 ${esc(sec)}</div>
      <div class="data-panel">
        <div class="modern-table-container">
          <table class="modern-table">
            <thead>
              <tr>
                <th>Student No.</th><th>Name</th><th>Date</th>
                <th>Time In</th><th>Time Out</th><th>Status</th>
                <th>Recorded By</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
              ${rows.map(r => `
                <tr>
                  <td>${esc(r.student_number||'')}</td>
                  <td>${esc(r.student_name)}</td>
                  <td>${esc(r.attendance_date)}</td>
                  <td>${esc(r.time_in||'—')}</td>
                  <td>${esc(r.time_out||'—')}</td>
                  <td>
                    <span class="badge ${(r.status==='Present'||r.status==='Completed')?'badge-present':'badge-absent'}">
                      ${esc(r.status)}
                    </span>
                  </td>
                  <td>${esc(r.recorded_by||'System')}</td>
                  <td>
                    <button class="btn-sm btn-edit" onclick='openModal("attendance", ${JSON.stringify(r)})'>Edit</button>
                    <button class="btn-sm btn-delete" onclick="deleteAttendance(${r.attendance_id})">Delete</button>
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  `).join('');
}

function prefillAttModal(d) {
  document.getElementById('att-id').value = d.attendance_id;
  document.getElementById('att-status').value = d.status;
  document.getElementById('att-timein').value = d.time_in ? d.time_in.substring(0,5) : '';
  document.getElementById('att-timeout').value = d.time_out ? d.time_out.substring(0,5) : '';
}

async function saveAttendance() {
  const body = {
    attendance_id: document.getElementById('att-id').value,
    status: document.getElementById('att-status').value,
    time_in: document.getElementById('att-timein').value + ':00',
    time_out: document.getElementById('att-timeout').value ? document.getElementById('att-timeout').value + ':00' : null
  };
  const res = await fetch('?ajax=1&action=update_attendance', { method:'POST', body: JSON.stringify(body) });
  const data = await res.json();
  if (data.ok) {
    closeModal('attendance');
    showAlert('attendance-alert','Updated','success');
    // Reload current event attendance
    const title = document.getElementById('attendance-event-title').textContent;
    document.querySelectorAll('#events-tbody .btn-view').forEach(btn => {
      if (title.includes(btn.closest('tr').cells[0].textContent.trim())) btn.click();
    });
  }
}

async function deleteAttendance(id) {
  if (!confirm('Delete this attendance record?')) return;
  const res = await fetch('?ajax=1&action=delete_attendance', { method:'POST', body: JSON.stringify({ attendance_id: id }) });
  const data = await res.json();
  if (data.ok) showAlert('attendance-alert','Deleted','success');
}

/* ============================================================
   ADMINS
============================================================ */
async function loadAdmins() {
  const res = await fetch('?ajax=1&action=get_admins');
  const admins = await res.json();
  const tb = document.getElementById('admins-tbody');
  tb.innerHTML = admins.map(a => `
    <tr>
      <td>${esc(a.username)}</td>
      <td>${esc(a.email||'')}</td>
      <td>
        <button class="btn-sm btn-edit" onclick='openModal("admin", ${JSON.stringify(a)})'>Edit</button>
        <button class="btn-sm btn-delete" onclick="deleteAdmin(${a.admin_id})">Delete</button>
      </td>
    </tr>
  `).join('');
}

function prefillAdminModal(d) {
  document.getElementById('admin-modal-title').textContent = d ? 'Edit Admin' : 'Add Admin';
  document.getElementById('admin-id').value = d ? d.admin_id : '';
  document.getElementById('admin-username').value = d ? d.username : '';
  document.getElementById('admin-email').value = d ? d.email||'' : '';
  document.getElementById('admin-password').value = '';
}

async function saveAdmin() {
  const id = document.getElementById('admin-id').value;
  const body = {
    admin_id: id,
    username: document.getElementById('admin-username').value.trim(),
    email: document.getElementById('admin-email').value.trim(),
    password: document.getElementById('admin-password').value
  };
  const action = id ? 'update_admin' : 'add_admin';
  const res = await fetch('?ajax=1&action=' + action, { method:'POST', body: JSON.stringify(body) });
  const data = await res.json();
  if (data.ok) { closeModal('admin'); loadAdmins(); showAlert('admin-alert','Saved','success'); }
  else showAlert('admin-alert', data.error || 'Error','error');
}

async function deleteAdmin(id) {
  if (!confirm('Delete this admin?')) return;
  const res = await fetch('?ajax=1&action=delete_admin', { method:'POST', body: JSON.stringify({ admin_id: id }) });
  const data = await res.json();
  if (data.ok) { loadAdmins(); showAlert('admin-alert','Deleted','success'); }
  else showAlert('admin-alert', data.error || 'Cannot delete','error');
}

/* ---- UTILS ---- */
function esc(str) {
  if (str === null || str === undefined) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ---- CLOSE MODAL ON OVERLAY CLICK ---- */
document.querySelectorAll('.modal-overlay').forEach(el => {
  el.addEventListener('click', e => {
    if (e.target === el) el.classList.remove('open');
  });
});

/* ---- REAL-TIME DASHBOARD LOG ---- */
setInterval(() => {
  if (!document.getElementById('page-dashboard').classList.contains('active')) return;
  fetch(window.location.href)
    .then(res => res.text())
    .then(html => {
      const parser = new DOMParser();
      const doc = parser.parseFromString(html, 'text/html');
      const newT = doc.querySelector('#log-container');
      const oldT = document.querySelector('#log-container');
      if (newT && oldT) oldT.innerHTML = newT.innerHTML;
    });
}, 5000);

</script>
</body>
</html>