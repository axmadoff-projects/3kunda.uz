<?php
/** Leads, campaigns, visits and recordings in one archive. Passwords and the bot token are never put in it. */
if (!class_exists('ZipArchive')) { flash('На сервере нет модуля zip для PHP, архив не собрать', true); go('p=settings'); }
session_write_close();
$tmp = tempnam(sys_get_temp_dir(), 'k3');
$z = new ZipArchive();
$z->open($tmp, ZipArchive::OVERWRITE);
foreach (['crm/*.json', 'leads/*.jsonl', 'visits/*.jsonl', 'calls/*'] as $g) foreach (glob("$st/$g") ?: [] as $f) $z->addFile($f, substr($f, strlen($st) + 1));
$z->addFromString('readme.txt', 'Копия данных 3kunda.uz от ' . date('d.m.Y H:i'));
$z->close();
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="3kunda-' . date('Y-m-d') . '.zip"');
header('Content-Length: ' . filesize($tmp));
readfile($tmp);
unlink($tmp);
