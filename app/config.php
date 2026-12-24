<?php
return [
    'url'      => 'https://3kunda.uz',
    'storage'  => __DIR__ . '/../storage',
    'telegram' => '', // TODO: Telegram link (t.me/...)
    'phone'    => '+998 00 000 00 00', // TODO: real phone; test placeholder until the owner gives it
    'price'    => 599000,
    'days'     => 3,
    // Pre-launch curtain: PIN 1212 (sha256). shortcut: a 4-digit PIN is a curtain, not security; set to '' to open the site at launch.
    'gate_pin' => 'cbfad02f9ed2a8d1e08d8f74f5303e9eb93637d47f82ab6f1c15871cf8dd0481',
];
