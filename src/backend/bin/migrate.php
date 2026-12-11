<?php

declare(strict_types=1);

// Không cho runner cũ thử lại 001 lên Main hoặc vượt qua cổng freeze.
fwrite(STDERR, 'Đã dừng migrate trực tiếp. Dùng db-finalize.php --env=base để tạo gói review; chỉ áp dụng sau phê duyệt.' . PHP_EOL);
exit(2);
