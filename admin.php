<?php
// admin.php — mini admin panel for managing links and password
session_start();
$db = require __DIR__ . '/db.php';

// Initialize default password if not exists
function init_admin_password($db) {
    $row = $db->query('SELECT password FROM admin WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $hash = password_hash('admin', PASSWORD_BCRYPT);
        $stmt = $db->prepare('INSERT INTO admin (id, password) VALUES (1, ?)');
        $stmt->execute([$hash]);
    }
}

// Get current password hash
function get_admin_password_hash($db) {
    $row = $db->query('SELECT password FROM admin WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    return $row ? $row['password'] : null;
}

// Set new password hash
function set_admin_password($db, $newpass) {
    $hash = password_hash($newpass, PASSWORD_BCRYPT);
    $stmt = $db->prepare('UPDATE admin SET password = ? WHERE id = 1');
    $stmt->execute([$hash]);
}

init_admin_password($db);

// API for getting updated click counts and last accessed times
if (isset($_GET['api']) && $_GET['api'] === 'stats' && isset($_SESSION['admin'])) {
    header('Content-Type: application/json');
    $stats_query = $db->query("
        SELECT l.slug, COUNT(c.id) as clicks, l.last_accessed
        FROM links l
        LEFT JOIN clicks c ON l.slug = c.slug
        GROUP BY l.slug
    ");
    $stats = [];
    foreach ($stats_query->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $stats[$row['slug']] = [
            'clicks' => (int)$row['clicks'],
            'last_accessed' => $row['last_accessed']
        ];
    }
    echo json_encode($stats);
    exit;
}

// Check authorization
if (!isset($_SESSION['admin'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        $pass = $_POST['password'];
        $hash = get_admin_password_hash($db);
        if ($hash && password_verify($pass, $hash)) {
            $_SESSION['admin'] = true;
            header('Location: admin.php');
            exit;
        } else {
            $error = 'Wrong password';
        }
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Admin Login</title>
        <link rel="icon" type="image/x-icon" href="favicon.ico">
        <style>
            body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #f0f0f0; }
            form { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            input { padding: 10px; margin: 10px 0; width: 250px; border: 1px solid #ddd; border-radius: 4px; }
            button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
            button:hover { background: #0056b3; }
            .error { color: red; margin-top: 10px; }
        </style>
    </head>
    <body>
        <form method="post">
            <h2>Admin Login</h2>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
            <?php if (!empty($error)) echo '<div class="error">'.$error.'</div>'; ?>
        </form>
    </body>
    </html>
    <?php
    exit;
}

// Change password
if (isset($_POST['newpass'])) {
    set_admin_password($db, $_POST['newpass']);
    $msg = 'Password changed';
}

// Add, edit, delete links
function slugify($str) {
    $str = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $str));
    $str = trim($str, '-');
    return $str ?: substr(md5($str), 0, 6);
}

// Delete link
if (isset($_GET['delete'])) {
    $del = $db->prepare('DELETE FROM links WHERE slug = ?');
    $del->execute([$_GET['delete']]);
    $msg = 'Link deleted.';
}

// Edit link
if (isset($_POST['edit_slug'], $_POST['edit_target'])) {
    $edit = $db->prepare('UPDATE links SET target = ? WHERE slug = ?');
    $edit->execute([trim($_POST['edit_target']), trim($_POST['edit_slug'])]);
    $msg = 'Link updated.';
}

// Add link
$suggested_slug = '';
if (isset($_POST['slug'], $_POST['target'])) {
    $slug = trim($_POST['slug']);
    $target = trim($_POST['target']);
    if ($slug && $target) {
        $exists = $db->prepare('SELECT 1 FROM links WHERE slug = ?');
        $exists->execute([$slug]);
        if ($exists->fetch()) {
            $base = slugify(parse_url($target, PHP_URL_HOST) . '-' . basename(parse_url($target, PHP_URL_PATH)));
            $try = $base;
            $i = 2;
            while (true) {
                $exists->execute([$try]);
                if (!$exists->fetch()) break;
                $try = $base . '-' . $i;
                $i++;
                if ($i > 10) {
                    $try = substr(md5(uniqid()), 0, 8);
                    $exists->execute([$try]);
                    if (!$exists->fetch()) break;
                }
            }
            $suggested_slug = $try;
            $msg = 'Slug is taken. Suggested: ' . htmlspecialchars($suggested_slug);
        } else {
            $ins = $db->prepare('INSERT INTO links (slug, target, created_at) VALUES (?, ?, datetime("now"))');
            $ins->execute([$slug, $target]);
            $msg = 'Link added!';
        }
    }
}

// Get all links with click counts and sorting
$sort_by = $_GET['sort'] ?? 'slug';
$sort_dir = $_GET['dir'] ?? 'ASC';
$allowed_cols = ['slug', 'target', 'created_at', 'last_accessed', 'clicks'];
if (!in_array($sort_by, $allowed_cols)) $sort_by = 'slug';
if (!in_array($sort_dir, ['ASC', 'DESC'])) $sort_dir = 'ASC';

$query = "
    SELECT 
        l.slug, 
        l.target, 
        l.created_at,
        l.last_accessed,
        COUNT(c.id) as clicks
    FROM links l
    LEFT JOIN clicks c ON l.slug = c.slug
    GROUP BY l.slug, l.target, l.created_at, l.last_accessed
";

if ($sort_by === 'clicks') {
    $query .= " ORDER BY clicks $sort_dir, l.slug ASC";
} else {
    $query .= " ORDER BY l.$sort_by $sort_dir";
}

$all = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Panel</title>
    <link rel="icon" type="image/ico" href="favicon.ico">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #333; margin-bottom: 20px; }
        h3 { color: #555; margin: 25px 0 15px; font-size: 18px; }
        .message { padding: 12px; margin-bottom: 20px; border-radius: 5px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        form { margin-bottom: 15px; }
        input[type="text"], input[type="password"] { padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        input[type="text"] { width: 200px; margin-right: 10px; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; transition: background 0.3s; }
        button:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; table-layout: fixed; }
        th { background: #007bff; color: white; padding: 12px; text-align: left; font-weight: 600; cursor: pointer; user-select: none; }
        th a { color: white; text-decoration: none; display: block; }
        th:hover { background: #0056b3; }
        td { padding: 10px; border-bottom: 1px solid #eee; vertical-align: middle; }
        tr:hover { background: #f8f9fa; }
        .url-cell { max-width: 400px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .url-cell a { color: #007bff; text-decoration: none; display: block; overflow: hidden; text-overflow: ellipsis; }
        .url-cell a:hover { text-decoration: underline; }
        td input { width: 100%; border: 1px solid #ddd; padding: 8px; border-radius: 4px; }
        td input[readonly] { background: #f8f9fa; }
        .btn-link { background: none; color: #007bff; padding: 5px 10px; text-decoration: none; display: inline-block; border: 1px solid #007bff; border-radius: 3px; font-size: 13px; }
        .btn-link:hover { background: #007bff; color: white; }
        .btn-delete { color: #dc3545; border-color: #dc3545; }
        .btn-delete:hover { background: #dc3545; color: white; }
        .password-btn { position: fixed; bottom: 20px; right: 20px; width: 50px; height: 50px; border-radius: 50%; background: #6c757d; color: white; font-size: 24px; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.2); transition: background 0.3s; }
        .password-btn:hover { background: #5a6268; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 15% auto; padding: 30px; border-radius: 10px; width: 400px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        .modal-header { font-size: 20px; font-weight: bold; margin-bottom: 20px; }
        .modal-close { float: right; font-size: 28px; font-weight: bold; color: #aaa; cursor: pointer; }
        .modal-close:hover { color: #000; }
        .click-count { transition: all 0.3s ease; }
        .click-count.updated { background: #fff3cd; transform: scale(1.1); }
        .last-accessed { transition: all 0.3s ease; }
        .last-accessed.updated { background: #d4edda; }
    </style>
    <script>
        // Auto-refresh stats every 5 seconds
        function updateStats() {
            fetch('?api=stats')
                .then(res => res.json())
                .then(data => {
                    Object.keys(data).forEach(slug => {
                        const stats = data[slug];
                        
                        // Update clicks
                        const clickEl = document.querySelector(`[data-slug="${slug}"]`);
                        if (clickEl) {
                            const newCount = stats.clicks;
                            const currentCount = parseInt(clickEl.textContent);
                            if (newCount !== currentCount) {
                                clickEl.textContent = newCount;
                                clickEl.classList.add('updated');
                                setTimeout(() => clickEl.classList.remove('updated'), 600);
                            }
                        }
                        
                        // Update last accessed
                        const accessEl = document.querySelector(`[data-accessed="${slug}"]`);
                        if (accessEl && stats.last_accessed) {
                            const newTime = new Date(stats.last_accessed).toLocaleString('sv-SE', {
                                year: 'numeric', month: '2-digit', day: '2-digit',
                                hour: '2-digit', minute: '2-digit'
                            }).replace(' ', ' ');
                            if (accessEl.textContent !== newTime && accessEl.textContent !== 'Never') {
                                accessEl.textContent = newTime;
                                accessEl.classList.add('updated');
                                setTimeout(() => accessEl.classList.remove('updated'), 600);
                            } else if (accessEl.innerHTML.includes('Never')) {
                                accessEl.textContent = newTime;
                                accessEl.classList.add('updated');
                                setTimeout(() => accessEl.classList.remove('updated'), 600);
                            }
                        }
                    });
                })
                .catch(err => console.error('Failed to update stats:', err));
        }
        
        // Update every 5 seconds
        setInterval(updateStats, 5000);
    </script>
</head>
<body>
    <div class="container">
        <?php if (!empty($msg)) echo '<div class="message">'.$msg.'</div>'; ?>
        
        <form method="post">
            <input type="text" name="slug" placeholder="Shortcut" required>
            <input type="text" name="target" placeholder="URL" required>
            <button type="submit">Add Link</button>
        </form>
        
        <?php if ($suggested_slug): ?>
            <form method="post" style="background: #fff3cd; padding: 15px; border-radius: 5px; border: 1px solid #ffc107;">
                <strong>Slug is taken. Use suggested:</strong><br><br>
                <input type="text" name="slug" value="<?=htmlspecialchars($suggested_slug)?>" required>
                <input type="text" name="target" value="<?=htmlspecialchars($_POST["target"])?>" required>
                <button type="submit">Add with Suggested Slug</button>
            </form>
        <?php endif; ?>
        
        <h3>All Links (<?=count($all)?>)</h3>
        <table>
            <thead>
                <tr>
                    <?php
                    function sortLink($col, $label, $current_sort, $current_dir) {
                        $new_dir = ($current_sort === $col && $current_dir === 'ASC') ? 'DESC' : 'ASC';
                        $arrow = '';
                        if ($current_sort === $col) {
                            $arrow = $current_dir === 'ASC' ? ' ▲' : ' ▼';
                        }
                        return '<a href="?sort=' . $col . '&dir=' . $new_dir . '" style="color: white; text-decoration: none;">' . $label . $arrow . '</a>';
                    }
                    ?>
                    <th style="width: 150px;"><?=sortLink('slug', 'Shortcut', $sort_by, $sort_dir)?></th>
                    <th style="width: 35%;"><?=sortLink('target', 'URL', $sort_by, $sort_dir)?></th>
                    <th style="width: 80px;"><?=sortLink('clicks', 'Clicks', $sort_by, $sort_dir)?></th>
                    <th style="width: 130px;"><?=sortLink('created_at', 'Created', $sort_by, $sort_dir)?></th>
                    <th style="width: 130px;"><?=sortLink('last_accessed', 'Accessed', $sort_by, $sort_dir)?></th>
                    <th style="width: 70px;">Delete</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($all as $row): ?>
                    <tr>
                        <td style="padding-left: 15px;"><a href="/to/<?=htmlspecialchars($row["slug"])?>" target="_blank" style="color: #007bff; text-decoration: none; font-weight: bold;" title="Open short link"><?=htmlspecialchars($row["slug"])?></a></td>
                        <td class="url-cell"><a href="<?=htmlspecialchars($row["target"])?>" target="_blank" title="<?=htmlspecialchars($row["target"])?>"><?=htmlspecialchars($row["target"])?></a></td>
                        <td style="text-align: center;"><strong class="click-count" data-slug="<?=htmlspecialchars($row["slug"])?>"><?=$row["clicks"]?></strong></td>
                        <td style="font-size: 12px; color: #666;"><?=date('Y-m-d H:i', strtotime($row["created_at"]))?></td>
                        <td style="font-size: 12px; color: #666;" class="last-accessed" data-accessed="<?=htmlspecialchars($row["slug"])?>"><?=$row["last_accessed"] ? date('Y-m-d H:i', strtotime($row["last_accessed"])) : '<span style="color: #ccc;">Never</span>'?></td>
                        <td style="text-align: center;"><a href="?delete=<?=urlencode($row["slug"])?>" onclick="return confirm('Delete this link?')" class="btn-link btn-delete">Del</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <form method="get" style="margin-top: 30px;">
            <button type="submit" name="logout" value="1" class="btn-danger">Logout</button>
        </form>
    </div>
    
    <div class="password-btn" onclick="document.getElementById('passwordModal').style.display='block'">*</div>
    
    <div id="passwordModal" class="modal" onclick="if(event.target==this) this.style.display='none'">
        <div class="modal-content">
            <div class="modal-header">
                <span class="modal-close" onclick="document.getElementById('passwordModal').style.display='none'">&times;</span>
                Change Password
            </div>
            <form method="post" onsubmit="setTimeout(()=>document.getElementById('passwordModal').style.display='none', 100)">
                <input type="password" name="newpass" placeholder="New Password" required style="width: 100%; margin-bottom: 15px;">
                <button type="submit" style="width: 100%;">Change Password</button>
            </form>
        </div>
    </div>
</body>
</html>
