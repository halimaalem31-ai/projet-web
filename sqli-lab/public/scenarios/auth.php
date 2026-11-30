<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

ScenarioRunner::run(
    function (PDO $pdo, array &$c) {            // VULNÉRABLE
        $u = $_POST['username'] ?? ''; $p = $_POST['password'] ?? '';
        $c['sql'] = "SELECT id, username FROM users WHERE username = '$u' AND password = '$p'";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = $c['rows'] ? 'Authentification RÉUSSIE' : 'Identifiants invalides';
    },
    function (PDO $pdo, array &$c) {            // CORRIGÉ
        $u = (string)($_POST['username'] ?? ''); $p = (string)($_POST['password'] ?? '');
        $c['sql'] = 'SELECT id, username, password_hash FROM users WHERE username = :u';
        $c['params'] = [':u' => $u];
        $s = $pdo->prepare($c['sql']); $s->execute([':u' => $u]); $row = $s->fetch();
        if ($row && password_verify($p, $row['password_hash'])) {
            $c['rows'] = [['id' => $row['id'], 'username' => $row['username']]];
            $c['message'] = 'Authentification RÉUSSIE';
        } else { $c['message'] = 'Identifiants invalides'; }
    }
);