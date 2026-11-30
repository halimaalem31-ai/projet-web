<?php
// ✔ VERSION CORRIGÉE - Activité 9 : liste blanche pour colonne ET direction
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

// Liste blanche : seules ces clés sont acceptées, chacune mappée vers un vrai nom de colonne fixe.
$allowedColumns = ['name' => 'name', 'price' => 'price', 'id' => 'id'];
$allowedDirs    = ['asc' => 'ASC', 'desc' => 'DESC'];

$sortIn  = $_GET['sort'] ?? 'name';
$dirIn   = $_GET['dir']  ?? 'asc';

$column  = $allowedColumns[$sortIn] ?? 'name';   // valeur non reconnue → repli sûr
$dirKey  = strtolower((string)$dirIn);
$dir     = $allowedDirs[$dirKey] ?? 'ASC';

$rejected = !isset($allowedColumns[$sortIn]) || !isset($allowedDirs[$dirKey]);

$sql   = "SELECT id, name, price FROM products ORDER BY $column $dir"; // $column et $dir ne viennent QUE de la liste blanche
$rows  = [];
$error = null;

try {
    $rows = db()->query($sql)->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $error = 'Une erreur est survenue.';
}

$examples = [
    ['name', 'asc',  'tri normal'],
    ['price', 'desc', 'tri + direction, tous deux en liste blanche'],
    ['(SELECT 1)', 'asc', 'rejeté : repli sur "name"'],
    ['IF(1=1,name,price)', 'asc', 'rejeté : repli sur "name"'],
    ['(CASE WHEN 1=1 THEN name ELSE price END)', 'asc', 'extraction booléenne via le tri'],
    ['(CASE WHEN 1=2 THEN 0 ELSE price END)', 'asc', 'tri numérique'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 9 - ORDER BY corrigé</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.safe{border-left:4px solid #2ea043}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 9 · Injection dans ORDER BY</h1>
  <span>Version corrigée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card safe">
      <h2>Choix du tri (liste blanche)</h2>
      <form method="get" action="order_by_secure.php">
        <label for="sort">Colonne (sort)</label>
        <div class="row">
          <input type="text" id="sort" name="sort" value="<?= e((string)$sortIn) ?>" autocomplete="off">
        </div>
        <label for="dir">Direction (dir)</label>
        <div class="row">
          <input type="text" id="dir" name="dir" value="<?= e((string)$dirIn) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Mêmes essais</h2>
      <ul class="quick">
        <?php foreach ($examples as [$s, $d, $label]): ?>
          <li><a href="order_by_secure.php?sort=<?= rawurlencode($s) ?>&dir=<?= rawurlencode($d) ?>">
            <span>sort=<?= e($s) ?>&amp;dir=<?= e($d) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card safe">
      <h2>Requête construite à partir de la liste blanche</h2>
      <pre>SELECT id, name, price FROM products ORDER BY <?= e($column) ?> <?= e($dir) ?></pre>
      <p class="hint">
        <code>sort</code> et <code>dir</code> reçus : <code><?= e((string)$sortIn) ?></code> /
        <code><?= e((string)$dirIn) ?></code><br>
        <?php if ($rejected): ?>
          <b>Valeur(s) non reconnue(s)</b> → remplacée(s) par les valeurs sûres par défaut
          (<code>name ASC</code>). Aucune syntaxe arbitraire n'atteint jamais la requête :
          seules des chaînes fixes, écrites dans le code PHP (<code>$allowedColumns</code>,
          <code>$allowedDirs</code>), peuvent apparaître après <code>ORDER BY</code>.
        <?php else: ?>
          Valeurs reconnues dans la liste blanche, utilisées telles quelles.
        <?php endif; ?>
      </p>
    </div>

    <div class="card">
      <h2>Résultat (<?= count($rows) ?> ligne<?= count($rows) > 1 ? 's' : '' ?>)</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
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