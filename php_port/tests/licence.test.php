<?php
// Test des statuts publiés (traduction de la brique comptespreme) : php php_port/tests/licence.test.php
require __DIR__ . '/../runtime/ms.php';
$fail = []; $t = '2026-12-02';
$cas = [
  [['statut' => 'essai', 'essai_fin' => '2026-12-10'], 'essai', 'full'],
  [['statut' => 'essai', 'essai_fin' => '2026-12-02'], 'essai', 'full'],            // dernier jour inclus
  [['statut' => 'essai', 'essai_fin' => '2026-12-01'], 'lecture_seule', 'readonly'],
  [['statut' => 'actif', 'licence_fin' => '2026-11-26'], 'lecture_seule', 'readonly'], // 6 jours après la fin
  [['statut' => 'actif', 'licence_fin' => '2026-11-25'], 'lecture_seule', 'readonly'], // 7e jour
  [['statut' => 'actif', 'licence_fin' => '2026-11-24'], 'expire', 'denied'],          // au-delà de la grâce
  [['statut' => 'actif', 'licence_fin' => null], 'actif', 'full'],                      // illimité
  [['statut' => 'suspendu', 'licence_fin' => '2027-12-01'], 'suspendu', 'denied'],
  [['statut' => 'actif', 'licence_fin' => '2027-12-01', 'archive' => 1], 'archive', 'denied'],
];
foreach ($cas as [$c, $st, $ac]) { $r = ms_state($c, $t); if ($r['statut'] !== $st || $r['acces'] !== $ac) $fail[] = json_encode($c) . ' → ' . $r['statut'] . '/' . $r['acces'] . " (attendu $st/$ac)"; }
if (ms_extend('2026-12-20', $t, 1) !== '2027-01-20') $fail[] = 'prolongation depuis la fin à venir';
if (ms_extend('2026-11-01', $t, 1) !== '2027-01-02') $fail[] = 'prolongation depuis aujourd\'hui';
if (ms_extend(null, '2026-01-31', 1) !== '2026-02-28') $fail[] = 'fin de mois';
if (!ms_valid_code('acme') || ms_valid_code('admin') || ms_valid_code('A_b') || ms_valid_code('a')) $fail[] = 'codes';
if ($fail) { fwrite(STDERR, "ÉCHEC :\n- " . implode("\n- ", $fail) . "\n"); exit(1); }
echo "OK licence\n";
