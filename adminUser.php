<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PATCH, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "elibrary";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => "Connection failed: " . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'OPTIONS') {
    exit(0);
}

if ($method === 'GET') {
    try {
        $query = "
            SELECT 
                u.id, 
                u.name, 
                u.email, 
                u.role, 
                u.status, 
                u.sign_up_date, 
                u.last_active,
                COALESCE((SELECT COUNT(*) FROM activity_logs al WHERE al.user_id = u.id AND al.action = 'Completed'), 0) as completed_materials,
                COALESCE((SELECT COUNT(*) FROM activity_logs al WHERE al.user_id = u.id AND al.action = 'Started Reading'), 0) as in_progress_materials,
                u.avatar
            FROM users u
        ";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($users);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => "Query failed: " . $e->getMessage()]);
    }
} elseif ($method === 'PATCH') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['status']) || !isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request data']);
        exit;
    }

    $id = (int)$_GET['id'];
    $status = $data['status'];

    if (!in_array($status, ['Active', 'Inactive'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid status']);
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE users SET status = :status WHERE id = :id");
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        if ($stmt->execute() && $stmt->rowCount() > 0) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'User not found']);
        }
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => "Update failed: " . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

$conn = null;
?>