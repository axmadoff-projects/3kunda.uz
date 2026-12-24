<?php
/** The steps of one visit ($visit from Visits::sessions). */
$EV = ['tel' => 'Нажал на телефон', 'order' => 'Нажал «Заказать»', 'lead' => 'Отправил заявку', 'faq' => 'Открыл вопрос', 'service' => 'Открыл услугу', 'theme' => 'Сменил тему', 'sample' => 'Выбрал пример сайта'];
?><ol class="path"><?php foreach ($visit['steps'] as [$t, $k, $v]): [$n, $x] = explode(':', $v, 2) + [1 => '']; ?><li<?= $v === 'lead' ? ' class="won"' : '' ?>><time><?= date('H:i:s', $t) ?></time><?= $k === 'p' ? '<b>' . h($v) . '</b>' : h($n === 'read' ? "Досмотрел страницу до $x%" : ($n === 'out' ? "Перешёл на $x" : ($n === 'quiz' ? "Ответил в анкете: $x" : ($EV[$n] ?? $v)))) ?></li><?php endforeach; ?></ol>
