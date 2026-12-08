<?php

namespace App\Modules\AiChatbot;

use App\Exceptions\DomainException;

/**
 * Multi-rule static SQL safety gate executed before any generated query touches PostgreSQL.
 *
 * Enforces:
 * - Single statement only (no semicolons anywhere).
 * - Zero SQL comments (`--`, `/*`, `*\/`).
 * - Starts with `SELECT` or `WITH`.
 * - Rejects all DML/DDL/admin keywords and system schema / dangerous function calls.
 * - Verifies every `FROM` / `JOIN` relation is either a query-local CTE or in `RoleScope::$allowedViews`.
 */
class SqlSafetyValidator
{
    /**
     * @var list<string>
     */
    private const FORBIDDEN_KEYWORDS = [
        'insert', 'update', 'delete', 'drop', 'alter', 'truncate', 'create', 'replace',
        'grant', 'revoke', 'copy', 'execute', 'exec', 'call', 'do', 'set', 'reset',
        'show', 'lock', 'vacuum', 'analyze', 'explain', 'merge', 'into', 'prepare',
        'deallocate', 'listen', 'notify', 'load', 'checkpoint', 'discard', 'security',
        'cluster', 'reindex', 'comment', 'begin', 'commit', 'rollback', 'savepoint',
        'table', 'lateral',
    ];

    /**
     * @var list<string>
     */
    private const FORBIDDEN_IDENTIFIERS = [
        'pg_catalog', 'pg_roles', 'pg_user', 'pg_shadow', 'pg_tables', 'pg_views',
        'pg_stat', 'pg_sleep', 'pg_read_file', 'pg_ls_dir', 'pg_terminate_backend',
        'pg_cancel_backend', 'pg_backend_pid', 'pg_proc', 'pg_class', 'pg_namespace',
        'information_schema', 'current_setting', 'set_config', 'dblink',
        'lo_import', 'lo_export', 'txid_current', 'version',
        'query_to_xml', 'table_to_xml', 'cursor_to_xml',
    ];

