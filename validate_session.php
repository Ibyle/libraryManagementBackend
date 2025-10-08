<?php
// C:\xampp\htdocs\elibrary_api\validate_session.php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/htdocs/elibrary_api/errors.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . "validate_session.php: " . $message . PHP_EOL, 3, 'C:/xampp/htdocs/elibrary_api/errors.log');
}

try {
    $host = 'localhost';
    $dbname = 'elibrary';
    $username = 'root';
    $password = '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    logError('Database connection successful');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = file_get_contents('php://input');
        logError('Received input: ' . $input);
        $data = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            logError('JSON decode error: ' . json_last_error_msg());
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
            exit;
        }

        $user_id = $data['user_id'] ?? null;
        if (!$user_id || !filter_var($user_id, FILTER_VALIDATE_INT)) {
            logError('Invalid or missing user_id: ' . ($user_id ?? 'null'));
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid user ID is required']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE id = :user_id');
        $stmt->execute(['user_id' => $user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            http_response_code(200);
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            logError('User not found: user_id=' . $user_id);
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
    } else {
        logError('Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    logError('Database error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' + $e->getMessage()]);
} catch (Exception $e) {
    logError('Server error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' + $e->getMessage()]);
} finally {
    $pdo = null;
}
?>