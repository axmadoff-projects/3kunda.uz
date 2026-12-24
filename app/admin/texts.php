<?php
/** Ready messages for clients: key => [name, uz, ru]. {name}, {price}, {date}, {domain} are filled from the lead. Edited in "Настройки" (storage/crm/texts.json). */
return [
    'hello' => ['Первое сообщение', "Assalomu alaykum, {name}! Bu 3kunda. Saytimizda ariza qoldirgan ekansiz, rahmat. Biznesingiz haqida 15 daqiqa gaplashib olsak, qachon qo‘ng‘iroq qilsak qulay?", "Здравствуйте, {name}! Это 3kunda. Спасибо за заявку на сайте. Нам нужно 15 минут, чтобы расспросить о вашем бизнесе. Когда вам удобно поговорить?"],
    'miss' => ['Не дозвонились', "Assalomu alaykum, {name}! Bu 3kunda, sayt bo‘yicha qo‘ng‘iroq qilgan edik, ulana olmadik. Qulay vaqtingizni yozib yuborsangiz, o‘zimiz qo‘ng‘iroq qilamiz.", "Здравствуйте, {name}! Это 3kunda, звонили вам насчёт сайта и не дозвонились. Напишите удобное время, и мы перезвоним."],
    'design' => ['Дизайн готов', "{name}, sayt rejasi va dizayni tayyor. Ko‘rib chiqing, nimani o‘zgartirish kerak bo‘lsa, yozing: ertaga sahifalarni yig‘amiz.", "{name}, план и дизайн сайта готовы. Посмотрите и напишите, что поменять: завтра собираем страницы."],
    'ready' => ['Сайт готов', "{name}, saytingiz tayyor: {domain}. Telefonda ham, kompyuterda ham ochib ko‘ring. Hammasi yoqsa, to‘lov {price}.", "{name}, ваш сайт готов: {domain}. Откройте его с телефона и с компьютера. Если всё нравится, к оплате {price}."],
    'pay' => ['Напомнить об оплате', "Assalomu alaykum, {name}! Sayt bo‘yicha {price} to‘lov qoldi. Qaysi usulda to‘lash qulay: karta, Click, Payme yoki naqd?", "Здравствуйте, {name}! По сайту осталось оплатить {price}. Как вам удобнее: карта, Click, Payme или наличные?"],
    'renew' => ['Продление домена', "Assalomu alaykum, {name}! {domain} saytining domeni va hostingi {date} kuni tugaydi. Sayt to‘xtab qolmasligi uchun uzaytiramizmi?", "Здравствуйте, {name}! Домен и хостинг сайта {domain} действуют до {date}. Продлеваем, чтобы сайт не остановился?"],
];
