<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE id = ?");
    $stmt->execute([$id]);
    $note = $stmt->fetch();
    
    if ($note && file_exists($note['file_path'])) {
        // Increase download count
        $stmt = $pdo->prepare("UPDATE notes SET downloads = downloads + 1 WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $note['file_name'] . '"');
        header('Content-Length: ' . filesize($note['file_path']));
        readfile($note['file_path']);
        exit;
    }
}

header('Location: index.php');
exit;
?>