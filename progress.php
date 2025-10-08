<?php
// elibrary_api/progress.php
//fetch and save progress
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . $message . PHP_EOL, 3, 'C:\xampp\htdocs\elibrary_api\errors.log');
}

$host = 'localhost';
$dbname = 'elibrary';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $materialId = isset($_GET['id']) ? $_GET['id'] : null;
    $userId = isset($_GET['userId']) ? $_GET['userId'] : (isset($data['userId']) ? $data['userId'] : null);

    if (!$materialId || !$userId) {
        logError('Missing material ID or user ID');
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Material ID and user ID required']);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = $pdo->prepare('SELECT percentage, completed FROM user_progress WHERE material_id = :materialId AND user_id = :userId');
        $stmt->execute(['materialId' => $materialId, 'userId' => $userId]);
        $progress = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$progress) {
            logError('No progress found for material: ' . $materialId . ', user: ' . $userId);
            echo json_encode(['success' => true, 'progress' => ['percentage' => 0, 'completed' => false]]);
            exit;
        }

        logError('Fetched progress for material: ' . $materialId . ', user: ' . $userId);
        http_response_code(200);
        echo json_encode(['success' => true, 'progress' => [
            'percentage' => (int)$progress['percentage'],
            'completed' => (bool)$progress['completed'],
        ]]);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['completed'])) {
            logError('Invalid progress input');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        $stmt = $pdo->prepare('
            INSERT INTO user_progress (user_id, material_id, percentage, completed)
            VALUES (:userId, :materialId, :percentage, :completed)
            ON DUPLICATE KEY UPDATE percentage = :percentage, completed = :completed
        ');
        $stmt->execute([
            'userId' => $userId,
            'materialId' => $materialId,
            'percentage' => $data['completed'] ? 100 : 0,b
            'completed' => $data['completed'] ? 1 : 0,
        ]);

        logError('Saved progress for material: ' . $materialId . ', user: ' . $userId);
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Progress saved']);
    }
} catch (PDOException $e) {
    logError('Database error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
} catch (Exception $e) {
    logError('Server error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>