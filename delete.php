<?php
require_once 'db_connect.php';

if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    echo "IDが指定されていません。";
    exit;
}
$id = $_GET['id'];

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("DELETE FROM post_tag WHERE post_No = ?");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM posts WHERE No = ?");
    $stmt->execute([$id]);

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "削除に失敗しました: " . $e->getMessage();
    exit;
}

header('Location: index.php');
exit;