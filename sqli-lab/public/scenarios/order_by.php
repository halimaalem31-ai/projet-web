<?php
require __DIR__ . '/../../src/Database.php';
require __DIR__ . '/../../src/ScenarioRunner.php';

/**
 * MODE CORRIGÉ — interpréteur d'expressions de tri, écrit en PHP.
 *
 * Idée : une expression saisie par l'utilisateur (CASE, IF, comparaisons, AND/OR,
 * calculs, quelques fonctions) n'est JAMAIS envoyée à MySQL. Elle est analysée par un
 * petit parseur, évaluée ligne par ligne en PHP, puis les lignes sont triées en PHP.
 * Aucun eval(), aucune concaténation SQL : une expression inconnue est simplement refusée.
 *
 * Colonnes autorisées : id, name, price.
 * Sous-requête scalaire sans table : (SELECT 1), (SELECT 2), (SELECT price) … (constante : aucune requête n'est exécutée).
 * Plusieurs critères séparés par une virgule : name, price.
 * Constante entière seule : 1 → colonne name, 2 → colonne price (liste blanche), ex. (SELECT 1), (SELECT 2).
 * Égalités (autre expression constante) : départagées par name, puis par id.
 * Comparaison de texte : sans casse et sans accents, comme la collation MySQL (utf8mb4_*_ci).
 * Opérateurs : = <> != < > <= >= + - * / % AND OR NOT IS NULL LIKE IN BETWEEN.
 * Fonctions autorisées : IF, IFNULL, NULLIF, LENGTH, CHAR_LENGTH, UPPER, LOWER, ABS,
 *                        ROUND, FLOOR, CEIL, CEILING, CONCAT.
 */
final class SafeSortExpression
{
    private const MAX_INPUT  = 300;
    private const MAX_TOKENS = 200;
    private const MAX_DEPTH  = 30;
    private const COLUMNS    = ['id', 'name', 'price'];
    private const FUNCTIONS  = [   // nom => [min args, max args]
        'IF' => [3, 3], 'IFNULL' => [2, 2], 'NULLIF' => [2, 2],
        'LENGTH' => [1, 1], 'CHAR_LENGTH' => [1, 1], 'UPPER' => [1, 1], 'LOWER' => [1, 1],
        'ABS' => [1, 1], 'ROUND' => [1, 2], 'FLOOR' => [1, 1], 'CEIL' => [1, 1], 'CEILING' => [1, 1],
        'CONCAT' => [1, 5],
    ];

    private $tokens = [];
    private $pos    = 0;
    private $depth  = 0;
    private $asts   = [];

    /** Renvoie l'expression analysée, ou null si elle n'est pas reconnue. */
    public static function parse(string $source): ?self
    {
        if ($source === '' || strlen($source) > self::MAX_INPUT) {
            return null;
        }
        try {
            return new self($source);
        } catch (InvalidArgumentException $e) {
            return null;
        }
    }

    private function __construct(string $source)
    {
        $this->tokens = $this->tokenize($source);
        $this->asts[] = $this->parseOr();
        while ($this->acceptOp(',')) {
            $this->asts[] = $this->parseOr();
            if (count($this->asts) > 3) {
                throw new InvalidArgumentException('3 critères maximum');
            }
        }
        if ($this->pos < count($this->tokens)) {
            throw new InvalidArgumentException('Jeton inattendu');
        }
    }

    /* ---------------------------- Analyse lexicale ---------------------------- */

    private function tokenize(string $src): array
    {
        $re  = '/(\d+(?:\.\d+)?)|\'((?:[^\']|\'\')*)\'|([A-Za-z_][A-Za-z0-9_]*)|(<=|>=|<>|!=|[=<>+\-*\/%(),])/A';
        $len = strlen($src);
        $i   = 0;
        $out = [];

        while (true) {
            while ($i < $len && ctype_space($src[$i])) {
                $i++;
            }
            if ($i >= $len) {
                break;
            }
            if (!preg_match($re, $src, $m, 0, $i)) {
                throw new InvalidArgumentException('Caractère non autorisé');
            }
            $i += strlen($m[0]);

            if (($m[1] ?? '') !== '') {
                $out[] = ['num', strpos($m[1], '.') !== false ? (float)$m[1] : (int)$m[1]];
            } elseif (($m[3] ?? '') !== '') {
                $out[] = ['id', $m[3]];
            } elseif (($m[4] ?? '') !== '') {
                $out[] = ['op', $m[4]];
            } else {
                $out[] = ['str', str_replace("''", "'", $m[2] ?? '')];
            }
            if (count($out) > self::MAX_TOKENS) {
                throw new InvalidArgumentException('Expression trop longue');
            }
        }
        return $out;
    }

