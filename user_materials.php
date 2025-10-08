<?php
// C:\xampp\htdocs\elibrary_api\user_materials.php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/htdocs/elibrary_api/errors.log');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function logError($message) {
    error_log(date('[Y-m-d H:i:s] ') . "user_materials.php: " . $message . PHP_EOL, 3, 'C:/xampp/htdocs/elibrary_api/errors.log');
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
        $material_id = $data['material_id'] ?? null;
        $status = $data['status'] ?? null;
        $progress = isset($data['progress']) ? floatval($data['progress']) : 0;

        if (!$user_id || !$material_id || !$status || !in_array($status, ['in_progress', 'completed'])) {
            logError('Invalid input: user_id=' . ($user_id ?? 'null') . ', material_id=' . ($material_id ?? 'null') . ', status=' . ($status ?? 'null') . ', progress=' . $progress);
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id FROM users WHERE id = :user_id');
        $stmt->execute(['user_id' => $user_id]);
        if (!$stmt->fetch()) {
            logError('Invalid user_id: ' . $user_id);
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT id FROM materials WHERE id = :material_id');
        $stmt->execute(['material_id' => $material_id]);
        if (!$stmt->fetch()) {
            logError('Invalid material_id: ' . $material_id);
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid material ID']);
            exit;
        }

        $stmt = $pdo->prepare('SELECT * FROM user_materials WHERE user_id = :user_id AND material_id = :material_id');
        $stmt->execute(['user_id' => $user_id, 'material_id' => $material_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $stmt = $pdo->prepare('
                UPDATE user_materials 
                SET status = :status, progress = :progress, completed_date = :completed_date
                WHERE user_id = :user_id AND material_id = :material_id
            ');
            $stmt->execute([
                'user_id' => $user_id,
                'material_id' => $material_id,
                'status' => $status,
                'progress' => $progress,
                'completed_date' => $status === 'completed' ? date('Y-m-d H:i:s') : null,
            ]);
            logError("Updated user_materials: user_id=$user_id, material_id=$material_id, status=$status, progress=$progress");
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO user_materials (user_id, material_id, status, progress, completed_date)
                VALUES (:user_id, :material_id, :status, :progress, :completed_date)
            ');
            $stmt->execute([
                'user_id' => $user_id,
                'material_id' => $material_id,
                'status' => $status,
                'progress' => $progress,
                'completed_date' => $status === 'completed' ? date('Y-m-d H:i:s') : null,
            ]);
            logError("Inserted user_materials: user_id=$user_id, material_id=$material_id, status=$status, progress=$progress");
        }

        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Material status updated']);
    } else {
        logError('Invalid request method: ' . $_SERVER['REQUEST_METHOD']);
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    logError('Database error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    logError('Server error: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
} finally {
    $pdo = null;
}
?>