<?php
require_once 'db_connect.php';

$error_message = '';
$success_message = '';

// 新規タグ作成処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_tag_name'])) {
    $new_tag_name = trim($_POST['new_tag_name']);
    if (!empty($new_tag_name)) {
        try {
            // 同じ名前のタグが存在しないか
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tag WHERE name = ?");
            $stmt->execute([$new_tag_name]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = 'エラー: 同じ名前のタグが既に存在します。';
            } else {
                // 新規タグを挿入
                $stmt = $pdo->prepare("INSERT INTO tag (name) VALUES (?)");
                $stmt->execute([$new_tag_name]);
                $success_message = '新しいタグを作成しました。';
            }
        } catch (PDOException $e) {
            $error_message = 'エラー: ' . $e->getMessage();
        }
    } else {
        $error_message = 'エラー: タグ名を入力してください。';
    }
}

// タグ削除処理
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];

    try {
        // そのタグが記事で使われていないか
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM post_tag WHERE tag_id = ?");
        $stmt->execute([$delete_id]);
        if ($stmt->fetchColumn() > 0) {
            $error_message = 'エラー: このタグは記事で使用されているため削除できません。';
        } else {
            // タグを削除
            $stmt = $pdo->prepare("DELETE FROM tag WHERE id = ?");
            $stmt->execute([$delete_id]);
            $success_message = 'タグを削除しました。';
        }
    } catch (PDOException $e) {
        $error_message = 'エラー: ' . $e->getMessage();
    }
}


// タグ一覧取得
$tags = $pdo->query("SELECT * FROM tag ORDER BY id")->fetchAll();

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>タグ管理</title>
    <style>
        body { font-family: sans-serif; }
        .table { border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h1>タグ管理</h1>

    <div class="container">
        <div class="form-section">
            <h2>新しいタグを作成</h2>
            <form action="tag_admin.php" method="post">
                <input type="text" name="new_tag_name" placeholder="新しいタグ名" required>
                <button type="submit">作成</button>
            </form>
        </div>

        <?php if ($success_message): ?>
            <p class="message success"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <p class="message error"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <h2>タグ一覧</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>タグ名</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tags as $tag): ?>
                <tr>
                    <td><?php echo $tag['id']; ?></td>
                    <td><?php echo htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <a href="tag_admin.php?delete_id=<?php echo $tag['id']; ?>" class="delete-link" onclick="return confirm('本当にこのタグを削除しますか？');">
                            削除
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <br>
        <a href="index.php">ブログ一覧へ戻る</a>
    </div>

</body>
</html>