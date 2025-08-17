<?php
require_once '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGetLogs($db);
            break;
        case 'POST':
            handleCreateLog($db);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function handleGetLogs($db) {
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(1, min(100, intval($_GET['limit']))) : 20;
    $offset = ($page - 1) * $limit;
    
    $dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : null;
    $dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : null;
    $action = isset($_GET['action']) ? $_GET['action'] : null;
    
    // Build WHERE clause
    $whereConditions = [];
    $params = [];
    
    if ($dateFrom) {
        $whereConditions[] = "DATE(created_at) >= ?";
        $params[] = $dateFrom;
    }
    
    if ($dateTo) {
        $whereConditions[] = "DATE(created_at) <= ?";
        $params[] = $dateTo;
    }
    
    if ($action) {
        $whereConditions[] = "action = ?";
        $params[] = $action;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM logs $whereClause";
    $countStmt = $db->prepare($countQuery);
    if (!empty($params)) {
        $countStmt->execute($params);
    } else {
        $countStmt->execute();
    }
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalRecords / $limit);
    
    // Get logs
    $query = "SELECT * FROM logs $whereClause ORDER BY created_at DESC LIMIT ?, ?";
    $params[] = $offset;
    $params[] = $limit;
    
    $stmt = $db->prepare($query);
    
    // Bind parameters with correct types
    $paramIndex = 1;
    foreach ($params as $i => $param) {
        if ($i >= count($params) - 2) {
            // Last two parameters are LIMIT values, bind as integers
            $stmt->bindValue($paramIndex, (int)$param, PDO::PARAM_INT);
        } else {
            // Other parameters are strings
            $stmt->bindValue($paramIndex, $param, PDO::PARAM_STR);
        }
        $paramIndex++;
    }
    
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $logs,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'limit' => $limit
        ]
    ]);
}

function handleCreateLog($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON input']);
        return;
    }
    
    $action = $input['action'] ?? null;
    $targetType = $input['target_type'] ?? null;
    $targetId = $input['target_id'] ?? null;
    $targetName = $input['target_name'] ?? null;
    $details = $input['details'] ?? null;
    
    if (!$action || !$targetType) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Action and target_type are required']);
        return;
    }
    
    // Get client IP and user agent
    $ipAddress = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $query = "INSERT INTO logs (action, target_type, target_id, target_name, details, ip_address, user_agent, created_at) 
              VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $db->prepare($query);
    $result = $stmt->execute([
        $action,
        $targetType,
        $targetId,
        $targetName,
        $details,
        $ipAddress,
        $userAgent
    ]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Log created successfully',
            'id' => $db->lastInsertId()
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create log']);
    }
}
?>
