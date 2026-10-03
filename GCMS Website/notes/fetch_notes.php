<?php
require_once 'config.php';

header('Content-Type: application/json');

if (isset($_GET['dept_id']) && isset($_GET['sem_id'])) {
    $dept_id = $_GET['dept_id'];
    $sem_id = $_GET['sem_id'];
    
    $stmt = $pdo->prepare("
        SELECT n.*, t.name as teacher_name 
        FROM notes n 
        JOIN teachers t ON n.teacher_id = t.id 
        WHERE n.dept_id = ? AND n.sem_id = ? 
        ORDER BY n.uploaded_at DESC
    ");
    $stmt->execute([$dept_id, $sem_id]);
    $notes = $stmt->fetchAll();
    
    foreach ($notes as &$note) {
        $note['uploaded_at'] = date('d M Y', strtotime($note['uploaded_at']));
    }
    
    echo json_encode([
        'success' => true,
        'notes' => $notes
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>