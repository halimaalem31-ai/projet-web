<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 5 (UNION) - laboratoire local uniquement
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$prefix   = 'SELECT id, name, price FROM products WHERE category_id = ';
$cat      = $_GET['category_id'] ?? '';
$sql      = $prefix . $cat;              // ← ICI la donnée devient syntaxe SQL
$rows     = [];
$error    = null;
$searched = ($cat !== '');

if ($searched) {
    try {
        $rows = db()->query($sql)->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Erreur SQL (détail dans le journal serveur).';
    }
}

$examples = [
    ['1',                                              'normal'],
    ['1 ORDER BY 3',                                   'colonnes : 3 OK'],
    ['1 ORDER BY 4',                                   'colonnes : 4 → erreur'],
    ["-1 UNION SELECT 101, 'Produit fictif', 99.99",   'UNION'],
    ['-1 UNION SELECT id, name, 0 FROM students',      'UNION : autre table'],
    ['-1 UNION SELECT id, username, 0 FROM users_plain','UNION : comptes fictifs'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 5 - UNION vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}
         .vuln{border-left:4px solid var(--err)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 5 · SQLi avec UNION</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Entrée testée</h2>
      <form method="get" action="union_vuln.php">
        <label for="category_id">Paramètre category_id (non validé)</label>
        <div class="row">
          <input type="text" id="category_id" name="category_id" value="<?= e((string)$cat) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Essais rapides</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="union_vuln.php?category_id=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL construite</h2>
      <pre><?= e($prefix) ?><mark><?= e((string)$cat) ?></mark></pre>
      <p class="hint">Avec <code>-1 UNION SELECT ...</code> : le premier SELECT ne retourne rien
        (catégorie -1), et le second SELECT injecté fournit les lignes affichées.
        Les deux SELECT doivent avoir <b>3 colonnes</b> de types compatibles.</p>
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