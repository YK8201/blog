<?php
require_once 'db_connect.php';

// タグ一覧取得
$tags = $pdo->query("SELECT * FROM tag")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $text = $_POST['text'];
    $selected_tags = isset($_POST['tags']) ? $_POST['tags'] : [];

    $pdo->beginTransaction();
    try {

        $stmt = $pdo->prepare("INSERT INTO posts (title, text) VALUES (?, ?)");
        $stmt->execute([$title, $text]);

        $last_post_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO post_tag (post_No, tag_id) VALUES (?, ?)");
        foreach ($selected_tags as $tag_id) {
            $stmt->execute([$last_post_id, $tag_id]);
        }
        
        $pdo->commit();

        header('Location: index.php');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "失敗しました: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>新規投稿</title>
</head>
<body>
    <h1>新規投稿</h1>
    <form action="post.php" method="post">
        <div>
            <label for="title">タイトル:</label><br>
            <input type="text" id="title" name="title" required>
        </div>
        <br>
        <div>
            <label for="text">本文:</label><br>
            <textarea id="text" name="text" rows="10" cols="50" required></textarea>
        </div>
        <br>
        <div>
            <label>タグ:</label><br>
            <?php foreach ($tags as $tag): ?>
                <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>">
                <?php echo htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8'); ?>
            <?php endforeach; ?>
        </div>
        <br>
        <button type="submit">投稿する</button>
    </form>
    <br>
    <a href="index.php">一覧へ戻る</a>
</body>
</html>