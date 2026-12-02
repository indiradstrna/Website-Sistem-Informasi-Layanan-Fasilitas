<?php
/**
 * File: api/notifications.php
 * Berisi fungsi-fungsi notifikasi untuk pengajuan (WhatsApp & Telegram)
 */

/**
 * Parse string nama teknisi perbaikan (mendukung delimiter '; ' maupun koma lama,
 * termasuk nama bergelar yang mengandung koma seperti "Alfi Dwi Nugroho, A.Md").
 */
if (!function_exists('parseRepairTechnicianNames')) {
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
            'SARIPUDIN',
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
}

/**
 * Ambil data teknisi pelaksana yang ditugaskan pada pengajuan perbaikan beserta kontak WA/Telegram-nya.
 */
if (!function_exists('getAssignedRepairTechniciansData')) {
    function getAssignedRepairTechniciansData(mysqli $conn, int $repairId): array {
        $info = [
            'raw'               => '',
            'has_specific_tech' => false,
            'is_tanpa_teknisi'  => false,
            'names'             => [],
            'nips'              => [],
            'whatsapp_numbers'  => [],
            'telegram_ids'      => [],
        ];
        if ($repairId <= 0) {
            return $info;
        }

        $stmt = $conn->prepare("SELECT technician_name FROM repair_requests WHERE id = ? LIMIT 1");
        if (!$stmt) {
            return $info;
        }
        $stmt->bind_param("i", $repairId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $raw = trim((string)($row['technician_name'] ?? ''));
        $info['raw'] = $raw;
        if ($raw === '') {
            return $info;
        }
        if (strtoupper($raw) === 'TANPA_TEKNISI') {
            $info['is_tanpa_teknisi'] = true;
            return $info;
        }

        $parsedNames = parseRepairTechnicianNames($conn, $raw);
        if (empty($parsedNames)) {
            return $info;
        }

        $info['has_specific_tech'] = true;
        $info['names'] = $parsedNames;

        $stmtTech = $conn->prepare("
            SELECT e.nip_nik, e.full_name, u.whatsapp_number, u.telegram_chat_id
            FROM employees e
            LEFT JOIN users u ON u.employee_id = e.id
            WHERE UPPER(TRIM(e.full_name)) = UPPER(TRIM(?)) OR TRIM(e.nip_nik) = TRIM(?)
            ORDER BY (u.whatsapp_number IS NOT NULL AND u.whatsapp_number != '') DESC, u.id ASC
            LIMIT 1
        ");
        if ($stmtTech) {
            foreach ($parsedNames as $singleTech) {
                $stmtTech->bind_param("ss", $singleTech, $singleTech);
                $stmtTech->execute();
                if ($tRow = $stmtTech->get_result()->fetch_assoc()) {
                    if (!empty($tRow['nip_nik'])) {
                        $info['nips'][] = trim((string)$tRow['nip_nik']);
                    }
                    if (!empty($tRow['whatsapp_number'])) {
                        $info['whatsapp_numbers'][] = trim((string)$tRow['whatsapp_number']);
                    }
                    if (!empty($tRow['telegram_chat_id'])) {
                        $info['telegram_ids'][] = trim((string)$tRow['telegram_chat_id']);
                    }
                }
            }
            $stmtTech->close();
        }

        $info['nips']             = array_values(array_unique($info['nips']));
        $info['whatsapp_numbers'] = array_values(array_unique($info['whatsapp_numbers']));
        $info['telegram_ids']     = array_values(array_unique($info['telegram_ids']));
        return $info;
    }
}

/**
 * Cek apakah user pemanggil (berdasarkan NIP atau Nama Lengkap) termasuk teknisi yang dipilih pada Repair.
 */
if (!function_exists('isCallerAssignedRepairTechnician')) {
    function isCallerAssignedRepairTechnician(mysqli $conn, ?string $assignedTechRaw, string $callerNip, string $callerFullName): bool {
        $raw = trim((string)$assignedTechRaw);
        if ($raw === '' || strtoupper($raw) === 'TANPA_TEKNISI') {
            return false;
        }
        $parsed = parseRepairTechnicianNames($conn, $raw);
        if (empty($parsed)) {
            return false;
        }
        $cNip  = trim($callerNip);
        $cName = strtoupper(trim($callerFullName));

        foreach ($parsed as $pName) {
            if ($cName !== '' && strtoupper(trim($pName)) === $cName) {
                return true;
            }
            if ($cNip !== '' && $pName === $cNip) {
                return true;
            }
        }

        if ($cNip !== '') {
            $stmt = $conn->prepare("SELECT full_name FROM employees WHERE TRIM(nip_nik) = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $cNip);
                $stmt->execute();
                if ($r = $stmt->get_result()->fetch_assoc()) {
                    $empFull = strtoupper(trim((string)($r['full_name'] ?? '')));
                    foreach ($parsed as $pName) {
                        if ($empFull !== '' && strtoupper(trim($pName)) === $empFull) {
                            $stmt->close();
                            return true;
                        }
                    }
                }
                $stmt->close();
            }
        }
        return false;
    }
}

/**
 * Kirim notifikasi WA ke Approver berdasarkan status
 */
function notifyApprovers($conn, $newStatus, $type, $id, $msg, string $actorName = '') {
    if (!function_exists('sendWhatsAppFonnte')) return;

    $waMsg = str_replace(['<b>','</b>','<i>','</i>'], ['*','*','_','_'], $msg);
    $waMsg = strip_tags($waMsg);
    
    $tgMsg = $msg; // Telegram uses HTML

    $typeCodes = [
        'Vehicle' => 'VEH',
        'Room'    => 'ROM',
        'Dormitory'=> 'DRM',
        'Zoom'    => 'ZOM',
        'Repair'  => 'REP',
        'Item'    => 'ITM',
        'Item2'   => 'BRG'
    ];
    $code = $typeCodes[$type] ?? 'REQ';
    $approvableStatuses = ['pending', 'waiting_manager_unit', 'verified', 'waiting_manager_fmd', 'waiting_manager_fad', 'waiting_ppk', 'waiting_bod', 'approved_waiting_fund', 'approved', 'ready_for_user', 'in-progress'];
    
    if (in_array($newStatus, $approvableStatuses)) {
        if ($newStatus === 'waiting_manager_unit' || ($newStatus === 'pending' && $type === 'Item2')) {
            $promptWa = "\n*Untuk menyetujui pengajuan ini (Manajer Departemen), balas:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<b>Untuk menyetujui pengajuan ini (Manajer Departemen), balas:</b>\nSETUJU {$code}-{$id}";
        } else if ($newStatus === 'verified' && $type === 'Item2') {
            $promptWa = "\n_Silakan PIC Gudang memeriksa daftar barang melalui Web SILATAS untuk diteruskan ke Manager FMD:_\nhttps://silatas.biotrop.org/\n\n*Atau balas pesan ini untuk meneruskan ke Manager FMD:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<i>Silakan PIC Gudang memeriksa daftar barang melalui Web SILATAS untuk diteruskan ke Manager FMD:</i>\nhttps://silatas.biotrop.org/\n\n<b>Atau balas pesan ini untuk meneruskan ke Manager FMD:</b>\nSETUJU {$code}-{$id}";
        } else if ($newStatus === 'pending') {
            if ($type === 'Repair') {
                $promptWa = "\n_Catatan: Pengajuan Perbaikan (Repair) berstatus Pending tidak dapat diproses 'SETUJU' via WhatsApp karena harus memilih Opsi Perbaikan & Teknisi Pelaksana melalui Dashboard Web SILATAS._";
                $promptTg = "\n<i>Catatan: Pengajuan Perbaikan (Repair) berstatus Pending tidak dapat diproses 'SETUJU' via Telegram karena harus memilih Opsi Perbaikan & Teknisi Pelaksana melalui Dashboard Web SILATAS.</i>";
            } else {
                $promptWa = "\n*Untuk meneruskan ke Manager FMD, balas:*\nSETUJU {$code}-{$id}";
                $promptTg = "\n<b>Untuk meneruskan ke Manager FMD, balas:</b>\nSETUJU {$code}-{$id}";
            }
        } else if ($newStatus === 'waiting_manager_fmd') {
            $promptWa = "\n*Untuk menyetujui pengajuan ini (Manager FMD), balas:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<b>Untuk menyetujui pengajuan ini (Manager FMD), balas:</b>\nSETUJU {$code}-{$id}";
        } else if ($newStatus === 'waiting_manager_fad') {
            $promptWa = "\n*Untuk menyetujui pengajuan ini (Manager FAD), balas:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<b>Untuk menyetujui pengajuan ini (Manager FAD), balas:</b>\nSETUJU {$code}-{$id}";
        } else if ($newStatus === 'waiting_ppk') {
            $promptWa = "\n*Untuk menyetujui pengajuan ini (PPK), balas:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<b>Untuk menyetujui pengajuan ini (PPK), balas:</b>\nSETUJU {$code}-{$id}";
        } else if ($newStatus === 'waiting_bod') {
            $promptWa = "\n*Untuk menyetujui pengajuan ini (BOD), balas:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<b>Untuk menyetujui pengajuan ini (BOD), balas:</b>\nSETUJU {$code}-{$id}";
        } else if ($newStatus === 'approved') {
            if ($type === 'Item2') {
                $promptWa = "\n_Pengajuan disetujui Manager FMD. Silakan PIC Gudang menyiapkan barang dan mengubah status menjadi READY FOR USER di Web SILATAS:_\nhttps://silatas.biotrop.org/";
                $promptTg = "\n<i>Pengajuan disetujui Manager FMD. Silakan PIC Gudang menyiapkan barang dan mengubah status menjadi READY FOR USER di Web SILATAS:</i>\nhttps://silatas.biotrop.org/";
            } else if ($type === 'Repair') {
                $promptWa = "\n_Pengajuan Perbaikan telah disetujui. Silakan Teknisi Pelaksana memulai pengerjaan (In-Progress) melalui Web SILATAS:_\nhttps://silatas.biotrop.org/\n\n*Atau balas pesan ini untuk memulai pengerjaan:*\nSETUJU {$code}-{$id}";
                $promptTg = "\n<i>Pengajuan Perbaikan telah disetujui. Silakan Teknisi Pelaksana memulai pengerjaan (In-Progress) melalui Web SILATAS:</i>\nhttps://silatas.biotrop.org/\n\n<b>Atau balas pesan ini untuk memulai pengerjaan:</b>\nSETUJU {$code}-{$id}";
            } else if ($type === 'Vehicle') {
                $promptWa = "\n_Pengajuan kendaraan disetujui Manager FMD. Silakan PIC memproses pengecekan kesiapan dan mengubah status menjadi READY FOR USER melalui Web:_\nhttps://silatas.biotrop.org/\n\n*Atau balas pesan ini dengan format:*\nSIAP {$code}-{$id}";
                $promptTg = "\n<i>Pengajuan kendaraan disetujui Manager FMD. Silakan PIC memproses pengecekan kesiapan dan mengubah status menjadi READY FOR USER melalui Web:</i>\nhttps://silatas.biotrop.org/\n\n<b>Atau balas WhatsApp dengan format:</b>\nSIAP {$code}-{$id}";
            } else {
                $promptWa = "\nuntuk memproses pengecekan kesiapan dan mengubah status menjadi \"READY FOR USER\", silakan proses melalui Web: https://silatas.biotrop.org/";
                $promptTg = "\nuntuk memproses pengecekan kesiapan dan mengubah status menjadi \"READY FOR USER\", silakan proses melalui Web: https://silatas.biotrop.org/";
            }
        } else if ($newStatus === 'in-progress' && $type === 'Repair') {
            $promptWa = "\n_Pengerjaan perbaikan sedang berlangsung (In-Progress). Jika perbaikan telah tuntas, balas pesan ini dengan format:_\n*SELESAI {$code}-{$id}*";
            $promptTg = "\n<i>Pengerjaan perbaikan sedang berlangsung (In-Progress). Jika perbaikan telah tuntas, balas pesan ini dengan format:</i>\n<b>SELESAI {$code}-{$id}</b>";
        } else {
            $promptWa = "\n*Untuk memproses pengajuan ini, balas:*\nSETUJU {$code}-{$id}";
            $promptTg = "\n<b>Untuk memproses pengajuan ini, balas:</b>\nSETUJU {$code}-{$id}";
        }

        if ($newStatus === 'pending' && $type === 'Vehicle') {
            $waMsg .= "\n\n---\n*PILIHAN KENDARAAN:*\n0. Tanpa Kendaraan\n";
            $tgMsg .= "\n\n---\n<b>PILIHAN KENDARAAN:</b>\n0. Tanpa Kendaraan\n";
            $resV = $conn->query("SELECT id, name FROM master_vehicles ORDER BY id ASC");
            if ($resV) {
                $vCount = 0;
                while($row = $resV->fetch_assoc()) {
                    $waMsg .= chr(65 + $vCount) . ". " . $row['name'] . "\n";
                    $tgMsg .= chr(65 + $vCount) . ". " . $row['name'] . "\n";
                    $vCount++;
                }
            }
            
            $waMsg .= "\n*PILIHAN SUPIR:*\n0. Tanpa Supir\n";
            $tgMsg .= "\n<b>PILIHAN SUPIR:</b>\n0. Tanpa Supir\n";
            $resD = $conn->query("SELECT id, full_name FROM employees WHERE position LIKE '%driver%' OR position LIKE '%pengemudi%' ORDER BY full_name ASC");
            if ($resD) {
                $dCount = 1;
                while($row = $resD->fetch_assoc()) {
                    $waMsg .= $dCount . ". " . $row['full_name'] . "\n";
                    $tgMsg .= $dCount . ". " . $row['full_name'] . "\n";
                    $dCount++;
                }
            }
            $waMsg .= $promptWa . " A1\n_(Ganti A & 1 sesuai pilihan)_";
            $tgMsg .= $promptTg . " A1\n<i>(Ganti A & 1 sesuai pilihan)</i>";
        } else if ($newStatus === 'pending' && $type === 'Room') {
            $waMsg .= "\n\n---\n*PILIHAN RUANGAN:*\n";
            $tgMsg .= "\n\n---\n<b>PILIHAN RUANGAN:</b>\n";
            $resR = $conn->query("SELECT id, name FROM master_rooms ORDER BY id ASC");
            if ($resR) {
                $rCount = 0;
                while($row = $resR->fetch_assoc()) {
                    $waMsg .= chr(65 + $rCount) . ". " . $row['name'] . "\n";
                    $tgMsg .= chr(65 + $rCount) . ". " . $row['name'] . "\n";
                    $rCount++;
                }
            }
            $waMsg .= $promptWa . " A\n_(Ganti A sesuai pilihan)_";
            $tgMsg .= $promptTg . " A\n<i>(Ganti A sesuai pilihan)</i>";
        } else if ($newStatus === 'pending' && $type === 'Dormitory') {
            $waMsg .= "\n\n---\n*PILIHAN DORMITORY:*\n";
            $tgMsg .= "\n\n---\n<b>PILIHAN DORMITORY:</b>\n";
            $resR = $conn->query("SELECT id, name FROM master_dormitories ORDER BY id ASC");
            if ($resR) {
                $rCount = 0;
                while($row = $resR->fetch_assoc()) {
                    $waMsg .= chr(65 + $rCount) . ". " . $row['name'] . "\n";
                    $tgMsg .= chr(65 + $rCount) . ". " . $row['name'] . "\n";
                    $rCount++;
                }
            }
            $waMsg .= $promptWa . " A\n_(Ganti A sesuai pilihan)_";
            $tgMsg .= $promptTg . " A\n<i>(Ganti A sesuai pilihan)</i>";
        } else {
            $waMsg .= "\n\n---" . $promptWa;
            $tgMsg .= "\n\n---" . $promptTg;
        }
    }
    
    $targetNumbers = [];
    $targetTelegramIds = [];
    $picMap = [
        'Vehicle'   => ['198605082025211053'], // Alfi
        'Item'      => ['198902222025211044', '198605082025211053'], // Indra & Alfi
        'Item2'     => ['198902222025211044', '198605082025211053'], // Indra & Alfi
        'Zoom'      => ['198902222025211044'], // Indra
        'Room'      => ['199008092025212052', '16268300055'], // Lastiah, Dhany
        'Dormitory' => ['199008092025212052', '16268300055'], // Lastiah, Dhany
        'Repair'    => ['198605082025211053', '197212162014091003', '198902222025211044', '16268000027'] // Alfi, Agus Sujadi, Indra, Saripudin
    ];

    // Target PIC untuk tipe umum, tahap PIC Item2, atau Teknisi Terpilih khusus Repair
    $shouldNotifyPIC = false;
    if ($type === 'Item2') {
        if (in_array($newStatus, ['verified', 'approved', 'ready_for_user'])) {
            $shouldNotifyPIC = true;
        }
    } elseif ($type === 'Repair') {
        if ($newStatus === 'pending') {
            // Tahap awal (belum ada teknisi dipilih): infokan ke seluruh PIC Perbaikan untuk pilih opsi & teknisi di Web
            $shouldNotifyPIC = true;
        } elseif (in_array($newStatus, ['approved', 'in-progress', 'completed', 'rejected', 'canceled', 'cancelled'], true) && empty($_POST['skip_tech_notif'])) {
            // Jika sudah ada teknisi yang dipilih, kirim update status HANYA ke teknisi yang dipilih tersebut
            $techData = getAssignedRepairTechniciansData($conn, (int)$id);
            if ($techData['has_specific_tech']) {
                // Jangan kirim ke teknisi jika teknisi itu sendiri yang baru saja mengubah status (misal menandai selesai)
                $actorUpper = strtoupper(trim($actorName));
                foreach ($techData['names'] as $idxName) {
                    if ($actorUpper !== '' && strtoupper(trim($idxName)) === $actorUpper) {
                        continue;
                    }
                    $stmtSingle = $conn->prepare("
                        SELECT u.whatsapp_number, u.telegram_chat_id
                        FROM employees e
                        INNER JOIN users u ON u.employee_id = e.id
                        WHERE UPPER(TRIM(e.full_name)) = UPPER(TRIM(?)) OR TRIM(e.nip_nik) = TRIM(?)
                        ORDER BY (u.whatsapp_number IS NOT NULL AND u.whatsapp_number != '') DESC, u.id ASC
                        LIMIT 1
                    ");
                    if ($stmtSingle) {
                        $stmtSingle->bind_param("ss", $idxName, $idxName);
                        $stmtSingle->execute();
                        if ($sRow = $stmtSingle->get_result()->fetch_assoc()) {
                            if (!empty($sRow['whatsapp_number'])) $targetNumbers[] = $sRow['whatsapp_number'];
                            if (!empty($sRow['telegram_chat_id'])) $targetTelegramIds[] = $sRow['telegram_chat_id'];
                        }
                        $stmtSingle->close();
                    }
                }
            } elseif (!$techData['is_tanpa_teknisi'] && $newStatus === 'approved') {
                // Fallback hanya jika belum ada teknisi sama sekali saat approved
                $shouldNotifyPIC = true;
            }
        }
    } else {
        if ($newStatus === 'pending' || $newStatus === 'approved') {
            $shouldNotifyPIC = true;
        }
    }

    if ($shouldNotifyPIC && isset($picMap[$type])) {
        $usernames = $picMap[$type];
        $placeholders = implode(',', array_fill(0, count($usernames), '?'));
        $stmt = $conn->prepare("SELECT u.whatsapp_number, u.telegram_chat_id FROM users u INNER JOIN employees e ON u.employee_id = e.id WHERE e.nip_nik IN ($placeholders)");
        if ($stmt) {
            $types = str_repeat('s', count($usernames));
            $stmt->bind_param($types, ...$usernames);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                if (!empty($row['whatsapp_number'])) $targetNumbers[] = $row['whatsapp_number'];
                if (!empty($row['telegram_chat_id'])) $targetTelegramIds[] = $row['telegram_chat_id'];
            }
            $stmt->close();
        }
    }

    // Target Manajer Departemen untuk Item2 (tahap waiting_manager_unit / pending)
    if ($type === 'Item2' && ($newStatus === 'waiting_manager_unit' || $newStatus === 'pending')) {
        $stmtUnit = $conn->prepare("SELECT applicant_unit FROM item_requests WHERE id = ?");
        if ($stmtUnit) {
            $stmtUnit->bind_param("i", $id);
            $stmtUnit->execute();
            $resUnit = $stmtUnit->get_result()->fetch_assoc();
            $stmtUnit->close();
            $unit = trim($resUnit['applicant_unit'] ?? '');
            if ($unit) {
                $cleanUnit = trim(str_ireplace(['divisi', 'bagian', 'unit'], '', $unit));
                if (strcasecmp($cleanUnit, 'hrd') === 0) $cleanUnit = 'hrad';

                $sqlMgr = "
                    SELECT u.whatsapp_number, u.telegram_chat_id 
                    FROM employees e 
                    INNER JOIN users u ON u.employee_id = e.id 
                    WHERE (
                        LOWER(e.department) = LOWER(?) 
                        OR LOWER(?) LIKE CONCAT('%', LOWER(e.department), '%')
                        OR LOWER(e.department) LIKE CONCAT('%', LOWER(?), '%')
                        OR LOWER(e.department) LIKE CONCAT('%', LOWER(?), '%')
                    )
                    AND (
                        LOWER(e.role_title) LIKE '%manajer%' 
                        OR LOWER(e.role_title) LIKE '%manager%' 
                        OR LOWER(e.role_title) LIKE '%direktur%'
                        OR LOWER(e.role_title) LIKE '%pejabat%'
                    )
                ";
                $stmtMgr = $conn->prepare($sqlMgr);
                if ($stmtMgr) {
                    $stmtMgr->bind_param("ssss", $unit, $unit, $cleanUnit, $unit);
                    $stmtMgr->execute();
                    $resMgr = $stmtMgr->get_result();
                    while ($rowM = $resMgr->fetch_assoc()) {
                        if (!empty($rowM['whatsapp_number'])) $targetNumbers[] = $rowM['whatsapp_number'];
                        if (!empty($rowM['telegram_chat_id'])) $targetTelegramIds[] = $rowM['telegram_chat_id'];
                    }
                    $stmtMgr->close();
                }
            }
        }
    }

    $roleMap = [
        'waiting_manager_fmd'   => 'managerFMD',
        'waiting_manager_fad'   => 'managerFAD',
        'waiting_ppk'           => 'ppk',
        'waiting_bod'           => 'bod',
        'approved_waiting_fund' => 'bendahara'
    ];
    $targetRole = $roleMap[$newStatus] ?? null;
    
    if ($targetRole) {
        $sql = "SELECT u.whatsapp_number, u.telegram_chat_id FROM users u LEFT JOIN employees e ON u.employee_id = e.id WHERE u.role = ?";
        if ($newStatus === 'waiting_manager_fmd') {
            $sql = "SELECT u.whatsapp_number, u.telegram_chat_id FROM users u LEFT JOIN employees e ON u.employee_id = e.id WHERE (u.role = ? OR e.nip_nik = '197707072025211067')";
        }
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $targetRole);
            $stmt->execute();
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) {
                if (!empty($row['whatsapp_number'])) $targetNumbers[] = $row['whatsapp_number'];
                if (!empty($row['telegram_chat_id'])) $targetTelegramIds[] = $row['telegram_chat_id'];
            }
            $stmt->close();
        }
    }

    $targetNumbers = array_values(array_unique(array_filter(array_map('trim', $targetNumbers))));
    if (!empty($targetNumbers) && function_exists('sendWhatsAppFonnte')) {
        $targets = implode(',', $targetNumbers);
        sendWhatsAppFonnte($waMsg, $targets, ['mode' => 'approver']);
    }

    $targetTelegramIds = array_values(array_unique(array_filter(array_map('trim', $targetTelegramIds))));
    if (!empty($targetTelegramIds) && function_exists('sendTelegramPHP')) {
        foreach ($targetTelegramIds as $tgId) {
            sendTelegramPHP($tgMsg, $tgId);
        }
    }
}

