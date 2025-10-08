<?php
// api/notes.php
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
        $stmt = $pdo->prepare('SELECT notes FROM user_notes WHERE material_id = :materialId AND user_id = :userId');
        $stmt->execute(['materialId' => $materialId, 'userId' => $userId]);
        $notes = $stmt->fetch(PDO::FETCH_ASSOC);

        logError('Fetched notes for material: ' . $materialId . ', user: ' . $userId);
        http_response_code(200);
        echo json_encode(['success' => true, 'notes' => $notes ? $notes['notes'] : '']);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['notes'])) {
            logError('Invalid notes input');
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        $stmt = $pdo->prepare('
            INSERT INTO user_notes (user_id, material_id, notes)
            VALUES (:userId, :materialId, :notes)
            ON DUPLICATE KEY UPDATE notes = :notes
        ');
        $stmt->execute([
            'userId' => $userId,
            'materialId' => $materialId,
            'notes' => $data['notes'],
        ]);

        logError('Saved notes for material: ' . $materialId . ', user: ' . $userId);
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Notes saved']);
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