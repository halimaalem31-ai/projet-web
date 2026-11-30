<?php
// ✔ VERSION CORRIGÉE - Activité 6 : message générique + journal serveur
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$sql      = 'SELECT * FROM students WHERE name = :name';
$name     = $_GET['name'] ?? '';
$searched = ($name !== '');
$rows     = [];
$error    = null;        // message générique uniquement, jamais le détail PDO

if ($searched) {
    try {
        $stmt = db()->prepare($sql);
        $stmt->bindValue(':name', $name, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());           // détail technique : journal serveur uniquement
        http_response_code(500);
        $error = 'Une erreur est survenue. Réessayez plus tard.'; // message public générique
    }
}

$examples = [
    ['Ahmed Benali', 'normal'],
    ["Ahmed' --",    'commentaire'],
    ["'",            "guillemet seul"],
    ["x' OR '1'='1", 'injection'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 6 - Erreurs corrigé</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.safe{border-left:4px solid #2ea043}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 6 · Injection fondée sur les erreurs</h1>
  <span>Version corrigée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card safe">
      <h2>Recherche par nom</h2>
      <form method="get" action="errors_secure.php">
        <label for="name">Paramètre name (requête préparée)</label>
        <div class="row">
          <input type="text" id="name" name="name" value="<?= e((string)$name) ?>" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2>Mêmes essais</h2>
      <ul class="quick">
        <?php foreach ($examples as [$payload, $label]): ?>
          <li><a href="errors_secure.php?name=<?= rawurlencode($payload) ?>">
            <span><?= e($payload) ?></span><small><?= e($label) ?></small></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card safe">
      <h2>Requête préparée</h2>
      <pre><?= e($sql) ?>

:name = <?= $searched ? e($name) : '(en attente)' ?></pre>
      <p class="hint">La valeur est liée séparément : une apostrophe dans <code>name</code>
        reste un simple caractère de la donnée, elle ne casse jamais la syntaxe SQL.
        Aucune erreur de syntaxe n'est donc possible ici.</p>
    </div>

    <div class="card">
      <h2>Résultat (<?= count($rows) ?> ligne<?= count($rows) > 1 ? 's' : '' ?>)</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
        <p class="hint">Message public générique affiché au client ; le détail technique
          a été journalisé côté serveur (<code>error_log()</code>), jamais exposé ici.</p>
      <?php elseif (!$searched): ?>
        <div class="alert info">Saisissez une valeur ou utilisez les essais rapides.</div>
      <?php elseif (!$rows): ?>
        <div class="alert empty">Aucune ligne retournée.</div>
      <?php else: ?>
        <table>
          <tr><th>ID</th><th>Nom</th><th>Email</th><th>Département</th></tr>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><?= e((string)$r['id']) ?></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['email']) ?></td>
              <td><?= e($r['department']) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>