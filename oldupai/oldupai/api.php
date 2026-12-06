<?php
// api.php — MySQL-backed sync endpoint for Oldupai Collections Audit
// Handles: save, list, stats, delete, debug
// Uses db.php for connection.
//
// v3.3 — FIX:
//   • Added _city to metadataCarryKeys() so the Admin dashboard receives it.
//   • Prevented _type overwrite for flat admin edits.
//   • Added fallback inside `list` to recover _city from legacy rows.
//
// v3.4 — DATA-LOSS FIX (two-line change only):
//   • ensureIdKey() no longer runs on every request. It used to run on
//     EVERY action including read-only `list`/`stats`/`debug`, and could
//     DELETE duplicate-id rows as a side effect of a page load.
//   • save() no longer truncates _id to 40 chars. Different _ids that
//     shared a 40-char prefix used to collapse into one stored id, which
//     then got deduplicated (deleted) by ensureIdKey on the next read.

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$action = $_GET['action'] ?? '';

/**
 * Ensure submissions.id has a UNIQUE (or PRIMARY) key.
 *
 * NOTE (v3.4): This function is now only callable via ?action=fixid.
 * It is NOT called automatically anymore. It performs destructive
 * deduplication by id and must only be run after a backup.
 */
function ensureIdKey(PDO $pdo): string {
    $tblExists = $pdo->query("SHOW TABLES LIKE 'submissions'")->fetchColumn();
    if (!$tblExists) {
        return 'table_missing';
    }

    $rows = $pdo->query("SHOW INDEX FROM submissions")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        if (($r['Column_name'] ?? '') === 'id'
            && (int)($r['Non_unique'] ?? 1) === 0) {
            return 'ok';
        }
    }

    try {
        $pdo->exec("
            DELETE s1 FROM submissions s1
            INNER JOIN submissions s2
                ON s1.id = s2.id
               AND (
                    s1.saved_at < s2.saved_at
                 OR (s1.saved_at = s2.saved_at AND s1.synced_at < s2.synced_at)
                 OR (s1.saved_at = s2.saved_at AND s1.synced_at = s2.synced_at
                     AND s1.id > s2.id)
               )
        ");
    } catch (Throwable $e) { /* ignore */ }

    try {
        $pdo->exec("ALTER TABLE submissions ADD UNIQUE KEY uniq_submission_id (id)");
        return 'added';
    } catch (Throwable $e) {
        return 'failed: ' . $e->getMessage();
    }
}

/**
 * Map a section name to the schema _type string.
 */
function detectTypeFromSection(string $sec): string {
    if ($sec === 'observation')   return 'Observation (Tool 1)';
    if ($sec === 'documentation') return 'Documentation (Tool 2)';
    if ($sec === 'interview')     return 'Interview (Key Informant)';
    return 'Observation (Tool 1)'; // fallback
}

/**
 * Metadata keys that are carried through flattening as top-level fields.
 */
function metadataCarryKeys(): array {
    return ['_id', '_type', '_user', '_device', '_savedAt', '_synced',
            '_material', '_city', '_site', '_date']; // <-- _city ADDED HERE
}

/**
 * Flatten a submission from the mobile app's nested format
 * into the flat format the admin/schema expects.
 */
function flattenSubmission(array $e): array {
    $forceType = null;
    if (isset($e['_forceType']) && is_string($e['_forceType']) && $e['_forceType'] !== '') {
        $forceType = $e['_forceType'];
    }

    // If no _sections, it's already flat.
    if (!isset($e['_sections']) || !is_array($e['_sections'])) {
        // FIX: Only overwrite 'Audit Submission' if a forceType is actually provided
        if (($e['_type'] ?? '') === 'Audit Submission' && $forceType) {
            $e['_type'] = $forceType;
        }
        if ($forceType) {
            $e['_type'] = $forceType;
        }
        unset($e['_forceType']);
        return $e;
    }

    $sections = $e['_sections'];
    $flat = [];
    $detectedType = null;

    foreach (['observation', 'documentation', 'interview'] as $sec) {
        if (!isset($sections[$sec])) continue;
        $s = $sections[$sec];

        if (is_array($s) && empty($s)) continue;
        if (!is_array($s)) continue;

        $flat = array_merge($flat, $s);

        if ($detectedType === null) {
            $detectedType = detectTypeFromSection($sec);
        }
    }

    // Carry over metadata keys (including _material, _city, _site, _date)
    $carry = metadataCarryKeys();
    foreach ($e as $k => $v) {
        if ($k === '_sections')        continue;
        if ($k === '_forceType')       continue;
        if (!str_starts_with($k, '_')) continue;
        if (!in_array($k, $carry, true)) continue;
        $flat[$k] = $v;
    }

    $flat['_type'] = $forceType
        ? $forceType
        : ($detectedType ?? 'Observation (Tool 1)');

    return $flat;
}

