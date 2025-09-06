<?php
require_once 'config.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'check_questions') {
    $topic_id = $_POST['topic_id'] ?? 0;
    $difficulty_level = $_POST['difficulty_level'] ?? '';
    
    try {
        $pdo = getDBConnection();
        
        $whereClause = 'WHERE topic_id = ?';
        $params = [$topic_id];
        
        if (!empty($difficulty_level)) {
            $whereClause .= ' AND difficulty_level = ?';
            $params[] = $difficulty_level;
        }
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM questions $whereClause");
        $stmt->execute($params);
        $count = $stmt->fetchColumn();
        
        echo json_encode(['count' => $count]);
    } catch (PDOException $e) {
        echo json_encode(['count' => 0, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['count' => 0, 'error' => 'Invalid request']);
}
?>