<?php
// توجيه تلقائي للشاشة الحديثة الموحدة لاستلام وتقسيم المشتريات (إيقاف الشاشة القديمة وتطهير الكود الميت نهائياً)
$__qs = ['mode' => 'purchases'];
if (!empty($_GET['inv'])) $__qs['inv'] = (string)$_GET['inv'];
if (!empty($_GET['id'])) $__qs['doc'] = (string)$_GET['id'];
elseif (!empty($_GET['grn'])) $__qs['doc'] = (string)$_GET['grn'];
elseif (!empty($_GET['doc'])) $__qs['doc'] = (string)$_GET['doc'];
if (!empty($_GET['search']) && empty($__qs['inv'])) $__qs['inv'] = (string)$_GET['search'];
header('Location: smart-logistics.php?' . http_build_query($__qs));
exit;
