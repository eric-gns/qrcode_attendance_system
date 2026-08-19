<?php
session_start();
include 'db_connect.php';

$message = "";
$success_redirect = false;
$redirect_url = "login.php"; // Default fallback

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $role = $_POST['role'];
    $name = trim($_POST['name']);
    $password = trim($_POST['password']);
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $student_number = isset($_POST['student_number']) ? trim($_POST['student_number']) : '';
    
    $department_name = !empty($_POST['department']) ? $_POST['department'] : '';
    $section_name = !empty($_POST['section']) ? $_POST['section'] : '';

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    if ($role === 'student' && (empty($department_name) || empty($section_name))) {
        $message = "Please select both a department and a section.";
    } else {
        if ($role === 'admin') {
            // Check for duplicate Admin Email
            $checkAdmin = $conn->prepare("SELECT admin_id FROM admin WHERE email = ? LIMIT 1");
            $checkAdmin->bind_param("s", $email);
            $checkAdmin->execute();
            if ($checkAdmin->get_result()->num_rows > 0) {
                $message = "An administrator account with this email already exists.";
            } else {
                $insAdmin = $conn->prepare("INSERT INTO admin (username, email, password) VALUES (?, ?, ?)");
                $insAdmin->bind_param("sss", $name, $email, $hashed_password);
                if ($insAdmin->execute()) {
                    // Log the admin into the session immediately
                    $_SESSION['admin_id'] = $insAdmin->insert_id; // Matches authentication check on admindash.php

                    $message = "Registration successful! Redirecting to dashboard...";
                    $success_redirect = true;
                    $redirect_url = "admindash.php"; // Redirects to your exact admin dashboard filename
                } else {
                    $message = "Error creating admin account: " . $insAdmin->error;
                }
                $insAdmin->close();
            }
            $checkAdmin->close();

        } else {
            // Check if the Student Email already exists
            $checkStudent = $conn->prepare("SELECT student_id FROM student WHERE email = ? LIMIT 1");
            $checkStudent->bind_param("s", $email);
            $checkStudent->execute();
            if ($checkStudent->get_result()->num_rows > 0) {
                $message = "A student registration already exists with this Email Address.";
            } else {
                // Ensure department entry is registered
                $findDept = $conn->prepare("SELECT department_id FROM department WHERE department_name = ? LIMIT 1");
                $findDept->bind_param("s", $department_name);
                $findDept->execute();
                $deptRes = $findDept->get_result();
                
                if ($deptRes->num_rows > 0) {
                    $dept_row = $deptRes->fetch_assoc();
                    $department_id = $dept_row['department_id'];
                    $findDept->close();
                } else {
                    $findDept->close();
                    
                    $insDept = $conn->prepare("INSERT INTO department (department_name, parent_id) VALUES (?, 0)");
                    $insDept->bind_param("s", $department_name);
                    
                    if (!$insDept->execute()) {
                        $insDeptAlternative = $conn->prepare("INSERT INTO department (department_name) VALUES (?)");
                        $conn->query("SET SESSION sql_mode=''");
                        $insDeptAlternative->bind_param("s", $department_name);
                        $insDeptAlternative->execute();
                        $department_id = $insDeptAlternative->insert_id;
                        $insDeptAlternative->close();
                    } else {
                        $department_id = $insDept->insert_id;
                    }
                    $insDept->close();
                }

                // Only proceed to save student profile if department was cleared successfully
                if (empty($message) && !empty($department_id)) {
                    $insStudent = $conn->prepare("
                        INSERT INTO student (student_number, name, password, email, contact_email, course_id, section, qr_code) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $insStudent->bind_param("sssssiss", $student_number, $name, $hashed_password, $email, $email, $department_id, $section_name, $student_number);
                    
                    if ($insStudent->execute()) {
                        // Log the student into the session immediately
                        $_SESSION['student_id'] = $insStudent->insert_id; // Matches authentication check on studentdash.php

                        $message = "Registration successful! Redirecting to dashboard...";
                        $success_redirect = true;
                        $redirect_url = "studentdash.php"; // Redirects to your exact student dashboard filename
                    } else {
                        $message = "Error creating student account: " . $insStudent->error;
                    }
                    $insStudent->close();
                } else if (empty($message)) {
                    $message = "Database configuration error resolving department keys.";
                }
            }
            $checkStudent->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AttendX — Create Account</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DM Sans', sans-serif; }
        body { background: #f4f6f9; color: #1f2937; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .reg-card { background: #ffffff; width: 100%; max-width: 450px; padding: 40px; border-radius: 12px; border: 1px solid #e5e7eb; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); text-align: center; }
        h2 { font-size: 24px; font-weight: 700; color: #800000; margin-bottom: 8px; }
        p { color: #4b5563; font-size: 14px; margin-bottom: 30px; }
        .input-field { width: 100%; padding: 12px 16px; margin-bottom: 16px; border: 1px solid #e5e7eb; border-radius: 6px; background: #f9fafb; font-size: 15px; outline: none; transition: all 0.2s; }
        .input-field:focus { border-color: #800000; background: #fff; }
        .btn { width: 100%; padding: 12px; background: #800000; color: #fff; border: none; border-radius: 6px; font-size: 16px; font-weight: 500; cursor: pointer; transition: background 0.2s; margin-top: 10px; }
        .btn:hover { background: #600000; }
        .toggle-link { display: block; margin-top: 20px; font-size: 14px; color: #4b5563; text-decoration: none; }
        .toggle-link:hover { color: #800000; text-decoration: underline; }
        .msg { padding: 12px; border-radius: 6px; font-size: 14px; margin-bottom: 20px; text-align: left; word-break: break-all; }
        .msg-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .msg-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .student-field { display: block; }
    </style>
    <script>
        function handleRoleToggle(role) {
            const studentFields = document.querySelectorAll('.student-field');
            const idInput = document.getElementById('student_num_input');
            const deptInput = document.getElementById('dept_input');
            const sectInput = document.getElementById('sect_input');

            if (role === 'admin') {
                studentFields.forEach(f => f.style.display = 'none');
                idInput.removeAttribute('required');
                deptInput.removeAttribute('required');
                sectInput.removeAttribute('required');
            } else {
                studentFields.forEach(f => f.style.display = 'block');
                idInput.setAttribute('required', 'required');
                deptInput.setAttribute('required', 'required');
                sectInput.setAttribute('required', 'required');
            }
        }
        
        <?php if ($success_redirect): ?>
        setTimeout(() => {
            window.location.href = '<?php echo $redirect_url; ?>';
        }, 2000);
        <?php endif; ?>
    </script>
</head>
<body>

<div class="reg-card">
    <h2>Join AttendX</h2>
    <p>Register your workspace credentials profile account</p>

    <?php if(!empty($message)): ?>
        <div class="msg <?php echo $success_redirect ? 'msg-success' : 'msg-error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <select name="role" class="input-field" onchange="handleRoleToggle(this.value)" required>
            <option value="student">Registering as Student</option>
            <option value="admin">Registering as Admin Portal Personnel</option>
        </select>

        <input type="text" name="name" class="input-field" placeholder="Full Name" required>
        <input type="email" name="email" class="input-field" placeholder="Email Address" required>
        <input type="password" name="password" class="input-field" placeholder="Account Security Password" required>

        <input type="text" id="student_num_input" name="student_number" class="input-field student-field" placeholder="Student ID Number (e.g., 2024-0001)" required>
        
        <select id="dept_input" name="department" class="input-field student-field" required>
            <option value="">Select Department</option>
            <option value="Department of Computer Science">Department of Computer Science</option>
            <option value="Department of Social Work">Department of Social Work</option>
            <option value="Department of Criminal Justice Education">Department of Criminal Justice Education</option>
            <option value="Department of Industrial Technology">Department of Industrial Technology</option>
            <option value="Department of Hospitality Management">Department of Hospitality Management</option>
            <option value="Department of Humanities, Education and Social Sciences">Department of Humanities, Education and Social Sciences</option>
            <option value="Department of Engineering">Department of Engineering</option>
            <option value="Secondary Department">Secondary Department</option>
        </select>

        <select id="sect_input" name="section" class="input-field student-field" required>
            <option value="">Select Section</option>
            <option value="1A">1A</option>
            <option value="1B">1B</option>
            <option value="2A">2A</option>
            <option value="2B">2B</option>
            <option value="3A">3A</option>
            <option value="3B">3B</option>
            <option value="4">4</option>
        </select>

        <button type="submit" class="btn">Register</button>
        <a href="login.php" class="toggle-link">Already registered? Log in here</a>
    </form>
</div>
</body>
</html>