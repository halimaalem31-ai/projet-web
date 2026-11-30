<?php
// ✔ VERSION CORRIGÉE - Activité 7 : requête préparée
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$sql      = 'SELECT id FROM products WHERE name = :name';
$q        = $_GET['q'] ?? '';
$searched = ($q !== '');
$found    = null;

if ($searched) {
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':name', $q, PDO::PARAM_STR);
        $stmt->execute();
        $found = ($stmt->fetch() !== false);
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $found = false;
    }
}

$examples = [
    ['Clavier mécanique', 'nom exact : vrai'],
    ['Produit inexistant', 'nom inconnu : faux'],
    ["Clavier mécanique' OR '1'='1", 'condition injectée : traitée comme texte'],
    ["Clavier mécanique' AND '1'='2", 'condition injectée : traitée comme texte'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 7 - Blind booléenne corrigé</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.safe{border-left:4px solid #2ea043}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 7 · Blind SQLi booléenne</h1>
  <span>Version corrigée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card safe">
      <h2>Recherche de produit</h2>
      <form method="get" action="blind_boolean_secure.php">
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
          <li><a href="blind_boolean_secure.php?q=<?= rawurlencode($payload) ?>">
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
      <p class="hint">Le texte entier, y compris <code>' OR '1'='1'</code>, est comparé
        tel quel au nom du produit. Comme aucun produit ne s'appelle littéralement
        « Clavier mécanique' OR '1'='1' », le résultat est toujours « introuvable »
        pour ces payloads : aucune inférence possible.</p>
    </div>

    <div class="card">
      <h2>Résultat</h2>
      <?php if (!$searched): ?>
        <div class="alert info">Saisissez un nom ou utilisez les essais rapides.</div>
      <?php elseif ($found): ?>
        <div class="alert info" style="font-size:18px">✔ Produit trouvé</div>
      <?php else: ?>
        <div class="alert empty" style="font-size:18px">✘ Produit introuvable</div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>