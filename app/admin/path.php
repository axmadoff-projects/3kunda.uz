<?php
/** The steps of one visit ($visit from Visits::sessions). */
$EV = ['tel' => 'Нажал на телефон', 'order' => 'Нажал «Заказать»', 'lead' => 'Отправил заявку', 'faq' => 'Открыл вопрос', 'service' => 'Открыл услугу', 'theme' => 'Сменил тему', 'sample' => 'Выбрал пример сайта'];
$QZ = ['biz' => 'какой бизнес', 'need' => 'что нужно', 'has' => 'что уже есть', 'when' => 'когда начать'];
$seen = [];
?><ol class="path"><?php foreach ($visit['steps'] as [$t, $k, $v]): [$n, $x] = explode(':', $v, 2) + [1 => '']; if ($k === 'e' && in_array($n, ['see', 'quiz'], true)) { if (isset($seen[$v])) continue; $seen[$v] = 1; } ?><li<?= $v === 'lead' ? ' class="won"' : '' ?>><time><?= date('H:i:s', $t) ?></time><?= $k === 'p' ? '<b>' . h($v) . '</b>' : h($n === 'read' ? "Досмотрел страницу до $x%" : ($n === 'out' ? "Перешёл на $x" : ($n === 'see' ? 'Дошёл до блока «' . ($i18n['ru']['now'][$x] ?? $x) . '»' : ($n === 'quiz' ? ($x === 'phone' ? 'Начал вводить телефон' : 'Ответил в анкете: ' . ($QZ[strtok($x, '/')] ?? $x) . ', ' . mb_strtolower($i18n['ru']['bf_' . strtok($x, '/')][substr(strrchr($x, '/') ?: '/', 1)] ?? $x)) : ($EV[$n] ?? $v))))) ?></li><?php endforeach; ?></ol>
