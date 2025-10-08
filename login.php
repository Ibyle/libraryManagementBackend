<?php
// api/login.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database configuration
$host = 'localhost';
$dbname = 'elibrary';
$username = 'root';
$password = '';

// Log function for debugging
function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, 'C:\xampp\htdocs\elibrary_api\errors.log');
}

// Read input data
$input = file_get_contents('php://input');
logError('Received input: ' . $input);
$data = json_decode($input, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    logError('JSON decode error: ' . json_last_error_msg());
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
    exit;
}

if (!isset($data['email']) || !isset($data['password'])) {
    logError('Missing email or password in input');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit; 
}

$email = trim($data['email']);
$userPassword = $data['password'];

if (empty($email) || empty($userPassword)) {
    logError('Empty email or password');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email and password are required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    logError('Invalid email format: ' . $email);
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

try {
    // Initialize PDO with error handling
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    logError('Database connection successful');

    // Query user
    $stmt = $pdo->prepare('SELECT id, name, email, password, sign_up_date, created_at FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        logError('No user found for email: ' . $email);
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        exit;
    }

    if (!is_string($user['password']) || empty($user['password'])) {
        logError('Invalid or empty password hash for email: ' . $email);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Invalid password data']);
        exit;
    }

    if (!password_verify($userPassword, $user['password'])) {
        logError('Password verification failed for email: ' . $email);
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        exit;
    }

    // Update created_at to track login time
    $stmt = $pdo->prepare('UPDATE users SET created_at = NOW() WHERE email = :email');
    $stmt->execute(['email' => $email]);

    logError('Login successful for email: ' . $email);
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'sign_up_date' => $user['sign_up_date'],
            'created_at' => date('Y-m-d H:i:s') // Reflect updated login time
        ]
    ]);
} catch (PDOException $e) {
    logError('Database error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    logError('Server error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>