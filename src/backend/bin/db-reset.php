<?php

declare(strict_types=1);

fwrite(STDERR, 'Đã vô hiệu reset database. Main là database duy nhất; không DROP/TRUNCATE/recreate schema.' . PHP_EOL);
exit(2);
