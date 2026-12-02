<?php
// ============================================================
// api/requests.php — CRUD Semua Pengajuan (Vehicle, Room, Zoom, Repair, Item)
// Setara dengan: lib/action.ts (semua fungsi get/submit/update)
// ============================================================

session_start();
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

set_exception_handler(function ($e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]);
    exit;
});
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (error_reporting() === 0) return false;
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

if (!isset($_SESSION['user_id'])) {
    jsonResponse(false, 'Session tidak valid. Silakan login kembali.');
}

$action  = $_GET['action']  ?? $_POST['action'] ?? '';
$userId  = (int)$_SESSION['user_id'];
$actorName = $_SESSION['full_name'] ?? 'Admin';

/**
 * Ambil full_name pegawai untuk user yang sedang login dari tabel employees
 * agar pencocokan nama driver/teknisi konsisten dengan data master.
 */
function getCallerEmployeeFullName(mysqli $conn): string {
    $fallback = trim((string)($_SESSION['full_name'] ?? ''));
    $empId    = (int)($_SESSION['employee_id'] ?? 0);
    if ($empId > 0) {
        $stmtEmp = $conn->prepare("SELECT full_name FROM employees WHERE id = ? LIMIT 1");
        if ($stmtEmp) {
            $stmtEmp->bind_param("i", $empId);
            $stmtEmp->execute();
            if ($rowEmp = $stmtEmp->get_result()->fetch_assoc()) {
                $dbName = trim((string)($rowEmp['full_name'] ?? ''));
                if ($dbName !== '') {
                    $stmtEmp->close();
                    return $dbName;
                }
            }
            $stmtEmp->close();
        }
    }
    return $fallback;
}

/**
 * Normalisasi nama unit/departemen untuk pencocokan Manajer Departemen.
 */
function normalizeDeptUnitName(string $rawUnit): string {
    $clean = strtolower(trim(str_ireplace(['divisi', 'bagian', 'unit', 'departemen', 'department'], '', $rawUnit)));
    $clean = preg_replace('/\s+/', ' ', $clean);
    if ($clean === 'hrd') {
        $clean = 'hrad';
    }
    return trim($clean);
}

/**
 * Cek apakah dua nama unit/departemen merujuk pada departemen yang sama.
 */
function doesUnitMatchManagerDept(string $applicantUnit, string $managerDept): bool {
    $cReq = normalizeDeptUnitName($applicantUnit);
    $cMgr = normalizeDeptUnitName($managerDept);
    if ($cReq === '' || $cMgr === '') {
        return false;
    }
    return $cReq === $cMgr || strpos($cReq, $cMgr) !== false || strpos($cMgr, $cReq) !== false;
}

/**
 * Ambil informasi apakah user yang sedang login merupakan Manajer Departemen / Direktur / Pejabat.
 */
function getCallerDepartmentManagerInfo(mysqli $conn): array {
    $dept  = trim((string)($_SESSION['department'] ?? ''));
    $title = trim((string)($_SESSION['role_title'] ?? ''));
    $pos   = '';
    $empId = (int)($_SESSION['employee_id'] ?? 0);

    if ($empId > 0 && ($dept === '' || $title === '')) {
        $stmtEmp = $conn->prepare("SELECT department, role_title, position FROM employees WHERE id = ? LIMIT 1");
        if ($stmtEmp) {
            $stmtEmp->bind_param("i", $empId);
            $stmtEmp->execute();
            if ($rowEmp = $stmtEmp->get_result()->fetch_assoc()) {
                if ($dept === '')  $dept  = trim((string)($rowEmp['department'] ?? ''));
                if ($title === '') $title = trim((string)($rowEmp['role_title'] ?? ''));
                $pos = trim((string)($rowEmp['position'] ?? ''));
            }
            $stmtEmp->close();
        }
    }

    $combinedTitle = strtolower($title . ' ' . $pos);
    $isMgrTitle = (
        strpos($combinedTitle, 'manajer') !== false ||
        strpos($combinedTitle, 'manager') !== false ||
        strpos($combinedTitle, 'direktur') !== false ||
        strpos($combinedTitle, 'pejabat') !== false
    );

    return [
        'is_manager' => ($isMgrTitle && $dept !== ''),
        'department' => $dept,
        'role_title' => $title !== '' ? $title : $pos,
    ];
}

/**
 * Parse string nama teknisi perbaikan (delimiter baru '; ' maupun koma lama,
 * termasuk nama bergelar yang mengandung koma seperti "Alfi Dwi Nugroho, A.Md").
 */
function parseRepairTechnicianNames(mysqli $conn, string $technicianName): array {
    $raw = trim($technicianName);
    if ($raw === '' || strtoupper($raw) === 'TANPA_TEKNISI') {
        return [];
    }

    $knownNames = [];
    $resEmp = $conn->query("SELECT full_name FROM employees ORDER BY CHAR_LENGTH(full_name) DESC");
    if ($resEmp) {
        while ($rowEmp = $resEmp->fetch_assoc()) {
            $nm = trim((string)($rowEmp['full_name'] ?? ''));
            if ($nm !== '') {
                $knownNames[] = $nm;
            }
        }
    }

    $fallbackNames = [
        'Alfi Dwi Nugroho, A.Md',
        'Indra Septian, A.Md',
        'Agus Sujadi',
        'Saripudin',
    ];
    foreach ($fallbackNames as $fn) {
        $exists = false;
        foreach ($knownNames as $kn) {
            if (strcasecmp($kn, $fn) === 0) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $knownNames[] = $fn;
        }
    }

    usort($knownNames, static function ($a, $b) {
        return strlen($b) <=> strlen($a);
    });

    $degreePattern = '/^(?:a\.?md(?:\.[a-z]+)?|s\.?(?:kom|e|t|pd|si|sos|h|p|pi|pt|hut|tp|gz|farm)|m\.?(?:kom|m|t|si|pd|sc)|ph\.?d|dr|ir)\.?$/i';
    $chunks = preg_split('/[;|]+/', $raw);
    $result = [];
    $seenLower = [];

    $addUnique = static function (string $name) use (&$result, &$seenLower) {
        $clean = trim($name);
        if ($clean === '' || strtoupper($clean) === 'TANPA_TEKNISI') {
            return;
        }
        $key = strtolower($clean);
        if (!isset($seenLower[$key])) {
            $seenLower[$key] = true;
            $result[] = $clean;
        }
    };

    foreach ($chunks as $chunk) {
        $chunk = trim((string)$chunk);
        if ($chunk === '' || strtoupper($chunk) === 'TANPA_TEKNISI') {
            continue;
        }

        $matchedExact = null;
        foreach ($knownNames as $kn) {
            if (strcasecmp($chunk, $kn) === 0) {
                $matchedExact = $kn;
                break;
            }
        }
        if ($matchedExact !== null) {
            $addUnique($matchedExact);
            continue;
        }

        $remaining = $chunk;
        foreach ($knownNames as $kn) {
            $pattern = '/(^|[\s,;]+)' . preg_quote($kn, '/') . '(?=$|[\s,;]+)/i';
            if (preg_match($pattern, $remaining)) {
                $addUnique($kn);
                $remaining = (string)preg_replace($pattern, '$1,', $remaining);
            }
        }

        foreach (explode(',', $remaining) as $part) {
            $part = trim($part);
            if ($part === '' || strtoupper($part) === 'TANPA_TEKNISI') {
                continue;
            }
            if (preg_match($degreePattern, $part)) {
                continue;
            }
            $addUnique($part);
        }
    }

    return $result;
}

// ============================================================
// Mencegah Double Submit (Debounce 3 detik) untuk semua submit
// ============================================================
if (strpos($action, 'submit_') === 0) {
    $lastSubmit = $_SESSION['last_submit_time'] ?? 0;
    $currentTime = time();
    if ($currentTime - $lastSubmit < 3) {
        jsonResponse(false, 'Harap tunggu beberapa saat sebelum mengirim pengajuan kembali (Mencegah Double Submit).');
    }
    $_SESSION['last_submit_time'] = $currentTime;
}

// ============================================================
function makeNoteLog(string $actor, string $status, string $note): string {
    $ts = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('d M Y H:i');
    $noteClean = str_replace(["\r\n", "\r", "\n"], "<br>", $note);
    $content = $noteClean ?: "Mengubah status menjadi $status";
    return "[$ts] [$actor] - " . strtoupper($status) . ": $content";
}

/**
 * Jalankan callback update status dengan auto-migrasi kolom `status`
 * dari ENUM lama ke VARCHAR(50) bila kolom belum mendukung nilai status baru
 * (baik pada mode strict/error 1265 maupun non-strict yang memotong menjadi '').
 */
function executeStatusUpdateWithMigration(mysqli $conn, string $table, string $targetStatus, callable $runUpdate): array {
    try {
        $colRes = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'status'");
        if ($colRes && ($colRow = $colRes->fetch_assoc())) {
            $colType = (string)($colRow['Type'] ?? '');
            if (stripos($colType, 'enum(') === 0 && stripos($colType, "'" . $targetStatus . "'") === false) {
                $conn->query("ALTER TABLE `$table` MODIFY COLUMN `status` VARCHAR(50) DEFAULT 'pending'");
            }
        }
    } catch (\Throwable $e) {
        // Lanjutkan ke eksekusi normal dan andalkan fallback exception di bawah jika gagal
    }

    try {
        return $runUpdate();
    } catch (mysqli_sql_exception $e) {
        if ((int)$e->getCode() === 1265 || stripos($e->getMessage(), "column 'status'") !== false) {
            $conn->query("ALTER TABLE `$table` MODIFY COLUMN `status` VARCHAR(50) DEFAULT 'pending'");
            return $runUpdate();
        }
        throw $e;
    }
}

// ============================================================
// ===== TABLE MAP =====
// ============================================================
$tableMap = [
    'Vehicle' => 'vehicle_requests',
    'Room'    => 'room_requests',
        'Dormitory'=> 'dormitory_requests',
    'Dormitory'=> 'dormitory_requests',
    'Zoom'    => 'zoom_requests',
    'Repair'  => 'repair_requests',
    'Item'    => 'item_loan_requests',
    'Item2'   => 'item_requests',
];

require_once __DIR__ . '/notifications.php';

