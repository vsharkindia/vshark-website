<?php
/*
 * VShark Solutions — contact form handler for the production server.
 * Receives the enquiry form from contact.html, emails it (with the optional attachment) and
 * redirects to thanks.html. No external libraries. Sends through, in order of preference:
 *   1. Microsoft 365 (Graph API, app-only)  — 'graph' settings; same app as netlify/functions/enquiry.mjs
 *   2. SMTP                                 — 'smtp' settings
 *   3. PHP mail()
 *
 * Settings live in enquiry-config.php on the server, never in the repository (copy enquiry-config.sample.php).
 * Preferred location: one folder ABOVE the web root (e.g. domains/<site>/enquiry-config.php), so it can never be
 * downloaded; next to this file also works (.htaccess denies it).
 * On Netlify this file is not published: netlify/functions/enquiry.mjs answers /send-enquiry.php instead.
 */

declare(strict_types=1);

const MAX_BYTES = 3 * 1024 * 1024;                       // matches the "max 3 MB" on the form (and the Netlify function)
const ALLOWED_EXT = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'stl', 'step', 'stp', 'igs', 'iges', 'obj', 'ply', 'zip'];

/** Real file types, so webmail can preview attachments (PDF, images, Word) instead of showing a bare download. */
const MIME = ['pdf' => 'application/pdf', 'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic',
    'stl' => 'model/stl', 'step' => 'model/step', 'stp' => 'model/step', 'igs' => 'model/iges', 'iges' => 'model/iges',
    'obj' => 'model/obj', 'ply' => 'application/octet-stream', 'zip' => 'application/zip'];

/** Time check: js/contact.js sends how long the form was open (form_ms). People need more than a few seconds;
    bots post instantly or never run the script. Every live contact page sends the field (pages built from 1 Dec 2026
    on), so a missing field is not emailed. It could still be a real visitor with JavaScript switched off, so the text
    is kept on the server (enquiry-data/held, one folder above public_html) for a person to look at. */
const MIN_FORM_MS = 4000;
const REQUIRE_FORM_MS = true;
const HELD_MAX = 500;    // stop keeping held submissions past this many folders (a bot cannot fill the disk)

/** Links in an enquiry are almost always spam (the 30 Nov bot sent a telegra.ph link). Real visitors get a
    message asking them to remove the link; files can be attached or emailed instead. */
function has_link(string $s): bool {
    return (bool)preg_match('~(https?:|ftp:)//|www\.|\[url|<a\s|\b[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}/[^\s]~i', $s);
}

