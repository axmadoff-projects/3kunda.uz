<?php
/** Streams one call recording. Range support is needed by Safari and for seeking. */
$name = $_GET['rec'];
$f = "$st/calls/$name";
if (!preg_match('~^\d{8}-\d{6}-[0-9a-f]{12}\.(\w{2,4})$~', $name, $m) || !isset(Crm::AUDIO[$m[1]]) || !is_file($f)) { http_response_code(404); exit; }
session_write_close();
$size = filesize($f);
[$from, $to] = [0, $size - 1];
if (preg_match('~^bytes=(\d*)-(\d*)$~', $_SERVER['HTTP_RANGE'] ?? '', $r) && $r[1] . $r[2] !== '') {
    $from = $r[1] === '' ? max(0, $size - (int) $r[2]) : (int) $r[1];
    if ($r[1] !== '' && $r[2] !== '') $to = min($to, (int) $r[2]);
    if ($from > $to) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
    http_response_code(206);
    header("Content-Range: bytes $from-$to/$size");
}
header('Content-Type: ' . Crm::AUDIO[$m[1]]);
header('Accept-Ranges: bytes');
header('Content-Length: ' . ($to - $from + 1));
$fh = fopen($f, 'rb');
fseek($fh, $from);
for ($left = $to - $from + 1; $left > 0 && !feof($fh); $left -= strlen($b)) echo $b = fread($fh, min(65536, $left));