switch ($action) {

    // ============================================================
    // 0. SEARCH INVENTORY ITEMS (Untuk form repair/gudang)
    // ============================================================
    case 'search_inventory_items':
        $q = $_GET['q'] ?? '';
        $like = "%$q%";
        $stmt = $conn->prepare("
            SELECT i.id, i.item_code, i.name, i.stock, i.unit, l.name as location_name,
                   COALESCE((SELECT unit_price FROM inv_transactions WHERE item_id = i.id AND type='in' ORDER BY id DESC LIMIT 1), 0) as last_price
            FROM inv_items i 
            LEFT JOIN inv_locations l ON i.location_id = l.id
            WHERE (i.item_code LIKE ? OR i.name LIKE ?)
              AND i.location_id IN (
                  SELECT id FROM inv_locations 
                  WHERE LOWER(name) LIKE '%atk lama%' 
                     OR LOWER(name) LIKE '%kemdikdasmen%'
                     OR id IN (2, 8)
              )
            LIMIT 10
        ");
        $stmt->bind_param("ss", $like, $like);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    // ============================================================
    // 1. GET ALL REQUESTS (Admin melihat semua)
    // ============================================================
    case 'get_vehicle':
        $res = $conn->query("SELECT id, user_id, vehicle_id, applicant_name, applicant_unit, destination, passenger_name, departure, cost_bearer, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, status, note, driver_name, created_at FROM vehicle_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_room':
        $res = $conn->query("SELECT id, user_id, room_id, applicant_name, applicant_unit, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, participants, special_needs, status, note, created_at FROM room_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_dormitory':
        $res = $conn->query("SELECT id, user_id, dormitory_id, applicant_name, applicant_unit, occupant_name, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, participants, special_needs, status, note, created_at FROM dormitory_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_zoom':
        $res = $conn->query("SELECT id, user_id, zoom_account_id, applicant_name, applicant_unit, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, participants, request_type, special_needs, status, note, created_at FROM zoom_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_repair':
        $res = $conn->query("SELECT id, user_id, applicant_name, applicant_unit, repair_type, technician_name, location_detail, DATE_FORMAT(incident_date,'%Y-%m-%d') as incident_date, incident_time, issue_description, priority, status, note, created_at FROM repair_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_item':
        $res = $conn->query("SELECT id, user_id, applicant_name, applicant_unit, item_name, item_quantity, DATE_FORMAT(loan_date,'%Y-%m-%d') as loan_date, loan_time, DATE_FORMAT(return_date,'%Y-%m-%d') as return_date, return_time, purpose, status, note, created_at FROM item_loan_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_item2':
        $res = $conn->query("SELECT id, user_id, applicant_name, applicant_unit, purpose, items_json, status, note, created_at FROM item_requests ORDER BY created_at DESC LIMIT 100");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_inv_items':
        $resI = $conn->query("
            SELECT i.id, i.name, i.stock, i.unit, i.image, i.item_code, i.location_id, l.name as location_name 
            FROM inv_items i 
            LEFT JOIN inv_locations l ON i.location_id = l.id 
            WHERE i.location_id IN (
                SELECT id FROM inv_locations 
                WHERE LOWER(name) LIKE '%atk lama%' 
                   OR LOWER(name) LIKE '%kemdikdasmen%'
                   OR id IN (2, 8)
            ) 
            ORDER BY CASE WHEN i.stock > 0 THEN 0 ELSE 1 END ASC, i.name ASC
        ");
        echo json_encode($resI ? $resI->fetch_all(MYSQLI_ASSOC) : []);
        break;

    // ============================================================
    // 1b. GET REQUESTS BY USER
    // ============================================================
    case 'get_vehicle_by_user':
        $stmt = $conn->prepare("SELECT id, user_id, vehicle_id, applicant_name, applicant_unit, destination, passenger_name, departure, cost_bearer, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, status, note, driver_name, created_at FROM vehicle_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        $stmt->close();
        break;

    case 'get_room_by_user':
        $stmt = $conn->prepare("SELECT id, user_id, room_id, applicant_name, applicant_unit, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, participants, special_needs, status, note, created_at FROM room_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        $stmt->close();
        break;

    case 'get_dormitory_by_user':
        $stmt = $conn->prepare("SELECT id, user_id, dormitory_id, applicant_name, applicant_unit, occupant_name, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, participants, special_needs, status, note, created_at FROM dormitory_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        $stmt->close();
        break;

    case 'get_zoom_by_user':
        $stmt = $conn->prepare("SELECT id, user_id, zoom_account_id, applicant_name, applicant_unit, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, participants, request_type, special_needs, status, note, created_at FROM zoom_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        $stmt->close();
        break;

    case 'get_repair_by_user':
        $stmt = $conn->prepare("SELECT id, user_id, applicant_name, applicant_unit, repair_type, technician_name, location_detail, DATE_FORMAT(incident_date,'%Y-%m-%d') as incident_date, incident_time, issue_description, priority, status, note, created_at FROM repair_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        $stmt->close();
        break;

    case 'get_item_by_user':
        $stmt = $conn->prepare("SELECT id, user_id, applicant_name, applicant_unit, item_name, item_quantity, DATE_FORMAT(loan_date,'%Y-%m-%d') as loan_date, loan_time, DATE_FORMAT(return_date,'%Y-%m-%d') as return_date, return_time, purpose, status, note, created_at FROM item_loan_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        $stmt->close();
        break;

    case 'get_item2_by_user':
        $stmt = $conn->prepare("SELECT * FROM item_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'get_dept_item2_requests':
        $mgrInfo  = getCallerDepartmentManagerInfo($conn);
        $cRole    = strtolower(trim((string)($_SESSION['role'] ?? '')));
        $isSupAdm = in_array($cRole, ['superadmin', 'super admin'], true);

        if (!$mgrInfo['is_manager'] && !$isSupAdm) {
            echo json_encode([]);
            break;
        }

        $resDept = $conn->query("SELECT id, user_id, applicant_name, applicant_unit, purpose, items_json, status, note, created_at FROM item_requests ORDER BY created_at DESC LIMIT 200");
        $allDeptRows = $resDept ? $resDept->fetch_all(MYSQLI_ASSOC) : [];
        if ($isSupAdm && $mgrInfo['department'] === '') {
            echo json_encode($allDeptRows);
            break;
        }

        $filteredDeptRows = array_values(array_filter($allDeptRows, static function ($row) use ($mgrInfo) {
            return doesUnitMatchManagerDept((string)($row['applicant_unit'] ?? ''), $mgrInfo['department']);
        }));
        echo json_encode($filteredDeptRows);
        break;

    case 'get_driver_tasks':
        $driverName = getCallerEmployeeFullName($conn);
        if ($driverName === '') {
            echo json_encode([]);
            break;
        }
        $stmt = $conn->prepare("SELECT id, user_id, vehicle_id, applicant_name, applicant_unit, destination, passenger_name, departure, cost_bearer, DATE_FORMAT(date_start,'%Y-%m-%d') as date_start, time_start, DATE_FORMAT(date_end,'%Y-%m-%d') as date_end, time_end, purpose, status, note, driver_name, created_at FROM vehicle_requests WHERE UPPER(TRIM(driver_name)) = UPPER(?) OR UPPER(TRIM(driver_name)) LIKE CONCAT(UPPER(?), ' (%') ORDER BY created_at DESC LIMIT 100");
        $stmt->bind_param("ss", $driverName, $driverName);
        $stmt->execute();
        $res = $stmt->get_result();
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    // ============================================================
    // 2. SUBMIT REQUESTS
    // ============================================================
    case 'submit_vehicle':
        $vehicle_id     = $_POST['vehicle_id']      ?? 'PENDING_ASSIGNMENT';
        $applicant_name = $_POST['applicant_name']  ?? '';
        $applicant_unit = $_POST['applicant_unit']  ?? '';
        $date_start     = !empty($_POST['date_start']) ? $_POST['date_start'] : null;
        $time_start     = !empty($_POST['time_start']) ? $_POST['time_start'] : null;
        $date_end       = !empty($_POST['date_end']) ? $_POST['date_end'] : null;
        $time_end       = !empty($_POST['time_end']) ? $_POST['time_end'] : null;
        $destination    = $_POST['destination']     ?? '';
        $passenger_name = $_POST['passenger_name']  ?? '';
        $departure      = $_POST['departure']       ?? '';
        $cost_bearer    = $_POST['cost_bearer']     ?? '';
        $purpose        = $_POST['purpose']         ?? '';

        $stmt = $conn->prepare("INSERT INTO vehicle_requests (user_id, vehicle_id, applicant_name, applicant_unit, destination, passenger_name, departure, cost_bearer, date_start, time_start, date_end, time_end, purpose, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'pending')");
        $stmt->bind_param("issssssssssss", $userId, $vehicle_id, $applicant_name, $applicant_unit, $destination, $passenger_name, $departure, $cost_bearer, $date_start, $time_start, $date_end, $time_end, $purpose);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            notifyNewRequest('Vehicle', $newId, $applicant_name, $applicant_unit, $purpose);
            jsonResponse(true, 'Permohonan Kendaraan berhasil disimpan!', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    case 'submit_room':
        $room_id        = trim($_POST['room_id']        ?? '');
        $applicant_name = trim($_POST['applicant_name'] ?? '');
        $applicant_unit = trim($_POST['applicant_unit'] ?? '');
        $date_start     = !empty($_POST['date_start']) ? $_POST['date_start'] : null;
        $time_start     = !empty($_POST['time_start']) ? $_POST['time_start'] : null;
        $date_end       = !empty($_POST['date_end']) ? $_POST['date_end'] : null;
        $time_end       = !empty($_POST['time_end']) ? $_POST['time_end'] : null;
        $purpose        = trim($_POST['purpose']        ?? '');
        $participants   = (int)($_POST['participants'] ?? 0);
        $special_needs  = trim($_POST['special_needs']  ?? '');

        if (empty($room_id)) {
            jsonResponse(false, 'Ruangan wajib dipilih.');
        }
        if (empty($date_start) || empty($time_start) || empty($date_end) || empty($time_end)) {
            jsonResponse(false, 'Tanggal dan jam mulai serta selesai wajib diisi.');
        }

        $startDT = $date_start . ' ' . substr($time_start, 0, 5);
        $endDT   = $date_end . ' ' . substr($time_end, 0, 5);
        
        $stmt = $conn->prepare("SELECT id FROM room_requests WHERE room_id = ? AND status NOT IN ('rejected','completed','returned','canceled','cancelled') AND status != '' AND CONCAT(DATE_FORMAT(date_start, '%Y-%m-%d'), ' ', SUBSTRING(time_start, 1, 5)) < ? AND CONCAT(DATE_FORMAT(date_end, '%Y-%m-%d'), ' ', SUBSTRING(time_end, 1, 5)) > ? LIMIT 1");
        $stmt->bind_param("sss", $room_id, $endDT, $startDT);
        $stmt->execute();
        $resConf = $stmt->get_result();
        if ($resConf->num_rows > 0) {
            jsonResponse(false, 'Ruangan sudah dipesan pada rentang jam tersebut. Silakan pilih ruangan atau waktu lain.');
        }
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO room_requests (user_id, room_id, applicant_name, applicant_unit, date_start, time_start, date_end, time_end, purpose, participants, special_needs) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issssssssis", $userId, $room_id, $applicant_name, $applicant_unit, $date_start, $time_start, $date_end, $time_end, $purpose, $participants, $special_needs);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            notifyNewRequest('Room', $newId, $applicant_name, $applicant_unit, $purpose);
            jsonResponse(true, 'Permintaan Ruangan berhasil disimpan!', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    case 'submit_dormitory':
        $dormitory_id   = $_POST['dormitory_id']   ?? '';
        $applicant_name = $_POST['applicant_name'] ?? '';
        $applicant_unit = $_POST['applicant_unit'] ?? '';
        $occupant_name  = $_POST['occupant_name']  ?? '';
        $date_start     = !empty($_POST['date_start']) ? $_POST['date_start'] : null;
        $time_start     = !empty($_POST['time_start']) ? $_POST['time_start'] : null;
        $date_end       = !empty($_POST['date_end']) ? $_POST['date_end'] : null;
        $time_end       = !empty($_POST['time_end']) ? $_POST['time_end'] : null;
        $purpose        = $_POST['purpose']        ?? '';
        $participants   = (int)($_POST['participants'] ?? 0);
        $special_needs  = $_POST['special_needs']  ?? '';

        $stmt = $conn->prepare("INSERT INTO dormitory_requests (user_id, dormitory_id, applicant_name, applicant_unit, occupant_name, date_start, time_start, date_end, time_end, purpose, participants, special_needs) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssssssssis", $userId, $dormitory_id, $applicant_name, $applicant_unit, $occupant_name, $date_start, $time_start, $date_end, $time_end, $purpose, $participants, $special_needs);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            notifyNewRequest('Dormitory', $newId, $applicant_name, $applicant_unit, $purpose);
            jsonResponse(true, 'Permintaan Dormitory berhasil disimpan!', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    case 'submit_zoom':
        $zoom_account_id = trim($_POST['zoom_account_id'] ?? '');
        $applicant_name  = trim($_POST['applicant_name']  ?? '');
        $applicant_unit  = trim($_POST['applicant_unit']  ?? '');
        $date_start     = !empty($_POST['date_start']) ? $_POST['date_start'] : null;
        $time_start     = !empty($_POST['time_start']) ? $_POST['time_start'] : null;
        $date_end       = !empty($_POST['date_end']) ? $_POST['date_end'] : null;
        $time_end       = !empty($_POST['time_end']) ? $_POST['time_end'] : null;
        $purpose        = trim($_POST['purpose']        ?? '');
        $participants    = (int)($_POST['participants'] ?? 0);
        $request_type    = trim($_POST['request_type']    ?? '');
        $special_needs   = trim($_POST['special_needs']   ?? '');

        if (empty($zoom_account_id)) {
            jsonResponse(false, 'Silakan pilih Akun Zoom yang tersedia.');
        }
        if (empty($date_start) || empty($time_start) || empty($date_end) || empty($time_end)) {
            jsonResponse(false, 'Tanggal dan jam mulai serta selesai wajib diisi.');
        }

        $startDT = $date_start . ' ' . substr($time_start, 0, 5);
        $endDT   = $date_end . ' ' . substr($time_end, 0, 5);
        
        // Pengecekan bentrok jadwal Akun Zoom (mencakup pending, waiting_manager_fmd, waiting_manager_fad, verified, approved, dll)
        $stmt = $conn->prepare("SELECT id FROM zoom_requests WHERE zoom_account_id = ? AND status NOT IN ('rejected','completed','returned','canceled','cancelled') AND status != '' AND CONCAT(DATE_FORMAT(date_start, '%Y-%m-%d'), ' ', SUBSTRING(time_start, 1, 5)) < ? AND CONCAT(DATE_FORMAT(date_end, '%Y-%m-%d'), ' ', SUBSTRING(time_end, 1, 5)) > ? LIMIT 1");
        $stmt->bind_param("sss", $zoom_account_id, $endDT, $startDT);
        $stmt->execute();
        $resConf = $stmt->get_result();
        if ($resConf->num_rows > 0) {
            jsonResponse(false, 'Akun Zoom tersebut sudah dipesan pada rentang jam yang dipilih. Silakan pilih akun lain atau jam yang berbeda.');
        }
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO zoom_requests (user_id, zoom_account_id, applicant_name, applicant_unit, date_start, time_start, date_end, time_end, purpose, participants, request_type, special_needs) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issssssssiss", $userId, $zoom_account_id, $applicant_name, $applicant_unit, $date_start, $time_start, $date_end, $time_end, $purpose, $participants, $request_type, $special_needs);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            notifyNewRequest('Zoom', $newId, $applicant_name, $applicant_unit, $purpose);
            jsonResponse(true, 'Permintaan Zoom berhasil disimpan!', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    case 'submit_repair':
        $applicant_name  = $_POST['applicant_name']  ?? '';
        $applicant_unit  = $_POST['applicant_unit']  ?? '';
        $repair_type     = $_POST['repair_type']     ?? 'TIK';
        $location_detail = $_POST['location_detail'] ?? '';
        $incident_date   = !empty($_POST['incident_date']) ? $_POST['incident_date'] : null;
        $incident_time   = !empty($_POST['incident_time']) ? $_POST['incident_time'] : null;
        $issue_description = $_POST['issue_description'] ?? '';
        $priority        = $_POST['priority']        ?? 'medium';

        $stmt = $conn->prepare("INSERT INTO repair_requests (user_id, applicant_name, applicant_unit, repair_type, location_detail, incident_date, incident_time, issue_description, priority) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issssssss", $userId, $applicant_name, $applicant_unit, $repair_type, $location_detail, $incident_date, $incident_time, $issue_description, $priority);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            notifyNewRequest('Repair', $newId, $applicant_name, $applicant_unit, "[$repair_type] " . $issue_description);
            jsonResponse(true, 'Laporan perbaikan berhasil dikirim!', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    case 'submit_item':
        $applicant_name = $_POST['applicant_name'] ?? '';
        $applicant_unit = $_POST['applicant_unit'] ?? '';
        $item_name      = $_POST['item_name']      ?? '';
        $item_quantity  = 1;
        $loan_date      = !empty($_POST['loan_date']) ? $_POST['loan_date'] : null;
        $loan_time      = !empty($_POST['loan_time']) ? $_POST['loan_time'] : null;
        $return_date    = !empty($_POST['return_date']) ? $_POST['return_date'] : null;
        $return_time    = !empty($_POST['return_time']) ? $_POST['return_time'] : null;
        $purpose        = $_POST['purpose']        ?? '';

        $stmt = $conn->prepare("INSERT INTO item_loan_requests (user_id, applicant_name, applicant_unit, item_name, item_quantity, loan_date, loan_time, return_date, return_time, purpose) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssisssss", $userId, $applicant_name, $applicant_unit, $item_name, $item_quantity, $loan_date, $loan_time, $return_date, $return_time, $purpose);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            notifyNewRequest('Item', $newId, $applicant_name, $applicant_unit, $purpose);
            jsonResponse(true, 'Permohonan peminjaman barang berhasil disimpan!', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    case 'submit_item2':
        $applicant_name = $_POST['applicant_name'] ?? '';
        $applicant_unit = $_POST['applicant_unit'] ?? '';
        $purpose        = $_POST['purpose']        ?? '';
        $items_json     = $_POST['items_json']     ?? '[]';

        $cleanAppUnit = strtolower(trim(str_ireplace(['divisi', 'bagian', 'unit', 'departemen', 'department'], '', $applicant_unit)));
        $isFmdUnit    = ($cleanAppUnit === 'fmd' || stripos($applicant_unit, 'fmd') !== false);
        $initStatus   = $isFmdUnit ? 'verified' : 'waiting_manager_unit';

        $stmt = $conn->prepare("INSERT INTO item_requests (user_id, applicant_name, applicant_unit, purpose, items_json, status) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isssss", $userId, $applicant_name, $applicant_unit, $purpose, $items_json, $initStatus);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            
            // Loop through JSON and insert into item_request_details
            $items = json_decode($items_json, true);
            if (is_array($items)) {
                $stmtDet = $conn->prepare("INSERT INTO item_request_details (request_id, item_id, item_name, quantity) VALUES (?,?,?,?)");
                foreach ($items as $itm) {
                    $iId = $itm['id'] ?? 0;
                    $iName = $itm['name'] ?? '';
                    $iQty = $itm['quantity'] ?? 1;
                    $stmtDet->bind_param("iisi", $newId, $iId, $iName, $iQty);
                    $stmtDet->execute();
                }
                $stmtDet->close();
            }

            // 1) Kirim notifikasi konfirmasi ke user pemohon terlebih dahulu (jeda lebih cepat)
            $stmtUserWa = $conn->prepare("SELECT whatsapp_number, telegram_chat_id FROM users WHERE id = ?");
            if ($stmtUserWa) {
                $stmtUserWa->bind_param("i", $userId);
                $stmtUserWa->execute();
                $userWaRow = $stmtUserWa->get_result()->fetch_assoc();
                $stmtUserWa->close();

                if ($userWaRow) {
                    if (!empty($userWaRow['whatsapp_number']) && function_exists('sendWhatsAppFonnte')) {
                        $userMsg = "📦 *PENGAJUAN PERMINTAAN BARANG (#ITM-$newId)*\n\n";
                        $userMsg .= "Halo *$applicant_name*,\n";
                        $userMsg .= "Pengajuan permintaan barang Anda telah berhasil dikirim ke sistem.\n\n";
                        if ($isFmdUnit) {
                            $userMsg .= "Saat ini pengajuan sedang dalam proses pemeriksaan & verifikasi barang oleh *PIC Gudang* sebelum diteruskan ke *Manager FMD*.\n\n";
                        } else {
                            $userMsg .= "Saat ini pengajuan sedang menunggu persetujuan dari Manajer Departemen Anda (*$applicant_unit*).\n\n";
                        }
                        $userMsg .= "_Pantau status di Dashboard SILATAS:_ https://silatas.biotrop.org/";
                        sendWhatsAppFonnte($userMsg, $userWaRow['whatsapp_number'], ['mode' => 'user']);
                    }
                    if (!empty($userWaRow['telegram_chat_id']) && function_exists('sendTelegramPHP')) {
                        $userTgMsg = "📦 <b>PENGAJUAN PERMINTAAN BARANG (#ITM-$newId)</b>\n\n";
                        $userTgMsg .= "Halo <b>" . htmlspecialchars($applicant_name) . "</b>,\n";
                        $userTgMsg .= "Pengajuan permintaan barang Anda telah berhasil dikirim ke sistem.\n\n";
                        if ($isFmdUnit) {
                            $userTgMsg .= "Saat ini pengajuan sedang dalam proses pemeriksaan & verifikasi barang oleh <b>PIC Gudang</b> sebelum diteruskan ke <b>Manager FMD</b>.\n\n";
                        } else {
                            $userTgMsg .= "Saat ini pengajuan sedang menunggu persetujuan dari Manajer Departemen Anda (<b>" . htmlspecialchars($applicant_unit) . "</b>).\n\n";
                        }
                        $userTgMsg .= "<i>Pantau status di Dashboard SILATAS:</i> https://silatas.biotrop.org/";
                        sendTelegramPHP($userTgMsg, $userWaRow['telegram_chat_id']);
                    }
                }
            }

            // 2) Notifikasi ke Group Admin Telegram & ke PIC Gudang / Manajer Unit (otomatis dijeda 1-3 menit setelah pesan user)
            notifyNewRequest('Item2', $newId, $applicant_name, $applicant_unit, $purpose);

            jsonResponse(true, 'Permintaan barang berhasil diajukan.', ['id' => $newId]);
        } else {
            jsonResponse(false, 'Gagal menyimpan data.');
        }
        $stmt->close();
        break;

    // ============================================================
    // 3. UPDATE STATUS & NOTE — setara updateRequestStatus()
    // ============================================================
    case 'update_status':
        $id        = (int)($_POST['id']     ?? 0);
        $type      = $_POST['type']         ?? '';
        $newStatus = $_POST['status']       ?? '';
        $noteInput = $_POST['note']         ?? '';
        $prevNote  = $_POST['prev_note']    ?? '';

        if (!$id || !$type || !$newStatus) {
            jsonResponse(false, 'Parameter tidak lengkap.');
        }

        $table = $tableMap[$type] ?? null;
        if (!$table) {
            jsonResponse(false, 'Tipe request tidak valid.');
        }

        // Ambil status, catatan, dan driver saat ini SEBELUM UPDATE dilakukan
        $prevStatusBeforeUpdate = '';
        $dbPrevNote             = '';
        $dbDriverName           = '';
        $colsToSelect = ($type === 'Vehicle') ? 'status, note, driver_name' : 'status, note';
        $stmtPrev = $conn->prepare("SELECT $colsToSelect FROM `$table` WHERE id = ? LIMIT 1");
        if ($stmtPrev) {
            $stmtPrev->bind_param("i", $id);
            $stmtPrev->execute();
            if ($rowPrev = $stmtPrev->get_result()->fetch_assoc()) {
                $prevStatusBeforeUpdate = (string)($rowPrev['status'] ?? '');
                $dbPrevNote             = (string)($rowPrev['note'] ?? '');
                $dbDriverName           = (string)($rowPrev['driver_name'] ?? '');
            } else {
                $stmtPrev->close();
                jsonResponse(false, 'Data pengajuan tidak ditemukan.');
            }
            $stmtPrev->close();
        }

        $callerRole       = strtolower(trim((string)($_SESSION['role'] ?? '')));
        $callerUsername   = strtolower(trim((string)($_SESSION['username'] ?? '')));
        $isSuperAdminUser = in_array($callerRole, ['superadmin', 'super admin'], true) || $callerUsername === 'admin';
        $callerEmpName    = getCallerEmployeeFullName($conn);
        $isAssignedDriver = ($type === 'Vehicle') && isVehicleDriverMatch($dbDriverName, $callerEmpName);

        // Hanya PIC/Admin/SuperAdmin (bukan user/driver biasa) yang dapat mengubah status ke ready_for_user
        if ($newStatus === 'ready_for_user' && $callerRole === 'user' && !$isSuperAdminUser) {
            jsonResponse(false, 'Pelaporan kesiapan (Ready for User) dilakukan oleh PIC/Admin.');
        }

        // Validasi hak akses Manajer Departemen saat memproses Permintaan Barang (Item2) dari akun ber-role 'user'
        if ($type === 'Item2' && $callerRole === 'user' && !$isSuperAdminUser && in_array($prevStatusBeforeUpdate, ['waiting_manager_unit', 'pending'], true) && in_array($newStatus, ['verified', 'rejected'], true)) {
            $mgrCheck = getCallerDepartmentManagerInfo($conn);
            $stmtUnitChk = $conn->prepare("SELECT applicant_unit FROM item_requests WHERE id = ? LIMIT 1");
            $reqUnitVal = '';
            if ($stmtUnitChk) {
                $stmtUnitChk->bind_param("i", $id);
                $stmtUnitChk->execute();
                if ($rU = $stmtUnitChk->get_result()->fetch_assoc()) {
                    $reqUnitVal = (string)($rU['applicant_unit'] ?? '');
                }
                $stmtUnitChk->close();
            }
            if (!$mgrCheck['is_manager'] || !doesUnitMatchManagerDept($reqUnitVal, $mgrCheck['department'])) {
                jsonResponse(false, 'Anda tidak memiliki hak akses Manajer Departemen untuk memproses pengajuan unit ini.');
            }
            if ($newStatus === 'rejected' && trim($noteInput) === '') {
                jsonResponse(false, 'Harap isi alasan penolakan pada catatan.');
            }
        }

        // Validasi khusus Repair setelah Teknisi dipilih: update status pengerjaan (in-progress / completed) hanya untuk teknisi terpilih (atau Manager FMD / Superadmin / Bendahara / Pemohon)
        if ($type === 'Repair' && in_array($prevStatusBeforeUpdate, ['approved', 'in-progress', 'ready_for_user'], true) && in_array($newStatus, ['in-progress', 'completed'], true) && !$isSuperAdminUser && $callerRole !== 'bendahara') {
            $stmtRepChk = $conn->prepare("SELECT user_id, technician_name FROM repair_requests WHERE id = ? LIMIT 1");
            if ($stmtRepChk) {
                $stmtRepChk->bind_param("i", $id);
                $stmtRepChk->execute();
                $repChkRow = $stmtRepChk->get_result()->fetch_assoc();
                $stmtRepChk->close();

                if ($repChkRow) {
                    $assignedTechRaw = trim((string)($repChkRow['technician_name'] ?? ''));
                    $isRepApplicant  = ((int)($repChkRow['user_id'] ?? 0) === $userId);
                    $isMgrFmdCaller  = ($callerRole === 'managerfmd' || $callerUsername === '197707072025211067');

                    if ($assignedTechRaw !== '' && strtoupper($assignedTechRaw) !== 'TANPA_TEKNISI' && !$isMgrFmdCaller && !($isRepApplicant && $newStatus === 'completed')) {
                        if (!isCallerAssignedRepairTechnician($conn, $assignedTechRaw, (string)($_SESSION['username'] ?? ''), $callerEmpName)) {
                            jsonResponse(false, "Pengajuan perbaikan ini ditugaskan kepada teknisi: {$assignedTechRaw}. Hanya teknisi yang dipilih yang dapat memperbarui status pengerjaan.");
                        }
                    }
                }
            }
        }

        // Otomatisasi teks ketika Manajer Departemen Approve Item2 (waiting_manager_unit -> verified)
        if ($newStatus === 'verified' && empty($noteInput) && $type === 'Item2') {
            $noteInput = "Disetujui oleh Manajer Departemen. Diteruskan ke PIC Gudang untuk pemeriksaan & verifikasi barang.";
        }

        // Jika PIC melanjutkan ke Manager FMD, paksa teks note jika kosong dengan detail item
        if ($newStatus === 'waiting_manager_fmd' && empty($noteInput)) {
            if ($type === 'Item2') {
                $noteInput = "Daftar barang telah diverifikasi oleh PIC Gudang, diteruskan kepada Manager FMD untuk persetujuan.";
            } else {
                $resReq = $conn->query("SELECT * FROM `$table` WHERE id = $id");
                if ($resReq && $row = $resReq->fetch_assoc()) {
                    $detailVal = '';
                    if ($type === 'Vehicle') $detailVal = 'Kendaraan Dinas';
                    else if ($type === 'Room') $detailVal = $row['room_id'] ?? 'Ruangan';
                    else if ($type === 'Dormitory') $detailVal = $row['dormitory_id'] ?? 'Dormitory';
                    else if ($type === 'Zoom') $detailVal = $row['zoom_account_id'] ?? 'Akun Zoom';
                    else if ($type === 'Repair') $detailVal = $row['location_detail'] ?? 'Lokasi';
                    else if ($type === 'Item') $detailVal = $row['item_name'] ?? 'Barang';
                    
                    $noteInput = "$detailVal tersedia, diteruskan kepada Manager FMD untuk approval permohonan";
                }
            }
        }

        // Otomatisasi teks ketika Manager FMD Approve
        if ($newStatus === 'approved' && empty($noteInput)) {
            if ($prevStatusBeforeUpdate === 'waiting_manager_fmd') {
                if ($type === 'Item2') {
                    $noteInput = "Disetujui oleh Manager FMD. Pengajuan dikembalikan ke PIC Gudang untuk penyiapan barang.";
                } else if ($type === 'Repair') {
                    $noteInput = "Disetujui oleh Manager FMD. Pengajuan perbaikan siap diproses oleh PIC/Teknisi (In-Progress).";
                } else {
                    $typeLabels = [
                        'Vehicle' => 'Kendaraan (Unit & Driver)',
                        'Room'    => 'Ruangan & Fasilitas',
                        'Dormitory'=> 'Dormitory',
                        'Zoom'    => 'Akun Zoom/Link',
                        'Item'    => 'Peminjaman Barang',
                        'Item2'   => 'Permintaan Barang',
                        'Repair'  => 'Perbaikan'
                    ];
                    $label = $typeLabels[$type] ?? $type;
                    $noteInput = "Disetujui oleh Manager FMD. Silakan PIC $label menyiapkan permintaan dan memberikan laporan Check & Recheck.";
                }
            }
        }

        // Otomatisasi teks ketika Repair masuk tahap pengerjaan (in-progress)
        if ($type === 'Repair' && $newStatus === 'in-progress' && empty($noteInput)) {
            $noteInput = "PIC/Teknisi memulai proses pengerjaan perbaikan.";
        }

        // Otomatisasi teks ketika melakukan konfirmasi kesiapan (approved -> ready_for_user)
        if ($newStatus === 'ready_for_user' && empty($noteInput)) {
            if ($type === 'Item2') {
                $noteInput = "Barang telah siap di gudang. Mohon ambil dalam estimasi waktu 10-15 menit atau hubungi petugas gudang untuk ambil: 1. Indra Septian 081212874982, 2. Moh. Wahyu Noorramdhany 085693459088";
            } else {
                $typeLabels = [
                    'Vehicle' => 'Kendaraan', 'Room' => 'Ruangan',
                    'Dormitory' => 'Dormitory',
                    'Zoom' => 'Zoom/Virtual', 'Item' => 'Barang Pinjaman', 'Repair' => 'Perbaikan'
                ];
                $label = $typeLabels[$type] ?? $type;
                $noteInput = "PIC sedang melakukan Check & Recheck: mempersiapkan dan memastikan kebutuhan $label telah siap untuk diserahkan/dilaksanakan.";
            }
        }

        // Otomatisasi teks ketika menandai selesai (ready_for_user/in-progress -> completed/returned)
        if (in_array($newStatus, ['completed','returned']) && empty($noteInput)) {
            if ($type === 'Vehicle' && $isAssignedDriver && $callerRole === 'user') {
                $noteInput = "Driver ($dbDriverName) mengkonfirmasi: tugas pengantaran kendaraan telah selesai dilaksanakan.";
            } else {
                $typeLabels = [
                    'Vehicle' => 'Kendaraan', 'Room' => 'Ruangan',
                    'Dormitory' => 'Dormitory',
                    'Zoom' => 'Zoom/Virtual', 'Item' => 'Barang Pinjaman', 'Repair' => 'Perbaikan'
                ];
                $label = $typeLabels[$type] ?? $type;
                $noteInput = $newStatus === 'returned'
                    ? "PIC mengkonfirmasi: $label telah dikembalikan/diselesaikan. Permintaan tuntas."
                    : "PIC mengkonfirmasi: seluruh kebutuhan $label telah terpenuhi. Permintaan selesai dilaksanakan.";
            }
        }

        // Otomatisasi teks ketika PIC membatalkan pengajuan (canceled)
        if ($newStatus === 'canceled' && empty($noteInput)) {
            $noteInput = "Pengajuan dibatalkan/ditolak (Canceled/Declined) oleh pihak pengelola (PIC/Admin).";
        }

        // Cek jika ada lampiran foto (khusus checklist ruangan dsb)
        $uploadedFiles = [];
        if (!empty($_FILES['foto_ruangan']['name'][0])) {
            $uploadDir = __DIR__ . '/../uploads/check_recheck/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            foreach ($_FILES['foto_ruangan']['name'] as $idx => $name) {
                if ($_FILES['foto_ruangan']['error'][$idx] === UPLOAD_ERR_OK) {
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    $newFileName = 'room_' . $id . '_' . time() . '_' . $idx . '.' . $ext;
                    $dest = $uploadDir . $newFileName;
                    if (move_uploaded_file($_FILES['foto_ruangan']['tmp_name'][$idx], $dest)) {
                        $uploadedFiles[] = 'uploads/check_recheck/' . $newFileName;
                    }
                }
            }
        }
        
        if (!empty($uploadedFiles)) {
            $baseAppUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]" . rtrim(dirname($_SERVER['PHP_SELF'], 2), '/') . '/';
            $links = array_map(function($path) use ($baseAppUrl) { return $baseAppUrl . $path; }, $uploadedFiles);
            $noteInput .= "\n\nLampiran Foto:\n- " . implode("\n- ", $links);
        }

        // Fetch current note directly from DB to prevent overwriting history due to stale frontend state
        $resCurrent = $conn->query("SELECT note FROM `$table` WHERE id = $id");
        $rowCurrent = $resCurrent ? $resCurrent->fetch_assoc() : null;
        $dbPrevNote = $rowCurrent ? ($rowCurrent['note'] ?? '') : '';

        // Buat log entry baru dan gabungkan dengan note di DB
        $newLog   = makeNoteLog($actorName, $newStatus, $noteInput);
        $finalNote = $dbPrevNote ? $dbPrevNote . "\n" . $newLog : $newLog;

        $updateResult = executeStatusUpdateWithMigration($conn, $table, $newStatus, function() use ($conn, $table, $newStatus, $finalNote, $id) {
            $stmt = $conn->prepare("UPDATE `$table` SET status = ?, note = ? WHERE id = ?");
            $stmt->bind_param("ssi", $newStatus, $finalNote, $id);
            $ok = $stmt->execute();
            $err = $stmt->error;
            $stmt->close();
            return ['ok' => $ok, 'error' => $err];
        });
        if ($updateResult['ok']) {
            // ============================================================
            // AUTOMATIC INVENTORY DEDUCTION FOR REPAIR
            // ============================================================
            if ($type === 'Repair' && isset($_POST['gudang_items'])) {
                $gudangItemsStr = $_POST['gudang_items'];
                $gItems = json_decode($gudangItemsStr, true);
                if (is_array($gItems) && count($gItems) > 0) {
                    $docNum = "REP-" . $id . "-" . time();
                    $updStmt = $conn->prepare("UPDATE inv_items SET stock = stock - ? WHERE id = ?");
                    $transStmt = $conn->prepare("INSERT INTO inv_transactions (item_id, type, transaction_subtype, doc_number, doc_date, book_date, transaction_date, reference_doc, notes, quantity, unit_price, total_price, user_id) VALUES (?, 'out', 'Pemakaian', ?, CURDATE(), CURDATE(), CURDATE(), ?, ?, ?, 0, 0, ?)");
                    
                    $bindQty = 0; $bindItemId = 0;
                    $updStmt->bind_param("ii", $bindQty, $bindItemId);
                    
                    $tItemId = 0; $tRefDoc = ''; $tNote = ''; $tQty = 0; $tUserId = $userId;
                    $transStmt->bind_param("isssii", $tItemId, $docNum, $tRefDoc, $tNote, $tQty, $tUserId);
                    
                    foreach ($gItems as $gi) {
                        if (!empty($gi['itemId'])) {
                            $itemId = (int)$gi['itemId'];
                            $qty = (int)$gi['quantity'];
                            if ($itemId > 0 && $qty > 0) {
                                // Deduct stock
                                $bindQty = $qty;
                                $bindItemId = $itemId;
                                $updStmt->execute();
                                
                                // Insert transaction
                                $tItemId = $itemId;
                                $tRefDoc = "REP-" . $id;
                                $tNote = "Otomatis: Penggunaan barang untuk laporan kerusakan (Request ID: $id)";
                                $tQty = $qty;
                                $transStmt->execute();
                            }
                        }
                    }
                    if ($updStmt) $updStmt->close();
                    if ($transStmt) $transStmt->close();
                }
            }
            
            // KIRIM NOTIFIKASI KE TELEGRAM USER
            notifyStatusUpdate($conn, $table, $id, $newStatus, $noteInput, $actorName);
            
            // JIKA VEHICLE DAN BARU MASUK KE WAITING_MANAGER_FMD, KIRIM INFO TUGAS BARU KE DRIVER
            if ($type === 'Vehicle' && $newStatus === 'waiting_manager_fmd' && $prevStatusBeforeUpdate !== 'waiting_manager_fmd') {
                notifyAssignedDriverNewTaskPendingApproval($conn, $id, true);
            }

            // Catatan: Notifikasi ready_for_user untuk Item2 (beserta kontak petugas gudang & instruksi SELESAI BRG-ID)
            // sudah dikirim melalui notifyStatusUpdate() di atas sehingga tidak dikirim dua kali (mencegah duplikasi spam WA).

            // JIKA ITEM2 (Permintaan Barang) DAN COMPLETED, OTOMATIS POTONG STOK GUDANG
            if ($type === 'Item2' && $newStatus === 'completed') {
                deductItem2InventoryStock($conn, $id, $userId);
            }

            jsonResponse(true, 'Status berhasil diupdate.', ['finalNote' => $finalNote]);
        } else {
            jsonResponse(false, 'Gagal update status.');
        }
        break;

    // ============================================================
    // 4. UPDATE VEHICLE ASSIGNMENT — setara updateVehicleAssignment()
    // ============================================================
    case 'update_vehicle_assignment':
        $id           = (int)($_POST['id']          ?? 0);
        $vehicleId    = $_POST['vehicle_id']        ?? '';
        $driverName   = $_POST['driver_name']       ?? '';
        $targetStatus = trim((string)($_POST['target_status'] ?? ''));

        $prevAssignmentStmt = $conn->prepare("SELECT driver_name, vehicle_id, status FROM vehicle_requests WHERE id = ?");
        $prevAssignmentStmt->bind_param("i", $id);
        $prevAssignmentStmt->execute();
        $prevAssignment = $prevAssignmentStmt->get_result()->fetch_assoc();
        $prevAssignmentStmt->close();

        // Ambil detail waktu request & pemohon
        $stmt = $conn->prepare("SELECT applicant_name, DATE_FORMAT(date_start,'%d %b %Y') as ds, DATE_FORMAT(date_end,'%d %b %Y') as de, time_start, time_end, purpose, destination FROM vehicle_requests WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $reqRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reqRow) jsonResponse(false, 'Request tidak ditemukan.');

        $startDT = $reqRow['ds'] . ' ' . substr($reqRow['time_start'] ?? '00:00:00', 0, 5);
        $endDT   = ($reqRow['de'] ?? $reqRow['ds']) . ' ' . substr($reqRow['time_end'] ?? '23:59:59', 0, 5);

        // Cek konflik kendaraan
        if ($vehicleId && $vehicleId !== 'PENDING_ASSIGNMENT') {
            $stmt = $conn->prepare("SELECT id FROM vehicle_requests WHERE id != ? AND vehicle_id = ? AND status IN ('approved', 'ready_for_user', 'in-progress', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund') AND CONCAT(DATE_FORMAT(date_start, '%Y-%m-%d'), ' ', SUBSTRING(time_start, 1, 5)) < ? AND CONCAT(DATE_FORMAT(date_end, '%Y-%m-%d'), ' ', SUBSTRING(time_end, 1, 5)) > ? LIMIT 1");
            $stmt->bind_param("isss", $id, $vehicleId, $endDT, $startDT);
            $stmt->execute();
            $resConf = $stmt->get_result();
            if ($resConf->num_rows > 0) {
                $conflictRow = $resConf->fetch_assoc();
                jsonResponse(false, 'Kendaraan sudah digunakan pada jam tersebut. (Bentrok dengan ID #' . $conflictRow['id'] . ')');
            }
            $stmt->close();
        }

        // Cek konflik driver
        if ($driverName && trim($driverName) !== '' && $driverName !== 'TANPA_SUPIR') {
            $stmt = $conn->prepare("SELECT id FROM vehicle_requests WHERE id != ? AND driver_name = ? AND status IN ('approved', 'ready_for_user', 'in-progress', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund') AND CONCAT(DATE_FORMAT(date_start, '%Y-%m-%d'), ' ', SUBSTRING(time_start, 1, 5)) < ? AND CONCAT(DATE_FORMAT(date_end, '%Y-%m-%d'), ' ', SUBSTRING(time_end, 1, 5)) > ? LIMIT 1");
            $stmt->bind_param("isss", $id, $driverName, $endDT, $startDT);
            $stmt->execute();
            $resConf = $stmt->get_result();
            if ($resConf->num_rows > 0) {
                $conflictRow = $resConf->fetch_assoc();
                jsonResponse(false, 'Supir (Driver) sudah ditugaskan pada jam tersebut. (Bentrok dengan ID #' . $conflictRow['id'] . ')');
            }
            $stmt->close();
        }

        $stmt = $conn->prepare("UPDATE vehicle_requests SET vehicle_id = ?, driver_name = ? WHERE id = ?");
        $stmt->bind_param("ssi", $vehicleId, $driverName, $id);
        if ($stmt->execute()) {
            $assignmentChanged = !$prevAssignment || trim((string)($prevAssignment['driver_name'] ?? '')) !== trim((string)($driverName ?? '')) || trim((string)($prevAssignment['vehicle_id'] ?? '')) !== trim((string)($vehicleId ?? ''));

            // JIKA STATUS SUDAH APPROVED/IN-PROGRESS, KIRIM NOTIF KE DRIVER KARENA BARU DITETAPKAN
            $stmtStatus = $conn->prepare("SELECT status, applicant_name, passenger_name, DATE_FORMAT(date_start,'%d %b %Y') as ds, DATE_FORMAT(date_end,'%d %b %Y') as de, time_start, time_end, purpose, destination FROM vehicle_requests WHERE id = ?");
            $stmtStatus->bind_param("i", $id);
            $stmtStatus->execute();
            $reqRow = $stmtStatus->get_result()->fetch_assoc();
            $stmtStatus->close();

            // Jika update penugasan dilakukan tanpa transisi status oleh pemanggil, beritahu driver sebagai info tugas baru
            $willTransitionNow = ($targetStatus !== '' && $targetStatus !== ($reqRow['status'] ?? ''));
            if ($reqRow && !$willTransitionNow && hasAssignedVehicleDriver($driverName) && $assignmentChanged && in_array($reqRow['status'], ['waiting_manager_fmd', 'approved', 'in-progress', 'ready_for_user'])) {
                notifyAssignedDriverNewTaskPendingApproval($conn, $id, $reqRow['status'] === 'waiting_manager_fmd');
            }

            jsonResponse(true, 'Kendaraan dan Driver berhasil ditetapkan.');
        } else {
            jsonResponse(false, 'Gagal update kendaraan/driver.');
        }
        $stmt->close();
        break;

    // ============================================================
    // 4b. UPDATE ROOM ASSIGNMENT
    // ============================================================
    case 'update_room_assignment':
        $id      = (int)($_POST['id']      ?? 0);
        $roomId  = $_POST['room_id']       ?? '';

        if (!$id || !$roomId) jsonResponse(false, 'Parameter tidak lengkap.');

        // Ambil detail waktu request
        $stmt = $conn->prepare("SELECT DATE_FORMAT(date_start,'%Y-%m-%d') as ds, DATE_FORMAT(date_end,'%Y-%m-%d') as de, time_start, time_end FROM room_requests WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $reqRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reqRow) jsonResponse(false, 'Request tidak ditemukan.');

        $startDT = $reqRow['ds'] . ' ' . substr($reqRow['time_start'], 0, 5);
        $endDT   = $reqRow['de'] . ' ' . substr($reqRow['time_end'], 0, 5);

        // Cek konflik ruangan
        $stmt = $conn->prepare("SELECT id FROM room_requests WHERE id != ? AND room_id = ? AND status IN ('approved', 'ready_for_user', 'in-progress', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund') AND CONCAT(DATE_FORMAT(date_start, '%Y-%m-%d'), ' ', SUBSTRING(time_start, 1, 5)) < ? AND CONCAT(DATE_FORMAT(date_end, '%Y-%m-%d'), ' ', SUBSTRING(time_end, 1, 5)) > ? LIMIT 1");
        $stmt->bind_param("isss", $id, $roomId, $endDT, $startDT);
        $stmt->execute();
        $resConf = $stmt->get_result();
        if ($resConf->num_rows > 0) {
            $conflictRow = $resConf->fetch_assoc();
            jsonResponse(false, 'Ruangan sudah dipesan pada jam tersebut. (Bentrok dengan ID #' . $conflictRow['id'] . ')');
        }
        $stmt->close();

        $stmt = $conn->prepare("UPDATE room_requests SET room_id = ? WHERE id = ?");
        $stmt->bind_param("si", $roomId, $id);
        if ($stmt->execute()) {
            jsonResponse(true, 'Ruangan berhasil dipindahkan/ditetapkan.');
        } else {
            jsonResponse(false, 'Gagal update ruangan.');
        }
        $stmt->close();
        break;

    case 'update_dormitory_assignment':
        $id      = (int)($_POST['id']      ?? 0);
        $dormitoryId  = $_POST['dormitory_id']       ?? '';

        if (!$id || !$dormitoryId) jsonResponse(false, 'Parameter tidak lengkap.');

        // Ambil detail waktu request
        $stmt = $conn->prepare("SELECT DATE_FORMAT(date_start,'%Y-%m-%d') as ds, DATE_FORMAT(date_end,'%Y-%m-%d') as de, time_start, time_end FROM dormitory_requests WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $reqRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reqRow) jsonResponse(false, 'Request tidak ditemukan.');

        $startDT = $reqRow['ds'] . ' ' . substr($reqRow['time_start'], 0, 5);
        $endDT   = $reqRow['de'] . ' ' . substr($reqRow['time_end'], 0, 5);

        // Cek konflik dormitory
        $stmt = $conn->prepare("SELECT id FROM dormitory_requests WHERE id != ? AND dormitory_id = ? AND status IN ('approved', 'ready_for_user', 'in-progress', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund') AND CONCAT(DATE_FORMAT(date_start, '%Y-%m-%d'), ' ', SUBSTRING(time_start, 1, 5)) < ? AND CONCAT(DATE_FORMAT(date_end, '%Y-%m-%d'), ' ', SUBSTRING(time_end, 1, 5)) > ? LIMIT 1");
        $stmt->bind_param("isss", $id, $dormitoryId, $endDT, $startDT);
        $stmt->execute();
        $resConf = $stmt->get_result();
        if ($resConf->num_rows > 0) {
            $conflictRow = $resConf->fetch_assoc();
            jsonResponse(false, 'Dormitory sudah dipesan pada jam tersebut. (Bentrok dengan ID #' . $conflictRow['id'] . ')');
        }
        $stmt->close();

        $stmt = $conn->prepare("UPDATE dormitory_requests SET dormitory_id = ? WHERE id = ?");
        $stmt->bind_param("si", $dormitoryId, $id);
        if ($stmt->execute()) {
            jsonResponse(true, 'Dormitory berhasil dipindahkan/ditetapkan.');
        } else {
            jsonResponse(false, 'Gagal update dormitory.');
        }
        $stmt->close();
        break;

    // ============================================================
    // 4d. UPDATE REPAIR TECHNICIAN ASSIGNMENT
    // ============================================================
    case 'update_repair_assignment':
        $id              = (int)($_POST['id']              ?? 0);
        $technicianName  = trim($_POST['technician_name']  ?? '');

        if (!$id) jsonResponse(false, 'Parameter ID tidak valid.');

        $stmt = $conn->prepare("UPDATE repair_requests SET technician_name = ? WHERE id = ?");
        $stmt->bind_param("si", $technicianName, $id);
        if ($stmt->execute()) {
            $stmt->close();
            
            // Kirim notifikasi ke teknisi jika teknisi terdaftar di employees & users
            if ($technicianName && $technicianName !== 'TANPA_TEKNISI') {
                $stmtReq = $conn->prepare("SELECT id, applicant_name, applicant_unit, repair_type, location_detail, issue_description, priority, status FROM repair_requests WHERE id = ?");
                $stmtReq->bind_param("i", $id);
                $stmtReq->execute();
                $reqRow = $stmtReq->get_result()->fetch_assoc();
                $stmtReq->close();

                if ($reqRow) {
                    $repType = $reqRow['repair_type'] ?? 'Umum';
                    $loc     = $reqRow['location_detail'] ?? '-';
                    $issue   = $reqRow['issue_description'] ?? '-';
                    $pri     = strtoupper($reqRow['priority'] ?? 'MEDIUM');
                    $app     = $reqRow['applicant_name'] . ' (' . $reqRow['applicant_unit'] . ')';

                    $techList = parseRepairTechnicianNames($conn, (string)$technicianName);

                    foreach ($techList as $singleTech) {
                        if (!$singleTech || $singleTech === 'TANPA_TEKNISI') continue;

                        $stmtTech = $conn->prepare("SELECT u.whatsapp_number, u.telegram_chat_id FROM users u INNER JOIN employees e ON u.employee_id = e.id WHERE UPPER(TRIM(e.full_name)) = UPPER(TRIM(?)) OR TRIM(e.nip_nik) = TRIM(?) ORDER BY (u.whatsapp_number IS NOT NULL AND u.whatsapp_number != '') DESC, u.id ASC LIMIT 1");
                        $stmtTech->bind_param("ss", $singleTech, $singleTech);
                        $stmtTech->execute();
                        $techRow = $stmtTech->get_result()->fetch_assoc();
                        $stmtTech->close();

                        if ($techRow) {
                            $teamInfo = count($techList) > 1 ? " (Tim: $technicianName)" : "";
                            $repStatusNow = strtolower(trim((string)($reqRow['status'] ?? 'pending')));
                            $statusHintWa = in_array($repStatusNow, ['pending', 'waiting_manager_fmd', 'waiting_bod', 'waiting_ppk', 'waiting_manager_fad', 'approved_waiting_fund'], true)
                                ? "_Catatan: Saat ini pengajuan masih dalam proses persetujuan. Anda akan menerima update otomatis saat pengajuan telah disetujui dan siap dikerjakan._"
                                : "Mohon cek Dashboard SILATAS untuk memulai/memperbarui pengerjaan.";
                            $statusHintTg = in_array($repStatusNow, ['pending', 'waiting_manager_fmd', 'waiting_bod', 'waiting_ppk', 'waiting_manager_fad', 'approved_waiting_fund'], true)
                                ? "<i>Catatan: Saat ini pengajuan masih dalam proses persetujuan. Anda akan menerima update otomatis saat pengajuan telah disetujui dan siap dikerjakan.</i>"
                                : "Mohon cek Dashboard SILATAS untuk memulai/memperbarui pengerjaan.";

                            if (!empty($techRow['whatsapp_number']) && function_exists('sendWhatsAppFonnte')) {
                                $msgTech = "🛠️ *PENUGASAN TEKNISI PERBAIKAN*\n\nHalo *$singleTech*,\nAnda telah dipilih sebagai teknisi pelaksana untuk pengajuan perbaikan *REP-$id*$teamInfo.\n\n*Pemohon:* $app\n*Jenis Perbaikan:* $repType\n*Lokasi:* $loc\n*Detail Kerusakan:* $issue\n*Prioritas:* $pri\n\n$statusHintWa";
                                sendWhatsAppFonnte($msgTech, $techRow['whatsapp_number'], ['mode' => 'user']);
                            }
                            if (!empty($techRow['telegram_chat_id']) && function_exists('sendTelegramPHP')) {
                                $msgTechTg = "🛠️ <b>PENUGASAN TEKNISI PERBAIKAN</b>\n\nHalo <b>$singleTech</b>,\nAnda telah dipilih sebagai teknisi pelaksana untuk pengajuan perbaikan <b>REP-$id</b>$teamInfo.\n\n<b>Pemohon:</b> $app\n<b>Jenis Perbaikan:</b> $repType\n<b>Lokasi:</b> $loc\n<b>Detail Kerusakan:</b> $issue\n<b>Prioritas:</b> $pri\n\n$statusHintTg";
                                sendTelegramPHP($msgTechTg, $techRow['telegram_chat_id']);
                            }
                        }
                    }
                }
            }

            jsonResponse(true, 'Teknisi pelaksana perbaikan berhasil ditetapkan.');
        } else {
            jsonResponse(false, 'Gagal menetapkan teknisi perbaikan.');
        }
        break;

    // ============================================================
    // 4e. UPDATE ITEM2 (PERMINTAAN BARANG) ITEMS — PIC / ADMIN EDIT
    // ============================================================
    case 'update_item2_items':
        $id         = (int)($_POST['id']         ?? 0);
        $items_json = trim($_POST['items_json']  ?? '[]');

        if (!$id) jsonResponse(false, 'Parameter ID tidak valid.');

        $items = json_decode($items_json, true);
        if (!is_array($items) || empty($items)) {
            jsonResponse(false, 'Daftar barang tidak boleh kosong.');
        }

        // Cek request
        $stmtCek = $conn->prepare("SELECT status FROM item_requests WHERE id = ?");
        $stmtCek->bind_param("i", $id);
        $stmtCek->execute();
        $resCek = $stmtCek->get_result()->fetch_assoc();
        $stmtCek->close();

        if (!$resCek) jsonResponse(false, 'Pengajuan permintaan barang tidak ditemukan.');
        if ($resCek['status'] === 'completed') {
            jsonResponse(false, 'Permintaan barang yang sudah selesai (completed) tidak dapat diubah lagi.');
        }

        // Sanitasi items
        $cleanedItems = [];
        foreach ($items as $itm) {
            $iId   = (int)($itm['id'] ?? 0);
            $iName = trim($itm['name'] ?? '');
            $iQty  = max(1, (int)($itm['quantity'] ?? 1));
            if ($iName === '') continue;
            $cleanedItems[] = [
                'id'       => $iId,
                'name'     => $iName,
                'quantity' => $iQty
            ];
        }

        if (empty($cleanedItems)) {
            jsonResponse(false, 'Daftar barang tidak valid.');
        }

        $newJson = json_encode($cleanedItems);

        // Update item_requests
        $stmtUpd = $conn->prepare("UPDATE item_requests SET items_json = ? WHERE id = ?");
        $stmtUpd->bind_param("si", $newJson, $id);
        if (!$stmtUpd->execute()) {
            $stmtUpd->close();
            jsonResponse(false, 'Gagal memperbarui daftar barang di database.');
        }
        $stmtUpd->close();

        // Update item_request_details
        $stmtDel = $conn->prepare("DELETE FROM item_request_details WHERE request_id = ?");
        $stmtDel->bind_param("i", $id);
        $stmtDel->execute();
        $stmtDel->close();

        $stmtDet = $conn->prepare("INSERT INTO item_request_details (request_id, item_id, item_name, quantity) VALUES (?,?,?,?)");
        foreach ($cleanedItems as $itm) {
            $iId   = $itm['id'];
            $iName = $itm['name'];
            $iQty  = $itm['quantity'];
            $stmtDet->bind_param("iisi", $id, $iId, $iName, $iQty);
            $stmtDet->execute();
        }
        $stmtDet->close();

        jsonResponse(true, 'Daftar barang permintaan berhasil diperbarui!', ['items' => $cleanedItems, 'items_json' => $newJson]);
        break;

    // ============================================================
    // 5. UPDATE VEHICLE REQUEST TIME — setara updateVehicleRequestTime()
    // ============================================================
    case 'update_vehicle_time':
        $id        = (int)($_POST['id']         ?? 0);
        $dateStart = $_POST['date_start']       ?? '';
        $timeStart = $_POST['time_start']       ?? '';
        $dateEnd   = $_POST['date_end']         ?? '';
        $timeEnd   = $_POST['time_end']         ?? '';

        $stmt = $conn->prepare("UPDATE vehicle_requests SET date_start = ?, time_start = ?, date_end = ?, time_end = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $dateStart, $timeStart, $dateEnd, $timeEnd, $id);
        if ($stmt->execute()) {
            jsonResponse(true, 'Waktu peminjaman berhasil diubah.');
        } else {
            jsonResponse(false, 'Gagal mengubah waktu.');
        }
        $stmt->close();
        break;

    // ============================================================
    // 6. REPAIR BUDGET — setara submitRepairBudget() & getRepairBudget()
    // ============================================================
    case 'get_repair_budget':
        $requestId = (int)($_GET['request_id'] ?? 0);
        $stmt = $conn->prepare("SELECT id, item_name, quantity, unit_price, total_price FROM repair_budgets WHERE repair_request_id = ?");
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        $stmt->close();
        break;

    case 'submit_repair_budget':
        $requestId = (int)($_POST['request_id'] ?? 0);
        $jenis     = $_POST['jenis']             ?? '';
        $itemsJson = $_POST['items']             ?? '[]';
        $items     = json_decode($itemsJson, true) ?? [];

        if (!$requestId || empty($items)) {
            jsonResponse(false, 'Data tidak lengkap.');
        }

        $conn->autocommit(false);
        try {
            // Hapus RAB lama
            $del = $conn->prepare("DELETE FROM repair_budgets WHERE repair_request_id = ?");
            $del->bind_param("i", $requestId);
            $del->execute();
            $del->close();

            // Insert RAB baru
            $ins = $conn->prepare("INSERT INTO repair_budgets (repair_request_id, item_name, quantity, unit_price, total_price) VALUES (?,?,?,?,?)");
            $totalRAB = 0;
            $bItemName = ''; $bQty = 0; $bUnitPrice = 0.0; $bLineTotal = 0.0;
            $ins->bind_param("isidd", $requestId, $bItemName, $bQty, $bUnitPrice, $bLineTotal);
            foreach ($items as $item) {
                $bItemName  = $item['itemName'];
                $bQty       = (int)$item['quantity'];
                $bUnitPrice = (float)$item['unitPrice'];
                $bLineTotal = $bQty * $bUnitPrice;
                $totalRAB  += $bLineTotal;
                $ins->execute();
            }
            $ins->close();

            // Update status -> 'waiting_manager_fmd'
            $ts       = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('d M Y H:i');
            $jenisStr = $jenis ? "[$jenis] " : "";
            $noteLog  = "\n[$ts] [System] - STATUS UPDATE: {$jenisStr}RAB Diajukan (Rp " . number_format($totalRAB, 0, ',', '.') . ") - Menunggu Approval Manager FMD";
            $upd = $conn->prepare("UPDATE repair_requests SET status = 'waiting_manager_fmd', note = CONCAT(IFNULL(note,''),?) WHERE id = ?");
            $upd->bind_param("si", $noteLog, $requestId);
            $upd->execute();
            $upd->close();

            // KIRIM NOTIFIKASI TELEGRAM
            notifyStatusUpdate($conn, 'repair_requests', $requestId, 'waiting_manager_fmd', "RAB Diajukan (Rp " . number_format($totalRAB, 0, ',', '.') . ")", 'System');

            $conn->commit();
            jsonResponse(true, 'RAB berhasil diajukan!');
        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(false, 'Gagal mengajukan RAB: ' . $e->getMessage());
        } finally {
            $conn->autocommit(true);
        }
        break;

    case 'approve_repair_budget':
        $requestId = (int)($_POST['request_id'] ?? 0);

        // Hitung total RAB
        $stmt = $conn->prepare("SELECT SUM(total_price) as total_rab FROM repair_budgets WHERE repair_request_id = ?");
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        $row      = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $totalRAB = (float)($row['total_rab'] ?? 0);

        if ($totalRAB <= 20000000) {
            $newStatus  = 'waiting_manager_fad';
            $statusDesc = 'Menunggu Approval Manager FAD (< 20 Juta)';
        } elseif ($totalRAB <= 50000000) {
            $newStatus  = 'waiting_ppk';
            $statusDesc = 'Menunggu Approval PPK (20 - 50 Juta)';
        } else {
            $newStatus  = 'waiting_bod';
            $statusDesc = 'Menunggu Approval BOD (> 50 Juta)';
        }

        $ts      = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('d M Y H:i');
        $noteLog = "\n[$ts] [System]: RAB Disetujui Manager FMD. Lanjut ke alur: $statusDesc.";

        $stmt = $conn->prepare("UPDATE repair_requests SET status = ?, note = CONCAT(IFNULL(note,''),?) WHERE id = ?");
        $stmt->bind_param("ssi", $newStatus, $noteLog, $requestId);
        if ($stmt->execute()) {
        // KIRIM NOTIFIKASI TELEGRAM
            notifyStatusUpdate($conn, 'repair_requests', $requestId, $newStatus, "RAB Disetujui Manager FMD - Lanjut ke: $statusDesc", 'System');
            
            jsonResponse(true, "RAB Disetujui! Status: $statusDesc");
        } else {
            jsonResponse(false, 'Gagal menyetujui RAB.');
        }
        $stmt->close();
        break;

    case 'superadmin_update_request':
        if ($_SESSION['role'] !== 'superadmin' && $_SESSION['role'] !== 'super admin') {
            jsonResponse(false, 'Akses ditolak.');
        }
        $id = (int)($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $applicant_name = $_POST['applicant_name'] ?? '';
        $applicant_unit = $_POST['applicant_unit'] ?? '';
        $purpose = $_POST['purpose'] ?? '';
        $status = $_POST['status'] ?? '';
        $rawNote = $_POST['note'] ?? '';
        $date_start = !empty($_POST['date_start']) ? trim($_POST['date_start']) : null;
        $date_end   = !empty($_POST['date_end'])   ? trim($_POST['date_end'])   : $date_start;
        $time_start = !empty($_POST['time_start']) ? trim($_POST['time_start']) : '00:00:00';
        $time_end   = !empty($_POST['time_end'])   ? trim($_POST['time_end'])   : $time_start;

        $table = match($type) {
            'Vehicle'   => 'vehicle_requests',
            'Room'      => 'room_requests',
            'Dormitory' => 'dormitory_requests',
            'Zoom'      => 'zoom_requests',
            'Repair'    => 'repair_requests',
            'Item'      => 'item_loan_requests',
            'Item2'     => 'item_requests',
            default     => ''
        };
        if (!$id || !$table) jsonResponse(false, 'Parameter tidak lengkap.');

        $ts = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('d M Y H:i');
        $note = trim($rawNote) !== ''
            ? $rawNote . "\n[$ts] [Superadmin]: Data pengajuan telah diubah manual oleh Superadmin."
            : "[$ts] [Superadmin]: Data pengajuan telah diubah manual oleh Superadmin.";

        $updateResult = executeStatusUpdateWithMigration($conn, $table, $status, function() use ($conn, $table, $type, $applicant_name, $applicant_unit, $purpose, $status, $note, $date_start, $date_end, $time_start, $time_end, $id) {
            $stmt = null;
            if ($type === 'Vehicle') {
                $dest = $_POST['destination'] ?? '';
                $vid = !empty($_POST['vehicle_id']) ? trim((string)$_POST['vehicle_id']) : null;
                $driver = $_POST['driver_name'] ?? '';
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, purpose=?, status=?, note=?, date_start=?, date_end=?, time_start=?, time_end=?, destination=?, vehicle_id=?, driver_name=? WHERE id=?");
                $stmt->bind_param("ssssssssssssi", $applicant_name, $applicant_unit, $purpose, $status, $note, $date_start, $date_end, $time_start, $time_end, $dest, $vid, $driver, $id);
            } else if ($type === 'Room') {
                $rid = !empty($_POST['room_id']) ? trim((string)$_POST['room_id']) : '';
                $part = (int)($_POST['participants'] ?? 0);
                $sn = $_POST['special_needs'] ?? '';
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, purpose=?, status=?, note=?, date_start=?, date_end=?, time_start=?, time_end=?, room_id=?, participants=?, special_needs=? WHERE id=?");
                $stmt->bind_param("ssssssssssisi", $applicant_name, $applicant_unit, $purpose, $status, $note, $date_start, $date_end, $time_start, $time_end, $rid, $part, $sn, $id);
            } else if ($type === 'Dormitory') {
                $did = !empty($_POST['dormitory_id']) ? trim((string)$_POST['dormitory_id']) : '';
                $occ = $_POST['occupant_name'] ?? '';
                $part = (int)($_POST['participants'] ?? 0);
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, purpose=?, status=?, note=?, date_start=?, date_end=?, time_start=?, time_end=?, dormitory_id=?, occupant_name=?, participants=? WHERE id=?");
                $stmt->bind_param("sssssssssssii", $applicant_name, $applicant_unit, $purpose, $status, $note, $date_start, $date_end, $time_start, $time_end, $did, $occ, $part, $id);
            } else if ($type === 'Zoom') {
                $zid = !empty($_POST['zoom_account_id']) ? trim($_POST['zoom_account_id']) : null;
                $part = (int)($_POST['participants'] ?? 0);
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, purpose=?, status=?, note=?, date_start=?, date_end=?, time_start=?, time_end=?, zoom_account_id=?, participants=? WHERE id=?");
                $stmt->bind_param("ssssssssssii", $applicant_name, $applicant_unit, $purpose, $status, $note, $date_start, $date_end, $time_start, $time_end, $zid, $part, $id);
            } else if ($type === 'Repair') {
                $loc = $_POST['location_detail'] ?? '';
                $iss = $_POST['issue_description'] ?? '';
                $repair_type = $_POST['repair_type'] ?? 'TIK';
                $tech = $_POST['technician_name'] ?? null;
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, repair_type=?, technician_name=?, status=?, note=?, incident_date=?, incident_time=?, location_detail=?, issue_description=? WHERE id=?");
                $stmt->bind_param("ssssssssssi", $applicant_name, $applicant_unit, $repair_type, $tech, $status, $note, $date_start, $time_start, $loc, $iss, $id);
            } else if ($type === 'Item') {
                $item = $_POST['item_name'] ?? '';
                $qty = (int)($_POST['item_quantity'] ?? 0);
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, purpose=?, status=?, note=?, loan_date=?, return_date=?, loan_time=?, return_time=?, item_name=?, item_quantity=? WHERE id=?");
                $stmt->bind_param("ssssssssssii", $applicant_name, $applicant_unit, $purpose, $status, $note, $date_start, $date_end, $time_start, $time_end, $item, $qty, $id);
            } else if ($type === 'Item2') {
                $items_json = $_POST['items_json'] ?? '[]';
                $stmt = $conn->prepare("UPDATE `$table` SET applicant_name=?, applicant_unit=?, purpose=?, status=?, note=?, items_json=? WHERE id=?");
                $stmt->bind_param("ssssssi", $applicant_name, $applicant_unit, $purpose, $status, $note, $items_json, $id);
            }

            if (!$stmt) {
                return ['ok' => false, 'error' => 'Tipe tidak valid.'];
            }
            $ok = $stmt->execute();
            $err = $stmt->error;
            $stmt->close();
            return ['ok' => $ok, 'error' => $err];
        });

        if ($updateResult['ok']) {
            if ($type === 'Item2') {
                $items_json = $_POST['items_json'] ?? '[]';
                $items = json_decode($items_json, true);
                if (is_array($items)) {
                    $conn->query("DELETE FROM item_request_details WHERE request_id = $id");
                    $stmtDet = $conn->prepare("INSERT INTO item_request_details (request_id, item_id, item_name, quantity) VALUES (?,?,?,?)");
                    foreach ($items as $itm) {
                        $iId   = (int)($itm['id'] ?? 0);
                        $iName = trim($itm['name'] ?? '');
                        $iQty  = max(1, (int)($itm['quantity'] ?? 1));
                        if ($iName !== '') {
                            $stmtDet->bind_param("iisi", $id, $iId, $iName, $iQty);
                            $stmtDet->execute();
                        }
                    }
                    $stmtDet->close();
                }
                if ($status === 'completed') {
                    deductItem2InventoryStock($conn, $id, $userId);
                }
            }
            jsonResponse(true, 'Data berhasil diubah.');
        } else {
            jsonResponse(false, 'Gagal mengubah data: ' . $updateResult['error']);
        }
        break;

    case 'superadmin_delete_request':
        if ($_SESSION['role'] !== 'superadmin' && $_SESSION['role'] !== 'super admin') {
            jsonResponse(false, 'Akses ditolak.');
        }
        $id = (int)($_POST['id'] ?? 0);
        $type = $_POST['type'] ?? '';
        $table = match($type) {
            'Vehicle'   => 'vehicle_requests',
            'Room'      => 'room_requests',
            'Dormitory' => 'dormitory_requests',
            'Zoom'      => 'zoom_requests',
            'Repair'    => 'repair_requests',
            'Item'      => 'item_loan_requests',
            'Item2'     => 'item_requests',
            default     => ''
        };
        if (!$id || !$table) jsonResponse(false, 'Parameter tidak lengkap.');

        $conn->autocommit(false);
        try {
            if ($type === 'Repair') {
                $conn->query("DELETE FROM repair_budgets WHERE repair_request_id = $id");
            }
            if ($type === 'Room') {
                $conn->query("DELETE FROM room_checklists WHERE request_id = $id");
            }
            if ($type === 'Item2') {
                $conn->query("DELETE FROM item_request_details WHERE request_id = $id");
            }
            $stmt = $conn->prepare("DELETE FROM `$table` WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
            $conn->commit();
            jsonResponse(true, 'Data berhasil dihapus.');
        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(false, 'Gagal menghapus: ' . $e->getMessage());
        } finally {
            $conn->autocommit(true);
        }
        break;

    default:
        jsonResponse(false, 'Aksi tidak dikenali.');
}