    /**
     * Normalize and validate the generated SQL query against the active RoleScope.
     *
     * @throws DomainException When any safety invariant is violated.
     */
    public function validate(string $rawSql, RoleScope $scope): string
    {
        $sql = trim($rawSql);

        // Strip optional fenced markdown block ```sql ... ```
        if (preg_match('/^```(?:sql)?\s*(.*?)\s*```$/is', $sql, $m) === 1) {
            $sql = trim($m[1]);
        }

        // Allow at most a single harmless trailing semicolon
        $sql = rtrim($sql);
        if (str_ends_with($sql, ';')) {
            $sql = rtrim(substr($sql, 0, -1));
        }

        if ($sql === '' || strlen($sql) > 2000) {
            $this->reject('Query is empty or exceeds length limit.');
        }

        // Reject comments, backslashes, NUL bytes, and any embedded semicolon (multi-statement)
        if (
            str_contains($sql, ';')
            || str_contains($sql, '--')
            || str_contains($sql, '/*')
            || str_contains($sql, '*/')
            || str_contains($sql, "\0")
            || str_contains($sql, '\\')
        ) {
            $this->reject('Comments, backslashes, or multiple SQL statements are not allowed.');
        }

        // Lexically scan & strip single-quoted string literals while rejecting PostgreSQL escape/dollar strings
        $unquoted = $this->stripStringLiterals($sql);
        $normalized = preg_replace('/\s+/', ' ', trim($unquoted)) ?? '';

        if (preg_match('/^(select|with)\b/i', $normalized) !== 1) {
            $this->reject('Only SELECT or WITH ... SELECT queries are allowed.');
        }

        // Enforce balanced parentheses
        if (substr_count($normalized, '(') !== substr_count($normalized, ')')) {
            $this->reject('Unbalanced parentheses detected.');
        }

        // Block DML/DDL/transaction/control keywords
        foreach (self::FORBIDDEN_KEYWORDS as $kw) {
            if (preg_match('/\b'.preg_quote($kw, '/').'\b/i', $normalized) === 1) {
                $this->reject("Forbidden SQL keyword '{$kw}' detected.");
            }
        }

        // Block system catalogs, pg_* system functions/tables, and dangerous PostgreSQL functions
        if (preg_match('/\bpg_[a-z0-9_]+\b/i', $normalized) === 1) {
            $this->reject('Forbidden PostgreSQL system object or function detected.');
        }

        foreach (self::FORBIDDEN_IDENTIFIERS as $ident) {
            if (preg_match('/\b'.preg_quote($ident, '/').'\b/i', $normalized) === 1) {
                $this->reject("Forbidden PostgreSQL object/function '{$ident}' detected.");
            }
        }

        // Reject parenthesized FROM/JOIN expressions unless they open a SELECT/WITH subquery
        if (preg_match('/\b(?:from|join)\s*(?:\(\s*)+(?!select\b|with\b)/i', $normalized) === 1) {
            $this->reject('Parenthesized FROM/JOIN targets must begin with a SELECT or WITH subquery.');
        }

        // Reject implicit comma-joins anywhere inside any FROM clause (including after explicit JOINs)
        if ($this->hasImplicitCommaJoin($normalized)) {
            $this->reject('Implicit comma joins are not allowed; use explicit JOIN syntax.');
        }

        // Reject SELECT ... FOR UPDATE / FOR SHARE locking clauses
        if (preg_match('/\bfor\s+(update|no\s+key\s+update|share|key\s+share)\b/i', $normalized) === 1) {
            $this->reject('Row locking clauses are not allowed.');
        }

        // Collect local CTE names from WITH clauses (e.g., WITH cte1 AS (...), cte2 AS (...))
        $cteNames = [];
        if (preg_match_all('/(?:^with|,)\s*(?:recursive\s+)?([a-z_][a-z0-9_]*)\s*(?:\([^)]*\))?\s+as\s*\(/i', $normalized, $cteMatches)) {
            foreach ($cteMatches[1] as $cte) {
                $cteNames[] = strtolower($cte);
            }
        }

        // Extract and verify every table/view referenced after FROM or JOIN
        $allowed = array_map('strtolower', $scope->allowedViews);
        $referencedCount = 0;

        if (preg_match_all('/\b(?:from|join)\s+(?!\()("?[a-z_][a-z0-9_]*"?(?:\s*\.\s*"?[a-z_][a-z0-9_]*"?)?)/i', $normalized, $relMatches, PREG_OFFSET_CAPTURE)) {
            foreach ($relMatches[1] as $index => [$rawRel, $relOffset]) {
                $fullOffset = $relMatches[0][$index][1];
                $clean = strtolower(str_replace(['"', ' '], '', $rawRel));

                // Ignore column identifiers strictly inside EXTRACT(field FROM col) at this exact offset
                if ($this->isExtractFromAtOffset($normalized, $fullOffset, $relOffset, $rawRel)) {
                    continue;
                }

                // Allow optional `public.` prefix only
                if (str_starts_with($clean, 'public.')) {
                    $clean = substr($clean, 7);
                } elseif (str_contains($clean, '.')) {
                    $this->reject("Cross-schema relation '{$rawRel}' is not allowed.");
                }

                if (in_array($clean, $cteNames, true)) {
                    continue;
                }

                if (! in_array($clean, $allowed, true)) {
                    $this->reject("Relation '{$clean}' is outside the active role scope.");
                }

                $referencedCount++;
            }
        }

        if ($referencedCount === 0) {
            $this->reject('Query must read from at least one allowed view.');
        }

        return $sql;
    }

    /**
     * Character-by-character SQL literal & identifier scanner.
     *
     * Rejects PostgreSQL escape/typed prefixes (`E'...'`, `U&'...'`, `B'...'`, `X'...'`, `N'...'`),
     * dollar-quoted strings (`$$...$$`, `$tag$...$tag$`), and unterminated quotes, while replacing
     * standard single-quoted string literals (using `''` escaping only) with `''`.
     */
    private function stripStringLiterals(string $sql): string
    {
        $len = strlen($sql);
        $out = '';

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];

            if ($ch === '$') {
                $this->reject('Dollar-quoted strings or positional parameters are not allowed.');
            }

            if ($ch === "'") {
                if ($this->hasStringLiteralPrefix($sql, $i)) {
                    $this->reject('Prefixed or escape string literals are not allowed.');
                }

                $i++;
                $closed = false;
                while ($i < $len) {
                    if ($sql[$i] === "'") {
                        if ($i + 1 < $len && $sql[$i + 1] === "'") {
                            $i += 2;

                            continue;
                        }
                        $closed = true;
                        break;
                    }
                    $i++;
                }

                if (! $closed) {
                    $this->reject('Unterminated single-quoted string literal.');
                }

                $out .= "''";

                continue;
            }

            if ($ch === '"') {
                $ident = '"';
                $i++;
                $closed = false;
                $contentLen = 0;

                while ($i < $len) {
                    $ident .= $sql[$i];
                    if ($sql[$i] === '"') {
                        if ($i + 1 < $len && $sql[$i + 1] === '"') {
                            $ident .= '"';
                            $i += 2;
                            $contentLen++;

                            continue;
                        }
                        $closed = true;
                        break;
                    }
                    $contentLen++;
                    $i++;
                }

                if (! $closed || $contentLen === 0) {
                    $this->reject('Unterminated or empty quoted identifier.');
                }

                $out .= $ident;

                continue;
            }

