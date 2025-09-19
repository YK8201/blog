<?php
require_once 'db_connect.php';

// 絞り込み用タグ一覧取得
$all_tags = $pdo->query("SELECT * FROM tag ORDER BY name")->fetchAll();

// 絞り込み用タグIDを取得
$tag_id_filter = isset($_GET['tag_id']) && ctype_digit($_GET['tag_id']) ? $_GET['tag_id'] : null;

$sql = "
    SELECT
        p.No,
        p.title,
        p.text,
        p.date,
        GROUP_CONCAT(t.name SEPARATOR ', ') AS tags
    FROM
        posts AS p
    LEFT JOIN
        post_tag AS pt ON p.No = pt.post_No
    LEFT JOIN
        tag AS t ON pt.tag_id = t.id
";

$params = [];
if ($tag_id_filter) {
    $sql .= " WHERE p.No IN (SELECT post_No FROM post_tag WHERE tag_id = ?)";
    $params[] = $tag_id_filter;
}

$sql .= "
    GROUP BY
        p.No
    ORDER BY
        p.date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$posts = $stmt->fetchAll();

$current_filter_name = '';
if ($tag_id_filter) {
    $stmt = $pdo->prepare("SELECT name FROM tag WHERE id = ?");
    $stmt->execute([$tag_id_filter]);
    $current_filter_name = $stmt->fetchColumn();
}

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ブログ記事一覧</title>
    <style>
        body { font-family: sans-serif; }
        .post { border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; }
        .post-title { font-size: 20px; }
        .post-meta { color: #888; font-size: 14px; }
        .post-tags { margin-top: 10px; }
        .filter-section { background-color: #f4f4f4; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .filter-section a { margin-right: 10px; text-decoration: none; }
        .filter-section a.active { font-weight: bold; color: #000; }
    </style>
</head>
<body>
    <h1>ブログ記事一覧</h1>
    <a href="post.php">新規投稿はこちら</a> | 
    <a href="tag_admin.php">タグを管理する</a>

    <div class="filter-section">
        <strong>タグで絞り込む:</strong>
        <a href="index.php" class="<?php if (!$tag_id_filter) echo 'active'; ?>">すべて表示</a>
        <?php foreach ($all_tags as $tag): ?>
            <a href="index.php?tag_id=<?php echo $tag['id']; ?>" class="<?php if ($tag_id_filter == $tag['id']) echo 'active'; ?>">
                <?php echo htmlspecialchars($tag['name'], ENT_QUOTES, 'UTF-8'); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($current_filter_name): ?>
        <h2>「<?php echo htmlspecialchars($current_filter_name, ENT_QUOTES, 'UTF-8'); ?>」の付いた記事</h2>
    <?php endif; ?>

    <?php if (empty($posts)): ?>
        <p>記事はまだありません。</p>
    <?php else: ?>
        <?php foreach ($posts as $post): ?>
            <div class="post">
                <h2 class="post-title"><?php echo htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <p class="post-meta">
                    投稿日時: <?php echo $post['date']; ?>
                </p>
                <p>
                    <?php echo nl2br(htmlspecialchars($post['text'], ENT_QUOTES, 'UTF-8')); ?>
                </p>
                <?php if ($post['tags']): ?>
                    <div class="post-tags">
                        <strong>タグ:</strong> <?php echo htmlspecialchars($post['tags'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>
                <div>
                    <a href="edit.php?id=<?php echo $post['No']; ?>">編集</a>
                    <a href="delete.php?id=<?php echo $post['No']; ?>" onclick="return confirm('本当に削除しますか？');">削除</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</body>
</html>