/** Spam is answered with the plain thank-you page (no ?sent=1, so no conversion) and nothing is emailed. */
/** Keeps the text of a submission that failed the time check (no attachment), then answers like spam. */
function hold(string $why): void {
    $base = data_dir('held');
    if ($base && count(glob($base . '/*', GLOB_ONLYDIR) ?: []) < HELD_MAX
            && ($dir = data_dir('held/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4))))) {
        $lines = ["Held: $why", 'Time (UTC): ' . gmdate('Y-m-d H:i:s'), 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? ''), ''];
        foreach (['name' => 120, 'company' => 160, 'email' => 200, 'phone' => 60, 'interest' => 160, 'message' => 8000] as $k => $max) {
            $lines[] = ucfirst($k) . ': ' . field($k, $max);
        }
        file_put_contents($dir . '/enquiry.txt', implode("
", $lines));
    }
    spam($why . ', held for review');
}

function spam(string $why): void {
    error_log('send-enquiry: spam dropped (' . $why . ')');
    go('/thanks.html');
}

/** When the form is posted from another of our sites (e.g. the pages on the vendor's server post here),
    send the visitor back to that site. Only these origins are trusted. */
const RETURN_ORIGINS = ['https://www.vsharksolutions.com', 'https://vsharksolutions.com', 'https://vsharksolutions.org', 'https://www.vsharksolutions.org'];
function site(): string {
    $o = rtrim((string)($_SERVER['HTTP_ORIGIN'] ?? ''), '/');
    if ($o === '' && !empty($_SERVER['HTTP_REFERER'])) {
        $p = parse_url((string)$_SERVER['HTTP_REFERER']);
        $o = isset($p['scheme'], $p['host']) ? $p['scheme'] . '://' . $p['host'] : '';
    }
    return in_array($o, RETURN_ORIGINS, true) && $o !== 'https://' . ($_SERVER['HTTP_HOST'] ?? '') ? $o : '';
}
function go(string $path): void {
    header('Location: ' . site() . $path, true, 303);
    exit;
}
function back(string $code): void {
    go('/contact.html?error=' . rawurlencode($code) . '#enquiry');
}
function field(string $k, int $max = 200): string {
    $v = trim((string)($_POST[$k] ?? ''));
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}
function one_line(string $v): string {                    // header-injection guard
    return trim(preg_replace('/[\r\n]+/', ' ', $v) ?? '');
}

/** Private folder for rate-limit counters and saved enquiries: next to enquiry-config.php, outside the web root. */
function data_dir(string $sub): ?string {
    $d = dirname(__DIR__) . '/enquiry-data/' . $sub;
    if (!is_dir($d) && !@mkdir($d, 0700, true)) { error_log("send-enquiry: cannot create $d"); return null; }
    return $d;
}

/** Per-visitor limit: at most $perHour submissions per hour and $perDay per day from one IP address. */
function rate_limited(string $ip, int $perHour = 5, int $perDay = 20): bool {
    $dir = data_dir('ratelimit');
    if (!$dir || $ip === '') return false;                // never block real visitors because of a server problem
    $file = $dir . '/' . hash('sha256', $ip);              // no plain IP addresses on disk
    $now = time();
    $fp = @fopen($file, 'c+');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    $times = array_filter(array_map('intval', explode(',', (string)stream_get_contents($fp))), fn($t) => $t > $now - 86400);
    $lastHour = count(array_filter($times, fn($t) => $t > $now - 3600));
    $blocked = $lastHour >= $perHour || count($times) >= $perDay;
    if (!$blocked) $times[] = $now;
    ftruncate($fp, 0); rewind($fp); fwrite($fp, implode(',', $times));
    flock($fp, LOCK_UN); fclose($fp);
    if (mt_rand(1, 50) === 1) {                            // occasional clean-up of old counters
        foreach (glob($dir . '/*') ?: [] as $old) if (filemtime($old) < $now - 86400) @unlink($old);
    }
    return $blocked;
}

/** Cloudflare Turnstile (free CAPTCHA). Active only when 'turnstile' => ['secret' => …] is set in the config. */
function turnstile_ok(array $t, string $ip): bool {
    if (empty($t['secret'])) return true;
    $token = (string)($_POST['cf-turnstile-response'] ?? '');
    if ($token === '') return false;
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $t['secret'], 'response' => $token, 'remoteip' => $ip])]);
    $res = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    if (empty($res['success'])) error_log('send-enquiry: Turnstile failed: ' . implode(',', (array)($res['error-codes'] ?? ['no response'])));
    return !empty($res['success']);
}

/** Does the file content match its extension? Blocks programs and scripts renamed to an allowed extension. */
function content_ok(string $ext, string $data): bool {
    $head = substr($data, 0, 4096);
    foreach (["MZ", "\x7FELF", "#!", "\xCA\xFE\xBA\xBE", "\xFE\xED\xFA"] as $bad) if (strncmp($head, $bad, strlen($bad)) === 0) return false;
    if (preg_match('/<\?php|<script\b|<html\b|<svg\b/i', $head)) return false;
    $text = !preg_match('/[\x00-\x08\x0E-\x1F]/', $head);  // plain text (no control bytes)
    switch ($ext) {
        case 'pdf':  return strncmp($head, '%PDF-', 5) === 0;
        case 'png':  return strncmp($head, "\x89PNG\r\n\x1A\n", 8) === 0;
        case 'jpg': case 'jpeg': return strncmp($head, "\xFF\xD8\xFF", 3) === 0;
        case 'webp': return strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP';
        case 'heic': return substr($head, 4, 4) === 'ftyp';
        case 'zip': case 'docx': return strncmp($head, "PK\x03\x04", 4) === 0 || strncmp($head, "PK\x05\x06", 4) === 0;
        case 'doc':  return strncmp($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1", 8) === 0;
        case 'step': case 'stp': return stripos(ltrim($head), 'ISO-10303-21') === 0;
        case 'ply':  return strncmp($head, 'ply', 3) === 0;
        case 'igs': case 'iges': case 'obj': return $text;
        case 'stl':  return true;                          // ASCII ("solid …") or binary (any 80-byte header)
    }
    return false;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    go('/contact.html');
}

$cfgFile = null;
foreach ([dirname(__DIR__) . '/enquiry-config.php', __DIR__ . '/enquiry-config.php'] as $c) {
    if (is_file($c)) { $cfgFile = $c; break; }
}
if (!$cfgFile) {
    error_log('send-enquiry: enquiry-config.php is missing');
    back('config');
}
$cfg = require $cfgFile;

// Spam trap: real visitors never see this field. Pretend success so bots learn nothing.
if (field('company_url') !== '') spam('hidden field filled');
$formMs = field('form_ms', 20);
if ($formMs === '') {
    if (REQUIRE_FORM_MS) hold('no time check');
} elseif (!ctype_digit($formMs) || (int)$formMs < MIN_FORM_MS) {
    spam("sent after {$formMs} ms");
}

$name     = one_line(field('name', 120));
$company  = one_line(field('company', 160));
$email    = one_line(field('email', 200));
$phone    = one_line(field('phone', 60));
$interest = one_line(field('interest', 160));
$message  = field('message', 8000);
$consent  = field('consent', 10);

if ($name === '' || $interest === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) back('missing');
if ($consent !== 'yes') back('consent');
if (has_link($name . ' ' . $company . ' ' . $message)) { error_log('send-enquiry: link in enquiry, sent back'); back('links'); }

$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');         // the visitor's address (Hostinger's CDN passes it through)
if (!turnstile_ok($cfg['turnstile'] ?? [], $ip)) back('captcha');
if (rate_limited($ip)) { error_log('send-enquiry: rate limit hit'); back('rate'); }

// Optional attachment
$attach = null;
if (!empty($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['attachment'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > MAX_BYTES) back('size');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) back('upload');
    $orig = basename((string)$f['name']);
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT, true)) back('type');
    $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $orig) ?: ('attachment.' . $ext);
    $attach = ['name' => $safeName, 'type' => MIME[$ext] ?? 'application/octet-stream', 'data' => (string)file_get_contents($f['tmp_name'])];
    if (!content_ok($ext, $attach['data'])) { error_log("send-enquiry: content does not match .$ext"); back('type'); }
}