    private function isKw(string $kw): bool
    {
        $t = $this->tokens[$this->pos] ?? null;
        return $t !== null && $t[0] === 'id' && strtoupper($t[1]) === $kw;
    }

    private function acceptKw(string $kw): bool
    {
        if ($this->isKw($kw)) { $this->pos++; return true; }
        return false;
    }

    private function expectKw(string $kw): void
    {
        if (!$this->acceptKw($kw)) { throw new InvalidArgumentException("$kw attendu"); }
    }

    private function acceptOp(string $op): bool
    {
        $t = $this->tokens[$this->pos] ?? null;
        if ($t !== null && $t[0] === 'op' && $t[1] === $op) { $this->pos++; return true; }
        return false;
    }

    private function expectOp(string $op): void
    {
        if (!$this->acceptOp($op)) { throw new InvalidArgumentException("$op attendu"); }
    }

    /* ---------------------------- Analyse syntaxique ---------------------------- */

    private function parseOr(): array
    {
        if (++$this->depth > self::MAX_DEPTH) { throw new InvalidArgumentException('Trop imbriqué'); }
        $left = $this->parseAnd();
        while ($this->acceptKw('OR')) {
            $left = ['bin', 'OR', $left, $this->parseAnd()];
        }
        $this->depth--;
        return $left;
    }

    private function parseAnd(): array
    {
        $left = $this->parseNot();
        while ($this->acceptKw('AND')) {
            $left = ['bin', 'AND', $left, $this->parseNot()];
        }
        return $left;
    }

    private function parseNot(): array
    {
        if ($this->acceptKw('NOT')) {
            return ['not', $this->parseNot()];
        }
        return $this->parseCompare();
    }

    private function parseCompare(): array
    {
        $left = $this->parseAdd();

        if ($this->acceptKw('IS')) {
            $negated = $this->acceptKw('NOT');
            $this->expectKw('NULL');
            return ['isnull', $left, $negated];
        }

        // [NOT] LIKE | IN | BETWEEN
        $save = $this->pos;
        $negated = $this->acceptKw('NOT');
        if ($this->acceptKw('LIKE')) {
            return ['like', $left, $this->parseAdd(), $negated];
        }
        if ($this->acceptKw('IN')) {
            $this->expectOp('(');
            $list = [];
            do { $list[] = $this->parseAdd(); } while ($this->acceptOp(',') && count($list) < 20);
            $this->expectOp(')');
            return ['in', $left, $list, $negated];
        }
        if ($this->acceptKw('BETWEEN')) {
            $low = $this->parseAdd();
            $this->expectKw('AND');
            return ['between', $left, $low, $this->parseAdd(), $negated];
        }
        $this->pos = $save;

        foreach (['<=', '>=', '<>', '!=', '=', '<', '>'] as $op) {
            if ($this->acceptOp($op)) {
                return ['bin', $op, $left, $this->parseAdd()];
            }
        }
        return $left;
    }

    private function parseAdd(): array
    {
        $left = $this->parseMul();
        while (true) {
            if ($this->acceptOp('+'))      { $left = ['bin', '+', $left, $this->parseMul()]; }
            elseif ($this->acceptOp('-'))  { $left = ['bin', '-', $left, $this->parseMul()]; }
            else { return $left; }
        }
    }

    private function parseMul(): array
    {
        $left = $this->parseUnary();
        while (true) {
            if ($this->acceptOp('*'))      { $left = ['bin', '*', $left, $this->parseUnary()]; }
            elseif ($this->acceptOp('/'))  { $left = ['bin', '/', $left, $this->parseUnary()]; }
            elseif ($this->acceptOp('%'))  { $left = ['bin', '%', $left, $this->parseUnary()]; }
            else { return $left; }
        }
    }