/**
 * Kirim notifikasi ke Admin Group saat ada pengajuan baru
 */
function notifyNewRequest($type, $id, $applicant, $unit, $purpose) {
    global $conn;
    if (!function_exists('sendTelegramPHP')) return;

    $emoji = [
        'Vehicle' => '🚗',
        'Room'    => '🏢',
        'Zoom'    => '📹',
        'Repair'  => '🛠️',
        'Item'    => '📦',
        'Item2'   => '📦'
    ][$type] ?? '🔔';
    
    $typeLabel = [
        'Vehicle' => 'KENDARAAN DINAS',
        'Room'    => 'RUANGAN',
        'Zoom'    => 'ZOOM MEETING',
        'Repair'  => 'PERBAIKAN',
        'Item'    => 'PEMINJAMAN BARANG',
        'Item2'   => 'PERMINTAAN BARANG'
    ][$type] ?? strtoupper($type);

    // Fetch details for better formatting
    $detailTxt = "";
    $table = [
        'Vehicle' => 'vehicle_requests',
        'Room'    => 'room_requests',
        'Dormitory'=> 'dormitory_requests',
        'Zoom'    => 'zoom_requests',
        'Repair'  => 'repair_requests',
        'Item'    => 'item_loan_requests',
        'Item2'   => 'item_requests'
    ][$type] ?? '';

    if ($table) {
        $res = $conn->query("SELECT * FROM `$table` WHERE id = $id");
        if ($res && $row = $res->fetch_assoc()) {
            $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
            $formatWaktu = function($dStart, $tStart, $dEnd, $tEnd) use ($days) {
                if (empty($dStart)) return '-';
                $tsStart = strtotime($dStart);
                $tsEnd = empty($dEnd) ? false : strtotime($dEnd);
                $hariStart = $tsStart ? $days[date('w', $tsStart)] . ', ' . date('d/m/Y', $tsStart) : '-';
                $hariEnd = $tsEnd ? $days[date('w', $tsEnd)] . ', ' . date('d/m/Y', $tsEnd) : '-';
                $jamStart = empty($tStart) ? '' : substr($tStart, 0, 5);
                $jamEnd = empty($tEnd) ? '' : substr($tEnd, 0, 5);
                
                if (empty($dEnd) || $dStart === $dEnd) {
                    if ($jamStart === '') return $hariStart;
                    if ($jamEnd === '') return "$hariStart ($jamStart)";
                    return "$hariStart ($jamStart - $jamEnd)";
                } else {
                    if ($jamStart === '') return "$hariStart s/d $hariEnd";
                    return "$hariStart $jamStart s/d $hariEnd $jamEnd";
                }
            };

            if ($type === 'Vehicle') {
                $vName = $row['vehicle_id'] ?? '-';
                if (!empty($row['vehicle_id'])) {
                    if ($row['vehicle_id'] === 'TANPA_KENDARAAN') {
                        $vName = 'Tanpa Kendaraan (Hanya Jasa Driver)';
                    } else {
                        $stmtV = $conn->prepare("SELECT name FROM master_vehicles WHERE id = ?");
                        $stmtV->bind_param("s", $row['vehicle_id']);
                        $stmtV->execute();
                        if ($resV = $stmtV->get_result()->fetch_assoc()) $vName = $resV['name'];
                        $stmtV->close();
                    }
                }
                $dName = $row['driver_name'] ?: '-';

                $detailTxt .= "<b>Nama Penumpang:</b> " . htmlspecialchars($row['passenger_name'] ?? '-') . "\n";
                $detailTxt .= "<b>Keberangkatan:</b> " . htmlspecialchars($row['departure'] ?? '-') . "\n";
                $detailTxt .= "<b>Tujuan:</b> " . htmlspecialchars($row['destination'] ?? '-') . "\n";
                $detailTxt .= "<b>Waktu:</b> " . $formatWaktu($row['date_start'] ?? '', $row['time_start'] ?? '', $row['date_end'] ?? '', $row['time_end'] ?? '') . "\n";
                $detailTxt .= "<b>Biaya Ditanggung:</b> " . htmlspecialchars($row['cost_bearer'] ?? '-') . "\n";
                if (!empty($row['vehicle_id'])) $detailTxt .= "<b>Kendaraan:</b> " . htmlspecialchars($vName) . "\n";
                if (!empty($row['driver_name'])) $detailTxt .= "<b>Supir:</b> " . htmlspecialchars($dName) . "\n";
            } elseif ($type === 'Room') {
                $rName = $row['room_id'] ?? '-';
                if (!empty($row['room_id'])) {
                    $stmtR = $conn->prepare("SELECT name FROM master_rooms WHERE id = ?");
                    $stmtR->bind_param("s", $row['room_id']);
                    $stmtR->execute();
                    if ($resR = $stmtR->get_result()->fetch_assoc()) $rName = $resR['name'];
                    $stmtR->close();
                }
                
                $detailTxt .= "<b>Ruangan:</b> " . htmlspecialchars($rName) . "\n";
                $detailTxt .= "<b>Waktu:</b> " . $formatWaktu($row['date_start'] ?? '', $row['time_start'] ?? '', $row['date_end'] ?? '', $row['time_end'] ?? '') . "\n";
                if (!empty($row['participants'])) $detailTxt .= "<b>Peserta:</b> " . htmlspecialchars($row['participants']) . " org\n";
                if (!empty($row['special_needs'])) $detailTxt .= "<b>Kebut. Khusus:</b> " . htmlspecialchars($row['special_needs']) . "\n";
            } elseif ($type === 'Dormitory') {
                $rName = $row['dormitory_id'] ?? '-';
                if (!empty($row['dormitory_id'])) {
                    $stmtR = $conn->prepare("SELECT name FROM master_dormitories WHERE id = ?");
                    $stmtR->bind_param("s", $row['dormitory_id']);
                    $stmtR->execute();
                    if ($resR = $stmtR->get_result()->fetch_assoc()) $rName = $resR['name'];
                    $stmtR->close();
                }
                $detailTxt .= "<b>Dormitory:</b> " . htmlspecialchars($rName) . "\n";
                $detailTxt .= "<b>Penghuni:</b> " . htmlspecialchars($row['occupant_name'] ?? '-') . "\n";
                $detailTxt .= "<b>Keperluan:</b> " . htmlspecialchars($row['purpose'] ?? '-') . "\n";
                $detailTxt .= "<b>Waktu:</b> " . $formatWaktu($row['date_start'] ?? '', $row['time_start'] ?? '', $row['date_end'] ?? '', $row['time_end'] ?? '') . "\n";
                if (!empty($row['participants'])) $detailTxt .= "<b>Peserta:</b> " . htmlspecialchars($row['participants']) . " org\n";
                if (!empty($row['special_needs'])) $detailTxt .= "<b>Kebut. Khusus:</b> " . htmlspecialchars($row['special_needs']) . "\n";
            } elseif ($type === 'Zoom') {
                $zName = $row['zoom_account_id'] ?? '-';
                if (!empty($row['zoom_account_id'])) {
                    $zoomMap = [
                        'zoom_01' => 'Zoom 1 (Kap. 300)',
                        'zoom_02' => 'Zoom 2 (Kap. 300)'
                    ];
                    $zName = $zoomMap[$row['zoom_account_id']] ?? $row['zoom_account_id'];
                }
                if (!empty($row['zoom_account_id'])) $detailTxt .= "<b>Akun Zoom:</b> " . htmlspecialchars($zName) . "\n";
                $detailTxt .= "<b>Waktu:</b> " . $formatWaktu($row['date_start'] ?? '', $row['time_start'] ?? '', $row['date_end'] ?? '', $row['time_end'] ?? '') . "\n";
                if (!empty($row['participants'])) $detailTxt .= "<b>Peserta:</b> " . htmlspecialchars($row['participants']) . " org\n";
                $kegVal = (!empty($row['purpose']) && $row['purpose'] !== '0') ? $row['purpose'] : ($row['request_type'] ?? '');
                if (!empty($row['request_type']) && $row['request_type'] !== $kegVal && $row['request_type'] !== '0') {
                    $detailTxt .= "<b>Permintaan Tambahan:</b> " . htmlspecialchars($row['request_type']) . "\n";
                }
                if (!empty($row['special_needs'])) $detailTxt .= "<b>Kebut. Khusus:</b> " . htmlspecialchars($row['special_needs']) . "\n";
            } elseif ($type === 'Repair') {
                if (!empty($row['repair_type'])) $detailTxt .= "<b>Jenis Perbaikan:</b> " . htmlspecialchars($row['repair_type']) . "\n";
                if (!empty($row['technician_name'])) $detailTxt .= "<b>Teknisi:</b> " . htmlspecialchars($row['technician_name']) . "\n";
                $detailTxt .= "<b>Lokasi:</b> " . htmlspecialchars($row['location_detail'] ?? '-') . "\n";
                $detailTxt .= "<b>Waktu Kejadian:</b> " . $formatWaktu($row['incident_date'] ?? '', $row['incident_time'] ?? '', '', '') . "\n";
                $detailTxt .= "<b>Masalah:</b> " . htmlspecialchars($row['issue_description'] ?? '-') . "\n";
                $detailTxt .= "<b>Prioritas:</b> " . strtoupper($row['priority'] ?? 'MEDIUM') . "\n";
            } elseif ($type === 'Item') {
                $detailTxt .= "<b>Barang:</b> " . htmlspecialchars($row['item_name'] ?? '-') . "\n";
                if (!empty($row['item_quantity'])) $detailTxt .= "<b>Jumlah:</b> " . htmlspecialchars($row['item_quantity']) . "\n";
                $detailTxt .= "<b>Keperluan:</b> " . htmlspecialchars($row['purpose'] ?? '-') . "\n";
                $detailTxt .= "<b>Waktu Pinjam:</b> " . $formatWaktu($row['loan_date'] ?? '', $row['loan_time'] ?? '', $row['return_date'] ?? '', $row['return_time'] ?? '') . "\n";
            } elseif ($type === 'Item2') {
                $items = json_decode($row['items_json'] ?? '[]', true);
                if (is_array($items) && count($items) > 0) {
                    $detailTxt .= "<b>Daftar Barang:</b>\n";
                    foreach ($items as $idx => $itm) {
                        $name = trim($itm['name'] ?? 'Unknown');
                        $qty = $itm['quantity'] ?? 1;
                        $detailTxt .= ($idx + 1) . ". " . htmlspecialchars($name) . " (" . $qty . "x)\n";
                    }
                }
            }
        }
    }

    $msg = "<b>$emoji PENGAJUAN BARU: " . $typeLabel . "</b>\n\n";
    $msg .= "<b>Pemohon:</b> " . htmlspecialchars($applicant) . "\n";
    $msg .= "<b>Unit:</b> " . htmlspecialchars($unit) . "\n";
    if ($type === 'Repair') {
        $msg .= "<b>Masalah:</b> " . htmlspecialchars($purpose) . "\n";
    } elseif ($type === 'Zoom' || $type === 'Room') {
        $keg = (!empty($purpose) && $purpose !== '0') ? $purpose : ($row['request_type'] ?? '-');
        $msg .= "<b>Nama Kegiatan:</b> " . htmlspecialchars($keg) . "\n";
    } else {
        $msg .= "<b>Keperluan:</b> " . htmlspecialchars($purpose) . "\n";
    }
    
    if ($detailTxt) {
        $msg .= $detailTxt;
    }

    $msg .= "\n<i>ID Pengajuan: #$id</i>\n";
    $msg .= "<i>Silakan cek dashboard FMD untuk tindak lanjut.</i>";

    // Kirim ke Group Admin (Telegram)
    sendTelegramPHP($msg);
    
    // Kirim ke Approver PIC / Manajer Unit (WhatsApp)
    if ($type === 'Item2') {
        $cleanAppUnit = strtolower(trim(str_ireplace(['divisi', 'bagian', 'unit', 'departemen', 'department'], '', $unit)));
        $isFmdUnit    = ($cleanAppUnit === 'fmd' || stripos($unit, 'fmd') !== false);
        $initStatus   = $isFmdUnit ? 'verified' : 'waiting_manager_unit';
    } else {
        $initStatus   = 'pending';
    }
    notifyApprovers($conn, $initStatus, $type, $id, $msg);
}

