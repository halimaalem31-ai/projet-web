<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 9 (ORDER BY) - laboratoire local uniquement
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$sort  = $_GET['sort'] ?? 'name';          // entrée brute, non validée
$sql   = "SELECT id, name, price FROM products ORDER BY $sort"; // ← ICI la donnée devient syntaxe SQL
$rows  = [];
$error = null;

try {
    $rows = db()->query($sql)->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $error = 'Erreur SQL (détail dans le journal serveur).';
}

$examples = [
    ['name',                                   'tri normal par nom'],
    ['price',                                  'tri normal par prix'],
    ['price DESC',                             'tri + direction'],
    ['(SELECT 1)',                             'sous-requête acceptée : injection possible'],
    ['IF(1=1,name,price)',                     'structure conditionnelle injectée'],
    ['(CASE WHEN 1=1 THEN name ELSE price END)', 'extraction booléenne via le tri'],
    ['(CASE WHEN 1=2 THEN 0 ELSE price END)','tri numerique']

    ];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 9 - ORDER BY vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}
         .vuln{border-left:4px solid var(--err)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 9 · Injection dans ORDER BY</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Choix du tri</h2>
      <form method="get" action="order_by_vuln.php">
        <label for="sort">Paramètre sort (non validé)</label>
        <div class="row">
          <input type="text" id="sort" name="sort" value="<?= e((string)$sort) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Essais rapides</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="order_by_vuln.php?sort=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL construite</h2>
      <pre>SELECT id, name, price FROM products ORDER BY <mark><?= e((string)$sort) ?></mark></pre>
      <p class="hint">Contrairement à une valeur (<code>WHERE id = :id</code>), un identifiant SQL
        comme un nom de colonne ou une direction de tri ne peut pas être lié par PDO en tant que
        paramètre : il doit faire partie du texte de la requête. S'il vient directement de l'entrée
        utilisateur, n'importe quelle expression SQL peut y être injectée.</p>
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