    private function parseUnary(): array
    {
        if ($this->acceptOp('-')) { return ['neg', $this->parseUnary()]; }
        if ($this->acceptOp('+')) { return $this->parseUnary(); }
        return $this->parsePrimary();
    }

    private function parsePrimary(): array
    {
        $t = $this->tokens[$this->pos] ?? null;
        if ($t === null) {
            throw new InvalidArgumentException('Expression incomplète');
        }

        if ($t[0] === 'num' || $t[0] === 'str') {
            $this->pos++;
            return ['lit', $t[1]];
        }

        if ($t[0] === 'op' && $t[1] === '(') {
            $this->pos++;
            $this->acceptKw('SELECT');   // (SELECT expr) sans FROM : simple expression ; avec FROM -> refusé
            $inner = $this->parseOr();
            $this->expectOp(')');
            return $inner;
        }

        if ($t[0] === 'id') {
            $word = strtoupper($t[1]);
            $this->pos++;

            if ($word === 'CASE')  { return $this->parseCase(); }
            if ($word === 'NULL')  { return ['lit', null]; }
            if ($word === 'TRUE')  { return ['lit', 1]; }
            if ($word === 'FALSE') { return ['lit', 0]; }

            if ($this->acceptOp('(')) {
                if (!isset(self::FUNCTIONS[$word])) {
                    throw new InvalidArgumentException('Fonction non autorisée');
                }
                $args = [];
                if (!$this->acceptOp(')')) {
                    do { $args[] = $this->parseOr(); } while ($this->acceptOp(','));
                    $this->expectOp(')');
                }
                [$min, $max] = self::FUNCTIONS[$word];
                if (count($args) < $min || count($args) > $max) {
                    throw new InvalidArgumentException('Nombre d’arguments invalide');
                }
                return ['fn', $word, $args];
            }

            $col = strtolower($t[1]);
            if (!in_array($col, self::COLUMNS, true)) {
                throw new InvalidArgumentException('Colonne non autorisée');
            }
            return ['col', $col];
        }

        throw new InvalidArgumentException('Jeton inattendu');
    }

    private function parseCase(): array
    {
        $whens = [];
        while ($this->acceptKw('WHEN')) {
            $cond = $this->parseOr();
            $this->expectKw('THEN');
            $whens[] = [$cond, $this->parseOr()];
        }
        if (!$whens) {
            throw new InvalidArgumentException('WHEN attendu');
        }
        $else = $this->acceptKw('ELSE') ? $this->parseOr() : null;
        $this->expectKw('END');
        return ['case', $whens, $else];
    }

    /* ---------------------------- Évaluation ---------------------------- */

    /** @param array{id:mixed,name:mixed,price:mixed} $row */
    public function evaluate(array $row)
    {
        return $this->ev($this->asts[0], $row);
    }

    private static function lower(string $s): string
    {
        return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    }

    private static function upper(string $s): string
    {
        return function_exists('mb_strtoupper') ? mb_strtoupper($s, 'UTF-8') : strtoupper($s);
    }

