<?php
declare(strict_types=1);

/* Medical department contact form.
   Uses the same mail server (.env) and PHPMailer as backend/contact.php.
   Messages go to the medical department address below, unless
   MEDICAL_RECIPIENT_EMAIL is set in .env.
   To send from that address, put its mailbox password in .env as MEDICAL_SMTP_PASS. */

const MEDICAL_EMAIL = 'nazmi.catalan@ettasystems.com';
const MEDICAL_PHONE = '+963 996000054';
const MEDICAL_URL   = 'https://medical.ettasystems.com/';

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
    'products'    => ['en' => 'Medical products', 'ar' => 'المنتجات الطبية'],
    'quote'       => ['en' => 'Request a quote',  'ar' => 'طلب عرض سعر'],
    'partnership' => ['en' => 'Partnership',      'ar' => 'شراكة'],
    'other'       => ['en' => 'Other',            'ar' => 'أخرى'],
];
$subject = $subjects[$field('subject', 20)] ?? $subjects['other'];

$html = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$ltr  = fn (string $inner): string => "<span dir=\"ltr\">{$inner}</span>";
$link = fn (string $url, string $text): string => "<a href=\"{$url}\" style=\"color:#0b7a70;text-decoration:none;\">{$text}</a>";

$phoneHtml = $ltr($link('tel:' . str_replace(' ', '', MEDICAL_PHONE), MEDICAL_PHONE));
$emailHtml = $ltr($link('mailto:' . MEDICAL_EMAIL, MEDICAL_EMAIL));
$siteHtml  = $ltr($link(MEDICAL_URL, 'medical.ettasystems.com'));

try {
    $root = dirname(__DIR__);
    require $root . '/backend/vendor/autoload.php';
    require __DIR__ . '/email.php';
    \Dotenv\Dotenv::createImmutable($root)->load();

    /* The mail server only lets an account send as itself, so sending from
       MEDICAL_EMAIL needs that mailbox's password in .env. Until it is there,
       mail goes out from the main account and replies still reach MEDICAL_EMAIL. */
    $medicalPass = $_ENV['MEDICAL_SMTP_PASS'] ?? '';
    $account     = $medicalPass !== '' ? MEDICAL_EMAIL : $_ENV['SMTP_USER'];
    $password    = $medicalPass !== '' ? $medicalPass : $_ENV['SMTP_PASS'];

    $newMail = function () use ($account, $password): \PHPMailer\PHPMailer\PHPMailer {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $_ENV['SMTP_HOST'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $account;
        $mail->Password   = $password;
        $mail->SMTPSecure = filter_var($_ENV['SMTP_SECURE'] ?? 'false', FILTER_VALIDATE_BOOLEAN)
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) ($_ENV['SMTP_PORT'] ?? 587);
        $mail->CharSet    = 'UTF-8';
        $mail->isHTML(true);
        $mail->setFrom($account, 'Etta Medica');
        $mail->addEmbeddedImage(__DIR__ . '/images/logo-email.png', 'logo', 'etta-medica.png');
        return $mail;
    };

    /* ── Message to the medical department ── */
    $mail = $newMail();
    $mail->addAddress(($_ENV['MEDICAL_RECIPIENT_EMAIL'] ?? '') ?: MEDICAL_EMAIL);
    $mail->addReplyTo($email, $name);
    $mail->Subject = "[Etta Medica] {$subject['en']} — {$name}";
    $mail->Body    = emailLayout(
        false,
        'New message from the medical contact page',
        emailRows(false, [
            'Name'                    => $html($name),
            'Email'                   => $link('mailto:' . $html($email), $html($email)),
            'Hospital / Organization' => $html($company ?: '-'),
            'Phone'                   => $html($phone ?: '-'),
            'Subject'                 => $subject['en'],
            'Page language'           => $isAr ? 'Arabic' : 'English',
        ])
        . '<p style="margin:0 0 6px;color:#5f6e7d;font-size:13px;">Message</p>'
        . '<div dir="auto" style="margin:0 0 26px;color:#0f2b3a;word-break:break-word;">' . nl2br($html($message)) . '</div>'
        . emailButton('mailto:' . $html($email), 'Reply by email'),
        "Sent from the contact form on {$siteHtml}"
    );
    $mail->AltBody = "New message from the medical contact page\n\n"
        . "Name: {$name}\n"
        . "Email: {$email}\n"
        . "Hospital / Organization: " . ($company ?: '-') . "\n"
        . "Phone: " . ($phone ?: '-') . "\n"
        . "Subject: {$subject['en']}\n"
        . "Page language: " . ($isAr ? 'Arabic' : 'English') . "\n\n"
        . $message . "\n";
    $mail->send();
} catch (\Throwable $e) {
    error_log('medical/send.php: ' . $e->getMessage());
    respond(500, ['error' => 'The message could not be sent.']);
}

