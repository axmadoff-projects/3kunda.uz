<?php
// Phone, Telegram and "open to everyone" can be set in /admin/ (Настройки), they win over the values here.
$site = (array) json_decode((string) @file_get_contents(__DIR__ . '/../storage/crm/site.json'), true);
return [
    'url'      => 'https://3kunda.uz',
    'storage'  => __DIR__ . '/../storage',
    'telegram' => $site['telegram'] ?? '',
    'phone'    => $site['phone'] ?? '+998 00 000 00 00', // test placeholder until the owner sets the real one
    'price'    => 599000,
    'days'     => 3,
    // Pre-launch curtain: PIN 1212 (sha256). shortcut: a 4-digit PIN is a curtain, not security; set to '' to open the site at launch.
    'gate_pin' => !empty($site['open']) ? '' : 'cbfad02f9ed2a8d1e08d8f74f5303e9eb93637d47f82ab6f1c15871cf8dd0481',
];
