<?php
// frontend/contact.php
// Responsive contact form: sends email to admin (PHPMailer if available, otherwise mail()).
// - Requires news-api/config.php for mail settings (MAIL_FROM, MAIL_FROM_NAME, or CONTACT_RECEIVER).
// - Logs events to news-api/logs/contact.log

session_start();

// --- load config and helpers ---
require_once __DIR__ . '/../news-api/config.php';   // provides $pdo and mail settings
require_once __DIR__ . '/php-helpers.php';          // provides e(), short_text()
@include_once __DIR__ . '/../news-api/includes/navbar.php'; // optional navbar

// ensure logs dir exists
$logDir = __DIR__ . '/../news-api/logs';
if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
$logFile = $logDir . '/contact.log';

// helper to append to log
$log = function($line) use ($logFile) {
    @file_put_contents($logFile, "[".date('c')."] " . $line . PHP_EOL, FILE_APPEND | LOCK_EX);
};

// CSRF token: create if missing
if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['contact_csrf'];

// Rate limiting helper (session-based)
$maxPerHour = (int)($CONTACT_MAX_PER_HOUR ?? 5);
if (!isset($_SESSION['contact_submits'])) $_SESSION['contact_submits'] = [];

// POST handling
$errors = [];
$success = null;
$old = ['name'=>'','email'=>'','subject'=>'','message'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // gather and trim
    $old['name'] = trim((string)($_POST['name'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $old['subject'] = trim((string)($_POST['subject'] ?? ''));
    $old['message'] = trim((string)($_POST['message'] ?? ''));
    $honeypot = trim((string)($_POST['website'] ?? '')); // honeypot field should be empty
    $posted_csrf = $_POST['csrf'] ?? '';

    // basic checks
    if ($honeypot !== '') {
        // bot likely — quietly drop
        $log("Spam blocked (honeypot) from IP " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        // don't show error to user to avoid leaking honeypot
        $errors[] = 'Failed to send message.';
    }

    if (!hash_equals($_SESSION['contact_csrf'], (string)$posted_csrf)) {
        $errors[] = 'Invalid form submission. Refresh the page and try again.';
    }

    if ($old['name'] === '') $errors[] = 'Please enter your name.';
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($old['subject'] === '') $errors[] = 'Please enter a subject.';
    if ($old['message'] === '' || mb_strlen($old['message']) < 10) $errors[] = 'Please enter a message (at least 10 characters).';

    // session-based rate limit: count last 60 minutes
    $now = time();
    $_SESSION['contact_submits'] = array_filter($_SESSION['contact_submits'], function($ts) use($now){
        return ($now - $ts) < 3600;
    });
    if (count($_SESSION['contact_submits']) >= $maxPerHour) {
        $errors[] = 'You have sent too many messages recently. Please try again later.';
    }

    if (empty($errors)) {
        // prepare email
        $senderName = $old['name'];
        $senderEmail = $old['email'];
        $subject = substr($old['subject'], 0, 200);
        $messageBody = $old['message'];

        $siteFrom = $MAIL_FROM ?? 'no-reply@example.com';
        $siteFromName = $MAIL_FROM_NAME ?? 'Website';
        $to = $CONTACT_RECEIVER ?? $siteFrom;
        $toName = $CONTACT_RECEIVER_NAME ?? 'Site Contact';

        $fullMessage = "Contact form message received\n\n";
        $fullMessage .= "From: {$senderName} <{$senderEmail}>\n";
        $fullMessage .= "Subject: {$subject}\n";
        $fullMessage .= "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
        $fullMessage .= "User Agent: " . ($_SERVER['HTTP_USER_AGENT'] ?? '') . "\n";
        $fullMessage .= "----\n\n";
        $fullMessage .= $messageBody . "\n\n";
        $fullMessage .= "----\nSent from site at " . ($_SERVER['HTTP_HOST'] ?? 'unknown');

        // try sending via PHPMailer if available (Composer autoload)
        $sent = false;
        $sendError = null;

        // attempt to require composer autoload from common locations
        $autoloadCandidates = [
            __DIR__ . '/../vendor/autoload.php',
            __DIR__ . '/../../vendor/autoload.php',
            __DIR__ . '/../news-api/vendor/autoload.php'
        ];
        foreach ($autoloadCandidates as $c) {
            if (file_exists($c)) { require_once $c; break; }
        }

        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            try {
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                if (!empty($SMTP_HOST)) {
                    $mail->isSMTP();
                    $mail->Host = $SMTP_HOST;
                    $mail->SMTPAuth = !empty($SMTP_USER);
                    if (!empty($SMTP_USER)) $mail->Username = $SMTP_USER;
                    if (!empty($SMTP_PASS)) $mail->Password = $SMTP_PASS;
                    if (!empty($SMTP_SECURE)) $mail->SMTPSecure = $SMTP_SECURE;
                    if (!empty($SMTP_PORT)) $mail->Port = $SMTP_PORT;
                }
                $mail->setFrom($siteFrom, $siteFromName);
                $mail->addAddress($to, $toName);
                $mail->addReplyTo($senderEmail, $senderName);
                $mail->Subject = $subject;
                $mail->Body = $fullMessage;
                $mail->isHTML(false);
                $mail->send();
                $sent = true;
            } catch (Exception $e) {
                $sendError = 'PHPMailer error: ' . $e->getMessage();
                $log($sendError);
            }
        }

        // fallback to native mail()
        if (!$sent) {
            $headers = "From: " . $siteFromName . " <" . $siteFrom . ">\r\n";
            $headers .= "Reply-To: " . $senderName . " <" . $senderEmail . ">\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $ok = @mail($to, $subject, $fullMessage, $headers);
            if ($ok) $sent = true;
            else {
                $sendError = 'mail() failed';
                $log($sendError);
            }
        }

        if ($sent) {
            // record submit timestamp for rate-limiting
            $_SESSION['contact_submits'][] = $now;
            // regenerate CSRF token to prevent replay
            $_SESSION['contact_csrf'] = bin2hex(random_bytes(16));
            $csrf_token = $_SESSION['contact_csrf'];

            $success = 'Thank you — your message has been sent.';
            $log("Contact sent from {$senderEmail} to {$to} (subject: {$subject}) IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            // clear form fields
            $old = ['name'=>'','email'=>'','subject'=>'','message'=>''];
        } else {
            $errors[] = 'Failed to send message. Please try again later.';
            $log("Contact send FAILED from {$senderEmail} to {$to}: " . ($sendError ?? 'unknown'));
        }
    } // end no errors
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Contact — MyNews</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body{font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial;background:#faf9f7;color:#111}
  </style>
</head>
<body>
  <?php @include_once __DIR__ . '/../news-api/includes/navbar.php'; ?>

  <main class="max-w-3xl mx-auto p-6">
    <h1 class="text-2xl font-semibold mb-3">Contact</h1>
    <p class="text-sm text-gray-600 mb-6">Send a message to the editorial team. We aim to respond within 2 business days.</p>

    <?php if ($success): ?>
      <div class="bg-green-50 border border-green-200 text-green-800 p-4 rounded mb-4"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded mb-4">
        <?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="bg-white p-6 rounded shadow" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf_token) ?>">
      <!-- honeypot (hidden) -->
      <div style="display:none">
        <label>Leave this field empty</label>
        <input type="text" name="website" value="">
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
        <div>
          <label class="block text-sm mb-1">Name</label>
          <input name="name" type="text" required class="w-full border px-3 py-2 rounded" value="<?= e($old['name']) ?>">
        </div>
        <div>
          <label class="block text-sm mb-1">Email</label>
          <input name="email" type="email" required class="w-full border px-3 py-2 rounded" value="<?= e($old['email']) ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="block text-sm mb-1">Subject</label>
        <input name="subject" type="text" required class="w-full border px-3 py-2 rounded" value="<?= e($old['subject']) ?>">
      </div>

      <div class="mb-3">
        <label class="block text-sm mb-1">Message</label>
        <textarea name="message" rows="6" required class="w-full border px-3 py-2 rounded"><?= e($old['message']) ?></textarea>
      </div>

      <div class="flex items-center justify-between">
        <div class="text-sm text-gray-500">We respect your privacy — your details will not be shared.</div>
        <button type="submit" class="bg-amber-600 text-white px-4 py-2 rounded">Send message</button>
      </div>
    </form>

    <div class="text-xs text-gray-500 mt-4">If you experience problems sending the form, check `news-api/logs/contact.log` for errors (server log).</div>
  </main>

  <footer class="bg-white border-t mt-8">
    <div class="max-w-3xl mx-auto px-4 py-6 text-sm text-gray-600">© <?= date('Y') ?> MyNews</div>
  </footer>
</body>
</html>
<?php include_once __DIR__ . '/../news-api/includes/footer.php'; ?>
