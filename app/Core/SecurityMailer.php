<?php

declare(strict_types=1);

namespace App\Core;

final class SecurityMailer
{
    public static function send(string $type, string $email, string $token, string $path): void
    {
        $base = rtrim(getenv('APP_BASE_URL') ?: 'http://localhost:8000', '/');
        $url = $base . $path . '?token=' . rawurlencode($token);
        $file = getenv('TAXIBROUSSE_MAIL_LOG_PATH') ?: dirname(__DIR__, 2) . '/storage/outbox.log';
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new \RuntimeException('Impossible de créer la boîte de courrier locale.');
        $line = json_encode(['created_at' => date(DATE_ATOM), 'type' => $type, 'to' => $email, 'url' => $url], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
        chmod($file, 0600);
    }
}
