<?php
// ✔ VERSION CORRIGÉE - Activité 4 : requête préparée + password_verify
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

require __DIR__ . '/db.php';

$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$submitted = ($_SERVER['REQUEST_METHOD'] === 'POST');
$sql = 'SELECT id, username, password_hash FROM users WHERE username = :username';
$user = null;
$ok = false;
$error = null;

if ($submitted) {
    try {
        $stmt = db()->prepare($sql);                       // structure SQL fixée d'abord
        $stmt->bindValue(':username', $username, PDO::PARAM_STR); // valeur envoyée séparément
        $stmt->execute();
        $user = $stmt->fetch();
        // Hash factice pour garder un temps de réponse similaire si l'utilisateur n'existe pas
        $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuAbCdEfGhIjKlMnOpQrStUvWxYz012345';
        $ok = password_verify($password, $hash) && $user !== false;
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Une erreur est survenue.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activité 4 - Login corrigé</title>
  <link rel="stylesheet" href="assets/style.css">
  <style>.safe{border-left:4px solid #2ea043}</style>
</head>
<body>
<div class="topbar">
  <h1>Activité 4 · Contournement d'authentification</h1>
  <span>Version corrigée</span>
  <a href="index.php">← Accueil</a>
</div>

<div class="layout">
  <aside>
    <div class="card safe">
      <h2>Connexion</h2>
      <form method="post" action="login_secure.php">
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="off">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="off">
        <button type="submit">Se connecter</button>
      </form>
      <p class="hint">Essayez <code>admin</code> / <code>admin123</code>, puis <code>' OR '1'='1' -- </code></p>
    </div>
  </aside>

  <main>
    <div class="card safe">
      <h2>Requête préparée</h2>
      <pre><?= e($sql) ?>

:username = <?= $submitted ? e("'" . $username . "'") : '(en attente)' ?></pre>
      <p class="hint">Le texte saisi est transmis comme <b>valeur</b> : il ne peut jamais être interprété
        comme du SQL. Le mot de passe est comparé au hash avec <code>password_verify()</code>.</p>
    </div>

    <div class="card">
      <h2>Résultat</h2>
      <?php if ($error): ?>
        <div class="alert err"><?= e($error) ?></div>
      <?php elseif (!$submitted): ?>
        <div class="alert info">Aucun essai pour l'instant.</div>
      <?php elseif ($ok): ?>
        <div class="alert info">Connecté en tant que <b><?= e($user['username']) ?></b>.</div>
      <?php else: ?>
        <div class="alert empty">Identifiants invalides (l'injection est traitée comme une simple donnée).</div>
      <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>