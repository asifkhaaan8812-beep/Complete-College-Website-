<?php
require_once 'config.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $stmt = $pdo->prepare("SELECT * FROM notes WHERE id = ?");
    $stmt->execute([$id]);
    $note = $stmt->fetch();
    
    if ($note && file_exists($note['file_path'])) {
        // Increase view count
        $stmt = $pdo->prepare("UPDATE notes SET views = views + 1 WHERE id = ?");
        $stmt->execute([$id]);
        
        $ext = pathinfo($note['file_path'], PATHINFO_EXTENSION);
        if ($ext == 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $note['file_name'] . '"');
            readfile($note['file_path']);
            exit;
        }
    }
}

header('Location: download_note.php?id=' . $_GET['id']);
exit;
?>