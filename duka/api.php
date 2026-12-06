<?php
// ============================================================
// API - Backend ya Magreth Collection
// ============================================================

require_once 'config.php';
require_once 'helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Haujaingia kwenye mfumo']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {

        // ============================================================
        // DASHBOARD
        // ============================================================
        case 'dashboard':
            echo json_encode([
                'ok' => true,
                'data' => get_dashboard_data($pdo)
            ]);
            break;

        // ============================================================
        // DUKA LA NGUO
        // ============================================================
        case 'ongeza_mauzo':
            $tarehe = $_POST['tarehe'] ?? date('Y-m-d');
            $maelezo = trim($_POST['maelezo'] ?? '');
            $kiasi = (float)($_POST['kiasi'] ?? 0);

            if ($maelezo === '' || $kiasi <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Jaza maelezo na kiasi sahihi']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO mauzo_nguo (tarehe, maelezo, kiasi, user_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$tarehe, $maelezo, $kiasi, $_SESSION['user_id']]);

            rekodi_transaction($pdo, 'mauzo_nguo', $kiasi, "Mauzo: $maelezo");

            echo json_encode(['ok' => true, 'msg' => 'Mauzo yameongezwa', 'data' => get_dashboard_data($pdo)]);
            break;

        case 'futa_mauzo':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM mauzo_nguo WHERE id = ?");
            $stmt->execute([$id]);
            $m = $stmt->fetch();

            if (!$m) {
                echo json_encode(['ok' => false, 'msg' => 'Mauzo hayapatikani']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM mauzo_nguo WHERE id = ?");
            $stmt->execute([$id]);

            rekodi_transaction($pdo, 'mauzo_futa', $m['kiasi'], "Kufuta mauzo: " . $m['maelezo']);

            echo json_encode(['ok' => true, 'msg' => 'Mauzo yamefutwa', 'data' => get_dashboard_data($pdo)]);
            break;

        // ============================================================
        // FLOAT - MZUNGUKO WA PESA (Mteja Anatoka / Mteja Anaweka)
        // ============================================================
        case 'badili_float':
            $jina = trim($_POST['jina'] ?? '');
            $kiasi = (float)($_POST['kiasi'] ?? 0);
            $direction = $_POST['direction'] ?? 'in';
            $maelezo = trim($_POST['maelezo'] ?? '');

            if ($jina === '' || $kiasi <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Taarifa hazijakamilika']);
                exit;
            }

            $stmt = $pdo->prepare("SELECT * FROM floats WHERE jina = ?");
            $stmt->execute([$jina]);
            $float = $stmt->fetch();

            if (!$float) {
                echo json_encode(['ok' => false, 'msg' => 'Float haipatikani']);
                exit;
            }

            $cash = get_cash($pdo);

            if ($direction === 'in') {
                // MTEJA ANATOKA — Float +, Pesa Taslimu -
                if ($cash < $kiasi) {
                    echo json_encode(['ok' => false, 'msg' => 'Pesa taslimu haitoshi! Unayo ' . tzs($cash)]);
                    exit;
                }

                $stmt = $pdo->prepare("UPDATE floats SET salio = salio + ? WHERE jina = ?");
                $stmt->execute([$kiasi, $jina]);
                set_cash($pdo, $cash - $kiasi);

                $maelezo_full = "Mteja Anatoka: $jina";
                if ($maelezo !== '') $maelezo_full .= " — $maelezo";
                rekodi_transaction($pdo, 'float_in', $kiasi, $maelezo_full, $jina);

                echo json_encode(['ok' => true, 'msg' => "Mteja ametoa " . tzs($kiasi) . " kwa $jina", 'data' => get_dashboard_data($pdo)]);

            } else {
                // MTEJA ANAWEKA — Float -, Pesa Taslimu +
                if ((float)$float['salio'] < $kiasi) {
                    echo json_encode(['ok' => false, 'msg' => 'Float haitoshi! Salio: ' . tzs($float['salio'])]);
                    exit;
                }

                $stmt = $pdo->prepare("UPDATE floats SET salio = salio - ? WHERE jina = ?");
                $stmt->execute([$kiasi, $jina]);
                set_cash($pdo, $cash + $kiasi);

                $maelezo_full = "Mteja Anaweka: $jina";
                if ($maelezo !== '') $maelezo_full .= " — $maelezo";
                rekodi_transaction($pdo, 'float_out', $kiasi, $maelezo_full, $jina);

                echo json_encode(['ok' => true, 'msg' => "Mteja ameweka " . tzs($kiasi) . " kwa $jina", 'data' => get_dashboard_data($pdo)]);
            }
            break;

        // ============================================================
        // CASH (PESA TASLIMU)
        // ============================================================
        case 'weka_cash':
            $kiasi = (float)($_POST['kiasi'] ?? 0);

            if ($kiasi < 0) {
                echo json_encode(['ok' => false, 'msg' => 'Kiasi si sahihi']);
                exit;
            }

            set_cash($pdo, $kiasi);
            rekodi_transaction($pdo, 'cash_set', $kiasi, "Pesa taslimu imewekwa: " . tzs($kiasi));

            echo json_encode(['ok' => true, 'msg' => 'Pesa taslimu imewekwa', 'data' => get_dashboard_data($pdo)]);
            break;

        // ============================================================
        // FAIDA
        // ============================================================
        case 'ongeza_faida':
            $jina = trim($_POST['jina'] ?? '');
            $kiasi = (float)($_POST['kiasi'] ?? 0);

            if ($jina === '' || $kiasi <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Taarifa hazijakamilika']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO faida_lipa (lipa_jina, kiasi, user_id) VALUES (?, ?, ?)");
            $stmt->execute([$jina, $kiasi, $_SESSION['user_id']]);

            rekodi_transaction($pdo, 'faida', $kiasi, "Faida ya $jina", $jina);

            echo json_encode(['ok' => true, 'msg' => "Faida ya $jina imeongezwa " . tzs($kiasi), 'data' => get_dashboard_data($pdo)]);
            break;

        // ============================================================
        // MATUMIZI
        // ============================================================
        case 'ongeza_matumizi':
            $maelezo = trim($_POST['maelezo'] ?? '');
            $kiasi = (float)($_POST['kiasi'] ?? 0);

            if ($maelezo === '' || $kiasi <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Jaza maelezo na kiasi']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO matumizi (maelezo, kiasi, user_id) VALUES (?, ?, ?)");
            $stmt->execute([$maelezo, $kiasi, $_SESSION['user_id']]);

            rekodi_transaction($pdo, 'matumizi', $kiasi, "Matumizi: $maelezo");

            echo json_encode(['ok' => true, 'msg' => 'Matumizi yameongezwa', 'data' => get_dashboard_data($pdo)]);
            break;

        case 'futa_matumizi':
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("SELECT * FROM matumizi WHERE id = ?");
            $stmt->execute([$id]);
            $m = $stmt->fetch();

            if (!$m) {
                echo json_encode(['ok' => false, 'msg' => 'Matumizi hayapatikani']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM matumizi WHERE id = ?");
            $stmt->execute([$id]);

            rekodi_transaction($pdo, 'matumizi_futa', $m['kiasi'], "Kufuta matumizi: " . $m['maelezo']);

            echo json_encode(['ok' => true, 'msg' => 'Matumizi yamefutwa', 'data' => get_dashboard_data($pdo)]);
            break;

        // ============================================================
        // MTAJI
        // ============================================================
        case 'ongeza_mtaji':
            $kiasi = (float)($_POST['kiasi'] ?? 0);
            $maelezo = trim($_POST['maelezo'] ?? 'Mtaji');

            if ($kiasi <= 0) {
                echo json_encode(['ok' => false, 'msg' => 'Weka kiasi sahihi']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO mtaji (kiasi, maelezo, user_id) VALUES (?, ?, ?)");
            $stmt->execute([$kiasi, $maelezo, $_SESSION['user_id']]);

            rekodi_transaction($pdo, 'mtaji', $kiasi, "Mtaji: " . tzs($kiasi));

            echo json_encode(['ok' => true, 'msg' => 'Mtaji umeongezwa', 'data' => get_dashboard_data($pdo)]);
            break;

        // ============================================================
        // HISTORIA - Imegawanywa: Duka + Uwakala
        // ============================================================
        case 'historia':
            // Mauzo ya Duka
            $stmt = $pdo->query("
                SELECT t.*, u.jina_kamili
                FROM transactions t
                LEFT JOIN users u ON u.id = t.user_id
                WHERE t.aina IN ('mauzo_nguo','mauzo_futa')
                ORDER BY t.id DESC
                LIMIT 100
            ");
            $duka = $stmt->fetchAll();

            // Uwakala (float, faida, matumizi, mtaji, cash)
            $stmt = $pdo->query("
                SELECT t.*, u.jina_kamili
                FROM transactions t
                LEFT JOIN users u ON u.id = t.user_id
                WHERE t.aina NOT IN ('mauzo_nguo','mauzo_futa')
                ORDER BY t.id DESC
                LIMIT 100
            ");
            $uwakala = $stmt->fetchAll();

            echo json_encode([
                'ok' => true,
                'data' => [
                    'duka' => $duka,
                    'uwakala' => $uwakala
                ]
            ]);
            break;

        // ============================================================
        // RIPOTI: MWEZI MZIMA
        // ============================================================
        case 'ripoti_mwezi':
            $mwezi = $_POST['mwezi'] ?? date('Y-m');
            $mwaka = substr($mwezi, 0, 4);
            $mwezi_num = substr($mwezi, 5, 2);

            $floats = $pdo->query("SELECT * FROM floats ORDER BY kundi, jina")->fetchAll();

            $mitandao = [];
            $lipa = [];
            $benki = [];

            foreach ($floats as $f) {
                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(kiasi),0) AS j FROM transactions
                    WHERE float_jina = ? AND aina = 'float_in'
                    AND YEAR(tarehe)=? AND MONTH(tarehe)=?
                ");
                $stmt->execute([$f['jina'], $mwaka, $mwezi_num]);
                $float_in = (float)$stmt->fetch()['j'];

                $stmt = $pdo->prepare("
                    SELECT COALESCE(SUM(kiasi),0) AS j FROM transactions
                    WHERE float_jina = ? AND aina = 'float_out'
                    AND YEAR(tarehe)=? AND MONTH(tarehe)=?
                ");
                $stmt->execute([$f['jina'], $mwaka, $mwezi_num]);
                $float_out = (float)$stmt->fetch()['j'];

                $faida = 0;
                if ($f['kundi'] === 'lipa') {
                    $stmt = $pdo->prepare("
                        SELECT COALESCE(SUM(kiasi),0) AS j FROM faida_lipa
                        WHERE lipa_jina = ?
                        AND YEAR(tarehe)=? AND MONTH(tarehe)=?
                    ");
                    $stmt->execute([$f['jina'], $mwaka, $mwezi_num]);
                    $faida = (float)$stmt->fetch()['j'];
                }

                $item = [
                    'jina' => $f['jina'],
                    'salio_sasa' => (float)$f['salio'],
                    'float_in' => $float_in,
                    'float_out' => $float_out,
                    'faida' => $faida
                ];

                if ($f['kundi'] === 'mtandao') $mitandao[] = $item;
                elseif ($f['kundi'] === 'lipa') $lipa[] = $item;
                else $benki[] = $item;
            }

            $stmt = $pdo->prepare("
                SELECT tarehe, COALESCE(SUM(kiasi),0) AS jumla
                FROM mauzo_nguo
                WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?
                GROUP BY tarehe
            ");
            $stmt->execute([$mwaka, $mwezi_num]);
            $nguo_by_day = [];
            foreach ($stmt->fetchAll() as $r) $nguo_by_day[$r['tarehe']] = (float)$r['jumla'];

            $stmt = $pdo->prepare("
                SELECT DATE(tarehe) AS tarehe, COALESCE(SUM(kiasi),0) AS jumla
                FROM faida_lipa
                WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?
                GROUP BY DATE(tarehe)
            ");
            $stmt->execute([$mwaka, $mwezi_num]);
            $faida_by_day = [];
            foreach ($stmt->fetchAll() as $r) $faida_by_day[$r['tarehe']] = (float)$r['jumla'];

            $stmt = $pdo->prepare("
                SELECT DATE(tarehe) AS tarehe, COALESCE(SUM(kiasi),0) AS jumla
                FROM matumizi
                WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?
                GROUP BY DATE(tarehe)
            ");
            $stmt->execute([$mwaka, $mwezi_num]);
            $matumizi_by_day = [];
            foreach ($stmt->fetchAll() as $r) $matumizi_by_day[$r['tarehe']] = (float)$r['jumla'];

            $stmt = $pdo->prepare("
                SELECT DATE(tarehe) AS tarehe, aina, COALESCE(SUM(kiasi),0) AS jumla
                FROM transactions
                WHERE aina IN ('float_in','float_out')
                AND YEAR(tarehe)=? AND MONTH(tarehe)=?
                GROUP BY DATE(tarehe), aina
            ");
            $stmt->execute([$mwaka, $mwezi_num]);
            $float_by_day = [];
            foreach ($stmt->fetchAll() as $r) {
                if (!isset($float_by_day[$r['tarehe']])) {
                    $float_by_day[$r['tarehe']] = ['in'=>0,'out'=>0];
                }
                $float_by_day[$r['tarehe']][$r['aina'] === 'float_in' ? 'in' : 'out'] = (float)$r['jumla'];
            }

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(kiasi),0) AS j FROM mauzo_nguo WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?");
            $stmt->execute([$mwaka, $mwezi_num]);
            $jumla_nguo = (float)$stmt->fetch()['j'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(kiasi),0) AS j FROM faida_lipa WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?");
            $stmt->execute([$mwaka, $mwezi_num]);
            $jumla_faida = (float)$stmt->fetch()['j'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(kiasi),0) AS j FROM matumizi WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?");
            $stmt->execute([$mwaka, $mwezi_num]);
            $jumla_matumizi = (float)$stmt->fetch()['j'];

            $stmt = $pdo->prepare("SELECT COALESCE(SUM(kiasi),0) AS j FROM mtaji WHERE YEAR(tarehe)=? AND MONTH(tarehe)=?");
            $stmt->execute([$mwaka, $mwezi_num]);
            $jumla_mtaji = (float)$stmt->fetch()['j'];

            $stmt = $pdo->query("SELECT COALESCE(SUM(salio),0) AS j FROM floats");
            $jumla_float_sasa = (float)$stmt->fetch()['j'];
            $cash_sasa = get_cash($pdo);

            $mwisho = date('t', strtotime("$mwaka-$mwezi_num-01"));
            $siku = [];
            for ($d = 1; $d <= $mwisho; $d++) {
                $tarehe = sprintf("%04d-%02d-%02d", $mwaka, $mwezi_num, $d);
                $siku[] = [
                    'tarehe' => $tarehe,
                    'nguo' => $nguo_by_day[$tarehe] ?? 0,
                    'faida' => $faida_by_day[$tarehe] ?? 0,
                    'matumizi' => $matumizi_by_day[$tarehe] ?? 0,
                    'float_in' => $float_by_day[$tarehe]['in'] ?? 0,
                    'float_out' => $float_by_day[$tarehe]['out'] ?? 0
                ];
            }

            echo json_encode([
                'ok' => true,
                'data' => [
                    'mitandao' => $mitandao,
                    'lipa' => $lipa,
                    'benki' => $benki,
                    'siku' => $siku,
                    'jumla_nguo' => $jumla_nguo,
                    'jumla_faida' => $jumla_faida,
                    'jumla_matumizi' => $jumla_matumizi,
                    'jumla_mtaji' => $jumla_mtaji,
                    'jumla_float_sasa' => $jumla_float_sasa,
                    'cash_sasa' => $cash_sasa,
                    'jumla_kuu' => $jumla_float_sasa + $cash_sasa + $jumla_mtaji - $jumla_matumizi
                ]
            ]);
            break;

        // ============================================================
        // RIPOTI: SIKU MOJA
        // ============================================================
        case 'ripoti_siku':
            $tarehe = $_POST['tarehe'] ?? date('Y-m-d');

            $stmt = $pdo->prepare("SELECT * FROM mauzo_nguo WHERE tarehe = ? ORDER BY id DESC");
            $stmt->execute([$tarehe]);
            $mauzo = $stmt->fetchAll();
            $jumla_nguo = 0;
            foreach ($mauzo as $m) $jumla_nguo += (float)$m['kiasi'];

            $stmt = $pdo->prepare("
                SELECT * FROM transactions
                WHERE DATE(tarehe) = ? AND aina IN ('float_in','float_out')
                ORDER BY id DESC
            ");
            $stmt->execute([$tarehe]);
            $float_changes = $stmt->fetchAll();

            $float_net = 0;
            foreach ($float_changes as $fc) {
                $float_net += ($fc['aina'] === 'float_out' ? $fc['kiasi'] : -$fc['kiasi']);
            }

            $stmt = $pdo->prepare("SELECT * FROM faida_lipa WHERE DATE(tarehe) = ? ORDER BY id DESC");
            $stmt->execute([$tarehe]);
            $faida = $stmt->fetchAll();
            $jumla_faida = 0;
            foreach ($faida as $f) $jumla_faida += (float)$f['kiasi'];

            $stmt = $pdo->prepare("SELECT * FROM matumizi WHERE DATE(tarehe) = ? ORDER BY id DESC");
            $stmt->execute([$tarehe]);
            $matumizi = $stmt->fetchAll();
            $jumla_matumizi = 0;
            foreach ($matumizi as $m) $jumla_matumizi += (float)$m['kiasi'];

            $stmt = $pdo->prepare("SELECT * FROM mtaji WHERE DATE(tarehe) = ? ORDER BY id DESC");
            $stmt->execute([$tarehe]);
            $mtaji = $stmt->fetchAll();
            $jumla_mtaji = 0;
            foreach ($mtaji as $m) $jumla_mtaji += (float)$m['kiasi'];

            $cash_sasa = get_cash($pdo);

            echo json_encode([
                'ok' => true,
                'data' => [
                    'tarehe' => $tarehe,
                    'mauzo' => $mauzo,
                    'float_changes' => $float_changes,
                    'faida' => $faida,
                    'matumizi' => $matumizi,
                    'mtaji' => $mtaji,
                    'float_net' => $float_net,
                    'cash_sasa' => $cash_sasa,
                    'jumla_nguo' => $jumla_nguo,
                    'jumla_faida' => $jumla_faida,
                    'jumla_matumizi' => $jumla_matumizi,
                    'jumla_mtaji' => $jumla_mtaji,
                    'jumla_kuu' => $jumla_nguo + $jumla_faida + $jumla_mtaji - $jumla_matumizi
                ]
            ]);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Action haijulikani: ' . $action]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Kosa: ' . $e->getMessage()]);
}

// ============================================================
// FUNCTION: Data ya dashboard
// ============================================================
function get_dashboard_data($pdo) {
    $stmt = $pdo->query("SELECT * FROM floats ORDER BY kundi, jina");
    $floats_all = $stmt->fetchAll();

    $mitandao = [];
    $lipa = [];
    $benki = [];
    $jumla_float = 0;

    foreach ($floats_all as $f) {
        $jumla_float += (float)$f['salio'];
        if ($f['kundi'] === 'mtandao') $mitandao[] = $f;
        elseif ($f['kundi'] === 'lipa') $lipa[] = $f;
        else $benki[] = $f;
    }

    $cash = get_cash($pdo);

    $stmt = $pdo->query("SELECT COALESCE(SUM(kiasi),0) AS j FROM mauzo_nguo");
    $jumla_nguo = (float)$stmt->fetch()['j'];

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(kiasi),0) AS j FROM mauzo_nguo WHERE tarehe = ?");
    $stmt->execute([date('Y-m-d')]);
    $mauzo_leo = (float)$stmt->fetch()['j'];

    $stmt = $pdo->query("SELECT * FROM mauzo_nguo ORDER BY id DESC LIMIT 100");
    $mauzo_list = $stmt->fetchAll();

    $faida_per_lipa = [];
    $stmt = $pdo->query("SELECT lipa_jina, COALESCE(SUM(kiasi),0) AS j FROM faida_lipa GROUP BY lipa_jina");
    foreach ($stmt->fetchAll() as $row) {
        $faida_per_lipa[$row['lipa_jina']] = (float)$row['j'];
    }

    $stmt = $pdo->query("SELECT COALESCE(SUM(kiasi),0) AS j FROM faida_lipa");
    $jumla_faida = (float)$stmt->fetch()['j'];

    $stmt = $pdo->query("SELECT * FROM matumizi ORDER BY id DESC LIMIT 100");
    $matumizi_list = $stmt->fetchAll();
    $stmt = $pdo->query("SELECT COALESCE(SUM(kiasi),0) AS j FROM matumizi");
    $jumla_matumizi = (float)$stmt->fetch()['j'];

    $stmt = $pdo->query("SELECT * FROM mtaji ORDER BY id DESC LIMIT 100");
    $mtaji_list = $stmt->fetchAll();
    $stmt = $pdo->query("SELECT COALESCE(SUM(kiasi),0) AS j FROM mtaji");
    $jumla_mtaji = (float)$stmt->fetch()['j'];

    $jumla_kuu = $jumla_float + $cash + $jumla_mtaji - $jumla_matumizi;

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(kiasi),0) AS j FROM matumizi WHERE DATE(tarehe) = ?");
    $stmt->execute([date('Y-m-d')]);
    $matumizi_leo = (float)$stmt->fetch()['j'];
    $jumla_kuu_siku = $jumla_float + $cash - $matumizi_leo;

    return [
        'mitandao' => $mitandao,
        'lipa' => $lipa,
        'benki' => $benki,
        'faida_per_lipa' => $faida_per_lipa,
        'cash' => $cash,
        'jumla_float' => $jumla_float,
        'jumla_nguo' => $jumla_nguo,
        'mauzo_leo' => $mauzo_leo,
        'mauzo_list' => $mauzo_list,
        'jumla_faida' => $jumla_faida,
        'matumizi_list' => $matumizi_list,
        'jumla_matumizi' => $jumla_matumizi,
        'matumizi_leo' => $matumizi_leo,
        'mtaji_list' => $mtaji_list,
        'jumla_mtaji' => $jumla_mtaji,
        'jumla_kuu' => $jumla_kuu,
        'jumla_kuu_siku' => $jumla_kuu_siku
    ];
}