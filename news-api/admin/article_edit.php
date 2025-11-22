<?php
// news-api/admin/article_edit.php
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../config.php'; // provides $pdo

require_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = $id > 0;

// fetch authors, tags, sections
$authors = $pdo->query("SELECT id, name FROM authors ORDER BY name")->fetchAll();
$tagsList = $pdo->query("SELECT id, name FROM tags ORDER BY name")->fetchAll();
$sections = $pdo->query("SELECT id, name, slug FROM sections ORDER BY id")->fetchAll();

$article = [
    'title'=>'', 'slug'=>'', 'kicker'=>'', 'excerpt'=>'', 'content'=>'',
    'image'=>'', 'author_id'=>null, 'published_at'=>date('Y-m-d\TH:i'), 'section_id'=>null, 'show_on_homepage'=>0
];
$articleTags = [];

if ($editing) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id=:id LIMIT 1");
    $stmt->execute([':id'=>$id]);
    $a = $stmt->fetch();
    if (!$a) { echo "Article not found"; exit; }
    $a['published_at'] = date('Y-m-d\TH:i', strtotime($a['published_at']));
    $article = $a;

    $tstmt = $pdo->prepare("SELECT t.name FROM article_tag at JOIN tags t ON at.tag_id = t.id WHERE at.article_id = :id");
    $tstmt->execute([':id'=>$id]);
    $articleTags = array_column($tstmt->fetchAll(), 'name');
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $kicker = trim($_POST['kicker'] ?? '');
        $excerpt = trim($_POST['excerpt'] ?? '');
        $content = $_POST['content'] ?? '';
        $author_id = (int)($_POST['author_id'] ?? 0) ?: null;
        $published_at = $_POST['published_at'] ?? date('Y-m-d\TH:i');
        $tagsRaw = trim($_POST['tags'] ?? '');
        $section_id = (int)($_POST['section_id'] ?? 0) ?: null;
        $show_on_homepage = isset($_POST['show_on_homepage']) ? 1 : 0;

        if ($title === '') $errors[] = 'Title is required';

        // uploads dir selection (prefer central news-api/uploads)
        $preferredUploads = realpath(__DIR__ . '/../uploads');
        $uploadsDir = $preferredUploads ?: (__DIR__ . '/uploads');
        if (!is_dir($uploadsDir)) {
            if (!@mkdir($uploadsDir, 0775, true)) $errors[] = 'Uploads dir could not be created: ' . htmlspecialchars($uploadsDir);
        }
        if (!is_writable($uploadsDir)) {
            @chmod($uploadsDir, 0775);
            if (!is_writable($uploadsDir)) $errors[] = 'Uploads directory not writable: ' . htmlspecialchars($uploadsDir);
        }

        // image upload (safe/fallback)
        $imagePath = $article['image'] ?? '';
        if (!empty($_FILES['image']['name'])) {
            $up = $_FILES['image'];
            $uploadErrors = [
                UPLOAD_ERR_OK => 'UPLOAD_ERR_OK',
                UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds upload_max_filesize.',
                UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds MAX_FILE_SIZE.',
                UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
            ];
            if ($up['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Image upload error: ' . ($uploadErrors[$up['error']] ?? ('Code ' . (int)$up['error']));
            } else {
                // determine mime robustly
                $mime = null;
                if (function_exists('finfo_open')) {
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    if ($finfo) { $mime = finfo_file($finfo, $up['tmp_name']); finfo_close($finfo); }
                }
                if (empty($mime) && function_exists('mime_content_type')) $mime = mime_content_type($up['tmp_name']);
                if (empty($mime)) $mime = $up['type'] ?? null;
                $allowed = ['image/jpeg','image/png','image/webp'];
                if (!in_array($mime, $allowed)) {
                    $errors[] = 'Only JPG, PNG, WEBP allowed for images (detected: ' . htmlspecialchars($mime) . ')';
                } elseif ($up['size'] > 4 * 1024 * 1024) {
                    $errors[] = 'Image must be ≤ 4MB.';
                } else {
                    $ext = pathinfo($up['name'], PATHINFO_EXTENSION) ?: 'jpg';
                    $fn = uniqid('img_') . '.' . $ext;
                    $dest = rtrim($uploadsDir, '/') . '/' . $fn;
                    if (!move_uploaded_file($up['tmp_name'], $dest)) {
                        $errors[] = 'Failed to move uploaded file to uploads. Check permissions.';
                    } else {
                        // delete old image if stored locally
                        if (!empty($imagePath) && strpos($imagePath, '/uploads/') !== false) {
                            $possible = $_SERVER['DOCUMENT_ROOT'] . $imagePath;
                            if (file_exists($possible)) @unlink($possible);
                        }
                        // set public path (best-effort)
                        $publicBase = '/news-api/uploads';
                        $imagePath = rtrim($publicBase, '/') . '/' . $fn;
                    }
                }
            }
        }

        // if no blocking errors, insert/update
        if (empty($errors)) {
            try {
                if ($editing) {
                    $sql = "UPDATE articles SET title=:title, slug=:slug, kicker=:kicker, excerpt=:excerpt, content=:content, image=:image, author_id=:author_id, published_at=:published_at, section_id=:section_id, show_on_homepage=:show_on_homepage WHERE id=:id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':title'=>$title,
                        ':slug'=>$slug ?: preg_replace('/[^a-z0-9\-]/','',strtolower(str_replace(' ','-',$title))),
                        ':kicker'=>$kicker,
                        ':excerpt'=>$excerpt,
                        ':content'=>$content,
                        ':image'=>$imagePath,
                        ':author_id'=>$author_id,
                        ':published_at'=>date('Y-m-d H:i:s', strtotime($published_at)),
                        ':section_id'=>$section_id,
                        ':show_on_homepage'=>$show_on_homepage,
                        ':id'=>$id
                    ]);
                    $article_id = $id;
                    $success = 'Article updated';
                } else {
                    $sql = "INSERT INTO articles (title, slug, kicker, excerpt, content, image, author_id, published_at, section_id, show_on_homepage) VALUES (:title,:slug,:kicker,:excerpt,:content,:image,:author_id,:published_at,:section_id,:show_on_homepage)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':title'=>$title,
                        ':slug'=>$slug ?: preg_replace('/[^a-z0-9\-]/','',strtolower(str_replace(' ','-',$title))),
                        ':kicker'=>$kicker,
                        ':excerpt'=>$excerpt,
                        ':content'=>$content,
                        ':image'=>$imagePath,
                        ':author_id'=>$author_id,
                        ':published_at'=>date('Y-m-d H:i:s', strtotime($published_at)),
                        ':section_id'=>$section_id,
                        ':show_on_homepage'=>$show_on_homepage
                    ]);
                    $article_id = (int)$pdo->lastInsertId();
                    $success = 'Article created';
                    $editing = true;
                    $id = $article_id;
                }

                // tags handling (same as before)
                $pdo->prepare("DELETE FROM article_tag WHERE article_id = :id")->execute([':id'=>$article_id]);
                $tags = array_filter(array_map('trim', explode(',', $tagsRaw)));
                foreach ($tags as $tname) {
                    if ($tname === '') continue;
                    $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = :n LIMIT 1");
                    $stmt->execute([':n'=>$tname]);
                    $row = $stmt->fetch();
                    if ($row) $tagId = $row['id'];
                    else {
                        $stmt2 = $pdo->prepare("INSERT INTO tags (name) VALUES (:n)");
                        $stmt2->execute([':n'=>$tname]);
                        $tagId = (int)$pdo->lastInsertId();
                    }
                    $pdo->prepare("INSERT INTO article_tag (article_id, tag_id) VALUES (:a, :t)")->execute([':a'=>$article_id, ':t'=>$tagId]);
                }

                // reload article
                $stmt = $pdo->prepare("SELECT * FROM articles WHERE id=:id LIMIT 1");
                $stmt->execute([':id'=>$article_id]);
                $article = $stmt->fetch();
                $article['published_at'] = date('Y-m-d\TH:i', strtotime($article['published_at']));
                $tstmt = $pdo->prepare("SELECT t.name FROM article_tag at JOIN tags t ON at.tag_id = t.id WHERE at.article_id = :id");
                $tstmt->execute([':id'=>$article_id]);
                $articleTags = array_column($tstmt->fetchAll(), 'name');

            } catch (Exception $ex) {
                $errors[] = 'DB error: ' . $ex->getMessage();
            }
        }
    }
}

