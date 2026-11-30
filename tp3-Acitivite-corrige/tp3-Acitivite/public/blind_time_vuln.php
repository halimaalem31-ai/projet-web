<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 8 (Blind temporelle) - laboratoire local uniquement
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$prefix   = "SELECT id FROM products WHERE name = '";
$suffix   = "'";
$q        = $_GET['q'] ?? '';
$sql      = $prefix . $q . $suffix;       // ← ICI la donnée devient syntaxe SQL
$searched = ($q !== '');
$elapsed  = null;                          // temps mesuré côté serveur, en millisecondes

if ($searched) {
    $start = microtime(true);
    try {
        db()->query($sql)->fetchAll();     // le résultat lui-même n'est jamais affiché
    } catch (PDOException $ex) {
        error_log($ex->getMessage());      // même en cas d'erreur, pas de détail affiché
    }
    $elapsed = round((microtime(true) - $start) * 1000); // ms
}

$examples = [
    ['Clavier mécanique',                                      'normal, rapide'],
    ["x' OR SLEEP(1)-- ",                                      'condition vraie : délai'],
    ["x' AND SLEEP(1)-- ",                                     'condition fausse (x inconnu) : pas de délai'],
    ["Clavier mécanique' AND SLEEP(1)-- ",                     'nom existant + condition vraie : délai'],
    ["x' OR IF((SELECT COUNT(*) FROM users_plain)>0,SLEEP(1),0)-- ", 'déduire si la table existe'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 8 - Blind temporelle vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}
         .vuln{border-left:4px solid var(--err)}
         .timebar{height:10px;border-radius:99px;background:var(--line, #333);overflow:hidden;margin-top:8px}
         .timebar i{display:block;height:100%;background:linear-gradient(90deg,#f43f5e,#f59e0b)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 8 · Blind SQLi temporelle</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Recherche de produit</h2>
      <form method="get" action="blind_time_vuln.php">
        <label for="q">Paramètre q (nom du produit)</label>
        <div class="row">
          <input type="text" id="q" name="q" value="<?= e((string)$q) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Essais rapides</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="blind_time_vuln.php?q=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL construite</h2>
      <pre><?= e($prefix) ?><mark><?= e((string)$q) ?></mark><?= e($suffix) ?></pre>
      <p class="hint">Le résultat (vrai/faux, données) n'est <b>jamais affiché</b>. Seul le temps mis
        par le serveur pour répondre est observable, par exemple dans l'onglet Network des DevTools.</p>
    </div>

    <div class="card">
      <h2>Message affiché (toujours identique)</h2>
      <?php if (!$searched): ?>
        <div class="alert info">Saisissez une valeur ou utilisez les essais rapides.</div>
      <?php else: ?>
        <div class="alert empty">Requête traitée.</div>
      <?php endif; ?>
    </div>

    <?php if ($searched): ?>
    <div class="card vuln">
      <h2>Mesure côté serveur (pour le TP uniquement)</h2>
      <p style="font-size:28px;margin:0"><b><?= e((string)$elapsed) ?> ms</b></p>
      <div class="timebar"><i style="width:<?= min(100, (int)($elapsed / 15)) ?>%"></i></div>
      <p class="hint">Un temps proche de 0 ms = condition fausse (ou SLEEP non déclenché).
        Un temps proche de 1000 ms = <code>SLEEP(1)</code> exécuté, donc condition vraie.
        En pratique, cette mesure se ferait côté client, dans l'onglet Network, chronomètre en main :
        elle est affichée ici uniquement pour faciliter l'observation pédagogique.</p>
    </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>