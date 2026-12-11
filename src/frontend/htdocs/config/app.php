<?php

declare(strict_types=1);

// Chỉ có cấu hình công khai; không đặt mật khẩu, token hoặc OAuth tại đây.
return [
    'name' => getenv('APP_NAME') ?: 'Cinema Booking',
    'environment' => getenv('APP_ENV') ?: 'production',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Ho_Chi_Minh',
    // Đổi URL này thành địa chỉ HTTPS của API Render trước khi upload.
    'api_base_url' => getenv('API_BASE_URL') ?: 'https://hdv-movie-booking.onrender.com',
];
