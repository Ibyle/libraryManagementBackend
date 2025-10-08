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
                m.id, 
                m.title, 
                m.type, 
                COALESCE(ma.role, 'All Roles') AS accessRole, 
                ma.locked
            FROM materials m
            LEFT JOIN material_access ma ON m.id = ma.material_id
            WHERE ma.role IS NULL OR ma.role IN ('Admin', 'User', 'All Roles')
            GROUP BY m.id
        ";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($materials);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => "Query failed: " . $e->getMessage()]);
    }
} elseif ($method === 'PATCH') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($_GET['material_id']) || !$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request data']);
        exit;
    }
    $material_id = (int)$_GET['material_id'];

    try {
        if (isset($data['accessRole'])) {
            // Update access role
            $accessRole = $data['accessRole'];
            if (!in_array($accessRole, ['Admin', 'User', 'All Roles'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid access role']);
                exit;
            }
            $stmt = $conn->prepare("
                INSERT INTO material_access (material_id, role, locked)
                VALUES (:material_id, :accessRole, COALESCE((SELECT locked FROM material_access WHERE material_id = :material_id), FALSE))
                ON DUPLICATE KEY UPDATE role = :accessRole
            ");
            $stmt->bindValue(':material_id', $material_id, PDO::PARAM_INT);
            $stmt->bindValue(':accessRole', $accessRole === 'All Roles' ? NULL : $accessRole);
            $stmt->execute();
            echo json_encode(['success' => true]);
        } elseif (isset($data['locked'])) {
            // Update lock status
            $locked = (bool)$data['locked'];
            $stmt = $conn->prepare("
                INSERT INTO material_access (material_id, role, locked)
                VALUES (:material_id, COALESCE((SELECT role FROM material_access WHERE material_id = :material_id), 'All Roles'), :locked)
                ON DUPLICATE KEY UPDATE locked = :locked
            ");
            $stmt->bindValue(':material_id', $material_id, PDO::PARAM_INT);
            $stmt->bindValue(':locked', $locked, PDO::PARAM_BOOL);
            $stmt->execute();
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid request parameters']);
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