    /** Minuscules + suppression des accents : « Écran » ≈ « ecran », comme une collation *_ai_ci. */
    private static function fold(string $s): string
    {
        static $map = null;
        if ($map === null) {
            // minuscules puis majuscules, pour ne pas dépendre de l'extension mbstring
            $groups = [
                'a' => 'àáâãäåāăąÀÁÂÃÄÅĀĂĄ', 'c' => 'çćčÇĆČ',     'd' => 'ďĎ',
                'e' => 'èéêëēėęěÈÉÊËĒĖĘĚ',   'g' => 'ğĞ',         'i' => 'ìíîïīįÌÍÎÏĪĮ',
                'l' => 'łŁ',                  'n' => 'ñńňÑŃŇ',     'o' => 'òóôõöøōÒÓÔÕÖØŌ',
                'r' => 'řŘ',                  's' => 'śšşŚŠŞ',     't' => 'ťŤ',
                'u' => 'ùúûüūůűÙÚÛÜŪŮŰ',      'y' => 'ýÿÝŸ',       'z' => 'źżžŹŻŽ',
            ];
            $map = ['ß' => 'ss', 'œ' => 'oe', 'Œ' => 'oe', 'æ' => 'ae', 'Æ' => 'ae'];
            foreach ($groups as $base => $chars) {
                foreach (preg_split('//u', $chars, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
                    $map[$ch] = $base;
                }
            }
        }
        return self::lower(strtr($s, $map));
    }

    private static function charLength(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    }

    private static function num($v): float
    {
        return $v === null ? 0.0 : (float)$v;
    }

    private static function truthy($v): bool
    {
        return $v !== null && self::num($v) != 0.0;
    }

    private static function isNumber($v): bool
    {
        return is_int($v) || is_float($v);
    }

    /** Compare deux valeurs non nulles : nombre si l'une est un nombre, sinon texte sans casse. */
    private static function compare($a, $b): int
    {
        if (self::isNumber($a) || self::isNumber($b)) {
            return self::num($a) <=> self::num($b);
        }
        return strcmp(self::fold((string)$a), self::fold((string)$b)) <=> 0;
    }

    private function ev(array $n, array $row)
    {
        switch ($n[0]) {
            case 'lit':
                return $n[1];
            case 'col':
                return $row[$n[1]];
            case 'neg':
                $v = $this->ev($n[1], $row);
                return $v === null ? null : -self::num($v);
            case 'not':
                $v = $this->ev($n[1], $row);
                return $v === null ? null : (self::truthy($v) ? 0 : 1);
            case 'isnull':
                $isNull = $this->ev($n[1], $row) === null;
                return ($isNull xor $n[2]) ? 1 : 0;
            case 'case':
                foreach ($n[1] as [$cond, $result]) {
                    if (self::truthy($this->ev($cond, $row))) {
                        return $this->ev($result, $row);
                    }
                }
                return $n[2] === null ? null : $this->ev($n[2], $row);
            case 'like':
                return $this->evLike($this->ev($n[1], $row), $this->ev($n[2], $row), $n[3]);
            case 'in':
                return $this->evIn($this->ev($n[1], $row), $n[2], $row, $n[3]);
            case 'between':
                $v  = $this->ev($n[1], $row);
                $lo = $this->ev($n[2], $row);
                $hi = $this->ev($n[3], $row);
                if ($v === null || $lo === null || $hi === null) { return null; }
                $inside = self::compare($v, $lo) >= 0 && self::compare($v, $hi) <= 0;
                return ($inside xor $n[4]) ? 1 : 0;
            case 'bin':
                return $this->evBinary($n[1], $this->ev($n[2], $row), $this->ev($n[3], $row));
            case 'fn':
                return $this->evFunction($n[1], $n[2], $row);
        }
        throw new LogicException('Nœud inconnu');
    }

    /** LIKE : % = suite de caractères, _ = un caractère ; sans casse. Jamais envoyé à MySQL. */
    private function evLike($value, $pattern, bool $negated)
    {
        if ($value === null || $pattern === null) {
            return null;
        }
        $regex   = '';
        $value   = self::fold((string)$value);
        $pattern = self::fold((string)$pattern);
        foreach (preg_split('//u', $pattern, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            $regex .= $ch === '%' ? '.*' : ($ch === '_' ? '.' : preg_quote($ch, '/'));
        }
        $match = @preg_match('/^' . $regex . '$/isu', (string)$value) === 1;
        return ($match xor $negated) ? 1 : 0;
    }

    private function evIn($value, array $listNodes, array $row, bool $negated)
    {
        if ($value === null) {
            return null;
        }
        $sawNull = false;
        foreach ($listNodes as $node) {
            $candidate = $this->ev($node, $row);
            if ($candidate === null) { $sawNull = true; continue; }
            if (self::compare($value, $candidate) === 0) {
                return $negated ? 0 : 1;
            }
        }
        return $sawNull ? null : ($negated ? 1 : 0);
    }

    private function evBinary(string $op, $a, $b)
    {
        if ($op === 'AND') {
            if (($a !== null && !self::truthy($a)) || ($b !== null && !self::truthy($b))) { return 0; }
            return ($a === null || $b === null) ? null : 1;
        }
        if ($op === 'OR') {
            if (self::truthy($a) || self::truthy($b)) { return 1; }
            return ($a === null || $b === null) ? null : 0;
        }
        if ($a === null || $b === null) {
            return null;
        }
        switch ($op) {
            case '=':  return self::compare($a, $b) === 0 ? 1 : 0;
            case '<>':
            case '!=': return self::compare($a, $b) !== 0 ? 1 : 0;
            case '<':  return self::compare($a, $b) < 0 ? 1 : 0;
            case '>':  return self::compare($a, $b) > 0 ? 1 : 0;
            case '<=': return self::compare($a, $b) <= 0 ? 1 : 0;
            case '>=': return self::compare($a, $b) >= 0 ? 1 : 0;
            case '+':  return self::num($a) + self::num($b);
            case '-':  return self::num($a) - self::num($b);
            case '*':  return self::num($a) * self::num($b);
            case '/':  return self::num($b) == 0.0 ? null : self::num($a) / self::num($b);
            case '%':  return self::num($b) == 0.0 ? null : fmod(self::num($a), self::num($b));
        }
        throw new LogicException('Opérateur inconnu');
    }

    private function evFunction(string $name, array $argNodes, array $row)
    {
        if ($name === 'IF') {
            return self::truthy($this->ev($argNodes[0], $row))
                ? $this->ev($argNodes[1], $row)
                : $this->ev($argNodes[2], $row);
        }

        $a = [];
        foreach ($argNodes as $node) {
            $a[] = $this->ev($node, $row);
        }

        switch ($name) {
            case 'IFNULL': return $a[0] === null ? $a[1] : $a[0];
            case 'NULLIF': return ($a[0] !== null && $a[1] !== null && self::compare($a[0], $a[1]) === 0) ? null : $a[0];
            case 'LENGTH': return $a[0] === null ? null : strlen((string)$a[0]);
            case 'CHAR_LENGTH': return $a[0] === null ? null : self::charLength((string)$a[0]);
            case 'UPPER':  return $a[0] === null ? null : self::upper((string)$a[0]);
            case 'LOWER':  return $a[0] === null ? null : self::lower((string)$a[0]);
            case 'ABS':    return $a[0] === null ? null : abs(self::num($a[0]));
            case 'ROUND':  return $a[0] === null ? null : round(self::num($a[0]), isset($a[1]) ? (int)self::num($a[1]) : 0);
            case 'FLOOR':  return $a[0] === null ? null : floor(self::num($a[0]));
            case 'CEIL':
            case 'CEILING': return $a[0] === null ? null : ceil(self::num($a[0]));
            case 'CONCAT':
                foreach ($a as $v) { if ($v === null) { return null; } }
                return implode('', array_map('strval', $a));
        }
        throw new LogicException('Fonction inconnue');
    }

    private static function compareKeys($a, $b, bool $numeric): int
    {
        if ($a === null || $b === null) {
            return ($a === null ? 0 : 1) <=> ($b === null ? 0 : 1);   // NULL en premier
        }
        if ($numeric) {
            return (float)$a <=> (float)$b;
        }
        return strcmp(self::fold((string)$a), self::fold((string)$b)) <=> 0;
    }

    /**
     * Trie les lignes selon l'expression (ou la liste d'expressions) :
     * nombres triés comme des nombres, texte sans tenir compte de la casse,
     * NULL en premier en ASC. En cas d'égalité (expression constante),
     * les lignes sont départagées par name (sans casse ni accents) puis par id.
     */
    public function sortRows(array $rows, bool $desc): array
    {
        $count   = count($this->asts);
        $numeric = array_fill(0, $count, true);
        $keys    = [];

        foreach ($rows as $i => $row) {
            foreach ($this->asts as $j => $ast) {
                $k = $this->ev($ast, $row);
                $keys[$i][$j] = $k;
                if ($k !== null && !is_numeric($k)) {
                    $numeric[$j] = false;
                }
            }
        }

        $order = array_keys($rows);
        usort($order, function ($x, $y) use ($keys, $numeric, $rows, $desc, $count) {
            for ($j = 0; $j < $count; $j++) {
                $c = self::compareKeys($keys[$x][$j], $keys[$y][$j], $numeric[$j]);
                if ($c !== 0) {
                    return $desc ? -$c : $c;
                }
            }
            $c = strcmp(self::fold((string)$rows[$x]['name']), self::fold((string)$rows[$y]['name'])) <=> 0;
            if ($c !== 0) {
                return $desc ? -$c : $c;
            }
            return $x <=> $y;              // ordre d'origine (par id)
        });

        $sorted = [];
        foreach ($order as $i) {
            $sorted[] = $rows[$i];
        }
        return $sorted;
    }
}

ScenarioRunner::run(
    // ------------------------------------------------------------------
    // MODE VULNÉRABLE : la saisie est concaténée telle quelle dans ORDER BY.
    // (Le sens ASC / DESC s'écrit directement dans la saisie.)
    // ------------------------------------------------------------------
    function (PDO $pdo, array &$c) {
        $sort = $_REQUEST['sort'] ?? 'name';
        $c['sql'] = "SELECT id, name, price FROM products ORDER BY $sort";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = count($c['rows']) . ' produit(s)';
    },

    // ------------------------------------------------------------------
    // MODE CORRIGÉ : la saisie n'atteint jamais MySQL.
    //   1. name / price / constante entière -> liste blanche, ORDER BY sur la vraie colonne ;
    //   2. toute autre expression   -> évaluée et triée en PHP (SafeSortExpression) ;
    //   3. expression inconnue      -> tri par défaut (name).
    // Le sens (ASC / DESC) provient lui aussi d'une liste blanche.
    // ------------------------------------------------------------------
    function (PDO $pdo, array &$c) {
        $allowed   = ['name' => 'name', 'price' => 'price'];
        $requested = trim((string)($_REQUEST['sort'] ?? ''));
        $dir       = strtoupper((string)($_REQUEST['dir'] ?? '')) === 'DESC' ? 'DESC' : 'ASC';

        // 1) Colonne de la liste blanche
        if (isset($allowed[strtolower($requested)])) {
            $column    = $allowed[strtolower($requested)];
            $c['sql']  = "SELECT id, name, price FROM products ORDER BY $column $dir";
            $c['rows'] = $pdo->query($c['sql'])->fetchAll();
            $c['message'] = 'Tri limité à : ' . $column . ' ' . $dir;
            return;
        }

        // 1 bis) Constante entière seule : (SELECT 1), (2), 1 … = rang dans la liste blanche
        //        (1 = name, 2 = price). Tout autre rang : tri par défaut sur name.
        if (substr_count($requested, '(') === substr_count($requested, ')')
            && preg_match('/^(?:\(\s*)*(?:SELECT\s+)?(\d{1,3})(?:\s*\))*$/i', $requested, $m)) {
            $names     = array_keys($allowed);                       // ['name', 'price']
            $rank      = (int)$m[1];
            $column    = $names[$rank - 1] ?? 'name';
            $c['sql']  = "SELECT id, name, price FROM products ORDER BY $column $dir";
            $c['rows'] = $pdo->query($c['sql'])->fetchAll();
            $c['message'] = 'Constante ' . $rank . ' → liste blanche : ' . $column . ' ' . $dir
                . (isset($names[$rank - 1]) ? '' : ' (rang hors liste : tri par défaut)');
            return;
        }

        // 2) Expression : analysée puis évaluée en PHP
        $expression = ($requested !== '') ? SafeSortExpression::parse($requested) : null;
        if ($expression !== null) {
            $base = $pdo->query('SELECT id, name, price FROM products ORDER BY id')->fetchAll();
            $c['sql'] = "SELECT id, name, price FROM products ORDER BY id\n"
                      . '-- Tri appliqué en PHP : ' . preg_replace('/\s+/', ' ', $requested) . ' ' . $dir . "\n"
                      . '-- (la saisie n’est jamais envoyée à MySQL)';
            $c['rows'] = $expression->sortRows($base, $dir === 'DESC');
            $c['message'] = 'Expression évaluée en PHP et triée ' . $dir
                . ' (nombres triés comme des nombres ; égalités départagées par name)';
            return;
        }

        // 3) Expression non reconnue : tri par défaut
        $c['sql']  = "SELECT id, name, price FROM products ORDER BY name $dir";
        $c['rows'] = $pdo->query($c['sql'])->fetchAll();
        $c['message'] = 'Tri limité à : name ' . $dir
            . ($requested !== '' ? ' · saisie non reconnue, tri par défaut' : '');
    }
);