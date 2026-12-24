<?php
$tg = (array) json_decode((string) @file_get_contents("$st/telegram.json"), true);
$on = !empty($tg['token']);
?>
<header class="top"><h1>Настройки</h1></header>
<form method="post" class="box cnt"><h2>Заявки в Telegram</h2><p><?= $on ? 'Бот подключён: новые заявки и напоминания приходят в чат.' : 'Сейчас заявки видны только здесь. Подключите бота, чтобы они сразу приходили в Telegram.' ?></p><?= csrf() ?><input type="hidden" name="a" value="telegram">
  <ol><li>Откройте <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>, отправьте /newbot и скопируйте токен.</li><li>Напишите своему новому боту любое слово, иначе он не сможет вам писать.</li><li>Узнайте свой номер чата у <a href="https://t.me/userinfobot" target="_blank" rel="noopener">@userinfobot</a>.</li></ol>
  <label>Токен бота<input name="token" type="password" autocomplete="off" placeholder="<?= $on ? 'сохранён, оставьте пустым' : '123456789:AA...' ?>"<?= $on ? '' : ' required' ?>></label><label>Номер чата<input name="chat" value="<?= h((string) ($tg['chat'] ?? '')) ?>" required placeholder="123456789"></label>
  <p class="acts"><button class="b lime"><?= $on ? 'Сохранить и проверить' : 'Подключить бота' ?></button></p></form>
<section class="box cnt"><h2>Пароль</h2><p>Сменить пароль можно на сервере, в папке сайта:</p><code>php8.3 cron/admin-password.php</code></section>
