<?php
require_once 'db_connect.php';

// GETリクエスト処理
// URLからIDを取得
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    header('Location: index.php');
    exit();
}
$id = $_GET['id'];

// 更新処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_id = $_POST['post_id'];
    $title = $_POST['title'];
    $text = $_POST['text'];
    $selected_tags = isset($_POST['tags']) ? $_POST['tags'] : [];

    // トランザクション開始
    $pdo->beginTransaction();
    try {
        // postsテーブル更新
        $stmt = $pdo->prepare("UPDATE posts SET title = ?, text = ? WHERE No = ?");
        $stmt->execute([$title, $text, $post_id]);

        // post_tagテーブルの既存の関連を全て削除
        $stmt = $pdo->prepare("DELETE FROM post_tag WHERE post_No = ?");
        $stmt->execute([$post_id]);
        
        // post_tagテーブルに新しいタグ情報を挿入
        $stmt = $pdo->prepare("INSERT INTO post_tag (post_No, tag_id) VALUES (?, ?)");
        foreach ($selected_tags as $tag_id) {
            $stmt->execute([$post_id, $tag_id]);
        }
        
        // コミット
        $pdo->commit();

        // リダイレクト
        header('Location: index.php');
        exit;

    } catch (Exception $e) {
        // ロールバック
        $pdo->rollBack();
        echo "更新に失敗しました: " . $e->getMessage();
        exit;
    }
}


// 編集対象のデータを取得
$stmt = $pdo->prepare("SELECT * FROM posts WHERE No = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) {
    echo "指定された記事が見つかりません。";
    exit;
}

// タグを取得
$all_tags = $pdo->query("SELECT * FROM tag")->fetchAll();

// タグのIDを取得
$stmt = $pdo->prepare("SELECT tag_id FROM post_tag WHERE post_No = ?");
$stmt->execute([$id]);
$post_tag_ids = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>記事編集</title>
</head>
<body>
    <h1>記事編集</h1>
    <form action="edit.php" method="post">
        <input type="hidden" name="post_id" value="<?php echo $post['No']; ?>">
        
        <div>
            <label for="title">タイトル:</label><br>
            <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>
        <br>
        <div>
            <label for="text">本文:</label><br>
            <textarea id="text" name="text" rows="10" cols="50" required><?php echo htmlspecialchars($post['text'], ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>
        <br>
        <div>
            <label>タグ:</label><br>
            <?php foreach ($all_tags as $tag): ?>
                <input type="checkbox" name="tags[]" value="<?php echo $tag['id']; ?>"
                    <?php if (in_array($tag['id'], $post_tag_ids)) echo 'checked'; ?> >
                <?php echo htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8'); ?>
            <?php endforeach; ?>
        </div>
        <br>
        <button type="submit">更新する</button>
    </form>
    <br>
    <a href="index.php">一覧へ戻る</a>
</body>
</html>