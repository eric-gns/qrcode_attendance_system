<?php
include 'db_connect.php';
session_start();

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    if ($role == "admin") {
        $stmt = $conn->prepare("SELECT admin_id, username, password FROM admin WHERE email = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_name'] = $admin['username'];
                header("Location: admindash.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Admin account not found.";
        }
    } else {
        $stmt = $conn->prepare("SELECT student_id, name, password FROM student WHERE student_number = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['student_name'] = $user['name'];
                header("Location: studentdash.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Student account not found.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AttendX — Authentication Center</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-light: #f0f2f5;
            --panel-light: #ffffff;
            --text-light: #1c1e21;
            --subtext-light: #606770;
            --maroon: #800000;
            --maroon-hover: #600000;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'DM Sans', sans-serif; }
        body { background: var(--bg-light); color: var(--text-light); display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .auth-wrapper { display: flex; width: 100%; max-width: 900px; background: var(--panel-light); border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .brand-section { flex: 1; background: var(--maroon); color: #fff; padding: 48px; display: flex; flex-direction: column; justify-content: center; }
        .brand-section h1 { font-size: 42px; margin-bottom: 16px; font-weight: 700; }
        .brand-section p { font-size: 16px; opacity: 0.85; line-height: 1.6; }
        .form-card { flex: 1; padding: 48px; display: flex; flex-direction: column; justify-content: center; }
        .input-field { width: 100%; padding: 14px; margin-bottom: 16px; border: 1px solid #ccd0d5; border-radius: 6px; font-size: 15px; background: #f5f6f7; outline: none; }
        .input-field:focus { border-color: var(--maroon); background: #fff; }
        .btn-submit { width: 100%; padding: 14px; background: var(--maroon); color: #fff; border: none; border-radius: 6px; font-size: 16px; font-weight: 700; cursor: pointer; margin-bottom: 16px; }
        .btn-submit:hover { background: var(--maroon-hover); }
        .btn-register { display: block; text-align: center; color: #36a420; text-decoration: none; font-weight: 700; font-size: 15px; padding: 12px; border: 1px solid #36a420; border-radius: 6px; }
        .btn-register:hover { background: #36a420; color: #fff; }
        .error-msg { background: #ffebe9; border: 1px solid rgba(255,129,130,0.4); color: #ff3b30; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
        @media(max-width:900px){ .auth-wrapper { flex-direction: column; } .brand-section { padding: 32px; text-align: center; } .form-card { padding: 32px; } }
    </style>
</head>
<body>
<div class="auth-wrapper">
    <div class="brand-section">
        <h1>AttendX</h1>
        <p>Connect, authenticate, and manage campus attendance seamlessly.</p>
    </div>
    <div class="form-card">
        <?php if($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <select name="role" class="input-field" required>
                <option value="student">Student Account</option>
                <option value="admin">Administrator Portal</option>
            </select>
            <input type="text" name="username" class="input-field" placeholder="Email (Admin) or Student ID (Student)" required>
            <input type="password" name="password" class="input-field" placeholder="Password" required>
            <button type="submit" class="btn-submit">Log In</button>
            <a href="register.php" class="btn-register">Create New Account</a>
        </form>
    </div>
</div>
</body>
</html>