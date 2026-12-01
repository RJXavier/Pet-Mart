<?php
/**
 * Minimal mailer. With mail.driver = 'log', messages are appended to
 * storage/logs/mail.log instead of being sent.
 */

function send_mail(string $to, string $subject, string $body): bool
{
    $from = (string) config('mail.from', 'no-reply@petsmart.local');
    // Strip CR/LF to prevent header injection.
    $to = str_replace(["\r", "\n"], '', $to);
    $subject = str_replace(["\r", "\n"], ' ', $subject);

    if (config('mail.driver') === 'mail') {
        $headers = "From: " . config('app.name', 'PetSmart') . " <{$from}>\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";
        if (@mail($to, $subject, $body, $headers)) {
            return true;
        }
        error_log("mail() failed for {$to}; falling back to mail.log");
    }

    $entry = sprintf(
        "==== %s\nTo: %s\nSubject: %s\n\n%s\n\n",
        now(),
        $to,
        $subject,
        $body
    );
    return file_put_contents(STORAGE_PATH . '/logs/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
}

/** Absolute URL (scheme + host + path) for links in emails. */
function absolute_url(string $path, array $query = []): string
{
    $configured = (string) config('app.url', '');
    if ($configured !== '') {
        $parts = parse_url($configured);
        $origin = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? 'localhost')
            . (isset($parts['port']) ? ':' . $parts['port'] : '');
    } else {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $origin = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $origin . url($path, $query);
}
