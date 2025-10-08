<?php
// api/signup.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$host = 'localhost';
$dbname = 'elibrary';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['name']) || !isset($data['email']) || !isset($data['password'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        $name = trim($data['name']);
        $email = trim($data['email']);
        $userPassword = $data['password'];
        $role = $data['role'] ?? 'User';
        $status = $data['status'] ?? 'Active';
        $sign_up_date = $data['sign_up_date'] ?? date('Y-m-d');
        $last_active = $data['last_active'] ?? date('Y-m-d');
        $completed_materials = $data['completed_materials'] ?? 0;
        $in_progress_materials = $data['in_progress_materials'] ?? 0;
        $avatar = $data['avatar'] ?? null;
        $created_at = $data['sign_up_date'] ?? date('Y-m-d H:i:s'); // Initialize created_at

        // Server-side validation
        if (empty($name) || empty($email) || empty($userPassword)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            exit;
        }
        if (strlen($userPassword) < 8) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
            exit;
        }

        // Check if email already exists
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
            exit;
        }

        // Hash password
        $hashedPassword = password_hash($userPassword, PASSWORD_DEFAULT);

        // Insert new user
        $stmt = $pdo->prepare('
            INSERT INTO users (name, email, password, role, status, sign_up_date, last_active, completed_materials, in_progress_materials, avatar, created_at)
            VALUES (:name, :email, :password, :role, :status, :sign_up_date, :last_active, :completed_materials, :in_progress_materials, :avatar, :created_at)
        ');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'role' => $role,
            'status' => $status,
            'sign_up_date' => $sign_up_date,
            'last_active' => $last_active,
            'completed_materials' => $completed_materials,
            'in_progress_materials' => $in_progress_materials,
            'avatar' => $avatar,
            'created_at' => $created_at
        ]);

        echo json_encode([
            'success' => true,
            'message' => 'Account created successfully',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    error_log('Signup Database Error: ' . $e->getMessage(), 3, 'C:\xampp\htdocs\elibrary_api\errors.log');
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    error_log('Signup Server Error: ' . $e->getMessage(), 3, 'C:\xampp\htdocs\elibrary_api\errors.log');
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>