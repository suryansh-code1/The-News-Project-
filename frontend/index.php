<?php
// --- Small helper definitions (paste this right after your config include) ---
if (!function_exists('e')) {
    /**
     * Escape for HTML output (short helper)
     * Usage: e($string)
     */
    function e($s) {
        return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('short_text')) {
    /**
     * Strip tags and shorten text safely
     * Usage: short_text($html, $len = 140)
     */
    function short_text($html, $len = 140) {
        $text = trim(strip_tags($html ?? ''));
        if (mb_strlen($text) <= $len) return $text;
        return mb_substr($text, 0, $len - 1) . '…';
    }
}
// --- end helpers ---?>
<?php require_once '../news-api/config.php'; ?>
<?php
// ---------- Your original data-fetch block starts here (untouched) ----------
$errors = [];
$featured = null;
$latest = [];
$trending = [];

try {
    // Prefer articles explicitly pushed to homepage
    $sqlFeatured = "
      SELECT a.*, au.name AS author_name, s.name AS section_name
      FROM articles a
      LEFT JOIN authors au ON a.author_id = au.id
      LEFT JOIN sections s ON a.section_id = s.id
      WHERE a.show_on_homepage = 1
      GROUP BY a.id
      ORDER BY a.published_at DESC
      LIMIT 1
    ";
    $stmt = $pdo->query($sqlFeatured);
    $featured = $stmt->fetch(PDO::FETCH_ASSOC);

    $sqlLatest = "
      SELECT a.*, au.name AS author_name, s.name AS section_name
      FROM articles a
      LEFT JOIN authors au ON a.author_id = au.id
      LEFT JOIN sections s ON a.section_id = s.id
      WHERE a.show_on_homepage = 1
      GROUP BY a.id
      ORDER BY a.published_at DESC
      LIMIT 6 OFFSET 1
    ";
    $stmt = $pdo->query($sqlLatest);
    $latest = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // fallback if no homepage-flagged articles
    if (!$featured) {
        $stmt = $pdo->query("
          SELECT a.*, au.name AS author_name, s.name AS section_name
          FROM articles a
          LEFT JOIN authors au ON a.author_id = au.id
          LEFT JOIN sections s ON a.section_id = s.id
          GROUP BY a.id
          ORDER BY a.published_at DESC
          LIMIT 1
        ");
        $featured = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->query("
          SELECT a.*, au.name AS author_name, s.name AS section_name
          FROM articles a
          LEFT JOIN authors au ON a.author_id = au.id
          LEFT JOIN sections s ON a.section_id = s.id
          GROUP BY a.id
          ORDER BY a.published_at DESC
          LIMIT 6 OFFSET 1
        ");
        $latest = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // trending: 5 most recent (simple)
    $stmt = $pdo->query("SELECT id, title, published_at FROM articles ORDER BY published_at DESC LIMIT 5");
    $trending = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $t) {
    $errors[] = 'DB error: ' . $t->getMessage();
}
// ---------- Your original data-fetch block ends here ----------
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MyNews — Home</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Merriweather:wght@300;400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
  <style>
    body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial;background:#faf9f7;color:#111}
    .serif{font-family:"Merriweather",Georgia,serif}
    .hero-image{width:100%;height:420px;object-fit:cover;border-radius:8px}
    .article-image{width:100%;height:180px;object-fit:cover;border-radius:6px}
    
    /* DESKTOP: floating social links */
    .social-links {
      position: fixed;
      top: 50%;
      left: 1rem; /* Padding from edge */
      transform: translateY(-50%);
      z-index: 40; /* Below sticky navbar */
    }
    .social-links ul { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 4px; }
    .social-links li a { display: flex; justify-content: center; align-items: center; width: 45px; height: 45px; color: white; font-size: 1.25rem; transition: all 0.2s ease; text-decoration: none; border-radius: 9999px; }
    .social-links li a:hover { transform: scale(1.1); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }

    /* Icon Background Colors */
    .social-fb { background-color: #3b5998; }
    .social-yt { background-color: #FF0000; }
    .social-x { background-color: #000000; }
    
    /* MOBILE (< 1024px) Styles */
    @media (max-width: 1023px) {
        .hero-image { height: 250px; }
        .article-image { height: 200px; }
        h1.serif { font-size: 1.75rem; line-height: 1.2; }
        main { padding-left: 1rem; padding-right: 1rem; }
        
        /* MOBILE Social Links: Move to bottom bar */
        .social-links {
          position: fixed;
          top: 50%;
          left: 1rem;
          transform: translateY(-50%);
          z-index: 40;
          /* ADD THIS LINE 👇 */
          transition: opacity 0.3s ease, transform 0.3s ease;
        }
        .social-links ul { flex-direction: row; justify-content: space-around; }
        .social-links li a:hover { transform: none; box-shadow: none; }
        body { padding-bottom: 70px; } /* Prevent footer overlap */
    }
    /* ADD THIS: This class will be used by JavaScript to hide the icons */
      .social-links.is-hidden {
          opacity: 0;
          pointer-events: none; /* Make it unclickable when hidden */
          transform: translateY(-50%) translateX(-100%); /* Slide it out to the left */
      }
  </style>
</head>
<body>
  <?php include '../news-api/includes/navbar.php'; ?>
  <?php
$breakingItems = include __DIR__ . '/../news-api/admin/list_breaking.php';
?>

<marquee> 
  <?php if (!empty($breakingItems)): foreach ($breakingItems as $it): ?>
    <?= htmlspecialchars($it['title']) ?> &nbsp; • &nbsp;
  <?php endforeach; else: ?>
    Breaking News: No updates.
  <?php endif; ?>
</marquee>

  
  <div class="social-links" id="social-links">
    <ul>
      <li><a href="https://www.facebook.com/powerpolitics/" class="social-fb" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a></li>
      <li><a href="https://www.youtube.com/powerpolitics/" class="social-yt" aria-label="YouTube"><i class="fab fa-youtube"></i></a></li>
      <li><a href="https://twitter.com/powerpolitics/" class="social-x" aria-label="X/Twitter"><i class="fa-brands fa-x-twitter"></i></a></li>
    </ul>
  </div>

  <main class="max-w-7xl mx-auto p-4 md:p-6">
    <?php if (!empty($errors)): ?>
      <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded mb-4">
        <strong>Errors</strong> <div><?= e(implode(' / ', $errors)) ?></div>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
      <section class="lg:col-span-2">
        <?php if ($featured): ?>
          <article class="bg-white p-4 rounded-lg shadow h-full">
            <a href="article.php?id=<?= (int)$featured['id'] ?>">
              <img src="<?= e($featured['image'] ?: 'https://placehold.co/1400x700/EFEFEF/AAAAAA?text=Featured') ?>" alt="Featured article image" class="hero-image">
              <div class="mt-3">
                <?php if(!empty($featured['kicker'])): ?><div class="text-sm text-gray-500"><?= e($featured['kicker']) ?></div><?php endif; ?>
                <h1 class="serif text-2xl md:text-3xl font-bold mt-1"><?= e($featured['title']) ?></h1>
                <div class="text-sm text-gray-600 mt-2"><?= e(short_text($featured['excerpt'] ?: $featured['content'], 220)) ?></div>
                <div class="text-xs text-gray-500 mt-2">By <?= e($featured['author_name'] ?? 'Unknown') ?> · <?= date('M j, Y', strtotime($featured['published_at'])) ?></div>
              </div>
            </a>
          </article>
        <?php else: ?>
          <div class="bg-white p-6 rounded-lg shadow text-gray-600">No featured article available.</div>
        <?php endif; ?>
      </section>
      <aside>
        <div class="bg-white p-4 rounded-lg shadow-sm">
          <div class="flex justify-between items-center mb-2"> <h3 class="font-semibold">Trending</h3> <a href="#" class="text-sm text-gray-500">See all</a> </div>
          <ol class="list-decimal list-inside space-y-3">
            <?php if (!empty($trending)): foreach($trending as $t): ?>
              <li> <a href="article.php?id=<?= (int)$t['id'] ?>" class="font-medium"><?= e($t['title']) ?></a> <div class="text-xs text-gray-500"><?= date('M j, Y', strtotime($t['published_at'])) ?></div> </li>
            <?php endforeach; else: ?> <li class="text-gray-500">No trending articles.</li> <?php endif; ?>
          </ol>
        </div>
      </aside>
    </div>

    <section>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (!empty($latest)): foreach ($latest as $item): ?>
          <article class="bg-white p-4 rounded-lg shadow-sm">
            <a href="article.php?id=<?= (int)$item['id'] ?>">
              <img src="<?= e($item['image'] ?: 'https://placehold.co/800x500/EFEFEF/AAAAAA?text=Article') ?>" class="article-image mb-3" alt="">
              <div class="text-sm text-gray-500"><?= e($item['kicker'] ?? '') ?></div>
              <h3 class="serif text-lg font-semibold"><?= e($item['title']) ?></h3>
              <p class="text-sm text-gray-700 mt-2"><?= e(short_text($item['excerpt'] ?: $item['content'], 130)) ?></p>
              <div class="text-xs text-gray-500 mt-2">By <?= e($item['author_name'] ?? 'Unknown') ?> · <?= date('M j, Y', strtotime($item['published_at'])) ?></div>
            </a>
          </article>
        <?php endforeach; else: ?>
          <div class="bg-white p-6 rounded-lg shadow text-gray-600 md:col-span-3">No recent articles.</div>
        <?php endif; ?>
      </div>
    </section>
  </main>
  <br>
  <?php include_once __DIR__ . '/../news-api/includes/footer.php'; ?>
  <!-- <footer class="bg-white border-t mt-6">
    <div class="max-w-7xl mx-auto px-4 py-8 text-sm text-gray-600">© <?= date('Y') ?> MyNews</div> -->
  <!-- </footer> -->
   <!-- ADD THIS SCRIPT: It handles hiding the social links when the footer is visible -->
<script>
  document.addEventListener('DOMContentLoaded', function() {
    // Find the elements on the page
    const socialLinks = document.getElementById('social-links');
    const footer = document.getElementById('page-footer');

    // If either element doesn't exist, do nothing
    if (!socialLinks || !footer) return;

    // This function checks if the footer is visible
    function checkFooterVisibility() {
      const footerTop = footer.getBoundingClientRect().top;
      const windowHeight = window.innerHeight;

      // If the top of the footer has entered the screen...
      if (footerTop < windowHeight) {
        // ...hide the social links.
        socialLinks.classList.add('is-hidden');
      } else {
        // ...otherwise, show them.
        socialLinks.classList.remove('is-hidden');
      }
    }

    // Run the check whenever the user scrolls
    window.addEventListener('scroll', checkFooterVisibility);
    // Also run the check once when the page first loads
    checkFooterVisibility();
  });
</script>
</body>
</html>

