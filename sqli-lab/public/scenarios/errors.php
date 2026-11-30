<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

ScenarioRunner::run(
    function (PDO $pdo, array &$c) {
        $n = $_REQUEST['name'] ?? '';
        $c['sql'] = "SELECT id, name, email FROM students WHERE name = '$n'";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();   // l'exception remonte au runner (fuite)
        $c['message'] = count($c['rows']) . ' résultat(s)';
    },
    function (PDO $pdo, array &$c) {
        $n = (string)($_REQUEST['name'] ?? '');
        $c['sql'] = 'SELECT id, name, email FROM students WHERE name = :n';
        $c['params'] = [':n' => $n];
        $s = $pdo->prepare($c['sql']); $s->execute([':n' => $n]);
        $c['rows'] = $s->fetchAll();
        $c['message'] = count($c['rows']) . ' résultat(s)';
    },
    true   // fuite des erreurs en mode vulnérable
);