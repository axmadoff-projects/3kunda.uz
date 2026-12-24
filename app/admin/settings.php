<?php
$tg = (array) json_decode((string) @file_get_contents("$st/telegram.json"), true);
$on = !empty($tg['token']);
?>
<header class="top"><h1>Настройки</h1></header>
<div class="sets">
<?php $site = $C->read('site'); $open = !empty($site['open']); ?>
<form method="post" class="box cnt js-site" data-open="<?= $open ? 1 : 0 ?>"><h2>Контакты и доступ к сайту</h2><p><?= $open ? 'Сайт открыт для всех, Google и Яндекс могут его показывать.' : 'Сайт закрыт PIN-кодом, в поиске его нет. Впишите номер, и сайт можно открыть.' ?></p><?= csrf() ?><input type="hidden" name="a" value="site">
  <div class="row"><label>Телефон на сайте<input name="phone" type="tel" value="<?= h($site['phone'] ?? '+998 ') ?>" required></label><label>Telegram<input name="tg" value="<?= h(str_replace('https://t.me/', '@', $site['telegram'] ?? '')) ?>" maxlength="60" placeholder="@imya"></label></div>
  <label class="check"><input type="checkbox" name="open" value="1"<?= $open ? ' checked' : '' ?>>Сайт открыт для всех и для поиска</label>
  <p class="acts"><button class="b lime">Сохранить</button></p></form>
<form method="post" class="box cnt"><h2>Заявки в Telegram</h2><p><?= $on ? 'Бот подключён: новые заявки и напоминания приходят в чат.' : 'Сейчас заявки видны только здесь. Подключите бота, чтобы они сразу приходили в Telegram.' ?></p><?= csrf() ?><input type="hidden" name="a" value="telegram">
  <ol><li>Откройте <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>, отправьте /newbot и скопируйте токен.</li><li>Напишите своему новому боту любое слово, иначе он не сможет вам писать.</li><li>Узнайте свой номер чата у <a href="https://t.me/userinfobot" target="_blank" rel="noopener">@userinfobot</a>.</li></ol>
  <label>Токен бота<input name="token" type="password" autocomplete="off" placeholder="<?= $on ? 'сохранён, оставьте пустым' : '123456789:AA...' ?>"<?= $on ? '' : ' required' ?>></label><label>Номер чата<input name="chat" value="<?= h((string) ($tg['chat'] ?? '')) ?>" required placeholder="123456789"></label>
  <p class="acts"><button class="b lime"><?= $on ? 'Сохранить и проверить' : 'Подключить бота' ?></button></p></form>
<form method="post" class="box cnt"><h2>Тексты сообщений</h2><p>Ими можно ответить клиенту из карточки заявки. {name}, {price}, {date} и {domain} подставятся сами. Пустое поле вернёт наш текст.</p><?= csrf() ?><input type="hidden" name="a" value="texts">
  <?php $mine = $C->read('texts'); foreach (require __DIR__ . '/texts.php' as $k => [$n, $uz, $ru]): ?><details><summary><?= $n ?></summary><label>Узбекский<textarea name="<?= $k ?>-uz" rows="3" maxlength="700"><?= h(($mine["$k-uz"] ?? '') ?: $uz) ?></textarea></label><label>Русский<textarea name="<?= $k ?>-ru" rows="3" maxlength="700"><?= h(($mine["$k-ru"] ?? '') ?: $ru) ?></textarea></label></details><?php endforeach; ?>
  <p class="acts"><button class="b">Сохранить тексты</button></p></form>
<form method="post" class="box cnt"><h2>Копия данных</h2><p>Заявки, клиенты, реклама, посещения и записи звонков одним архивом. Паролей и токена бота в нём нет. Храните его у себя: там телефоны клиентов.</p><?= csrf() ?><p class="acts"><button class="b" name="a" value="backup">Скачать архив</button></p></form>
<form method="post" class="box cnt"><h2>Пароль</h2><?= csrf() ?><input type="hidden" name="a" value="password"><div class="row"><label>Старый пароль<input type="password" name="old" autocomplete="current-password" required></label><label>Новый, от 10 знаков<input type="password" name="new" autocomplete="new-password" minlength="10" required></label></div><p class="acts"><button class="b">Сменить пароль</button></p>
  <?php if ($log = $C->read('logins')): ?><details><summary>Последние входы</summary><ul class="costs"><?php foreach (array_slice($log, 0, 15) as $x): [$b, $os] = Visits::agent($x['ua']); ?><li><span><?= h(when($x['t'])) ?></span><span><?= "$b, $os" ?></span><span><?= h($x['ip']) ?></span></li><?php endforeach; ?></ul></details><?php endif; ?></form>
</div>
