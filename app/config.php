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
    // /api-doc/ PIN 1515 (sha256), separate from the site curtain. shortcut: 4 digits + rate limit, not strong auth; the data file is kept out of git.
    'apidoc_pin' => 'f1ee529ef49111208f1c1646c53c8c311c9f093fd7891c1b46d77e98210b018d',
];
