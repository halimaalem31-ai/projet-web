<?php
// ✔ VERSION CORRIGÉE - Activité 5 : validation + requête préparée
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$sql      = 'SELECT id, name, price FROM products WHERE category_id = :cat';
$raw      = $_GET['category_id'] ?? '';
$searched = ($raw !== '');
$cat      = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rows     = [];
$error    = null;

if ($searched) {
    if ($cat === false) {
        http_response_code(400);
        $error = 'Identifiant de catégorie invalide (entier ≥ 1 attendu).';
    } else {
        try {
            $stmt = db()->prepare($sql);
            $stmt->bindValue(':cat', $cat, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $error = 'Une erreur est survenue.';
        }
    }
}

$examples = [
    ['1', 'normal'],
    ["-1 UNION SELECT 101, 'Produit fictif', 99.99", 'UNION'],
    ['-1 UNION SELECT id, name, 0 FROM students', 'UNION : autre table'],
    ['1 ORDER BY 4', 'malformé'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 5 - UNION corrigé</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.safe{border-left:4px solid #2ea043}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 5 · SQLi avec UNION</h1>
  <span>Version corrigée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card safe">
      <h2>Entrée testée</h2>
      <form method="get" action="union_secure.php">
        <label for="category_id">Paramètre category_id (validé)</label>
        <div class="row">
          <input type="text" id="category_id" name="category_id" value="<?= e((string)$raw) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Mêmes essais</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="union_secure.php?category_id=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card safe">
      <h2>Requête préparée</h2>
      <pre><?= e($sql) ?>

:cat = <?= $searched ? e($cat === false ? '(rejeté : ' . $raw . ')' : (string)$cat) : '(en attente)' ?></pre>
      <p class="hint">1) <code>FILTER_VALIDATE_INT</code> rejette tout ce qui n'est pas un entier.
        2) La requête préparée sépare la structure SQL de la valeur : même si une valeur
        passait, elle ne serait jamais interprétée comme du SQL (pas de UNION possible).</p>
    </div>

    <div class="card">
      <h2>Résultat (<?= count($rows) ?> ligne<?= count($rows) > 1 ? 's' : '' ?>)</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
      <?php elseif (!$searched): ?>
        <div class="alert info">Saisissez une valeur ou utilisez les essais rapides.</div>
      <?php elseif (!$rows): ?>
        <div class="alert empty">Aucune ligne retournée.</div>
      <?php else: ?>
        <table>
          <tr><th>ID</th><th>Nom</th><th>Prix</th></tr>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e((string)$r['id']) ?></td>
              <td><?= e((string)$r['name']) ?></td>
              <td><?= e((string)$r['price']) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>