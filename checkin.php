<?php
/** Eski basılı QR kodları (checkin.php?table_id=7) yeni QR sayfasına taşınır. */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect_to('qr_checkin.php?table_id=' . (int) ($_GET['table_id'] ?? 0));