// ---------------------------------------------------------------- build the email
$to      = (string)$cfg['to'];
$from    = (string)$cfg['from'];
$subject = 'Website enquiry: ' . $interest . ' — ' . $name;
$lines = [
    'New enquiry from vsharksolutions.com',
    '',
    'Name:        ' . $name,
    'Company:     ' . ($company ?: '-'),
    'Email:       ' . $email,
    'Phone:       ' . ($phone ?: '-'),
    'Interested:  ' . $interest,
    'Attachment:  ' . ($attach ? $attach['name'] . ' (' . number_format(strlen($attach['data']) / 1048576, 2) . ' MB)' : 'none'),
    'Consent:     yes (privacy policy accepted)',
    'Sent:        ' . gmdate('Y-m-d H:i') . ' UTC from ' . ($_SERVER['REMOTE_ADDR'] ?? '?'),
    '',
    'Message:',
    $message,
];
// Ad attribution (hidden fields filled from the visitor's landing URL)
$attr = [];
foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid', 'landing_page', 'referrer'] as $k) {
    $v = one_line(field($k, 300));
    if ($v !== '') $attr[] = str_pad($k . ':', 14) . $v;
}
if ($attr) array_push($lines, '', 'Source:', ...$attr);
$text = implode("\r\n", $lines);

$enc = fn(string $s): string => '=?UTF-8?B?' . base64_encode($s) . '?=';
$boundary = 'vs_' . bin2hex(random_bytes(12));
$headers = [
    'Date: ' . date('r'),
    'From: ' . $enc('VShark website') . ' <' . $from . '>',
    'Reply-To: ' . $enc($name) . ' <' . $email . '>',
    'MIME-Version: 1.0',
    'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
];
$body  = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
       . chunk_split(base64_encode($text)) . "\r\n";
if ($attach) {
    $body .= "--$boundary\r\nContent-Type: {$attach['type']}; name=\"{$attach['name']}\"\r\n"
           . "Content-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"{$attach['name']}\"\r\n\r\n"
           . chunk_split(base64_encode($attach['data'])) . "\r\n";
}
$body .= "--$boundary--\r\n";

// ---------------------------------------------------------------- send
function smtp_send(array $s, string $from, string $to, string $data): bool {
    $prefix = ($s['secure'] ?? 'tls') === 'ssl' ? 'ssl://' : 'tcp://';
    $fp = @stream_socket_client($prefix . $s['host'] . ':' . (int)$s['port'], $errno, $errstr, 20);
    if (!$fp) { error_log("send-enquiry: SMTP connect failed: $errstr"); return false; }
    stream_set_timeout($fp, 30);
    $read = function () use ($fp): string {                // reads a (multi-line) reply, returns it
        $out = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $out;
    };
    $cmd = function (string $c, array $ok) use ($fp, $read): bool {
        if ($c !== '') fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $ok, true)) { error_log('send-enquiry: SMTP "' . strtok($c, ' ') . '" -> ' . trim($r)); return false; }
        return true;
    };
    $host = gethostname() ?: 'localhost';
    $ok = $cmd('', [220]) && $cmd("EHLO $host", [250]);
    if ($ok && ($s['secure'] ?? 'tls') === 'tls') {
        $ok = $cmd('STARTTLS', [220])
            && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
            && $cmd("EHLO $host", [250]);
    }
    if ($ok && !empty($s['user'])) {
        $ok = $cmd('AUTH LOGIN', [334]) && $cmd(base64_encode($s['user']), [334]) && $cmd(base64_encode($s['pass']), [235]);
    }
    $ok = $ok && $cmd("MAIL FROM:<$from>", [250]) && $cmd("RCPT TO:<$to>", [250, 251]) && $cmd('DATA', [354]);
    if ($ok) {
        $data = preg_replace('/^\./m', '..', $data);        // dot-stuffing
        $ok = $cmd($data . "\r\n.", [250]);
    }
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return $ok;
}

