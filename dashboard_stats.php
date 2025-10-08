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

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        // Total materials
        $stmt = $conn->query("SELECT COUNT(*) as total FROM materials");
        $totalMaterials = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Total users
        $stmt = $conn->query("SELECT COUNT(*) as total FROM users");
        $totalUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Active users (assuming status = 'Active')
        $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'Active'");
        $activeUsers = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Completed readings
        $stmt = $conn->query("SELECT COUNT(*) as total FROM activity_logs WHERE action = 'Completed'");
        $completedReadings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Materials added this month
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM materials WHERE DATE_FORMAT(created_at, '%Y-%m') = :currentMonth");
        $stmt->bindValue(':currentMonth', date('Y-m'));
        $stmt->execute();
        $materialsAddedThisMonth = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // New users this month
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE DATE_FORMAT(sign_up_date, '%Y-%m') = :currentMonth");
        $stmt->bindValue(':currentMonth', date('Y-m'));
        $stmt->execute();
        $newUsersThisMonth = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        echo json_encode([
            'totalMaterials' => (int)$totalMaterials,
            'totalUsers' => (int)$totalUsers,
            'activeUsers' => (int)$activeUsers,
            'completedReadings' => (int)$completedReadings,
            'materialsAddedThisMonth' => (int)$materialsAddedThisMonth,
            'newUsersThisMonth' => (int)$newUsersThisMonth,
        ]);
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