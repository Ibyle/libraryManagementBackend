<?php
use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Http\HttpServer;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;
require dirname(__DIR__) . '/vendor/autoload.php';

class ActivityLogServer implements MessageComponentInterface {
    protected $clients;
    protected $pdo;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->connectToDatabase();
        echo "WebSocket server started on port 8080\n";
    }

    protected function connectToDatabase() {
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "elibrary";

        try {
            $this->pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            echo "Database connection failed: " . $e->getMessage() . "\n";
            exit(1);
        }
    }

    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
        echo "New connection: {$conn->resourceId}\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        // Handle client messages (e.g., subscription to specific filters)
        // For simplicity, we broadcast all new logs
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
        echo "Connection closed: {$conn->resourceId}\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "Error: {$e->getMessage()}\n";
        $conn->close();
    }

    public function checkForNewLogs() {
        try {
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
                WHERE al.id > :lastId
                ORDER BY al.id DESC
            ";
            $lastId = 0;
            // Get the highest ID from the last check
            $stmt = $this->pdo->prepare("SELECT MAX(id) as maxId FROM activity_logs");
            $stmt->execute();
            $lastId = (int)($stmt->fetch(PDO::FETCH_ASSOC)['maxId'] ?? 0);

            $stmt = $this->pdo->prepare($query);
            $stmt->bindValue(':lastId', $lastId, PDO::PARAM_INT);
            $stmt->execute();
            $newLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($newLogs)) {
                foreach ($this->clients as $client) {
                    $client->send(json_encode(['logs' => $newLogs]));
                }
                echo "Broadcasted " . count($newLogs) . " new logs\n";
            }
        } catch(PDOException $e) {
            echo "Database error: {$e->getMessage()}\n";
        }
    }
}

$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new ActivityLogServer()
        )
    ),
    8080
);

// Periodically check for new logs (every 5 seconds)
$loop = \React\EventLoop\Factory::create();
$loop->addPeriodicTimer(5, function() use ($server) {
    $server->app->component->checkForNewLogs();
});

$server->run();