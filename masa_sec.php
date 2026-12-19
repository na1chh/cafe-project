<?php
/** Masa artık elle seçilmez; oturma yalnızca masadaki QR kodla başlar. */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect_to('qr_checkin.php');
