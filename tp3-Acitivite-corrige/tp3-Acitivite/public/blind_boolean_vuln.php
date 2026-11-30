<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 7 (Blind booléenne) - laboratoire local uniquement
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
$found    = null;                         // true / false / null (pas encore testé)
$searched = ($q !== '');

if ($searched) {
    try {
        $row   = db()->query($sql)->fetch();
        $found = ($row !== false);
        // Aucune ligne, aucune erreur, aucun détail : seulement vrai/faux.
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $found = false; // même en cas d'erreur, pas de détail affiché ici
    }
}

$examples = [
    ['Clavier mécanique',                  'nom exact : vrai'],
    ['Produit inexistant',                 'nom inconnu : faux'],
    ["Clavier mécanique' OR '1'='1",       'condition vraie injectée'],
    ["Clavier mécanique' AND '1'='2",      'condition fausse injectée'],
    ["x' OR (SELECT COUNT(*) FROM users_plain)>0 -- ", 'déduire si une table existe'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 7 - Blind booléenne vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}
         .vuln{border-left:4px solid var(--err)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 7 · Blind SQLi booléenne</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Recherche de produit</h2>
      <form method="get" action="blind_boolean_vuln.php">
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
          <li><a href="blind_boolean_vuln.php?q=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL construite</h2>
      <pre><?= e($prefix) ?><mark><?= e((string)$q) ?></mark><?= e($suffix) ?></pre>
      <p class="hint">Aucun détail n'est affiché à part le résultat ci-dessous : « trouvé » ou
        « introuvable ». Pourtant la condition injectée est bien exécutée par MySQL.</p>
    </div>

    <div class="card">
      <h2>Résultat</h2>
      <?php if (!$searched): ?>
        <div class="alert info">Saisissez un nom ou utilisez les essais rapides.</div>
      <?php elseif ($found): ?>
        <div class="alert err" style="font-size:18px">✔ Produit trouvé</div>
      <?php else: ?>
        <div class="alert empty" style="font-size:18px">✘ Produit introuvable</div>
      <?php endif; ?>
      <p class="hint">C'est la <b>seule</b> information renvoyée. En testant des conditions vraies
        et fausses (<code>OR '1'='1'</code> vs <code>AND '1'='2'</code>), on peut déjà déduire
        si l'injection fonctionne, sans voir aucune donnée ni erreur.</p>
    </div>
  </main>
</div>
</body>
</html>