            $out .= $ch;
        }

        return $out;
    }

    /**
     * Detect PostgreSQL prefixed string literals directly preceding an opening single quote (`E'...'`, `U&'...'`, etc.).
     */
    private function hasStringLiteralPrefix(string $sql, int $quoteIndex): bool
    {
        if ($quoteIndex >= 2) {
            $twoChar = strtolower(substr($sql, $quoteIndex - 2, 2));
            if ($twoChar === 'u&' && ($quoteIndex === 2 || ! $this->isIdentifierChar($sql[$quoteIndex - 3]))) {
                return true;
            }
        }

        if ($quoteIndex >= 1) {
            $prev = strtolower($sql[$quoteIndex - 1]);
            if (in_array($prev, ['e', 'b', 'x', 'n'], true) && ($quoteIndex === 1 || ! $this->isIdentifierChar($sql[$quoteIndex - 2]))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether any FROM clause contains an implicit comma join at its active parenthesis depth.
     */
    private function hasImplicitCommaJoin(string $normalized): bool
    {
        $len = strlen($normalized);
        $depth = 0;
        /** @var list<int> $fromDepths */
        $fromDepths = [];
        $clauseTerminators = [
            'where', 'group', 'having', 'window', 'union', 'intersect',
            'except', 'order', 'limit', 'offset', 'fetch', 'for',
        ];

        for ($i = 0; $i < $len; $i++) {
            $ch = $normalized[$i];

            if ($ch === "'") {
                $i++;
                while ($i < $len) {
                    if ($normalized[$i] === "'") {
                        if ($i + 1 < $len && $normalized[$i + 1] === "'") {
                            $i += 2;

                            continue;
                        }
                        break;
                    }
                    $i++;
                }

                continue;
            }

            if ($ch === '"') {
                $i++;
                while ($i < $len) {
                    if ($normalized[$i] === '"') {
                        if ($i + 1 < $len && $normalized[$i + 1] === '"') {
                            $i += 2;

                            continue;
                        }
                        break;
                    }
                    $i++;
                }

                continue;
            }

            if ($ch === '(') {
                $depth++;

                continue;
            }

            if ($ch === ')') {
                while ($fromDepths !== [] && end($fromDepths) >= $depth) {
                    array_pop($fromDepths);
                }
                $depth = max(0, $depth - 1);

                continue;
            }

            if ($ch === ',') {
                if ($fromDepths !== [] && end($fromDepths) === $depth) {
                    return true;
                }

                continue;
            }

            if ($this->isIdentifierStart($ch)) {
                $start = $i;
                while ($i + 1 < $len && $this->isIdentifierChar($normalized[$i + 1])) {
                    $i++;
                }
                $word = strtolower(substr($normalized, $start, $i - $start + 1));

                if ($word === 'from') {
                    $prefix = substr($normalized, 0, $start);
                    if (preg_match('/\bextract\s*\(\s*[a-z_]+\s+$/i', $prefix) !== 1) {
                        $fromDepths[] = $depth;
                    }
                } elseif (in_array($word, $clauseTerminators, true)) {
                    while ($fromDepths !== [] && end($fromDepths) === $depth) {
                        array_pop($fromDepths);
                    }
                }
            }
        }

        return false;
    }

    private function isIdentifierStart(string $ch): bool
    {
        return ($ch >= 'a' && $ch <= 'z') || ($ch >= 'A' && $ch <= 'Z') || $ch === '_';
    }

    private function isIdentifierChar(string $ch): bool
    {
        return $this->isIdentifierStart($ch) || ($ch >= '0' && $ch <= '9');
    }

    /**
     * Allow harmless `EXTRACT(YEAR FROM ordered_at)` expressions strictly at the matched offset,
     * preventing a bypass like `SELECT EXTRACT(YEAR FROM users) FROM users`.
     */
    private function isExtractFromAtOffset(string $normalizedSql, int $fromOffset, int $tokenOffset, string $token): bool
    {
        $prefix = substr($normalizedSql, 0, $fromOffset);
        $suffix = substr($normalizedSql, $tokenOffset + strlen($token));

        return preg_match('/\bextract\s*\(\s*[a-z_]+\s+$/i', $prefix) === 1
            && preg_match('/^\s*\)/', $suffix) === 1;
    }

    private function reject(string $reason): never
    {
        throw new DomainException($reason, 'UNSAFE_SQL', 422);
    }
}
