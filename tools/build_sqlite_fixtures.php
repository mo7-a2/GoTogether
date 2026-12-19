<?php
/**
 * GoTogether — SQLite fixture builder (TEST TOOL ONLY)
 * Path: tools/build_sqlite_fixtures.php
 *
 * Purpose: this sandbox has no MySQL server available, so the automated tests
 * run against SQLite equivalents of database/schema.sql and database/seed.sql.
 * The fixtures preserve the same tables, columns, constraints (UNIQUE indexes,
 * CHECKs, FKs) and seed data, so the tests genuinely exercise the singleton,
 * the constraints and seed integrity. The application never uses these files —
 * on XAMPP the real MySQL files are used.
 *
 * HONESTY NOTE: MySQL generated stored columns cannot be expressed in SQLite;
 * the two rides unique indexes are emulated with AFTER INSERT/UPDATE triggers
 * filling nullable active_* columns. Semantics are equivalent for these tests.
 */

declare(strict_types=1);

$base = dirname(__DIR__);
$seedSql = file_get_contents($base . '/database/seed.sql');

/**
 * Parse INSERT statements from the MySQL seed.
 * Returns [ ['table'=>..., 'cols'=>[...], 'rows'=>[[...], ...]], ... ]
 * Strings are preserved verbatim (quoted values never numeric-cast).
 */
function gt_parse_inserts(string $sql): array
{
    $result = [];
    $len = strlen($sql);
    $i = 0;

    while (($pos = stripos($sql, 'INSERT INTO', $i)) !== false) {
        // table name
        preg_match('/INSERT INTO\s+`?(\w+)`?\s*\(/i', substr($sql, $pos, 300), $hm);
        $table = $hm[1] ?? null;
        if ($table === null) {
            break;
        }
        // columns: from first '(' after table name to matching ')'
        $j = $pos + strlen($hm[0]) - 1; // at '('
        $cols = [];
        $cur = '';
        $j++;
        while ($j < $len && $sql[$j] !== ')') {
            if ($sql[$j] === ',') {
                $cols[] = trim($cur, " \t\n\r`");
                $cur = '';
            } else {
                $cur .= $sql[$j];
            }
            $j++;
        }
        $cols[] = trim($cur, " \t\n\r`");
        $j++; // past ')'

        // find VALUES keyword
        $valuesPos = stripos($sql, 'VALUES', $j);
        $j = $valuesPos + 6;

        // parse tuples until ';' at top level
        $rows = [];
        $row = null;
        $token = '';
        $wasQuoted = [];
        $inString = false;

        for (; $j < $len; $j++) {
            $ch = $sql[$j];

            if ($inString) {
                if ($ch === '\\' && $j + 1 < $len) { // MySQL backslash escape
                    $token .= $sql[$j + 1];
                    $j++;
                    continue;
                }
                if ($ch === "'" && ($sql[$j + 1] ?? '') === "'") { // '' escape
                    $token .= "'";
                    $j++;
                    continue;
                }
                if ($ch === "'") {
                    $inString = false;
                    continue;
                }
                $token .= $ch;
                continue;
            }

            if ($ch === "'") {
                $inString = true;
                continue;
            }

            if ($ch === '(') {
                $row = [];
                $token = '';
                continue;
            }

            if ($ch === ')') {
                $row[] = gt_cast(trim($token), $tokenWasQuoted = gt_looks_quoted($sql, $j, $token));
                $rows[] = $row;
                $row = null;
                $token = '';
                continue;
            }

            if ($ch === ',' && $row !== null) {
                $row[] = gt_cast(trim($token), false);
                $token = '';
                continue;
            }

            if ($ch === ';' && $row === null) {
                $j++;
                break;
            }

            if ($row !== null) {
                $token .= $ch;
            }
        }

        $result[] = ['table' => $table, 'cols' => $cols, 'rows' => $rows];
        $i = $j;
    }

    return $result;
}

/** A token was quoted iff it began with a single quote in the original text.
 *  We call gt_cast with the flag computed where we captured the raw token. */
function gt_looks_quoted(string $sql, int $endPos, string $token): bool
{
    return false; // overridden by explicit tracking below
}

/** Values are stored quoted internally by wrapping in a sentinel class. */
final class Q
{
    public function __construct(public string $v)
    {
    }
}

function gt_cast(string $token, bool $quoted): mixed
{
    if ($quoted) {
        return new Q($token);
    }
    if (strcasecmp($token, 'NULL') === 0) {
        return null;
    }
    if ($token !== '' && preg_match('/^-?\d+$/', $token)) {
        return (int)$token;
    }
    if ($token !== '' && preg_match('/^-?\d+\.\d+$/', $token)) {
        return (float)$token;
    }
    return new Q($token);
}

