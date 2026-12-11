<?php

declare(strict_types=1);

use App\Services\Mail\MailerFactory;
use App\Support\Cli;
use App\Support\Logger;

$config = require __DIR__ . '/bootstrap.php';
$options = Cli::options($argv);
Cli::line(isset($options['send-self']) ? 'Kiểm tra Gmail thật, chỉ gửi tới hộp thư sender đã cấu hình.' : 'Kiểm tra cấu hình email; không gửi thư và không gọi Google.');
foreach (['google_client_id', 'google_client_secret', 'google_refresh_token', 'from_address'] as $key) {
    Cli::line($key . ': ' . (trim((string) $config['mail'][$key]) === '' ? 'THIẾU' : 'đã đặt'));
}
try {
    $mailer = MailerFactory::create($config, new Logger($config['logging']['dir']));
    if (isset($options['send-self'])) {
        if ($config['mail']['provider'] !== 'gmail') {
            throw new RuntimeException('--send-self yêu cầu MAIL_PROVIDER=gmail, không dùng mock để xác nhận gửi thật.');
        }
        $marker = 'Cinema preflight ' . gmdate('Y-m-d H:i:s') . ' UTC';
        $mailer->send($config['mail']['from_address'], $marker,
            '<p>Thư kiểm tra Gmail API của dự án đặt vé xem phim. Không chứa token hoặc dữ liệu người dùng.</p>',
            'Thư kiểm tra Gmail API. Không chứa token hoặc dữ liệu người dùng.');
        Cli::line('Gmail API đã chấp nhận gửi thư tới sender. Cần đối chiếu Sent/Inbox; không in địa chỉ hoặc token.');
    } else {
        Cli::line('Cấu hình provider hợp lệ về cấu trúc; gửi Gmail thật vẫn CHƯA KIỂM CHỨNG.');
    }
} catch (Throwable $exception) {
    Cli::error($exception->getMessage());
    exit(1);
}