/**
 * Kirim notifikasi ke Telegram user jika status berubah
 */
function notifyStatusUpdate($conn, $table, $id, $newStatus, $noteInput, $actorName) {
    if (!function_exists('sendTelegramPHP')) return;

    // 1. Ambil info request & user_id
    $stmt = $conn->prepare("SELECT * FROM `$table` WHERE id = ?");
    if (!$stmt) return;
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $request = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($request) {
        // 2. Ambil kontak user
        $uId = $request['user_id'];
        $stmtU = $conn->prepare("SELECT telegram_chat_id, whatsapp_number, callmebot_apikey FROM users WHERE id = ?");
        $stmtU->bind_param("i", $uId);
        $stmtU->execute();
        $user = $stmtU->get_result()->fetch_assoc();
        $stmtU->close();

        $statusLabelMap = [
            'pending'             => '⌛ MENUNGGU VERIFIKASI',
            'waiting_manager_unit'=> '⌛ MENUNGGU APPROVAL MGR UNIT',
            'approved'            => ($table === 'item_requests')
                ? '✅ DISETUJUI MGR FMD (PENYIAPAN BARANG)'
                : (($table === 'repair_requests')
                    ? '✅ DISETUJUI (SIAP DIKERJAKAN)'
                    : '✅ DISETUJUI'),
            'rejected'            => '❌ DITOLAK',
            'canceled'            => '❌ DIBATALKAN',
            'cancelled'           => '❌ DIBATALKAN',
            'verified'            => ($table === 'item_requests') ? '🔍 DISETUJUI MGR UNIT (PROSES PIC GUDANG)' : '🔍 DIVERIFIKASI',
            'ready_for_user'      => ($table === 'item_requests')
                ? '📦 SIAP DIAMBIL DI GUDANG'
                : (($table === 'vehicle_requests')
                    ? '🚗 KENDARAAN SIAP DIGUNAKAN'
                    : '✅ SIAP DIGUNAKAN'),
            'completed'           => '🏁 SELESAI',
            'returned'            => '📦 DIKEMBALIKAN',
            'in-progress'         => '🛠️ SEDANG DIKERJAKAN',
            'waiting_manager_fmd' => '⌛ MENUNGGU APPROVAL MGR FMD',
            'waiting_manager_fad' => '⌛ MENUNGGU APPROVAL MGR FAD',
            'waiting_ppk'         => '⌛ MENUNGGU APPROVAL PPK',
            'waiting_bod'         => '⌛ MENUNGGU APPROVAL BOD',
        ];
        
        $statusLabel = $statusLabelMap[strtolower($newStatus)] ?? strtoupper(str_replace('_', ' ', $newStatus));

        $typeToLabel = [
            'vehicle_requests' => 'KENDARAAN',
            'room_requests'    => 'RUANGAN',
            'dormitory_requests' => 'DORMITORY',
            'zoom_requests'    => 'ZOOM',
            'repair_requests'  => 'PERBAIKAN',
            'item_loan_requests' => 'PEMINJAMAN BARANG',
            'item_requests' => 'PERMINTAAN BARANG'
        ];
        $typeLabelUser = $typeToLabel[$table] ?? 'UMUM';

        $msg = "<b>📢 UPDATE PENGAJUAN (" . $typeLabelUser . ")</b>\n\n";
        $msg .= "Halo " . htmlspecialchars($request['applicant_name']) . ",\n";
        $msg .= "Status pengajuan Anda <b>#$id</b> telah diperbarui.\n\n";
        $msg .= "<b>Status Baru:</b> $statusLabel\n";
        if ($noteInput) {
            $msg .= "<b>Catatan Admin:</b> " . htmlspecialchars($noteInput) . "\n";
        }
        $msg .= "<b>Diproses Oleh:</b> " . htmlspecialchars($actorName) . "\n\n";
        
        if ($table === 'vehicle_requests' && $newStatus === 'approved') {
            $msg .= "🚗 <b>Pengajuan kendaraan telah disetujui Manager FMD.</b> Saat ini sedang disiapkan dan dicek kesiapan unitnya oleh PIC sebelum digunakan.\n\n";
        } else if ($table === 'repair_requests' && $newStatus === 'approved') {
            $msg .= "🛠️ <b>Pengajuan perbaikan telah disetujui</b> dan siap ditindaklanjuti oleh PIC/Teknisi ke tahap pengerjaan (In-Progress).\n\n";
        } else if ($newStatus === 'ready_for_user' || ($newStatus === 'approved' && !in_array($table, ['item_requests', 'vehicle_requests', 'repair_requests'], true))) {
            $typeCodes = [
                'vehicle_requests' => 'VEH',
                'room_requests'    => 'ROM',
                'dormitory_requests'=> 'DRM',
                'zoom_requests'    => 'ZOM',
                'repair_requests'  => 'REP',
                'item_loan_requests' => 'ITM',
                'item_requests' => 'BRG'
            ];
            $code = $typeCodes[$table] ?? 'REQ';
            
            if ($table === 'item_requests') {
                $msg .= "📦 <b>Mohon ambil dalam estimasi waktu 10-15 menit atau hubungi petugas gudang untuk ambil:</b>\n";
                $msg .= "1. Indra Septian 081212874982\n";
                $msg .= "2. Moh. Wahyu Noorramdhany 085693459088\n\n";
            } else if ($table === 'vehicle_requests') {
                $drvAssigned = trim((string)($request['driver_name'] ?? ''));
                $msg .= "🚗 <b>Kendaraan Anda sudah siap digunakan!</b>\n";
                if (hasAssignedVehicleDriver($drvAssigned)) {
                    $msg .= "<b>Driver:</b> " . htmlspecialchars($drvAssigned) . "\n";
                }
                $msg .= "\n";
            } else {
                $msg .= "<b>Permintaan Anda sudah siap digunakan.</b>\n\n";
            }
            
            $msg .= "<i>Untuk konfirmasi pengajuan selesai, balas pesan ini dengan format:</i>\n";
            $msg .= "<b>SELESAI $code-$id</b>\n\n";
        }
        
        $msg .= "<i>Silakan cek Dashboard SILATAS untuk detail:</i>\nhttps://silatas.biotrop.org/";

        // Kirim ke Telegram User (jika ada chat_id)
        if (!empty($user['telegram_chat_id'])) {
            sendTelegramPHP($msg, $user['telegram_chat_id']);
        }
        
        // Kirim ke WhatsApp User via Fonnte (jika ada)
        if (!empty($user['whatsapp_number']) && function_exists('sendWhatsAppFonnte')) {
            // Sesuaikan format HTML ke WA Markdown (*bold*, _italic_)
            $waMsg = str_replace(['<b>','</b>','<i>','</i>'], ['*','*','_','_'], $msg);
            // Hapus sisa tag HTML jika ada
            $waMsg = strip_tags($waMsg);
            sendWhatsAppFonnte($waMsg, $user['whatsapp_number'], ['mode' => 'user']);
        }
        
        // Kirim notifikasi WA ke Approver
        $tableToType = [
            'vehicle_requests' => 'Vehicle',
            'room_requests'    => 'Room',
            'dormitory_requests' => 'Dormitory',
            'zoom_requests'    => 'Zoom',
            'repair_requests'  => 'Repair',
            'item_loan_requests' => 'Item',
            'item_requests' => 'Item2'
        ];
        $type = $tableToType[$table] ?? 'Unknown';

        // Build detail text for Approver (Manager FMD dll)
        $detailTxt = "";
        $row = $request;
        if ($type === 'Vehicle') {
            $vName = $row['vehicle_id'] ?? '-';
            if (!empty($row['vehicle_id'])) {
                if ($row['vehicle_id'] === 'TANPA_KENDARAAN') {
                    $vName = 'Tanpa Kendaraan (Hanya Jasa Driver)';
                } else {
                    $stmtV = $conn->prepare("SELECT name FROM master_vehicles WHERE id = ?");
                    $stmtV->bind_param("s", $row['vehicle_id']);
                    $stmtV->execute();
                    if ($resV = $stmtV->get_result()->fetch_assoc()) $vName = $resV['name'];
                    $stmtV->close();
                }
            }
            $dName = $row['driver_name'] ?: '-';

            $detailTxt .= "<b>Nama Penumpang:</b> " . htmlspecialchars($row['passenger_name'] ?? '-') . "\n";
            $detailTxt .= "<b>Keberangkatan:</b> " . htmlspecialchars($row['departure'] ?? '-') . "\n";
            $detailTxt .= "<b>Tujuan:</b> " . htmlspecialchars($row['destination'] ?? '-') . "\n";
            $detailTxt .= "<b>Waktu:</b> " . ($row['date_start'] ?? '-') . " s/d " . ($row['date_end'] ?? '-') . " (Jam: " . substr($row['time_start'] ?? '', 0, 5) . ")\n";
            $detailTxt .= "<b>Biaya Ditanggung:</b> " . htmlspecialchars($row['cost_bearer'] ?? '-') . "\n";
            if (!empty($row['vehicle_id'])) $detailTxt .= "<b>Kendaraan:</b> " . htmlspecialchars($vName) . "\n";
            if (!empty($row['driver_name'])) $detailTxt .= "<b>Supir:</b> " . htmlspecialchars($dName) . "\n";
        } elseif ($type === 'Room') {
            $rName = $row['room_id'] ?? '-';
            if (!empty($row['room_id'])) {
                $stmtR = $conn->prepare("SELECT name FROM master_rooms WHERE id = ?");
                $stmtR->bind_param("s", $row['room_id']);
                $stmtR->execute();
                if ($resR = $stmtR->get_result()->fetch_assoc()) $rName = $resR['name'];
                $stmtR->close();
            }
            
            $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
            $tsStart = strtotime($row['date_start'] ?? '');
            $tsEnd = strtotime($row['date_end'] ?? '');
            $hariStart = $tsStart ? $days[date('w', $tsStart)] . ', ' . date('d/m/Y', $tsStart) : '-';
            $hariEnd = $tsEnd ? $days[date('w', $tsEnd)] . ', ' . date('d/m/Y', $tsEnd) : '-';
            $jamStart = substr($row['time_start'] ?? '', 0, 5);
            $jamEnd = substr($row['time_end'] ?? '', 0, 5);
            $waktu = ($hariStart === $hariEnd) ? "$hariStart ($jamStart - $jamEnd)" : "$hariStart $jamStart s/d $hariEnd $jamEnd";

            $detailTxt .= "<b>Ruangan:</b> " . htmlspecialchars($rName) . "\n";
            $detailTxt .= "<b>Nama Kegiatan:</b> " . htmlspecialchars($row['purpose'] ?? '-') . "\n";
            $detailTxt .= "<b>Waktu:</b> " . $waktu . "\n";
            if (!empty($row['participants'])) $detailTxt .= "<b>Peserta:</b> " . htmlspecialchars($row['participants']) . " org\n";
            if (!empty($row['special_needs'])) $detailTxt .= "<b>Kebut. Khusus:</b> " . htmlspecialchars($row['special_needs']) . "\n";
        } elseif ($type === 'Dormitory') {
            $rName = $row['dormitory_id'] ?? '-';
            if (!empty($row['dormitory_id'])) {
                $stmtR = $conn->prepare("SELECT name FROM master_dormitories WHERE id = ?");
                $stmtR->bind_param("s", $row['dormitory_id']);
                $stmtR->execute();
                if ($resR = $stmtR->get_result()->fetch_assoc()) $rName = $resR['name'];
                $stmtR->close();
            }
            $detailTxt .= "<b>Dormitory:</b> " . htmlspecialchars($rName) . "\n";
            $detailTxt .= "<b>Penghuni:</b> " . htmlspecialchars($row['occupant_name'] ?? '-') . "\n";
            $detailTxt .= "<b>Waktu:</b> " . ($row['date_start'] ?? '') . " " . substr($row['time_start'] ?? '', 0, 5) . " s/d " . ($row['date_end'] ?? '') . " " . substr($row['time_end'] ?? '', 0, 5) . "\n";
        } elseif ($type === 'Zoom') {
            $zName = $row['zoom_account_id'] ?? '-';
            if (!empty($row['zoom_account_id'])) {
                $zoomMap = [
                    'zoom_01' => 'Zoom 1 (Kap. 300)',
                    'zoom_02' => 'Zoom 2 (Kap. 300)'
                ];
                $zName = $zoomMap[$row['zoom_account_id']] ?? $row['zoom_account_id'];
            }
            if (!empty($row['zoom_account_id'])) $detailTxt .= "<b>Akun Zoom:</b> " . htmlspecialchars($zName) . "\n";
            $kegVal = (!empty($row['purpose']) && $row['purpose'] !== '0') ? $row['purpose'] : ($row['request_type'] ?? '');
            if (!empty($row['request_type']) && $row['request_type'] !== $kegVal && $row['request_type'] !== '0') {
                $detailTxt .= "<b>Permintaan Tambahan:</b> " . htmlspecialchars($row['request_type']) . "\n";
            }
            if (!empty($row['special_needs'])) $detailTxt .= "<b>Kebutuhan Khusus:</b> " . htmlspecialchars($row['special_needs']) . "\n";
            $detailTxt .= "<b>Waktu:</b> " . ($row['date_start'] ?? '') . " " . substr($row['time_start'] ?? '', 0, 5) . " s/d " . ($row['date_end'] ?? '') . " " . substr($row['time_end'] ?? '', 0, 5) . "\n";
        } elseif ($type === 'Repair') {
            if (!empty($row['repair_type'])) $detailTxt .= "<b>Jenis Perbaikan:</b> " . htmlspecialchars($row['repair_type']) . "\n";
            if (!empty($row['technician_name'])) $detailTxt .= "<b>Teknisi:</b> " . htmlspecialchars($row['technician_name']) . "\n";
            $detailTxt .= "<b>Lokasi:</b> " . htmlspecialchars($row['location_detail'] ?? '') . "\n";
            $detailTxt .= "<b>Prioritas:</b> " . strtoupper($row['priority'] ?? 'MEDIUM') . "\n";
        } elseif ($type === 'Item') {
            $detailTxt .= "<b>Barang:</b> " . htmlspecialchars($row['item_name'] ?? '') . "\n";
            $detailTxt .= "<b>Waktu:</b> " . ($row['loan_date'] ?? '') . " " . substr($row['loan_time'] ?? '', 0, 5) . " s/d " . ($row['return_date'] ?? '') . " " . substr($row['return_time'] ?? '', 0, 5) . "\n";
        } elseif ($type === 'Item2') {
            $items = json_decode($row['items_json'] ?? '[]', true);
            if (is_array($items) && count($items) > 0) {
                $detailTxt .= "<b>Daftar Barang:</b>\n";
                foreach ($items as $idx => $itm) {
                    $name = trim($itm['name'] ?? 'Unknown');
                    $qty = $itm['quantity'] ?? 1;
                    $detailTxt .= ($idx + 1) . ". " . htmlspecialchars($name) . " (" . $qty . "x)\n";
                }
            }
        }
        
        $msgApprover = "<b>📢 UPDATE PENGAJUAN (" . strtoupper($type) . ")</b>\n\n";
        $msgApprover .= "<b>ID:</b> #$id\n";
        $msgApprover .= "<b>Pemohon:</b> " . htmlspecialchars($row['applicant_name'] ?? '-') . "\n";
        $msgApprover .= "<b>Unit:</b> " . htmlspecialchars($row['applicant_unit'] ?? '-') . "\n";
        
        $purpose = (!empty($row['purpose']) && $row['purpose'] !== '0') ? $row['purpose'] : ($row['request_type'] ?? $row['issue_description'] ?? '-');
        if ($type === 'Repair') {
            $msgApprover .= "<b>Masalah:</b> " . htmlspecialchars($purpose) . "\n";
        } elseif ($type === 'Zoom' || $type === 'Room') {
            $msgApprover .= "<b>Nama Kegiatan:</b> " . htmlspecialchars($purpose) . "\n";
        } else {
            $msgApprover .= "<b>Keperluan:</b> " . htmlspecialchars($purpose) . "\n";
        }
        
        if ($detailTxt) {
            $msgApprover .= $detailTxt;
        }

        $msgApprover .= "\n<b>Status Baru:</b> $statusLabel oleh " . htmlspecialchars($actorName) . ".\n";
        
        if ($newStatus === 'approved') {
            $msgApprover .= "<b>Mohon cek Dashboard Admin:</b>";
        } else {
            $msgApprover .= "<i>Mohon cek Dashboard Admin untuk review/tindakan.</i>";
        }
        
        notifyApprovers($conn, $newStatus, $type, $id, $msgApprover, (string)$actorName);
    }
}

