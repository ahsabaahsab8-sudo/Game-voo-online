<?php
$k = preg_replace('/[^a-f0-9]/i', '', (string)($_GET['k'] ?? ''));
$w = max(120, min(1000, (int)($_GET['w'] ?? 728)));
$h = max(40, min(800, (int)($_GET['h'] ?? 90)));
if (!preg_match('/^[a-f0-9]{16,64}$/i', $k)) { http_response_code(400); exit; }
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><style>html,body{margin:0;padding:0;background:transparent;overflow:hidden;display:flex;align-items:center;justify-content:center;width:100%;height:100%}</style></head>
<body>
<script>atOptions={'key':'<?= $k ?>','format':'iframe','height':<?= $h ?>,'width':<?= $w ?>,'params':{}};</script>
<script data-cfasync="false" src="https://bicea.org/22/<?= $k ?>"></script>
</body></html>
