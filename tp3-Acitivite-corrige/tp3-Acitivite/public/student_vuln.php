<?php
// ⚠ VOLONTAIREMENT VULNÉRABLE - Activité 2 - laboratoire local uniquement
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$prefix   = 'SELECT * FROM students WHERE id = ';
$id       = $_GET['id'] ?? '';          // entrée brute, non validée
$sql      = $prefix . $id;              // ← ICI la donnée devient syntaxe SQL
$students = [];
$error    = null;
$searched = ($id !== '');

if ($searched) {
    try {
        $pdo = db();
        $students = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);  // query() : aucune séparation
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Erreur SQL (détail dans le journal serveur).';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 2 - Version vulnérable</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>mark{background:#ffe08a;color:#1d2433;padding:0 3px;border-radius:3px}
         .vuln{border-left:4px solid var(--err)}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 2 · Identifier une SQLi</h1>
  <span>Version volontairement vulnérable</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card vuln">
      <h2>Entrée testée</h2>
      <form method="get" action="student_vuln.php">
        <label for="id">Paramètre id (non validé)</label>
        <div class="row">
          <input type="text" id="id" name="id" value="<?= e((string)$id) ?>" placeholder="ex : 1" autocomplete="off">
          <button type="submit">Tester</button>
        </div>
        <p class="hint">Essais : <code>1</code>, <code>1 OR 1=1</code>, <code>abc</code></p>
      </form>
    </div>
    <div class="card">
      <h2>Essais rapides</h2>
      <ul class="quick">
        <li><a href="student_vuln.php?id=1"><span>id = 1</span><small>normal</small></a></li>
        <li><a href="student_vuln.php?id=<?= rawurlencode('1 OR 1=1') ?>"><span>id = 1 OR 1=1</span><small>injection</small></a></li>
        <li><a href="student_vuln.php?id=abc"><span>id = abc</span><small>erreur</small></a></li>
      </ul>
    </div>
  </aside>

  <main>
    <div class="card vuln">
      <h2>Requête SQL construite</h2>
      <pre><?= e($prefix) ?><mark><?= e((string)$id) ?></mark></pre>
      <p class="hint">Surligné : la valeur de l'utilisateur, collée telle quelle dans la requête.
        Si elle contient des mots-clés SQL (<code>OR</code>…), ils sont exécutés comme syntaxe.</p>
    </div>

    <div class="card">
      <h2>Résultat (<?= count($students) ?> ligne<?= count($students) > 1 ? 's' : '' ?>)</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
      <?php elseif (!$searched): ?>
        <div class="alert info">Saisissez une valeur ou utilisez les essais rapides.</div>
      <?php elseif (!$students): ?>
        <div class="alert empty">Aucune ligne retournée.</div>
      <?php else: ?>
        <table>
          <tr><th>ID</th><th>Nom</th><th>Email</th><th>Département</th></tr>
          <?php foreach ($students as $s): ?>
            <tr>
              <td><?= e((string)$s['id']) ?></td>
              <td><?= e($s['name']) ?></td>
              <td><?= e($s['email']) ?></td>
              <td><?= e($s['department']) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
        <?php if (count($students) > 1): ?>
          <div class="alert err" style="margin-top:12px">
            Plusieurs lignes retournées pour un seul identifiant demandé : la condition WHERE a été détournée.
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>