/**
 * Fungsi terpusat untuk memotong stok inventaris gudang (inv_items) & mencatat transaksi keluar (inv_transactions)
 * saat pengajuan Permintaan Barang (Item2 / item_requests) berstatus 'completed'.
 * Dilengkapi proteksi anti-double-deduction dan fallback pencocokan nama barang.
 */
function deductItem2InventoryStock($conn, int $id, int $actorUserId = 1): bool {
    if ($id <= 0) return false;
    if ($actorUserId <= 0) $actorUserId = 1;

    $refDoc = "REQ-ITM-" . str_pad((string)$id, 4, '0', STR_PAD_LEFT);

    // 1. Cek apakah pengajuan ini sudah pernah memotong stok sebelumnya (cegah pemotongan ganda)
    $stmtChk = $conn->prepare("SELECT id FROM inv_transactions WHERE reference_doc = ? LIMIT 1");
    if ($stmtChk) {
        $stmtChk->bind_param("s", $refDoc);
        $stmtChk->execute();
        $alreadyDeducted = $stmtChk->get_result()->num_rows > 0;
        $stmtChk->close();
        if ($alreadyDeducted) {
            return false;
        }
    }

    // 2. Ambil daftar barang dari item_requests
    $stmtReq = $conn->prepare("SELECT items_json, applicant_name, applicant_unit FROM item_requests WHERE id = ?");
    if (!$stmtReq) return false;
    $stmtReq->bind_param("i", $id);
    $stmtReq->execute();
    $rowItem = $stmtReq->get_result()->fetch_assoc();
    $stmtReq->close();

    if (!$rowItem) return false;

    $items = json_decode($rowItem['items_json'] ?? '[]', true);
    if (!is_array($items) || empty($items)) return false;

    $docDate  = date('Y-m-d');
    $bookDate = date('Y-m-d H:i:s');
    $notes    = "Otomatis dari Permintaan Barang #" . $id . " (" . ($rowItem['applicant_name'] ?? '-') . " - " . ($rowItem['applicant_unit'] ?? '-') . ")";

    // 3. Kelompokkan item berdasarkan location_id (UAKPB), resolusi itemId berdasarkan nama jika id kosong/0
    $groupedItems = [];
    foreach ($items as $itm) {
        $itemId   = (int)($itm['id'] ?? 0);
        $itemName = trim($itm['name'] ?? '');
        $qty      = (int)($itm['quantity'] ?? 0);
        if ($qty <= 0) continue;

        $locId = 0;
        $foundItem = false;

        if ($itemId > 0) {
            $stmtLoc = $conn->prepare("SELECT id, location_id FROM inv_items WHERE id = ? LIMIT 1");
            if ($stmtLoc) {
                $stmtLoc->bind_param("i", $itemId);
                $stmtLoc->execute();
                if ($rLoc = $stmtLoc->get_result()->fetch_assoc()) {
                    $itemId    = (int)$rLoc['id'];
                    $locId     = (int)$rLoc['location_id'];
                    $foundItem = true;
                }
                $stmtLoc->close();
            }
        }

        // Fallback: jika id=0 / tidak ditemukan, cari berdasarkan nama barang di inv_items
        if (!$foundItem && $itemName !== '') {
            $stmtByName = $conn->prepare("
                SELECT id, location_id 
                FROM inv_items 
                WHERE LOWER(TRIM(name)) = LOWER(?) 
                ORDER BY CASE WHEN stock > 0 THEN 0 ELSE 1 END ASC, id ASC 
                LIMIT 1
            ");
            if ($stmtByName) {
                $stmtByName->bind_param("s", $itemName);
                $stmtByName->execute();
                if ($rName = $stmtByName->get_result()->fetch_assoc()) {
                    $itemId    = (int)$rName['id'];
                    $locId     = (int)$rName['location_id'];
                    $foundItem = true;
                }
                $stmtByName->close();
            }
        }

        if ($foundItem && $itemId > 0) {
            if (!isset($groupedItems[$locId])) $groupedItems[$locId] = [];
            $groupedItems[$locId][] = ['id' => $itemId, 'qty' => $qty];
        }
    }

    if (empty($groupedItems)) return false;

    $stmtInsert = $conn->prepare("INSERT INTO inv_transactions (item_id, type, transaction_subtype, doc_number, doc_date, book_date, transaction_date, reference_doc, notes, quantity, unit_price, total_price, user_id) VALUES (?, 'out', 'Pemakaian', ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?)");
    $stmtUpdate = $conn->prepare("UPDATE inv_items SET stock = stock - ? WHERE id = ?");

    $year   = date('Y');
    $suffix = 'K';

    foreach ($groupedItems as $locId => $grpItems) {
        $prefix = 'INV-';
        if ($locId > 0) {
            $resLocCode = $conn->query("SELECT code FROM inv_locations WHERE id = " . (int)$locId);
            if ($resLocCode && $rowLocCode = $resLocCode->fetch_assoc()) {
                $prefix = $rowLocCode['code'];
            }
        }

        $likePattern = $prefix . $year . '%' . $suffix;
        $stmtDoc = $conn->prepare("SELECT doc_number FROM inv_transactions WHERE doc_number LIKE ? ORDER BY id DESC LIMIT 1");
        $resDocNum = null;
        if ($stmtDoc) {
            $stmtDoc->bind_param("s", $likePattern);
            $stmtDoc->execute();
            $resDocNum = $stmtDoc->get_result()->fetch_assoc();
            $stmtDoc->close();
        }

        $nextNum = 1;
        if ($resDocNum && preg_match('/' . $year . '(\d{5})' . $suffix . '$/', $resDocNum['doc_number'], $matches)) {
            $nextNum = (int)$matches[1] + 1;
        }
        $docNum = $prefix . $year . str_pad((string)$nextNum, 5, '0', STR_PAD_LEFT) . $suffix;

        foreach ($grpItems as $gItm) {
            $itemId = (int)$gItm['id'];
            $qty    = (int)$gItm['qty'];

            $unitPrice = 0.0;
            $resPrice = $conn->query("SELECT unit_price FROM inv_transactions WHERE item_id = $itemId AND type='in' ORDER BY id DESC LIMIT 1");
            if ($resPrice && $rowPrice = $resPrice->fetch_assoc()) {
                $unitPrice = (float)$rowPrice['unit_price'];
            }
            $totalPrice = $unitPrice * $qty;

            if ($stmtInsert) {
                $stmtInsert->bind_param("isssssiddi", $itemId, $docNum, $docDate, $bookDate, $refDoc, $notes, $qty, $unitPrice, $totalPrice, $actorUserId);
                $stmtInsert->execute();
            }
            if ($stmtUpdate) {
                $stmtUpdate->bind_param("ii", $qty, $itemId);
                $stmtUpdate->execute();
            }
        }
    }

    if ($stmtInsert) $stmtInsert->close();
    if ($stmtUpdate) $stmtUpdate->close();
    return true;
}

/**
 * Cek apakah nama driver valid (bukan kosong atau TANPA_SUPIR).
 */
function hasAssignedVehicleDriver(?string $driverName): bool {
    $d = strtoupper(trim((string)$driverName));
    return $d !== '' && $d !== 'TANPA_SUPIR';
}

/**
 * Cocokkan nama pegawai driver dengan driver_name pada vehicle_requests
 * (mendukung nama persis maupun format lama seperti "Nama (DRIVER)" / "Nama (Pengemudi)").
 */
function isVehicleDriverMatch(?string $assignedDriverName, string $employeeFullName): bool {
    if (!hasAssignedVehicleDriver($assignedDriverName)) {
        return false;
    }
    $assigned = strtoupper(trim((string)$assignedDriverName));
    $empName  = strtoupper(trim($employeeFullName));
    if ($empName === '') {
        return false;
    }
    $baseAssigned = trim((string)preg_replace('/\s*\([^)]*\)\s*$/', '', $assigned));
    return $assigned === $empName || $baseAssigned === $empName;
}

/**
 * Ambil data kendaraan, jadwal, dan kontak driver untuk notifikasi pengemudi.
 */
function fetchVehicleDriverNotificationData(mysqli $conn, int $id): ?array {
    $stmtDrv = $conn->prepare("
        SELECT v.vehicle_id, v.driver_name, v.applicant_name, v.passenger_name,
               DATE_FORMAT(v.date_start,'%d %b %Y') as ds, DATE_FORMAT(v.date_end,'%d %b %Y') as de,
               v.time_start, v.time_end, v.purpose, v.destination,
               u.whatsapp_number, u.telegram_chat_id
        FROM vehicle_requests v
        LEFT JOIN employees e ON (
            UPPER(TRIM(e.full_name)) = UPPER(TRIM(v.driver_name))
            OR UPPER(TRIM(v.driver_name)) LIKE CONCAT(UPPER(TRIM(e.full_name)), ' (%')
        )
        LEFT JOIN users u ON e.id = u.employee_id
        WHERE v.id = ?
        ORDER BY u.id ASC
        LIMIT 1
    ");
    if (!$stmtDrv) return null;
    $stmtDrv->bind_param("i", $id);
    $stmtDrv->execute();
    $drv = $stmtDrv->get_result()->fetch_assoc();
    $stmtDrv->close();

    if (!$drv || !hasAssignedVehicleDriver($drv['driver_name'] ?? '')) {
        return null;
    }

    $vName = 'Kendaraan Dinas';
    if (!empty($drv['vehicle_id'])) {
        if ($drv['vehicle_id'] === 'TANPA_KENDARAAN') {
            $vName = 'Tanpa Kendaraan (Hanya Jasa Driver)';
        } elseif ($drv['vehicle_id'] === 'PENDING_ASSIGNMENT') {
            $vName = '(Menunggu Plotting Kendaraan)';
        } else {
            $stmtV = $conn->prepare("SELECT name FROM master_vehicles WHERE id = ?");
            if ($stmtV) {
                $stmtV->bind_param("s", $drv['vehicle_id']);
                $stmtV->execute();
                if ($rv = $stmtV->get_result()->fetch_assoc()) $vName = $rv['name'];
                $stmtV->close();
            }
        }
    }

    $drv['vehicle_name_resolved'] = $vName;
    $drv['waktu_tanggal'] = ($drv['ds'] === $drv['de'] || empty($drv['de'])) ? $drv['ds'] : ($drv['ds'] . ' s/d ' . $drv['de']);
    $drv['waktu_jam']     = substr((string)$drv['time_start'], 0, 5) . ($drv['time_end'] ? ' - ' . substr((string)$drv['time_end'], 0, 5) : '');
    return $drv;
}

/**
 * Helper internal mengirim WA & Telegram ke driver.
 */
function dispatchVehicleDriverMessages(array $drv, string $waMsg, string $tgMsg): bool {
    $sent = false;
    if (!empty($drv['whatsapp_number']) && function_exists('sendWhatsAppFonnte')) {
        sendWhatsAppFonnte($waMsg, $drv['whatsapp_number'], ['mode' => 'user']);
        $sent = true;
    }
    if (!empty($drv['telegram_chat_id']) && function_exists('sendTelegramPHP')) {
        sendTelegramPHP($tgMsg, $drv['telegram_chat_id']);
        $sent = true;
    }
    return $sent;
}

/**
 * Chat #1 ke Driver saat PIC memilih driver & meneruskan pengajuan ke waiting_manager_fmd
 * (sebagai info ada tugas baru yang sedang menunggu persetujuan Manager FMD).
 */
function notifyAssignedDriverNewTaskPendingApproval(mysqli $conn, int $id, bool $waitingFmd = true): bool {
    $drv = fetchVehicleDriverNotificationData($conn, $id);
    if (!$drv) return false;

    $drvName      = $drv['driver_name'];
    $appName      = $drv['applicant_name'];
    $passName     = $drv['passenger_name'] ?: $appName;
    $vName        = $drv['vehicle_name_resolved'];
    $dest         = $drv['destination'] ?: '-';
    $purp         = $drv['purpose'] ?: '-';
    $waktuTanggal = $drv['waktu_tanggal'];
    $waktuJam     = $drv['waktu_jam'];

    $waitLineWa = $waitingFmd ? "Saat ini pengajuan masih *menunggu persetujuan Manager FMD*.\n" : "";
    $waitLineTg = $waitingFmd ? "Saat ini pengajuan masih <b>menunggu persetujuan Manager FMD</b>.\n" : "";

    $waMsg = "🚗 *INFO TUGAS BARU (DRIVER)*\n\n"
        . "Halo *$drvName*,\n"
        . "Anda telah dijadwalkan sebagai pengemudi untuk pengajuan kendaraan *VEH-$id*.\n"
        . $waitLineWa . "\n"
        . "*Pemohon:* $appName\n"
        . "*Penumpang:* $passName\n"
        . "*Kendaraan:* $vName\n"
        . "*Lokasi Tujuan:* $dest\n"
        . "*Tanggal:* $waktuTanggal\n"
        . "*Jam Berangkat:* $waktuJam\n"
        . "*Keperluan:* $purp\n\n"
        . "Mohon cek Dashboard SILATAS untuk detail jadwal lengkap.";

    $tgMsg = "🚗 <b>INFO TUGAS BARU (DRIVER)</b>\n\n"
        . "Halo <b>" . htmlspecialchars($drvName) . "</b>,\n"
        . "Anda telah dijadwalkan sebagai pengemudi untuk pengajuan kendaraan <b>VEH-$id</b>.\n"
        . $waitLineTg . "\n"
        . "<b>Pemohon:</b> " . htmlspecialchars($appName) . "\n"
        . "<b>Penumpang:</b> " . htmlspecialchars($passName) . "\n"
        . "<b>Kendaraan:</b> " . htmlspecialchars($vName) . "\n"
        . "<b>Lokasi Tujuan:</b> " . htmlspecialchars($dest) . "\n"
        . "<b>Tanggal:</b> " . htmlspecialchars($waktuTanggal) . "\n"
        . "<b>Jam Berangkat:</b> " . htmlspecialchars($waktuJam) . "\n"
        . "<b>Keperluan:</b> " . htmlspecialchars($purp) . "\n\n"
        . "Mohon cek Dashboard SILATAS untuk detail jadwal lengkap.";

    return dispatchVehicleDriverMessages($drv, $waMsg, $tgMsg);
}
