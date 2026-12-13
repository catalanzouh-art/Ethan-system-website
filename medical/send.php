<?php
declare(strict_types=1);

/* Medical department contact form.
   Uses the same mail account (.env) and PHPMailer as backend/contact.php.
   Messages go to the medical department address below, unless
   MEDICAL_RECIPIENT_EMAIL is set in .env. */

const MEDICAL_EMAIL = 'nazmi.catalan@ettasystems.com';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');

function respond(int $code, array $data): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Method not allowed.']);
}

$body = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($body)) {
    respond(400, ['error' => 'Invalid JSON.']);
}

/* Trimmed, length-limited text; single-line fields also lose their line breaks */
$field = function (string $key, int $max, bool $multiline = false) use ($body): string {
    $value = is_string($body[$key] ?? null) ? trim($body[$key]) : '';
    if (!$multiline) {
        $value = (string) preg_replace('/\s+/u', ' ', $value);
    }
    return mb_substr($value, 0, $max);
};

if ($field('website', 200) !== '') {   // spam trap: pretend it worked
    respond(200, ['success' => true]);
}

$name    = $field('name', 100);
$email   = $field('email', 200);
$company = $field('company', 150);
$phone   = $field('phone', 40);
$message = $field('message', 5000, true);
$isAr    = $field('lang', 2) === 'ar';

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(400, ['error' => 'Name, a valid email and a message are required.']);
}

$subjects = [
    'products'    => 'Medical products',
    'quote'       => 'Request a quote',
    'partnership' => 'Partnership',
    'other'       => 'Other',
];
$subject = $subjects[$field('subject', 20)] ?? 'Other';

try {
    $root = dirname(__DIR__);
    require $root . '/backend/vendor/autoload.php';
    \Dotenv\Dotenv::createImmutable($root)->load();

    $newMail = function (): \PHPMailer\PHPMailer\PHPMailer {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $_ENV['SMTP_HOST'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $_ENV['SMTP_USER'];
        $mail->Password   = $_ENV['SMTP_PASS'];
        $mail->SMTPSecure = filter_var($_ENV['SMTP_SECURE'] ?? 'false', FILTER_VALIDATE_BOOLEAN)
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) ($_ENV['SMTP_PORT'] ?? 587);
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($_ENV['SMTP_USER'], 'Etta Medica');
        return $mail;
    };

    $recipient = ($_ENV['MEDICAL_RECIPIENT_EMAIL'] ?? '') ?: MEDICAL_EMAIL;

    $mail = $newMail();
    $mail->addAddress($recipient);
    $mail->addReplyTo($email, $name);
    $mail->Subject = "[Etta Medica] {$subject} — {$name}";
    $mail->Body    = "New message from the medical contact page\n\n"
        . "Name: {$name}\n"
        . "Email: {$email}\n"
        . "Hospital / Organization: " . ($company ?: '-') . "\n"
        . "Phone: " . ($phone ?: '-') . "\n"
        . "Subject: {$subject}\n"
        . "Page language: " . ($isAr ? 'Arabic' : 'English') . "\n\n"
        . $message . "\n";
    $mail->send();
} catch (\Throwable $e) {
    error_log('medical/send.php: ' . $e->getMessage());
    respond(500, ['error' => 'The message could not be sent.']);
}

/* Confirmation to the sender. The inquiry has already arrived, so a failure
   here is only logged. It does not repeat the visitor's text, so the form
   can't be used to send someone else a message of your choosing. */
try {
    $mail = $newMail();
    $mail->addAddress($email);
    $mail->Subject = $isAr ? 'استلمنا رسالتك — Etta Medica' : 'We received your message — Etta Medica';
    $mail->Body    = $isAr
        ? "شكرًا لتواصلك مع القسم الطبي في Etta Medica.\n\nاستلمنا رسالتك وسيتواصل معك فريقنا.\n\n+963 996000054\nhttps://medical.ettasystems.com/\n"
        : "Thank you for contacting the Etta Medica team.\n\nWe have received your message and will get back to you.\n\n+963 996000054\nhttps://medical.ettasystems.com/\n";
    $mail->send();
} catch (\Throwable $e) {
    error_log('medical/send.php confirmation: ' . $e->getMessage());
}

respond(200, ['success' => true]);
