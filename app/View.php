<?php
declare(strict_types=1);

function h(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Asset URL with ?v=mtime: /assets/ is cached for a year on the server. */
function asset(string $f): string { return '/assets/' . $f . '?v=' . filemtime(__DIR__ . '/../assets/' . $f); }

/** 599000 -> "599 000" (no-break space). */
function money(int $n): string { return number_format($n, 0, '', "\u{A0}"); }
