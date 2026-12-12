<?php
require_once __DIR__ . '/../config/database.php';

// Handle creating a new blog post
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_post') {
    $authorId = (int)($_POST['author_id'] ?? 1);
    $title    = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $content  = trim($_POST['content'] ?? '');

    if ($title !== '' && $content !== '') {
        $stmt = $pdo->prepare("
            INSERT INTO posts (author_id, title, category, content)
            VALUES (:author_id, :title, :category, :content)
        ");
        $stmt->execute([
            'author_id' => $authorId,
            'title'     => $title,
            'category'  => $category,
            'content'   => $content,
        ]);
    }
    header("Location: /index.php");
    exit;
}

// Fetch authors for dropdown
$authors = $pdo->query("SELECT id, name, role FROM authors ORDER BY name ASC")->fetchAll();

// QUERY 1: INNER JOIN (posts + authors) + LEFT JOIN (posts + comments) + Aggregation
// LEFT JOIN ensures posts with 0 comments are still displayed!
$postsSql = "
    SELECT 
        p.id,
        p.title,
        p.category,
        p.content,
        p.created_at,
        a.name AS author_name,
        a.role AS author_role,
        COUNT(c.id) AS comment_count
    FROM posts p
    INNER JOIN authors a ON p.author_id = a.id
    LEFT JOIN comments c ON p.id = c.post_id
    GROUP BY p.id, p.title, p.category, p.content, p.created_at, a.name, a.role
    ORDER BY p.created_at DESC, p.id DESC
";
$posts = $pdo->query($postsSql)->fetchAll();

// QUERY 2: Multi-table INNER JOIN for Latest Comments Sidebar
$recentCommentsSql = "
    SELECT 
        c.commenter_name,
        c.comment_text,
        c.created_at,
        p.id AS post_id,
        p.title AS post_title,
        a.name AS post_author
    FROM comments c
    INNER JOIN posts p ON c.post_id = p.id
    INNER JOIN authors a ON p.author_id = a.id
    ORDER BY c.created_at DESC, c.id DESC
    LIMIT 5
";
$recentComments = $pdo->query($recentCommentsSql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DevBlog — Relational Database & SQL JOINs</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f1f5f9; margin: 0; padding: 30px 20px; color: #0f172a; }
        .container { max-width: 1120px; margin: 0 auto; }
        header { background: #fff; padding: 20px 26px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        header h1 { margin: 0; font-size: 22px; }
        .tag { background: #dbeafe; color: #1d4ed8; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .layout { display: grid; grid-template-columns: 1.6fr 1fr; gap: 24px; align-items: start; }
        @media (max-width: 850px) { .layout { grid-template-columns: 1fr; } }
        .card { background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 20px; }
        .cat-pill { display: inline-block; background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 6px; text-transform: uppercase; }
        .post-title { margin: 10px 0 6px; font-size: 20px; }
        .post-title a { color: #0f172a; text-decoration: none; }
        .post-title a:hover { color: #2563eb; }
        .meta { font-size: 13px; color: #64748b; margin-bottom: 12px; }
        .excerpt { color: #334155; line-height: 1.6; font-size: 15px; }
        .post-footer { display: flex; justify-content: space-between; align-items: center; margin-top: 16px; padding-top: 12px; border-top: 1px solid #f1f5f9; font-size: 14px; }
        .btn-read { color: #2563eb; font-weight: 600; text-decoration: none; }
        .count-badge { background: #dcfce7; color: #15803d; padding: 4px 10px; border-radius: 12px; font-weight: 600; font-size: 12px; }
        .count-zero { background: #fef3c7; color: #b45309; }
        h3 { margin-top: 0; font-size: 17px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px; }
        .form-group { margin-bottom: 12px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; color: #334155; }
        input, select, textarea { width: 100%; padding: 9px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-family: inherit; }
        button { width: 100%; padding: 10px; background: #2563eb; color: #fff; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .comment-item { padding: 10px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .comment-item:last-child { border-bottom: none; }
        pre { background: #0f172a; color: #e2e8f0; padding: 14px; border-radius: 8px; font-size: 12px; overflow-x: auto; line-height: 1.5; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>🗄️ DevBlog — Relational SQL JOINs Demo</h1>
        <span class="tag">3NF Schema: Authors → Posts → Comments</span>
    </header>

    <div class="layout">
        <!-- Main Posts Feed -->
        <div>
            <?php foreach ($posts as $post): ?>
                <div class="card">
                    <span class="cat-pill"><?= htmlspecialchars($post['category']) ?></span>
                    <h2 class="post-title">
                        <a href="/post.php?id=<?= (int)$post['id'] ?>"><?= htmlspecialchars($post['title']) ?></a>
                    </h2>
                    <div class="meta">
                        By <strong><?= htmlspecialchars($post['author_name']) ?></strong> (<?= htmlspecialchars($post['author_role']) ?>) • <?= htmlspecialchars($post['created_at']) ?>
                    </div>
                    <p class="excerpt"><?= htmlspecialchars($post['content']) ?></p>

                    <div class="post-footer">
                        <span class="count-badge <?= $post['comment_count'] == 0 ? 'count-zero' : '' ?>">
                            💬 <?= (int)$post['comment_count'] ?> Comment(s) via LEFT JOIN
                        </span>
                        <a href="/post.php?id=<?= (int)$post['id'] ?>" class="btn-read">View Post & Add Comment →</a>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- Live SQL Query Inspector -->
            <div class="card">
                <h3>🔍 Active SQL Query (INNER JOIN + LEFT JOIN + GROUP BY)</h3>
                <pre><?= htmlspecialchars(trim($postsSql)) ?></pre>
            </div>
        </div>

        <!-- Sidebar: Create Post & Recent Comments -->
        <div>
            <div class="card">
                <h3>✍️ Publish New Post</h3>
                <form method="POST" action="/index.php">
                    <input type="hidden" name="action" value="create_post">
                    <div class="form-group">
                        <label>Author (Foreign Key)</label>
                        <select name="author_id">
                            <?php foreach ($authors as $author): ?>
                                <option value="<?= (int)$author['id'] ?>">
                                    <?= htmlspecialchars($author['name']) ?> (<?= htmlspecialchars($author['role']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Post Title</label>
                        <input type="text" name="title" placeholder="e.g., Understanding SQL Indexing" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <input type="text" name="category" placeholder="e.g., MySQL, Backend" required>
                    </div>
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content" rows="3" placeholder="Write post content..." required></textarea>
                    </div>
                    <button type="submit">Publish Post</button>
                </form>
            </div>

            <div class="card">
                <h3>💬 Recent Comments (3-Table INNER JOIN)</h3>
                <?php if (empty($recentComments)): ?>
                    <p style="color:#64748b; font-size:13px;">No comments yet.</p>
                <?php else: ?>
                    <?php foreach ($recentComments as $rc): ?>
                        <div class="comment-item">
                            <strong><?= htmlspecialchars($rc['commenter_name']) ?></strong> on
                            <a href="/post.php?id=<?= (int)$rc['post_id'] ?>" style="color:#2563eb; text-decoration:none; font-weight:600;">
                                <?= htmlspecialchars($rc['post_title']) ?>
                            </a>
                            <div style="color:#334155; margin-top:4px;">"<?= htmlspecialchars($rc['comment_text']) ?>"</div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>