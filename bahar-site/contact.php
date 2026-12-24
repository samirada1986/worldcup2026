<?php
declare(strict_types=1);

/*
 * Contact form endpoint for the static site (config.js: BAHAR_FORM = './contact.php').
 * Stores each message for the admin panel (admin → پیام‌ها) and e-mails it to the first address
 * written in the contact page's "Studio" block. JSON in, JSON out.
 */

define('BAHAR_ADMIN', true);
require __DIR__ . '/admin/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function reply(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    reply(405, ['error' => 'Use POST.']);
}
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 65536), true);
if (!is_array($in)) {
    $in = $_POST;
}
// Honeypot: real visitors never fill it. Pretend success to bots.
if (trim((string)($in['_gotcha'] ?? $in['website'] ?? '')) !== '') {
    reply(200, ['ok' => true]);
}

$name    = trim((string)($in['name'] ?? ''));
$email   = trim((string)($in['email'] ?? ''));
$subject = preg_replace('/[^a-z]/', '', (string)($in['subject'] ?? 'other')) ?: 'other';
$message = trim((string)($in['message'] ?? ''));
$lang    = ($in['lang'] ?? '') === 'en' ? 'en' : 'fa';
$errors  = [];
if ($name === '' || mb_strlen($name) > 120) {
    $errors['name'] = 'required';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
    $errors['email'] = 'invalid';
}
if (mb_strlen($message) < 2 || mb_strlen($message) > 5000) {
    $errors['message'] = 'required';
}
if ($errors) {
    reply(422, ['error' => 'Validation failed.', 'details' => $errors]);
}
if (!rate_hit('contact:' . client_ip(), 5, 3600)) {
    reply(429, ['error' => 'Too many messages.']);
}

// Subject label and recipient come from the site's own data.
$site = read_json(DATA_FILE, []);
$label = $subject;
foreach ($site['contact']['subjects'] ?? [] as $s) {
    if ($s['key'] === $subject) {
        $label = (string)($s['label']['en'] ?? $subject);
    }
}
$to = '';
foreach ($site['contact']['blocks'] ?? [] as $b) {
    if (preg_match('/[^\s@<>]+@[^\s@<>]+\.[^\s@<>]+/', (string)($b['body']['en'] ?? '') . "\n" . (string)($b['body']['fa'] ?? ''), $m)) {
        $to = $m[0];
        break;
    }
}

$clean = static fn(string $v): string => trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v));
$mailed = false;
if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
    $host = preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $host = preg_replace('/[^a-z0-9.-]/i', '', $host) ?: 'localhost';
    $enc = static fn(string $v): string => preg_match('/[^\x20-\x7E]/', $v) ? '=?UTF-8?B?' . base64_encode($v) . '?=' : $v;
    $headers = implode("\r\n", [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . $enc('Website') . ' <no-reply@' . $host . '>',
        'Reply-To: ' . $enc(str_replace(['<', '>', '"', ',', ';'], '', $clean($name))) . ' <' . $email . '>',
    ]);
    $body = "Name: {$clean($name)}\r\nEmail: {$email}\r\nSubject: {$label}\r\nLanguage: {$lang}\r\n" . str_repeat('-', 40) . "\r\n"
        . preg_replace('/\r\n|\r|\n/', "\r\n", $message) . "\r\n";
    $mailed = @mail($to, $enc('[Website] ' . $label . ' — ' . $clean($name)), $body, $headers);
}

// Keep the message for the admin panel (latest 1000).
ensure_private();
$file = PRIVATE_DIR . '/messages.php';
$fh = fopen($file, 'c+');
if ($fh) {
    flock($fh, LOCK_EX);
    $raw = (string)stream_get_contents($fh);
    $all = json_decode(str_starts_with($raw, PRIVATE_GUARD) ? substr($raw, strlen(PRIVATE_GUARD)) : $raw, true) ?: [];
    $all[] = ['id' => bin2hex(random_bytes(6)), 'time' => time(), 'name' => $name, 'email' => $email, 'subject' => $label,
              'message' => $message, 'lang' => $lang, 'mailed' => $mailed, 'read' => false];
    $all = array_slice($all, -1000);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, PRIVATE_GUARD . json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    flock($fh, LOCK_UN);
    fclose($fh);
}
reply(200, ['ok' => true]);