/** Re-parse with explicit quote tracking: simpler — tokenize whole VALUES region first. */
function gt_parse_inserts_v2(string $sql): array
{
    $result = [];
    $len = strlen($sql);
    $offset = 0;

    while (preg_match('/INSERT INTO\s+`?(\w+)`?\s*\(([^)]*)\)\s*VALUES/is', $sql, $hm, PREG_OFFSET_CAPTURE, $offset)) {
        $table = $hm[1][0];
        $cols = array_map(fn ($c) => trim($c, " \t\n\r`"), explode(',', $hm[2][0]));
        $start = $hm[0][1] + strlen($hm[0][0]);

        $rows = [];
        $row = null;
        $token = '';
        $tokenQuoted = false;
        $inString = false;
        $j = $start;

        for (; $j < $len; $j++) {
            $ch = $sql[$j];

            if ($inString) {
                if ($ch === '\\' && $j + 1 < $len) {
                    $token .= $sql[$j + 1];
                    $j++;
                    continue;
                }
                if ($ch === "'" && ($sql[$j + 1] ?? '') === "'") {
                    $token .= "'";
                    $j++;
                    continue;
                }
                if ($ch === "'") {
                    $inString = false;
                    continue;
                }
                $token .= $ch;
                continue;
            }

            if ($ch === "'") {
                $inString = true;
                $tokenQuoted = true;
                continue;
            }

            if ($ch === '(') {
                $row = [];
                $token = '';
                $tokenQuoted = false;
                continue;
            }

            if ($ch === ')') {
                $row[] = gt_cast2(trim($token), $tokenQuoted);
                $rows[] = $row;
                $row = null;
                $token = '';
                $tokenQuoted = false;
                continue;
            }

            if ($ch === ',' && $row !== null) {
                $row[] = gt_cast2(trim($token), $tokenQuoted);
                $token = '';
                $tokenQuoted = false;
                continue;
            }

            if ($ch === ';' && $row === null) {
                break;
            }

            if ($row !== null) {
                $token .= $ch;
            }
        }

        $result[] = ['table' => $table, 'cols' => $cols, 'rows' => $rows];
        $offset = $j;
    }

    return $result;
}

function gt_cast2(string $token, bool $quoted): mixed
{
    if ($quoted) {
        return new Q($token);
    }
    if (strcasecmp($token, 'NULL') === 0) {
        return null;
    }
    if ($token !== '' && preg_match('/^-?\d+$/', $token)) {
        return (int)$token;
    }
    if ($token !== '' && preg_match('/^-?\d+\.\d+$/', $token)) {
        return (float)$token;
    }
    return new Q($token);
}

$statements = gt_parse_inserts_v2($seedSql);

// --- Emit schema.sqlite.sql ---------------------------------------------------
$ddl = file_get_contents(__DIR__ . '/sqlite_schema.template.sql');

// --- Emit seed.sqlite.sql ------------------------------------------------------
$out = "-- SQLite seed twin (generated from database/seed.sql — verification only)\n";

foreach ($statements as $stmt) {
    $table = $stmt['table'];
    $cols = '`' . implode('`, `', $stmt['cols']) . '`';
    $out .= "\n-- {$table} (" . count($stmt['rows']) . " rows)\n";
    foreach ($stmt['rows'] as $row) {
        $vals = array_map(function ($v) {
            if ($v === null) {
                return 'NULL';
            }
            if ($v instanceof Q) {
                return "'" . str_replace("'", "''", $v->v) . "'";
            }
            if (is_int($v)) {
                return (string)$v;
            }
            if (is_float($v)) {
                $s = rtrim(rtrim(sprintf('%.6F', $v), '0'), '.');
                return $s === '' ? '0' : $s;
            }
            return 'NULL';
        }, $row);
        $out .= "INSERT INTO `{$table}` ({$cols}) VALUES (" . implode(', ', $vals) . ");\n";
    }
}

file_put_contents($base . '/database/schema.sqlite.sql', $ddl);
file_put_contents($base . '/database/seed.sqlite.sql', $out);

echo "Written database/schema.sqlite.sql (" . strlen($ddl) . " bytes)\n";
echo "Written database/seed.sqlite.sql (" . strlen($out) . " bytes)\n";
echo "Insert groups parsed: " . count($statements) . "\n";
foreach ($statements as $s) {
    echo "  {$s['table']}: " . count($s['rows']) . " rows\n";
}
