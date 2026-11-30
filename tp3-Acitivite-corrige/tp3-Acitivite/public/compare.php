<?php
// ACTIVITÉ 3 - Tableau comparatif : même entrée envoyée aux deux versions
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$raw = (string)($_GET['id'] ?? '1 OR 1=1');

// --- Version vulnérable : concaténation
$vuln = ['sql' => 'SELECT id, name, email, department FROM students WHERE id = ' . $raw, 'rows' => [], 'status' => 200, 'msg' => null];
// --- Version corrigée : validation + requête préparée
$safe = ['sql' => 'SELECT id, name, email, department FROM students WHERE id = :id', 'rows' => [], 'status' => 200, 'msg' => null];

try {
    $pdo = db();

    try {
        $vuln['rows'] = $pdo->query($vuln['sql'])->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $vuln['status'] = 500;
        $vuln['msg'] = 'Erreur SQL';
    }

    $id = filter_var($raw, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        $safe['status'] = 400;
        $safe['msg'] = 'Identifiant invalide (entier positif attendu)';
    } else {
        $stmt = $pdo->prepare($safe['sql']);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $safe['rows'] = $stmt->fetchAll();
    }
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $vuln['status'] = $safe['status'] = 500;
    $vuln['msg'] = $safe['msg'] = 'Erreur de connexion à la base';
}

function panel(string $title, string $cls, array $r): void
{ ?>
  <div class="card <?= $cls ?>">
    <h2><?= e($title) ?></h2>
    <pre><?= e($r['sql']) ?></pre>
    <p class="hint">Statut HTTP simulé : <span class="status-<?= (int)$r['status'] ?>"><?= (int)$r['status'] ?></span>
      · <strong><?= count($r['rows']) ?></strong> ligne(s)</p>
    <?php if ($r['msg']): ?>
      <div class="alert err" style="margin-top:10px"><?= e($r['msg']) ?></div>
    <?php elseif (!$r['rows']): ?>
      <div class="alert empty" style="margin-top:10px">Aucune ligne.</div>
    <?php else: ?>
      <table style="margin-top:10px">
        <tr><th>ID</th><th>Nom</th><th>Département</th></tr>
        <?php foreach ($r['rows'] as $s): ?>
          <tr><td><?= e((string)$s['id']) ?></td><td><?= e($s['name']) ?></td><td><?= e($s['department']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>
<?php } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 3 - Comparatif</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>
    .wrap{max-width:1100px;margin:24px auto;padding:0 16px}
    .cmp{display:grid;grid-template-columns:1fr 1fr;gap:20px}
    @media(max-width:820px){.cmp{grid-template-columns:1fr}}
    .bad{border-top:4px solid var(--err)} .good{border-top:4px solid var(--ok)}
  </style>
</head>
<body>
<div class="topbar">
  <h1>Activité 3 · Vulnérable vs corrigé</h1>
  <span>Même entrée, deux traitements</span>
  <a href="index.php">← Accueil</a>
</div>
<div class="wrap">
  <div class="card">
    <h2>Entrée testée</h2>
    <form method="get" action="compare.php">
      <div class="row">
        <input type="text" name="id" value="<?= e($raw) ?>" autocomplete="off">
        <button type="submit">Comparer</button>
      </div>
      <p class="hint">Essais :
        <a href="?id=1">1</a> ·
        <a href="?id=<?= rawurlencode('1 OR 1=1') ?>">1 OR 1=1</a> ·
        <a href="?id=abc">abc</a> ·
        <a href="?id=0">0</a></p>
    </form>
  </div>
  <div class="cmp">
    <?php panel('Version vulnérable (query + concaténation)', 'bad', $vuln); ?>
    <?php panel('Version corrigée (validation + requête préparée)', 'good', $safe); ?>
  </div>
</div>
</body>
</html>
