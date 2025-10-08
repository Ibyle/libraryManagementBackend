<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;
        $offset = ($page - 1) * $limit;
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $action = isset($_GET['action']) ? trim($_GET['action']) : '';
        $startDate = isset($_GET['startDate']) ? trim($_GET['startDate']) : '';
        $endDate = isset($_GET['endDate']) ? trim($_GET['endDate']) : '';

        $conditions = [];
        $params = [];

        if ($search) {
            $conditions[] = "(u.name LIKE :search OR u.email LIKE :search OR m.title LIKE :search OR al.user_id = :search_id)";
            $params[':search'] = "%$search%";
            $params[':search_id'] = is_numeric($search) ? (int)$search : 0;
        }

        if ($action && $action !== 'All') {
            $conditions[] = "al.action = :action";
            $params[':action'] = $action;
        }

        if ($startDate) {
            $conditions[] = "al.timestamp >= :startDate";
            $params[':startDate'] = $startDate;
        }

        if ($endDate) {
            $conditions[] = "al.timestamp <= :endDate";
            $params[':endDate'] = $endDate . ' 23:59:59';
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Count total logs
        $countQuery = "
            SELECT COUNT(*) as total
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN materials m ON al.material_id = m.id
            $whereClause
        ";
        $countStmt = $conn->prepare($countQuery);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Fetch logs
        $query = "
            SELECT 
                al.id,
                al.user_id AS userId,
                u.name AS userName,
                u.email AS userEmail,
                al.action,
                al.material_id AS materialId,
                m.title AS materialTitle,
                al.details,
                al.timestamp
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            LEFT JOIN materials m ON al.material_id = m.id
            $whereClause
            ORDER BY al.timestamp DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['logs' => $logs, 'total' => $total]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => "Query failed: " . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

$conn = null;
?>