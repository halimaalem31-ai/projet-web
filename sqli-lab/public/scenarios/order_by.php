<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

ScenarioRunner::run(
    function (PDO $pdo, array &$c) {
        $sort = $_REQUEST['sort'] ?? 'name';
        $c['sql'] = "SELECT id, name, price FROM products ORDER BY $sort";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = count($c['rows']) . ' produit(s)';
    },
    function (PDO $pdo, array &$c) {
        $allowed = ['name' => 'name', 'price' => 'price'];           // liste blanche colonnes
        $column  = $allowed[$_REQUEST['sort'] ?? ''] ?? 'name';
        $dir     = strtoupper((string)($_REQUEST['dir'] ?? '')) === 'DESC' ? 'DESC' : 'ASC';  // liste blanche sens
        $c['sql'] = "SELECT id, name, price FROM products ORDER BY $column $dir";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = 'Tri limité à : ' . $column . ' ' . $dir;
    }
);