// small escape
function esc($s){ return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= $editing ? 'Edit' : 'Create' ?> Article</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen">
  <div class="max-w-4xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-semibold"><?= $editing ? 'Edit' : 'Create' ?> Article</h1>
      <div><a href="articles.php" class="text-sm text-gray-600">← Back to articles</a></div>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded mb-4">
        <strong>Errors</strong>
        <ul><?php foreach($errors as $err): ?><li><?= esc($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <?php if ($success): ?><div class="bg-green-50 border border-green-200 text-green-700 p-4 rounded mb-4"><?= esc($success) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="bg-white p-6 rounded shadow">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">

      <div class="mb-3"><label class="block text-sm mb-1">Title</label><input name="title" required value="<?= esc($article['title'] ?? '') ?>" class="w-full border px-3 py-2 rounded"></div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
        <div><label class="block text-sm mb-1">Slug</label><input name="slug" value="<?= esc($article['slug'] ?? '') ?>" class="w-full border px-3 py-2 rounded"></div>
        <div><label class="block text-sm mb-1">Kicker</label><input name="kicker" value="<?= esc($article['kicker'] ?? '') ?>" class="w-full border px-3 py-2 rounded"></div>
        <div><label class="block text-sm mb-1">Published at</label><input name="published_at" type="datetime-local" value="<?= esc($article['published_at']) ?>" class="w-full border px-3 py-2 rounded"></div>
      </div>

      <div class="mb-3"><label class="block text-sm mb-1">Excerpt</label><textarea name="excerpt" class="w-full border px-3 py-2 rounded" rows="3"><?= esc($article['excerpt'] ?? '') ?></textarea></div>

      <div class="mb-3"><label class="block text-sm mb-1">Content (HTML allowed)</label><textarea name="content" class="w-full border px-3 py-2 rounded" rows="12"><?= esc($article['content'] ?? '') ?></textarea></div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
        <div>
          <label class="block text-sm mb-1">Author</label>
          <select name="author_id" class="w-full border px-3 py-2 rounded">
            <option value="">— Select author —</option>
            <?php foreach($authors as $au): ?>
              <option value="<?= (int)$au['id'] ?>" <?= ($article['author_id'] == $au['id']) ? 'selected':'' ?>><?= esc($au['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-sm mb-1">Section / Page</label>
          <select name="section_id" class="w-full border px-3 py-2 rounded">
            <option value="">— Select section —</option>
            <?php foreach($sections as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= ($article['section_id'] == $s['id']) ? 'selected':'' ?>><?= esc($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label class="block text-sm mb-1">Show on homepage</label>
          <div class="mt-1">
            <label class="inline-flex items-center gap-2">
              <input type="checkbox" name="show_on_homepage" value="1" <?= (!empty($article['show_on_homepage']) ? 'checked' : '') ?> class="form-checkbox">
              <span class="text-sm">Push to homepage</span>
            </label>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label class="block text-sm mb-1">Tags (comma separated)</label>
        <input name="tags" value="<?= esc(implode(', ', $articleTags)) ?>" class="w-full border px-3 py-2 rounded">
      </div>

      <div class="mb-4">
        <label class="block text-sm mb-1">Image (JPG/PNG/WEBP ≤4MB)</label>
        <?php if (!empty($article['image'])): ?><div class="mb-2"><img src="<?= esc($article['image']) ?>" class="w-48 h-28 object-cover rounded"></div><?php endif; ?>
        <input type="file" name="image" accept="image/*">
      </div>

      <div class="flex gap-3"><button class="px-4 py-2 bg-amber-600 text-white rounded"><?= $editing ? 'Update' : 'Create' ?></button><?php if ($editing): ?><a href="article_edit.php" class="px-4 py-2 border rounded">Create new</a><?php endif; ?></div>
    </form>
  </div>
</body>
</html>
