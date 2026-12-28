<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/app.php';
header('Location: ' . appUrl('modules/warehouse/index.php'));
exit;
