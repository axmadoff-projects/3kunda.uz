<?php
/** All leads as a table for Excel (UTF-8 with BOM, semicolons). */
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="3kunda-' . date('Y-m-d') . '.csv"');
$o = fopen('php://output', 'w');
fwrite($o, "\u{FEFF}");
$safe = fn($v) => preg_match('~^[=+\-@\t]~', (string) $v) ? "'$v" : $v; // a cell must never run as a formula
fputcsv($o, ['Дата', 'Имя', 'Телефон', 'Этап', 'Сумма', 'Откуда', 'Кампания', 'Комментарий'], ';', '"', '');
foreach ($leads as $l) fputcsv($o, array_map($safe, [date('Y-m-d H:i', $l['at']), $l['name'], $l['phone'], Crm::STAGES[$l['stage']], $l['sum'], $l['from'] ?: Visits::source($l['src']), $l['src']['utm']['utm_campaign'] ?? '', $l['note']]), ';', '"', '');
