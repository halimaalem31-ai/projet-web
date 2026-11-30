<?php
// ✔ VERSION CORRIGÉE - Activité 8 : requête préparée
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$sql      = 'SELECT id FROM products WHERE name = :name';
$q        = $_GET['q'] ?? '';
$searched = ($q !== '');
$elapsed  = null;

if ($searched) {
    $start = microtime(true);
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':name', $q, PDO::PARAM_STR);
        $stmt->execute();
        $stmt->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
    }
    $elapsed = round((microtime(true) - $start) * 1000);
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
  <title>Activité 8 - Blind temporelle corrigé</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.safe{border-left:4px solid #2ea043}
         .timebar{height:10px;border-radius:99px;background:var(--line, #333);overflow:hidden;margin-top:8px}
         .timebar i{display:block;height:100%;background:linear-gradient(90deg,#2ea043,#22d3ee)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 8 · Blind SQLi temporelle</h1>
  <span>Version corrigée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card safe">
      <h2>Recherche de produit</h2>
      <form method="get" action="blind_time_secure.php">
        <label for="q">Paramètre q (requête préparée)</label>
        <div class="row">
          <input type="text" id="q" name="q" value="<?= e((string)$q) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Mêmes essais</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="blind_time_secure.php?q=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card safe">
      <h2>Requête préparée</h2>
      <pre><?= e($sql) ?>

:name = <?= $searched ? e($q) : '(en attente)' ?></pre>
      <p class="hint">Le texte entier, y compris <code>SLEEP(1)</code>, est comparé tel quel au nom
        du produit : ce n'est jamais exécuté comme fonction SQL. Aucun délai n'est donc jamais
        provoqué par cette entrée.</p>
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
    <div class="card safe">
      <h2>Mesure côté serveur</h2>
      <p style="font-size:28px;margin:0"><b><?= e((string)$elapsed) ?> ms</b></p>
      <div class="timebar"><i style="width:<?= min(100, (int)($elapsed / 15)) ?>%"></i></div>
      <p class="hint">Le temps reste faible quel que soit le payload : aucune fonction SQL
        injectée (comme <code>SLEEP()</code>) ne peut s'exécuter.</p>
    </div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>