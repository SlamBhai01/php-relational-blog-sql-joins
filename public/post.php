<?php
require_once __DIR__ . '/../config/database.php';

$postId = (int)($_GET['id'] ?? 0);

// Handle adding a new comment (linked via foreign key post_id)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $commenter = trim($_POST['commenter_name'] ?? '');
    $text      = trim($_POST['comment_text'] ?? '');

    if ($postId > 0 && $commenter !== '' && $text !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO comments (post_id, commenter_name, comment_text)
            VALUES (:post_id, :commenter_name, :comment_text)
        ");
        $stmt->execute([
            'post_id'        => $postId,
            'commenter_name' => $commenter,
            'comment_text'   => $text,
        ]);
    }
    header("Location: /post.php?id=" . $postId);
    exit;
}

// Fetch single post + author details using INNER JOIN
$postStmt = $pdo->prepare("
    SELECT 
        p.id, p.title, p.category, p.content, p.created_at,
        a.name AS author_name, a.email AS author_email, a.role AS author_role
    FROM posts p
    INNER JOIN authors a ON p.author_id = a.id
    WHERE p.id = :id
");
$postStmt->execute(['id' => $postId]);
$post = $postStmt->fetch();

if (!$post) {
    header("Location: /index.php");
    exit;
}

// Fetch all comments belonging to this post using INNER JOIN
$commentsStmt = $pdo->prepare("
    SELECT c.id, c.commenter_name, c.comment_text, c.created_at
    FROM comments c
    INNER JOIN posts p ON c.post_id = p.id
    WHERE p.id = :post_id
    ORDER BY c.created_at ASC, c.id ASC
");
$commentsStmt->execute(['post_id' => $postId]);
$comments = $commentsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($post['title']) ?> — DevBlog</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f1f5f9; margin: 0; padding: 30px 20px; color: #0f172a; }
        .container { max-width: 780px; margin: 0 auto; }
        .back { display: inline-block; margin-bottom: 16px; color: #2563eb; text-decoration: none; font-weight: 600; font-size: 14px; }
        .card { background: #fff; padding: 28px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 20px; }
        .cat { background: #dbeafe; color: #1d4ed8; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        h1 { margin: 12px 0 8px; font-size: 26px; }
        .meta { color: #64748b; font-size: 14px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #e2e8f0; }
        .content { font-size: 16px; line-height: 1.7; color: #1e293b; }
        .comment { background: #f8fafc; padding: 14px 16px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 12px; }
        .comment-head { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px; }
        .form-group { margin-bottom: 12px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-family: inherit; }
        button { background: #2563eb; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body>
<div class="container">
    <a href="/index.php" class="back">← Back to All Posts</a>

    <div class="card">
        <span class="cat"><?= htmlspecialchars($post['category']) ?></span>
        <h1><?= htmlspecialchars($post['title']) ?></h1>
        <div class="meta">
            Written by <strong><?= htmlspecialchars($post['author_name']) ?></strong> (<?= htmlspecialchars($post['author_role']) ?> — <?= htmlspecialchars($post['author_email']) ?>) • <?= htmlspecialchars($post['created_at']) ?>
        </div>
        <div class="content"><?= nl2br(htmlspecialchars($post['content'])) ?></div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">💬 Comments (<?= count($comments) ?>)</h3>

        <?php if (empty($comments)): ?>
            <p style="color:#64748b; font-size:14px;">No comments on this post yet. Be the first to comment!</p>
        <?php else: ?>
            <?php foreach ($comments as $c): ?>
                <div class="comment">
                    <div class="comment-head">
                        <strong><?= htmlspecialchars($c['commenter_name']) ?></strong>
                        <span style="color:#64748b;"><?= htmlspecialchars($c['created_at']) ?></span>
                    </div>
                    <div><?= nl2br(htmlspecialchars($c['comment_text'])) ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <hr style="border:none; border-top:1px solid #e2e8f0; margin:20px 0;">

        <h4 style="margin-top:0;">Add a Comment</h4>
        <form method="POST" action="/post.php?id=<?= (int)$post['id'] ?>">
            <div class="form-group">
                <label>Your Name</label>
                <input type="text" name="commenter_name" required>
            </div>
            <div class="form-group">
                <label>Comment</label>
                <textarea name="comment_text" rows="3" required></textarea>
            </div>
            <button type="submit">Post Comment</button>
        </form>
    </div>
</div>
</body>
</html>