/** Microsoft 365 via Graph (client credentials). The app needs Mail.Send only; attachments up to 3 MB. */
function graph_send(array $g, string $from, array $to, string $subject, string $text, string $replyName, string $replyEmail, ?array $attach): bool {
    $post = function (string $url, string $body, array $headers): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, $res === false ? $err : (string)$res];
    };
    [$code, $res] = $post('https://login.microsoftonline.com/' . rawurlencode((string)$g['tenant_id']) . '/oauth2/v2.0/token',
        http_build_query(['client_id' => $g['client_id'], 'client_secret' => $g['client_secret'],
            'scope' => 'https://graph.microsoft.com/.default', 'grant_type' => 'client_credentials']),
        ['Content-Type: application/x-www-form-urlencoded']);
    $token = $code === 200 ? (json_decode($res, true)['access_token'] ?? '') : '';
    if ($token === '') { error_log('send-enquiry: Graph token ' . $code . ': ' . substr($res, 0, 300)); return false; }
    $msg = [
        'subject' => $subject,
        'body' => ['contentType' => 'Text', 'content' => $text],
        'toRecipients' => array_map(fn($a) => ['emailAddress' => ['address' => $a]], $to),
        'replyTo' => [['emailAddress' => ['address' => $replyEmail, 'name' => $replyName]]],
    ];
    if ($attach) {
        $msg['attachments'] = [['@odata.type' => '#microsoft.graph.fileAttachment', 'name' => $attach['name'],
            'contentType' => $attach['type'], 'contentBytes' => base64_encode($attach['data'])]];
    }
    [$code, $res] = $post('https://graph.microsoft.com/v1.0/users/' . rawurlencode($from) . '/sendMail',
        json_encode(['message' => $msg, 'saveToSentItems' => true], JSON_UNESCAPED_UNICODE),
        ['Authorization: Bearer ' . $token, 'Content-Type: application/json']);
    if ($code !== 202) { error_log('send-enquiry: Graph sendMail ' . $code . ': ' . substr($res, 0, 300)); return false; }
    return true;
}

$graph = $cfg['graph'] ?? [];
$smtp = $cfg['smtp'] ?? [];
if (!empty($graph['client_secret'])) {
    $recipients = array_values(array_filter(array_map('trim', explode(',', $to))));
    $sent = graph_send($graph, $from, $recipients, $subject, $text, $name, $email, $attach);
} elseif (!empty($smtp['host'])) {
    $data = implode("\r\n", array_merge(['To: <' . $to . '>', 'Subject: ' . $enc($subject)], $headers)) . "\r\n\r\n" . $body;
    $sent = smtp_send($smtp, $from, $to, $data);
} else {
    $sent = mail($to, $enc($subject), $body, implode("\r\n", $headers), '-f' . $from);
}

if (!$sent) {
    // Never lose an enquiry: keep it on the server (outside the web root) and send a short notice to info@ by PHP mail().
    $dir = data_dir('unsent/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)));
    $saved = $dir && file_put_contents($dir . '/enquiry.txt', "Subject: $subject\r\n\r\n$text") !== false;
    if ($saved && $attach) file_put_contents($dir . '/' . $attach['name'], $attach['data']);
    error_log('send-enquiry: email failed, enquiry ' . ($saved ? "saved in $dir" : 'COULD NOT BE SAVED'));
    if ($saved) {
        @mail($to, $enc('Website enquiry NOT delivered by Microsoft 365: ' . $interest . ' — ' . $name),
            "The website could not email this enquiry through Microsoft 365. It is saved on the Hostinger server in\r\n"
            . str_replace(dirname(__DIR__, 3), '~', $dir) . "\r\n(File Manager, one folder above public_html: enquiry-data/unsent).\r\n\r\n"
            . "Please check the contact form settings (client secret expired?).\r\n\r\n" . $text,
            implode("\r\n", ['MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Reply-To: ' . $email]));
        // The enquiry is safe, so the visitor gets the normal thank-you page (and the conversion counts).
        go('/thanks.html?sent=1');
    }
    back('send');
}
// ?sent=1 marks a real submission: the thanks page fires the Lead / generate_lead conversion only then
go('/thanks.html?sent=1');
