<?php
declare(strict_types=1);

/* HTML layout shared by the emails that send.php sends.
   $title, $body and $footer are HTML: escape visitor text before passing it in.
   The logo is attached to the message as "cid:logo". */
function emailLayout(bool $isAr, string $title, string $body, string $footer): string
{
    $lang  = $isAr ? 'ar' : 'en';
    $dir   = $isAr ? 'rtl' : 'ltr';
    $align = $isAr ? 'right' : 'left';
    $font  = $isAr ? "Tahoma,Arial,sans-serif" : "'Segoe UI',Arial,Helvetica,sans-serif";

    return <<<HTML
<!DOCTYPE html>
<html lang="{$lang}" dir="{$dir}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Etta Medica</title>
</head>
<body style="margin:0;padding:0;background:#eef2f5;">
<table role="presentation" dir="{$dir}" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f5;">
<tr><td align="center" style="padding:32px 12px;">
  <table role="presentation" dir="{$dir}" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;font-family:{$font};">
    <tr><td align="center" style="background:#0f2b3a;padding:26px 32px;border-bottom:4px solid #16B5A6;">
      <img src="cid:logo" width="154" height="70" alt="Etta Medica" style="display:block;border:0;color:#ffffff;font-size:22px;">
    </td></tr>
    <tr><td dir="{$dir}" align="{$align}" style="padding:36px 36px 32px;color:#3b4a5a;font-size:15px;line-height:1.8;text-align:{$align};">
      <h1 style="margin:0 0 16px;font-size:23px;line-height:1.4;color:#0f2b3a;">{$title}</h1>
      {$body}
    </td></tr>
    <tr><td align="center" style="background:#f5f8fa;padding:20px 32px;border-top:1px solid #e2e8ee;color:#5f6e7d;font-size:12px;line-height:1.8;">
      {$footer}
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
HTML;
}

/* Label/value rows. Values are HTML. */
function emailRows(bool $isAr, array $rows): string
{
    $dir   = $isAr ? 'rtl' : 'ltr';
    $align = $isAr ? 'right' : 'left';
    $html  = '';
    foreach ($rows as $label => $value) {
        $line  = $html === '' ? '' : 'border-top:1px solid #e2e8ee;';
        $html .= "<tr><td align=\"{$align}\" width=\"36%\" style=\"{$line}padding:11px 16px;color:#5f6e7d;font-size:13px;vertical-align:top;\">{$label}</td>"
               . "<td align=\"{$align}\" style=\"{$line}padding:11px 16px;color:#0f2b3a;font-size:14px;font-weight:bold;word-break:break-word;\">{$value}</td></tr>";
    }
    return "<table role=\"presentation\" dir=\"{$dir}\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:20px 0 24px;background:#f5f8fa;border:1px solid #e2e8ee;border-radius:8px;\">{$html}</table>";
}

function emailButton(string $url, string $label): string
{
    return "<table role=\"presentation\" cellpadding=\"0\" cellspacing=\"0\"><tr><td style=\"background:#0b7a70;border-radius:24px;\">"
         . "<a href=\"{$url}\" style=\"display:inline-block;padding:12px 28px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;\">{$label}</a></td></tr></table>";
}