/* ── Confirmation to the visitor ──
   The inquiry has already arrived, so a failure here is only logged. It does
   not repeat the visitor's own text, so the form can't be used to send
   someone else a message of your choosing. */
try {
    $mail = $newMail();
    $mail->addAddress($email);
    $mail->addReplyTo(MEDICAL_EMAIL, 'Etta Medica');
    if ($isAr) {
        $mail->Subject = 'استلمنا رسالتك — Etta Medica';
        $mail->Body    = emailLayout(
            true,
            'شكرًا لتواصلك معنا',
            '<p style="margin:0 0 12px;">تحية طيبة،</p>'
            . '<p style="margin:0;">استلم القسم الطبي رسالتك، وسيراجعها أحد أعضاء فريقنا ويتواصل معك.</p>'
            . emailRows(true, [
                'موضوع الرسالة'     => $subject['ar'],
                'الهاتف'            => $phoneHtml,
                'البريد الإلكتروني' => $emailHtml,
            ])
            . '<p style="margin:0 0 24px;">إذا أردت إضافة أي معلومات، يمكنك الرد على هذه الرسالة مباشرةً.</p>'
            . '<p style="margin:0;">مع أطيب التحيات،<br><strong style="color:#0f2b3a;">القسم الطبي — Etta Medica</strong></p>',
            "شارع البحصة، دمشق — سوريا<br>{$siteHtml}"
        );
        $mail->AltBody = "تحية طيبة،\n\nاستلم القسم الطبي رسالتك، وسيراجعها أحد أعضاء فريقنا ويتواصل معك.\n\n"
            . "موضوع الرسالة: {$subject['ar']}\n\nمع أطيب التحيات،\nالقسم الطبي — Etta Medica\n"
            . MEDICAL_PHONE . "\n" . MEDICAL_EMAIL . "\n" . MEDICAL_URL . "\n";
    } else {
        $mail->Subject = 'We received your message — Etta Medica';
        $mail->Body    = emailLayout(
            false,
            'Thank you for contacting us',
            '<p style="margin:0 0 12px;">Hello,</p>'
            . '<p style="margin:0;">Our medical department has received your message. A member of our team will review it and get back to you.</p>'
            . emailRows(false, [
                'Subject' => $subject['en'],
                'Phone'   => $phoneHtml,
                'Email'   => $emailHtml,
            ])
            . '<p style="margin:0 0 24px;">If you would like to add anything, simply reply to this email.</p>'
            . '<p style="margin:0;">Kind regards,<br><strong style="color:#0f2b3a;">Etta Medica — Medical Department</strong></p>',
            "Al Bahsa St., Damascus — Syria<br>{$siteHtml}"
        );
        $mail->AltBody = "Hello,\n\nOur medical department has received your message. A member of our team will review it and get back to you.\n\n"
            . "Subject: {$subject['en']}\n\nKind regards,\nEtta Medica — Medical Department\n"
            . MEDICAL_PHONE . "\n" . MEDICAL_EMAIL . "\n" . MEDICAL_URL . "\n";
    }
    $mail->send();
} catch (\Throwable $e) {
    error_log('medical/send.php confirmation: ' . $e->getMessage());
}

respond(200, ['success' => true]);
