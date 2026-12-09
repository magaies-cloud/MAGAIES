<?php
$qs = $_SERVER['QUERY_STRING'] ?? '';
header('Location: smart-logistics.php?mode=sales' . ($qs ? '&' . $qs : ''));
exit;