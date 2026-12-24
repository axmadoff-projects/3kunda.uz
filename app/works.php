<?php
/**
 * "Works" on the home page, left to right: a site first, then everything that belongs to it ('of' = the site's key, 'tab' = name in the navigation).
 * To add one: put its pictures into assets/img/work/ (one per language, {l} = uz|ru) and add an entry.
 * {l} works in the name too.
 * img: [class, file, width, height]; class = desk (browser), phone, card. 'case' => true: a full story lives in cases.php and /ishlar/<key>/.
 * Only facts that can be checked on the works themselves.
 */
$case = require __DIR__ . '/cases.php';
$site = fn(string $k, array $uz, array $ru) => [
    'of' => $k, 'tab' => ['uz' => 'Sayt', 'ru' => 'Сайт'], 'name' => $case[$k]['host'], 'bg' => $case[$k]['bg'], 'case' => true, 'link' => ['uz' => "https://{$case[$k]['host']}/", 'ru' => "https://{$case[$k]['host']}/ru/"],
    'img' => [['desk', "case/$k-{l}-top", 1200, 933], ['phone', "case/$k-{l}-p0", 560, 1149]],
    'uz' => ['Sayt', $case[$k]['uz']['short'], $uz, array_slice($case[$k]['uz']['facts'], 0, 3)],
    'ru' => ['Сайт', $case[$k]['ru']['short'], $ru, array_slice($case[$k]['ru']['facts'], 0, 3)],
];
return [
    'kurstoday' => $site('kurstoday',
        ['Eng foydali bank birinchi ekranda', 'Filiallar xaritasi, konverter va kurslar arxivi', 'Statistikasi bor admin-panel', 'Javobi Telegramdan yoziladigan chat'],
        ['Самый выгодный банк на первом экране', 'Карта отделений, конвертер и архив курсов', 'Админ-панель со статистикой', 'Чат, где отвечают из Telegram']),
    'channel' => [
        'of' => 'kurstoday', 'tab' => ['uz' => 'Kanal', 'ru' => 'Канал'], 'name' => '@kurstoday_{l}', 'bg' => '#0a2b8f', 'link' => ['uz' => 'https://t.me/kurstoday_uz', 'ru' => 'https://t.me/kurstoday_ru'],
        'img' => [['card', 'work/channel-1-{l}', 700, 1179], ['card', 'work/channel-0-{l}', 700, 933], ['card', 'work/channel-2-{l}', 700, 875]],
        'uz' => ['kurstoday.uz uchun Telegram-kanal', 'Valyuta kurslarini o‘zi chiqaradigan kanal', ['Kurslar rasmini serverning o‘zi chizadi', 'Postlar jadval bo‘yicha chiqadi', 'Kurs bir nechta bankda o‘zgarsa, darhol xabar beradi', 'Markaziy bankning ertangi kursi chiqishi bilan e’lon qilinadi'], [['30 daqiqa', 'kurslarni tekshirish'], ['2', 'til, har biriga alohida kanal']]],
        'ru' => ['Telegram-канал для kurstoday.uz', 'Канал, который сам публикует курсы валют', ['Картинку с курсами рисует сам сервер', 'Посты выходят по расписанию', 'Курс изменился в нескольких банках: сразу пост', 'Курс ЦБ на завтра выходит, как только появится'], [['30 минут', 'между проверками курсов'], ['2', 'языка, у каждого свой канал']]],
    ],
    'informer' => [
        'of' => 'kurstoday', 'tab' => ['uz' => 'Vidjet', 'ru' => 'Виджет'], 'name' => 'KursToday informer', 'bg' => '#071b55', 'link' => ['uz' => 'https://kurstoday.uz/informer/', 'ru' => 'https://kurstoday.uz/ru/informer/'],
        'img' => [['desk', 'work/informer-0-{l}', 1200, 933], ['card', 'work/informer-1-{l}', 680, 372], ['card', 'work/informer-2-{l}', 680, 372]],
        'uz' => ['kurstoday.uz vidjeti, boshqa saytlar uchun', 'Istalgan saytga qo‘yiladigan valyuta kurslari jadvali', ['Valyuta, til va mavzuni o‘zingiz tanlaysiz', 'Tayyor kodni saytingizga qo‘yasiz', 'Kurslar o‘zi yangilanadi', 'Bepul va ro‘yxatdan o‘tmasdan'], [['5', 'valyuta'], ['2', 'mavzu: oq va qora']]],
        'ru' => ['Виджет от kurstoday.uz для других сайтов', 'Таблица курсов валют, которую ставят на любой сайт', ['Валюты, язык и тему выбираете сами', 'Готовый код вставляете на свой сайт', 'Курсы обновляются сами', 'Бесплатно и без регистрации'], [['5', 'валют'], ['2', 'темы: светлая и тёмная']]],
    ],
    'arzonbek' => $site('arzonbek',
        ['Bitta model, barcha do‘kon narxlari yonma-yon', 'Kirill va lotinni tushunadigan qidiruv', 'Har bir model uchun narxlar tarixi', 'Bosishlar tahlili bor admin-panel'],
        ['Одна модель, цены всех магазинов рядом', 'Поиск понимает кириллицу и латиницу', 'История цен для каждой модели', 'Админ-панель с аналитикой переходов']),
    'bot' => [
        'of' => 'arzonbek', 'tab' => ['uz' => 'Bot', 'ru' => 'Бот'], 'name' => '@arzonbek_uzbot', 'bg' => '#1c1550', 'link' => ['uz' => 'https://t.me/arzonbek_uzbot', 'ru' => 'https://t.me/arzonbek_uzbot'],
        'img' => [['phone', 'work/bot-1-{l}', 560, 1147], ['phone', 'work/bot-0-{l}', 560, 1147], ['phone', 'work/bot-2-{l}', 560, 1147]],
        'uz' => ['arzonbek.uz uchun Telegram-bot va Mini App', 'Texnika narxlarini Telegram ichida solishtiradigan bot', ['Katalog, qidiruv va taqqoslash Telegramdan chiqmasdan', 'Narx kerakli summagacha tushsa, yozib yuboradi', 'Eng katta narx farqlari alohida ekranda', 'Tugma to‘g‘ridan-to‘g‘ri do‘konga olib boradi'], [['8', 'do‘kon'], ['21', 'bo‘lim']]],
        'ru' => ['Telegram-бот и Mini App для arzonbek.uz', 'Бот, который сравнивает цены на технику внутри Telegram', ['Каталог, поиск и сравнение, не выходя из Telegram', 'Пишет, когда цена упала до нужной', 'Самая большая разница в ценах на отдельном экране', 'Кнопка ведёт сразу в магазин'], [['8', 'магазинов'], ['21', 'раздел']]],
    ],
];
