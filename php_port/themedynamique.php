<?php
/** themedynamique.json : interrupteur du thème saisonnier (brique lib themedynamique). Répond toujours 200 ; le fichier storage/themedynamique.json (facultatif, jamais écrasé au déploiement) l'emporte. */
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-cache'); header('X-Content-Type-Options: nosniff');
$f = __DIR__ . '/storage/themedynamique.json'; $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
$o = is_array($j) ? $j : [];
echo json_encode(['actif' => ($o['actif'] ?? true) !== false, 'decalage' => (int)($o['decalage'] ?? 0), 'force' => preg_match('/^[a-z0-9]{2,12}$/', (string)($o['force'] ?? '')) ? (string)$o['force'] : '']);