try {
    $pdo = getDB();

    // v3.4 FIX — REMOVED: $idKeyStatus = ensureIdKey($pdo);
    // This call used to run on EVERY request (list/stats/debug/save/delete)
    // and could DELETE duplicate-id rows as a side effect of a read.
    // If you ever need it again, run it explicitly: api.php?action=fixid

    /* =====================================================
       DEBUG
       ===================================================== */
    if ($action === 'debug') {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
        $users = $pdo->query("SELECT DISTINCT user_name FROM submissions")->fetchAll(PDO::FETCH_COLUMN);

        $dupCount = 0;
        try {
            $dupCount = (int) $pdo->query("
                SELECT COUNT(*) FROM (
                    SELECT id FROM submissions GROUP BY id HAVING COUNT(*) > 1
                ) d
            ")->fetchColumn();
        } catch (Throwable $e) { /* ignore */ }

        echo json_encode([
            'ok'            => true,
            'file_path'     => __FILE__,
            'db_file'       => file_exists(__DIR__ . '/db.php') ? 'exists' : 'MISSING',
            'script'        => $_SERVER['SCRIPT_FILENAME'] ?? 'unknown',
            'db_connected'  => true,
            'row_count'     => $count,
            'duplicate_ids' => $dupCount,
            'id_key_status' => 'manual_only',
            'users'         => $users,
            'php_version'   => PHP_VERSION,
            'time'          => date('Y-m-d H:i:s'),
        ], JSON_PRETTY_PRINT);
        exit;
    }

    /* =====================================================
       FIXID — manual invocation of ensureIdKey (after backup)
       ===================================================== */
    if ($action === 'fixid') {
        $status = ensureIdKey($pdo);
        echo json_encode(['ok' => true, 'id_key_status' => $status]);
        exit;
    }

    /* =====================================================
       SAVE
       ===================================================== */
    if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);

        if (!$payload) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
            exit;
        }

        $entries = (isset($payload[0]) && is_array($payload[0])) ? $payload : [$payload];

        $stmt = $pdo->prepare("
            INSERT INTO submissions (id, type, user_name, data, device, saved_at, synced_at)
            VALUES (:id, :type, :user_name, :data, :device, :saved_at, CURRENT_TIMESTAMP)
            ON DUPLICATE KEY UPDATE
                type       = IF(data <> VALUES(data), VALUES(type),       type),
                user_name  = IF(data <> VALUES(data), VALUES(user_name),  user_name),
                data       = VALUES(data),
                device     = IF(data <> VALUES(data), VALUES(device),     device),
                saved_at   = IF(data <> VALUES(data), VALUES(saved_at),   saved_at),
                synced_at  = IF(data <> VALUES(data), CURRENT_TIMESTAMP,  synced_at)
        ");

        $saved  = 0;
        $errors = [];

        foreach ($entries as $e) {
            // Flatten nested _sections → flat fields
            $e = flattenSubmission($e);

            if (empty($e['_id']) || empty($e['_type'])) {
                $errors[] = 'Skipped entry with missing _id or _type after flatten';
                continue;
            }

            // Persist EVERYTHING except _id/_type (those live in their own
            // columns). We keep _user, _device, _savedAt, _material, _city,
            // _site, _date inside "data" so the admin can show them.
            $formData = [];
            foreach ($e as $k => $v) {
                if ($k === '_id' || $k === '_type') continue;
                $formData[$k] = $v;
            }

            try {
                $stmt->execute([
                    // v3.4 FIX — REMOVED substr(..., 0, 40). Truncation used
                    // to collapse distinct _ids sharing a 40-char prefix into
                    // one stored id, which ensureIdKey() then deduplicated
                    // (deleted). Store the full _id.
                    ':id'        => $e['_id'],
                    ':type'      => substr($e['_type'], 0, 60),
                    ':user_name' => substr($e['_user'] ?? 'Anonymous', 0, 80),
                    ':data'      => json_encode($formData, JSON_UNESCAPED_UNICODE),
                    ':device'    => substr($e['_device'] ?? '', 0, 120),
                    ':saved_at'  => !empty($e['_savedAt'])
                                        ? date('Y-m-d H:i:s', strtotime($e['_savedAt']))
                                        : date('Y-m-d H:i:s'),
                ]);
                $saved++;
            } catch (PDOException $ex) {
                $errors[] = 'Failed to save ' . $e['_id'] . ': ' . $ex->getMessage();
            }
        }

        echo json_encode([
            'ok'     => true,
            'saved'  => $saved,
            'errors' => $errors
        ]);
        exit;
    }

    /* =====================================================
       LIST
       ===================================================== */
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT id, type, user_name, data, device, saved_at, synced_at
            FROM submissions
            ORDER BY saved_at DESC
        ")->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $row = json_decode($r['data'], true) ?: [];

            // Defensive: flatten any leftover nested _sections
            if (isset($row['_sections']) && is_array($row['_sections'])) {
                $flat = [];
                $detectedType = null;
                foreach (['observation', 'documentation', 'interview'] as $sec) {
                    if (empty($row['_sections'][$sec])) continue;
                    if (!is_array($row['_sections'][$sec])) continue;
                    $flat = array_merge($flat, $row['_sections'][$sec]);
                    if ($detectedType === null) {
                        $detectedType = detectTypeFromSection($sec);
                    }
                }
                // preserve any underscore metadata that was alongside
                foreach ($row as $k => $v) {
                    if ($k === '_sections') continue;
                    if (!str_starts_with($k, '_')) continue;
                    $flat[$k] = $v;
                }
                $row = $flat;
                if ($detectedType) {
                    $r['type'] = $detectedType;
                }
            }

            // FIX: Recover missing _city from legacy saves
            if (!isset($row['_city']) && isset($row['city'])) {
                $row['_city'] = $row['city'];
            }

            $row['_id']       = $r['id'];
            $row['_type']     = $r['type'];
            $row['_user']     = $r['user_name'];
            $row['_device']   = $r['device'];
            $row['_savedAt']  = $r['saved_at'];
            $row['_syncedAt'] = $r['synced_at'];
            $out[] = $row;
        }
        echo json_encode($out);
        exit;
    }

    /* =====================================================
       STATS
       ===================================================== */
    if ($action === 'stats') {
        $total = (int) $pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
        $users = $pdo->query("SELECT DISTINCT user_name FROM submissions WHERE user_name != ''")->fetchAll(PDO::FETCH_COLUMN);
        $types = $pdo->query("SELECT type, COUNT(*) AS c FROM submissions GROUP BY type")->fetchAll();
        echo json_encode([
            'total' => $total,
            'users' => $users,
            'types' => $types
        ]);
        exit;
    }

    /* =====================================================
       DELETE
       ===================================================== */
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $raw = file_get_contents('php://input');
        $ids = json_decode($raw, true);

        if (!is_array($ids)) $ids = [$ids];
        $ids = array_filter($ids);

        if (empty($ids)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'No IDs provided']);
            exit;
        }

        $in   = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("DELETE FROM submissions WHERE id IN ($in)");
        $stmt->execute(array_values($ids));

        echo json_encode(['ok' => true, 'deleted' => $stmt->rowCount()]);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Unknown action: ' . $action]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
        'file'  => __FILE__,
        'line'  => $e->getLine()
    ]);
}