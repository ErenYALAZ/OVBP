<?php
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Departman Adını Al
$stmt = $pdo->prepare("SELECT department_name FROM departments WHERE id = ?");
$stmt->execute([$_SESSION['department_id']]);
$deptInfo = $stmt->fetch();
$deptName = $deptInfo ? $deptInfo['department_name'] : 'Unknown';
if (strcasecmp($deptName, 'Resepsiyon') === 0) {
    $deptName = 'İK Görevlisi';
}

$my_id = $_SESSION['user_id'];
$my_dept = $_SESSION['department_id'];

// Get user roles
$stmtUser = $pdo->prepare("SELECT email, phone, is_manager, is_ik, is_gm, is_reception, department_id FROM users WHERE id = ?");
$stmtUser->execute([$my_id]);
$user = $stmtUser->fetch();
$myEmail = $user['email'] ?? '';
$myPhone = $user['phone'] ?? '';
$my_roles = [
    'is_manager' => $user['is_manager'],
    'is_ik' => $user['is_ik'],
    'is_gm' => $user['is_gm'],
    'is_reception' => $user['is_reception']
];
$my_dept = $user['department_id'];
$is_admin = ($my_dept == 10);

// Fetch all department managers for form selection (Only for own department)
$stmtManagers = $pdo->prepare("SELECT u.id, u.full_name, d.department_name FROM users u JOIN departments d ON u.department_id = d.id WHERE u.is_manager = 1 AND u.department_id = ? ORDER BY u.full_name");
$stmtManagers->execute([$my_dept]);
$allManagers = $stmtManagers->fetchAll();

// Fetch Notifications
$stmtNotifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5");
$stmtNotifs->execute([$my_id]);
$notifications = $stmtNotifs->fetchAll();
$stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmtUnread->execute([$my_id]);
$unreadCount = $stmtUnread->fetchColumn();

// Fetch Admin Document Vault
$requestsWithDocs = [];
$allDocs = $pdo->query("SELECT request_id, doc_type, file_path FROM request_documents")->fetchAll(PDO::FETCH_GROUP);

// Fetch all approval comments to show in review modal
$allApprovalComments = [];
$stmtComments = $pdo->query("
    SELECT a.request_id, u.full_name as approver_name, a.stage, a.status, a.comment, a.created_at
    FROM approvals a
    JOIN users u ON a.approver_id = u.id
    WHERE a.comment IS NOT NULL AND a.comment != ''
    ORDER BY a.created_at ASC
");
foreach ($stmtComments as $row) {
    $allApprovalComments[$row['request_id']][] = [
        'name' => $row['approver_name'],
        'stage' => $row['stage'],
        'status' => $row['status'],
        'comment' => $row['comment'],
        'date' => date('d.m.Y H:i', strtotime($row['created_at']))
    ];
}
if (false /* GİZLENDİ: Şifrelendi / Kimse Göremeyecek */) {
    $requestsWithDocs = $pdo->query("SELECT tr.id as req_id, tr.destination, tr.purpose, tr.start_date, tr.end_date, u.full_name as user_name FROM travel_requests tr JOIN users u ON tr.user_id = u.id WHERE tr.status IN ('reception_bekliyor', 'onaylandi') ORDER BY tr.id DESC")->fetchAll();
}

$role_badge = $is_admin ? "Süper Yönetici" : "Çalışan";
if ($my_roles['is_manager'] && !$is_admin)
    $role_badge = "Departman Lideri";
if ($my_roles['is_ik'] && !$is_admin)
    $role_badge = "İK Müdürü";
if ($my_roles['is_reception'] && !$is_admin)
    $role_badge = "İK Çalışanı";

// Fetch requests
$conditions = [];
if ($is_admin) {
    $conditions[] = "1=1"; // Admin can see everything
} else {
    $conditions[] = "travel_requests.user_id = :my_id";

    global $pdo;
    $managed_depts = getManagedDepartments($my_id, $pdo);

    if (!empty($managed_depts)) {
        $dept_list = implode(',', $managed_depts);
        $conditions[] = "(users.department_id IN ($dept_list))";
    }
    if ($my_roles['is_ik']) {
        $conditions[] = "travel_requests.status IN ('manager_bekliyor', 'ik_bekliyor', 'gm_bekliyor', 'evrak_bekliyor', 'reception_bekliyor', 'reception_evrak_bekliyor', 'onaylandi', 'reddedildi')";
    }
    if ($my_roles['is_gm']) {
        $conditions[] = "travel_requests.status IN ('gm_bekliyor', 'evrak_bekliyor', 'reception_bekliyor', 'onaylandi', 'reddedildi')";
    }
    if ($my_roles['is_reception']) {
        $conditions[] = "travel_requests.status IN ('reception_bekliyor', 'reception_evrak_bekliyor', 'onaylandi', 'reddedildi')";
    }
}

$cond_str = implode(" OR ", $conditions);

$req_sql = "
    SELECT travel_requests.*, users.full_name, users.department_id 
    FROM travel_requests 
    JOIN users ON travel_requests.user_id = users.id 
    WHERE $cond_str 
    ORDER BY travel_requests.created_at DESC
";
$stmtReq = $pdo->prepare($req_sql);
if (!$is_admin) {
    $stmtReq->bindValue(':my_id', $my_id);
}
$stmtReq->execute();
$requests = $stmtReq->fetchAll();

$act_count = 0;
$comp_count = 0;
$rej_count = 0;
$tot_count = count($requests);
foreach ($requests as $r) {
    if ($r['status'] == 'reddedildi')
        $rej_count++;
    elseif ($r['status'] == 'onaylandi')
        $comp_count++;
    else
        $act_count++;
}

// Rejections tracker
$rejStmts = $pdo->query("SELECT request_id, stage FROM approvals WHERE status = 'reddedildi'");
$rejections = [];
foreach ($rejStmts as $row) {
    $rStage = 'manager_bekliyor';
    if ($row['stage'] == 'ik')
        $rStage = 'ik_bekliyor';
    if ($row['stage'] == 'gm')
        $rStage = 'gm_bekliyor';
    if ($row['stage'] == 'evrak' || $row['stage'] == 'reception')
        $rStage = 'reception_bekliyor';
    $rejections[$row['request_id']] = $rStage;
}

// Helper for timeline
$stages = ['manager_bekliyor', 'ik_bekliyor', 'gm_bekliyor', 'evrak_bekliyor', 'reception_bekliyor', 'reception_evrak_bekliyor', 'onaylandi'];

function getTimelineItem($currentStatus, $myStageStatus, $label, $reqId, $rejections)
{
    $stagesOrder = ['manager_bekliyor' => 0, 'ik_bekliyor' => 1, 'gm_bekliyor' => 2, 'evrak_bekliyor' => 3, 'reception_bekliyor' => 4, 'reception_evrak_bekliyor' => 5, 'onaylandi' => 6, 'reddedildi' => -1];
    $cIdx = $stagesOrder[$currentStatus] ?? -1;
    $mIdx = $stagesOrder[$myStageStatus];

    if ($currentStatus == 'reddedildi') {
        $rejStage = $rejections[$reqId] ?? 'manager_bekliyor';
        if ($rejStage === $myStageStatus) {
            return '<div class="tl-step locked"><div class="tl-label" style="color:var(--c-red)">' . $label . '</div><div class="tl-icon" style="background:#fecaca;color:#dc2626">❌</div></div>';
        }
        $rIdx = $stagesOrder[$rejStage] ?? 99;
        if ($mIdx < $rIdx) {
            return '<div class="tl-step active"><div class="tl-label">' . $label . '</div><div class="tl-icon check"><svg viewBox="0 0 24 24" class="svg-icon" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="width: 18px;"><polyline points="20 6 9 17 4 12"/></svg></div></div>';
        } else {
            return '<div class="tl-step locked"><div class="tl-label">' . $label . '</div><div class="tl-icon lock">🔒</div></div>';
        }
    }

    if ($cIdx > $mIdx) {
        // passed
        return '<div class="tl-step active"><div class="tl-label">' . $label . '</div><div class="tl-icon check"><svg viewBox="0 0 24 24" class="svg-icon" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="width: 18px;"><polyline points="20 6 9 17 4 12"/></svg></div></div>';
    } elseif ($cIdx == $mIdx) {
        // current
        return '<div class="tl-step current"><div class="tl-label">' . $label . '</div><div class="tl-icon wait">⏳</div></div>';
    } else {
        // locked
        return '<div class="tl-step locked"><div class="tl-label">' . $label . '</div><div class="tl-icon lock">🔒</div></div>';
    }
}
function getTimelineLine($currentStatus, $myStageStatus, $reqId, $rejections)
{
    $stagesOrder = ['manager_bekliyor' => 0, 'ik_bekliyor' => 1, 'gm_bekliyor' => 2, 'evrak_bekliyor' => 3, 'reception_bekliyor' => 4, 'onaylandi' => 5, 'reddedildi' => -1];
    $cIdx = $stagesOrder[$currentStatus] ?? -1;
    $mIdx = $stagesOrder[$myStageStatus];

    if ($currentStatus == 'reddedildi') {
        $rejStage = $rejections[$reqId] ?? 'manager_bekliyor';
        $rIdx = $stagesOrder[$rejStage] ?? 99;
        return ($mIdx < $rIdx) ? '<div class="tl-line active"></div>' : '<div class="tl-line"></div>';
    }

    return ($cIdx > $mIdx) ? '<div class="tl-line active"></div>' : '<div class="tl-line"></div>';
}

function canApprove($req, $roles, $my_dept, $is_admin)
{
    if ($is_admin)
        return true;
    if ($roles['is_gm'])
        return true; // GM can interfere anywhere

    $status = $req['status'];
    global $pdo;
    $managed_depts = getManagedDepartments($_SESSION['user_id'], $pdo);

    if ($status === 'manager_bekliyor' && (in_array($req['department_id'], $managed_depts) || $roles['is_ik']))
        return true;
    if ($status === 'ik_bekliyor' && ($roles['is_ik'] || $roles['is_gm']))
        return true;
    if ($status === 'gm_bekliyor' && $roles['is_gm'])
        return true;
    if ($status === 'reception_bekliyor' && ($roles['is_reception'] || $roles['is_gm']))
        return true;
    return false;
}

?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OVBP | Panel</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <style>
        /* MODAL STYLES BYPASS CACHE */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        @keyframes modalZoomIn {
            from {
                opacity: 0;
                transform: scale(0.95) translateY(20px);
            }

            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-container {
            background: var(--card-bg, #fff);
            border-radius: 24px;
            width: 100%;
            max-width: 510px;
            padding: 2.65rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);
            position: relative;
            max-height: 99vh;
            overflow-y: auto;
        }

        .modal-overlay.active .modal-container {
            animation: modalZoomIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-dark, #1e293b);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--text-muted, #64748b);
            cursor: pointer;
        }

        .action-grid {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-success {
            background: #22c55e;
            color: white;
            border: none;
            padding: 0.875rem;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            flex: 1;
            transition: 0.2s;
        }

        .btn-success:hover {
            background: #16a34a;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
            border: none;
            padding: 0.875rem;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            flex: 1;
            transition: 0.2s;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
            border: none;
            padding: 0.875rem;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            flex: 1;
            transition: 0.2s;
        }

        .btn-warning:hover {
            background: #d97706;
        }

        .req-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .req-actions {
            margin-top: 1rem;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary-color, #4f46e5);
            color: var(--primary-color, #4f46e5);
            padding: 0.5rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-outline:hover {
            background: var(--primary-color, #4f46e5);
            color: white;
        }

        .btn-evrak {
            background: linear-gradient(135deg, #a855f7, #6366f1);
            color: white;
            border: none;
            padding: 0.6rem 2rem;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 4px 6px -1px rgba(168, 85, 247, 0.3);
        }

        .btn-evrak:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(168, 85, 247, 0.4);
        }

        /* Premium Form Styles */
        .premium-input-wrap {
            position: relative;
            margin-bottom: 1.5rem;
            transition: transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .premium-input-wrap:hover {
            transform: translateY(-2px);
        }

        .premium-input-wrap .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            width: 22px;
            height: 22px;
            transition: all 0.3s ease;
        }

        .premium-input-wrap:focus-within .input-icon,
        .premium-input-wrap:hover .input-icon {
            color: var(--primary-color, #4f46e5);
            filter: drop-shadow(0 0 5px rgba(79, 70, 229, 0.4));
            transform: translateY(-50%) scale(1.1);
        }

        .premium-input-wrap .input-icon svg {
            width: 100%;
            height: 100%;
            fill: currentColor;
        }

        .premium-select,
        .premium-input {
            width: 100%;
            padding: 14px 14px 14px 45px;
            background: #ffffff;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-dark, #1e293b);
            font-size: 0.95rem;
            font-weight: 600;
            outline: none;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            appearance: none;
        }

        .premium-select:focus,
        .premium-input:focus {
            border-color: var(--primary-color, #4f46e5);
            background: #ffffff;
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.15);
            transform: scale(1.01);
        }

        .premium-select {
            cursor: pointer;
        }

        .premium-select-arrow {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: #94a3b8;
            pointer-events: none;
            transition: transform 0.3s;
        }

        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 0.5rem;
            transition: color 0.3s;
        }

        .modal-btn-glow {
            background: linear-gradient(135deg, var(--primary-color), #8b5cf6);
            border: none;
            color: white;
            padding: 1rem;
            border-radius: 12px;
            font-weight: 700;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
        }

        .modal-btn-glow:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(139, 92, 246, 0.5);
            background: linear-gradient(135deg, #4338ca, #7c3aed);
        }

        /* Document Grid Styles */
        .doc-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.8rem;
            margin-top: 0.5rem;
        }

        @media (max-width: 1200px) {
            .doc-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 800px) {
            .doc-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 540px) {
            .doc-grid {
                grid-template-columns: 1fr;
            }
        }

        .doc-item {
            background: #ffffff;
            border: 1.5px dashed var(--border-color);
            border-radius: 10px;
            padding: 1.25rem;
            transition: 0.3s;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 115px;
        }

        .doc-item:hover {
            border-color: var(--primary-color, #4f46e5);
            background: var(--dash-bg);
        }

        .doc-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            background: #fee2e2;
            color: #ef4444;
            border-radius: 6px;
            font-weight: 800;
            font-size: 0.8rem;
            margin-right: 0.5rem;
            flex-shrink: 0;
        }

        .doc-title {
            font-weight: 600;
            color: #334155;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            line-height: 1.25;
        }

        .file-input-wrapper {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .file-input-wrapper input[type="file"] {
            font-size: 0.72rem;
            color: #64748b;
            max-width: 100%;
        }

        .file-input-wrapper input[type="file"]::file-selector-button {
            padding: 0.35rem 0.7rem;
            border-radius: 6px;
            border: none;
            background: #e2e8f0;
            color: #475569;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            font-size: 0.74rem;
        }

        .file-input-wrapper input[type="file"]::file-selector-button:hover {
            background: #cbd5e1;
        }

        .modal-container.large {
            max-width: 1250px;
            padding: 1.25rem 1.5rem;
            width: 96vw;
            max-height: 98vh;
            height: 97vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .modal-container.review-large {
            max-width: 900px;
            width: 95%;
            max-height: 92vh;
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
        }

        .modal-container.review-large form {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            flex: 1;
        }

        .modal-container.review-large .review-content-scroll {
            overflow-y: auto;
            flex: 1;
            padding-right: 10px;
            margin-bottom: 1rem;
        }

        .doc-item.file-selected {
            background-color: #f0fdf4;
            border-color: #22c55e;
        }

        .doc-item.file-selected .doc-title {
            color: #166534;
        }

        .doc-item.file-selected .doc-num {
            background: #dcfce7;
            color: #16a34a;
        }

        .doc-item.file-selected .file-input-wrapper input[type="file"]::file-selector-button {
            background: #22c55e;
            color: white;
        }

        /* Dark mode overrides for modal specific styles */
        body.dark-mode .premium-input,
        body.dark-mode .premium-select {
            background: rgba(15, 23, 42, 0.6);
            border-color: #334155;
            color: #f8fafc;
            backdrop-filter: blur(4px);
        }

        body.dark-mode .premium-input:focus,
        body.dark-mode .premium-select:focus {
            background: #1e293b;
            border-color: #a855f7;
            box-shadow: 0 5px 20px rgba(168, 85, 247, 0.3);
        }

        body.dark-mode .doc-item {
            background: #0f172a;
            border-color: #334155;
        }

        body.dark-mode .doc-item:hover {
            background: #1e293b;
            border-color: var(--primary-color);
        }

        body.dark-mode .doc-item .doc-title {
            color: #f8fafc;
        }

        body.dark-mode .file-input-wrapper input[type="file"]::file-selector-button {
            background: #334155;
            color: #f8fafc;
        }

        body.dark-mode .doc-item.file-selected {
            background-color: rgba(34, 197, 94, 0.1);
            border-color: #22c55e;
        }

        body.dark-mode .doc-item.file-selected .doc-title {
            color: #4ade80;
        }

        body.dark-mode .doc-item.file-selected .file-input-wrapper input[type="file"]::file-selector-button {
            background: #22c55e;
            color: white;
        }

        /* Dark mode date picker icon fix */
        body.dark-mode .premium-input::-webkit-calendar-picker-indicator {
            filter: invert(1) brightness(1.2) sepia(1) saturate(2) hue-rotate(220deg);
            cursor: pointer;
            transition: all 0.3s ease;
            opacity: 0.8;
        }

        body.dark-mode .premium-input::-webkit-calendar-picker-indicator:hover {
            opacity: 1;
            transform: scale(1.1);
            filter: invert(1) brightness(1.5) sepia(1) saturate(3) hue-rotate(220deg);
        }

        /* Review Modal Doc Styles */
        .review-doc-item {
            background: #f8fafc;
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #334155;
            font-size: 0.85rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
        }

        .review-doc-item span {
            color: #64748b;
            font-size: 0.75rem;
            display: block;
            margin-bottom: 2px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .review-doc-link {
            background: #f1f5f9;
            padding: 8px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
            color: #475569;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
        }

        .review-doc-link:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
            color: #1e293b;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        body.dark-mode .review-doc-item {
            background: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }

        body.dark-mode .review-doc-item span {
            color: #94a3b8;
        }

        body.dark-mode .review-doc-link {
            background: #0f172a;
            border-color: #334155;
            color: #cbd5e1;
        }

        body.dark-mode .review-doc-link:hover {
            background: #1e293b;
            border-color: #475569;
            color: #f8fafc;
        }


        #darkModeToggle {
            background: var(--card-bg);
            color: var(--text-dark);
            border: 1px solid #cbd5e1;
            transition: 0.3s;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
        }

        body.dark-mode #darkModeToggle {
            border-color: #334155;
        }

        body.dark-mode #reviewDetails {
            background: #0f172a !important;
            color: #f8fafc !important;
            border: 1px solid #334155;
        }

        body.dark-mode #reviewDetails strong {
            color: #f8fafc !important;
        }

        /* Manager Card Picker */
        .manager-section-box {
            background: #ffffff;
            border: 2px solid var(--border-color);
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1.5rem;
            transition: border-color 0.3s;
        }

        .manager-section-box:focus-within {
            border-color: #a78bfa;
        }

        body.dark-mode .manager-section-box {
            background: rgba(15, 23, 42, 0.5);
            border-color: #334155;
        }

        .manager-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .manager-section-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 700;
            color: #475569;
        }

        body.dark-mode .manager-section-title {
            color: #94a3b8;
        }

        .manager-section-title svg {
            width: 16px;
            height: 16px;
            color: #8b5cf6;
        }

        .manager-select-counter {
            font-size: 0.75rem;
            font-weight: 700;
            background: #ede9fe;
            color: #7c3aed;
            padding: 0.25rem 0.65rem;
            border-radius: 20px;
            transition: all 0.3s;
        }

        .manager-select-counter.has-sel {
            background: #7c3aed;
            color: white;
        }

        body.dark-mode .manager-select-counter {
            background: #3b0764;
            color: #c4b5fd;
        }

        body.dark-mode .manager-select-counter.has-sel {
            background: #7c3aed;
            color: white;
        }

        .manager-card-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.6rem;
        }

        .manager-card {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: white;
            border: 2px solid var(--border-color);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            user-select: none;
            position: relative;
            overflow: hidden;
        }

        body.dark-mode .manager-card {
            background: #1e293b;
            border-color: #334155;
        }

        .manager-card:hover {
            border-color: #a78bfa;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.15);
        }

        body.dark-mode .manager-card:hover {
            border-color: #8b5cf6;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.25);
        }

        .manager-card input[type="checkbox"] {
            display: none;
        }

        .manager-card.selected {
            border-color: #8b5cf6;
            background: linear-gradient(135deg, #f5f3ff, #ede9fe);
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.2);
        }

        body.dark-mode .manager-card.selected {
            background: linear-gradient(135deg, #1e1b4b, #2e1065);
            border-color: #8b5cf6;
        }

        .manager-card-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            flex-shrink: 0;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 800;
            color: white;
            letter-spacing: 0.5px;
            transition: all 0.2s;
        }

        .manager-card.selected .manager-card-avatar {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            box-shadow: 0 3px 8px rgba(99, 102, 241, 0.4);
        }

        .manager-card-info {
            flex: 1;
            min-width: 0;
        }

        .manager-card-name {
            font-size: 0.85rem;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        body.dark-mode .manager-card-name {
            color: #f1f5f9;
        }

        .manager-card.selected .manager-card-name {
            color: #4f46e5;
        }

        body.dark-mode .manager-card.selected .manager-card-name {
            color: #a78bfa;
        }

        .manager-card-dept {
            font-size: 0.72rem;
            font-weight: 600;
            color: #94a3b8;
            margin-top: 2px;
        }

        .manager-card-check {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 2px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.2s;
            background: white;
        }

        body.dark-mode .manager-card-check {
            border-color: #475569;
            background: #0f172a;
        }

        .manager-card.selected .manager-card-check {
            background: #7c3aed;
            border-color: #7c3aed;
        }

        .manager-card-check svg {
            width: 12px;
            height: 12px;
            stroke: white;
            opacity: 0;
            transition: opacity 0.2s;
        }

        .manager-card.selected .manager-card-check svg {
            opacity: 1;
        }

        .manager-hint {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-top: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .manager-hint svg {
            width: 13px;
            height: 13px;
            flex-shrink: 0;
        }

        /* Notifications Styling */
        .notif-wrapper {
            position: relative;
        }

        .notif-bell {
            background: var(--card-bg);
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-dark);
            position: relative;
            transition: 0.2s;
        }

        body.dark-mode .notif-bell {
            border-color: #334155;
        }

        .notif-bell:hover {
            background: #f1f5f9;
        }

        body.dark-mode .notif-bell:hover {
            background: #1e293b;
        }

        .notif-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--c-red);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--dash-bg);
        }

        .notif-dropdown {
            position: absolute;
            top: 55px;
            right: 0;
            width: 320px;
            background: var(--card-bg);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            display: none;
            z-index: 100;
            padding: 1rem;
        }

        body.dark-mode .notif-dropdown {
            border-color: #334155;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
        }

        .notif-dropdown.show {
            display: block;
        }

        .notif-item {
            padding: 0.75rem 0;
            font-size: 0.85rem;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-dark);
            line-height: 1.4;
        }

        body.dark-mode .notif-item {
            border-bottom-color: #334155;
        }

        .notif-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .notif-item.unread {
            font-weight: 700;
            color: var(--primary-color);
        }

        /* Specific responsive overrides to override page inline styles */
        @media (max-width: 768px) {
            .manager-card-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 480px) {
            .notif-dropdown {
                width: 280px;
                right: -20px;
            }
        }
    </style>
</head>

<body class="dashboard-body">

    <div class="dashboard-layout">

        <!-- LEFT SIDEBAR -->
        <aside class="sidebar">

            <!-- User Profile Card -->
            <div class="card user-card">
                <div class="user-avatar">
                    <img src="assets/avatar.png" alt="Avatar"
                        onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name']) ?>&background=random&color=fff&size=128';">
                    <span class="status-dot"></span>
                </div>
                <div class="user-info">
                    <h3><?= htmlspecialchars($_SESSION['full_name']) ?></h3>
                    <p><?= htmlspecialchars($_SESSION['email'] ?? '') ?></p>
                    <div class="badge-dept">
                        <!-- Shield Icon SVG -->
                        <svg viewBox="0 0 24 24">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                        </svg>
                        <?= htmlspecialchars($deptName) ?> - <?= $role_badge ?>
                    </div>
                </div>
            </div>

            <!-- Stats Grid -->
            <style>
                .stat-box {
                    cursor: pointer;
                    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                }

                .stat-box:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 8px 15px rgba(0, 0, 0, 0.05);
                }

                .stat-box.active-filter {
                    transform: translateY(-4px);
                    box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
                    border: 2px solid var(--primary-color, #4f46e5);
                }

                body.dark-mode .stat-box.active-filter {
                    box-shadow: 0 12px 25px rgba(0, 0, 0, 0.3);
                    border-color: #a855f7;
                }
            </style>
            <div class="stats-grid">
                <div class="stat-box" onclick="filterCards('active', this)" id="flt-active">
                    <div class="icon blue">
                        <svg viewBox="0 0 24 24">
                            <path
                                d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                        </svg>
                    </div>
                    <h2><?= $act_count ?></h2>
                    <p>AKTİF SÜREÇ</p>
                </div>
                <div class="stat-box" onclick="filterCards('completed', this)" id="flt-completed">
                    <div class="icon green">
                        <svg viewBox="0 0 24 24">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4L12 14.01l-3-3" />
                        </svg>
                    </div>
                    <h2><?= $comp_count ?></h2>
                    <p>TAMAMLANAN</p>
                </div>
                <div class="stat-box" onclick="filterCards('rejected', this)" id="flt-rejected">
                    <div class="icon red">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10" />
                            <path d="m15 9-6 6M9 9l6 6" />
                        </svg>
                    </div>
                    <h2><?= $rej_count ?></h2>
                    <p>REDDEDİLEN</p>
                </div>
                <div class="stat-box active-filter" onclick="filterCards('all', this)" id="flt-all">
                    <div class="icon purple">
                        <svg viewBox="0 0 24 24">
                            <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" />
                        </svg>
                    </div>
                    <h2><?= $tot_count ?></h2>
                    <p>TOPLAM</p>
                </div>
            </div>

            <!-- Contact Card -->
            <?php if ($my_roles['is_ik']): ?>
                <div class="card contact-card">
                    <div class="contact-header">
                        <div class="c-icon" style="padding: 0; background: transparent;">
                            <img src="assets/visa.png" alt="Visa Logo"
                                style="width: 54px; height: 54px; object-fit: contain; border-radius: 8px;">
                        </div>
                        <div class="c-title">
                            <p>VİZE DANIŞMANLIK ORTAĞI</p>
                            <h4>Vialser Danışmanlık</h4>
                        </div>
                    </div>
                    <hr class="divider">
                    <ul class="contact-list">
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
                                <circle cx="12" cy="7" r="4" />
                            </svg>
                            <span>Ali BODUR — Şirket Müdürü</span>
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                <polyline points="22,6 12,13 2,6" />
                            </svg>
                            <span>ali.vize@hotmail.com</span>
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path
                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                            </svg>
                            <span>0537 242 91 32</span>
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                                <circle cx="12" cy="10" r="3" />
                            </svg>
                            <span>Büyükdere Cad. Bentek İş Mrk. No:47 Kat:7 D:702 Mecidiyeköy – İstanbul</span>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>

            <a href="logout.php" class="btn-logout">Sistemden Çıkış Yap</a>
        </aside>

        <!-- RIGHT MAIN CONTENT -->
        <main class="main-content">
            <div class="content-header">
                <h2 class="section-title">Durum Panosu</h2>
                <div style="display:flex; gap:1rem; align-items: center;">
                    <?php if (false /* GİZLENDİ: Sistem Evrakları Butonu İptal */): ?>
                        <button class="btn-outline" style="border-color:#8b5cf6; color:#8b5cf6;"
                            onclick="openModal('adminDocsModal')">📂 Sistem Evrakları</button>
                    <?php endif; ?>

                    <!-- Notifications Dropdown -->
                    <div class="notif-wrapper" id="notifWrapper">
                        <div class="notif-bell" onclick="toggleNotif()">
                            🔔
                            <?php if ($unreadCount > 0): ?>
                                <span class="notif-badge" id="notifBadge"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="notif-dropdown" id="notifDropdown">
                            <h4
                                style="margin-bottom: 0.5rem; font-size: 0.9rem; color: var(--text-dark); border-bottom: 1px solid #e2e8f0; padding-bottom: 0.5rem;">
                                Bildirimler</h4>
                            <?php if (empty($notifications)): ?>
                                <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">Yeni bildirim
                                    yok.</p>
                            <?php else: ?>
                                <?php foreach ($notifications as $ntf): ?>
                                    <div class="notif-item <?= $ntf['is_read'] ? '' : 'unread' ?>">
                                        <?= htmlspecialchars($ntf['message']) ?>
                                        <div
                                            style="font-size:0.7rem; color:var(--text-muted); margin-top:4px; font-weight:normal;">
                                            <?= date('d.m.Y H:i', strtotime($ntf['created_at'])) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button id="darkModeToggle">🌙 Koyu Mod</button>
                    <button class="btn-new" onclick="openModal('newFormModal')">+ Yeni Form Oluştur</button>
                </div>
            </div>

            <?php if (empty($requests)): ?>
                <div class="req-card" style="text-align: center; color: var(--text-muted);">
                    <p>Bekleyen veya tamamlanan bir seyahat formunuz bulunmuyor.</p>
                </div>
            <?php else: ?>
                <?php foreach ($requests as $req): ?>
                    <div class="req-card filter-card" data-status="<?= htmlspecialchars($req['status']) ?>">
                        <div class="req-header">
                            <div class="req-info">
                                <p style="font-size: 0.8rem; font-weight: 600; color:var(--primary-color); margin-bottom: 5px;">
                                    TALEP NO: #<?= $req['id'] ?> | KİŞİ: <?= htmlspecialchars($req['full_name']) ?></p>
                                <h4><?= htmlspecialchars($req['destination']) ?> (<?= htmlspecialchars($req['purpose']) ?>)</h4>
                                <p>Tarih: <?= date('d.m.Y', strtotime($req['start_date'])) ?> -
                                    <?= date('d.m.Y', strtotime($req['end_date'])) ?></p>
                            </div>
                            <?php if ($req['status'] !== 'evrak_bekliyor' && $req['status'] !== 'reception_evrak_bekliyor' && canApprove($req, $my_roles, $my_dept, $is_admin) && ($is_admin || $req['user_id'] != $my_id)): ?>
                                <button class="btn-outline btn-incele" data-id="<?= $req['id'] ?>"
                                    data-dest="<?= htmlspecialchars($req['destination'], ENT_QUOTES) ?>"
                                    data-purpose="<?= htmlspecialchars($req['purpose'], ENT_QUOTES) ?>"
                                    data-extra="<?= htmlspecialchars($req['extra_request'] ?? '', ENT_QUOTES) ?>"
                                    data-start="<?= date('d.m.Y', strtotime($req['start_date'])) ?>"
                                    data-end="<?= date('d.m.Y', strtotime($req['end_date'])) ?>"
                                    data-name="<?= htmlspecialchars($req['full_name'], ENT_QUOTES) ?>"
                                    data-status="<?= htmlspecialchars($req['status'], ENT_QUOTES) ?>">İncele</button>
                            <?php endif; ?>
                            <?php if ($req['status'] === 'evrak_bekliyor' && $req['user_id'] == $my_id): ?>
                                <?php
                                $uploaded = [];
                                if (isset($allDocs[$req['id']])) {
                                    foreach ($allDocs[$req['id']] as $d) {
                                        $uploaded[] = $d['doc_type'];
                                    }
                                }
                                ?>
                                <button class="btn-evrak"
                                    onclick='openDocsModal(<?= $req['id'] ?>, <?= json_encode($uploaded) ?>)'>Evrak Yükle</button>
                            <?php endif; ?>
                            <?php if ($req['status'] === 'reception_evrak_bekliyor' && $my_roles['is_reception']): ?>
                                <button class="btn-evrak" style="background: linear-gradient(135deg, #10b981, #059669);"
                                    onclick="document.getElementById('rec_docs_req_id').value='<?= $req['id'] ?>'; openModal('receptionDocsModal');">İK
                                    Görevlisi Evrakları</button>
                            <?php endif; ?>
                        </div>

                        <div class="timeline">
                            <?= getTimelineItem($req['status'], 'manager_bekliyor', 'D. Müdürü', $req['id'], $rejections) ?>
                            <?= getTimelineLine($req['status'], 'manager_bekliyor', $req['id'], $rejections) ?>

                            <?= getTimelineItem($req['status'], 'ik_bekliyor', 'İK MÜDÜRÜ', $req['id'], $rejections) ?>
                            <?= getTimelineLine($req['status'], 'ik_bekliyor', $req['id'], $rejections) ?>

                            <?= getTimelineItem($req['status'], 'gm_bekliyor', 'GM', $req['id'], $rejections) ?>
                            <?= getTimelineLine($req['status'], 'gm_bekliyor', $req['id'], $rejections) ?>

                            <?= getTimelineItem($req['status'], 'evrak_bekliyor', 'EVRAK', $req['id'], $rejections) ?>
                            <?= getTimelineLine($req['status'], 'evrak_bekliyor', $req['id'], $rejections) ?>

                            <?= getTimelineItem($req['status'], 'reception_bekliyor', 'Evrak Kontrol', $req['id'], $rejections) ?>
                            <?= getTimelineLine($req['status'], 'reception_bekliyor', $req['id'], $rejections) ?>

                            <?= getTimelineItem($req['status'], 'reception_evrak_bekliyor', 'İKGörevlisi.Evrak', $req['id'], $rejections) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </main>
    </div>

    <!-- YENİ FORM MODAL -->
    <div class="modal-overlay" id="newFormModal">
        <div class="modal-container">
            <div class="modal-header">
                <h3 class="modal-title">Yeni Seyahat Talebi</h3>
                <button class="modal-close" onclick="closeModal('newFormModal')">&times;</button>
            </div>
            <form action="process_request.php" method="POST" onsubmit="return validateForm()">
                <input type="hidden" name="action" value="create_request">

                <label class="form-label">Başvuruyu Yapan Kişi</label>
                <div class="premium-input-wrap">
                    <div class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </div>
                    <input type="text" class="premium-input" value="<?= htmlspecialchars($_SESSION['full_name']) ?>"
                        readonly
                        style="background: #e2e8f0; color: #64748b; cursor: not-allowed; border-color: #cbd5e1;">
                </div>

                <label class="form-label">Gidilecek Yer (Ülke, Şehir)</label>
                <div class="premium-input-wrap">
                    <div class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="2" y1="12" x2="22" y2="12"></line>
                            <path
                                d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z">
                            </path>
                        </svg>
                    </div>
                    <select id="destination" name="destination" class="premium-select" required>
                        <option value="" disabled selected>Ülke Seçiniz...</option>
                        <option value="DE Almanya">DE Almanya</option>
                        <option value="GB İngiltere">GB İngiltere</option>
                        <option value="US A.B.D">US A.B.D</option>
                        <option value="RU Rusya">RU Rusya</option>
                    </select>
                    <svg class="premium-select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>

                <div style="display:flex; gap:1rem; margin-bottom: 1.5rem;">
                    <div style="flex:1;">
                        <label class="form-label">Başlangıç Tarihi</label>
                        <div class="premium-input-wrap" style="margin-bottom:0;">
                            <div class="input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </div>
                            <input type="date" id="start_date" name="start_date" class="premium-input" required>
                        </div>
                    </div>
                    <div style="flex:1;">
                        <label class="form-label">Bitiş Tarihi</label>
                        <div class="premium-input-wrap" style="margin-bottom:0;">
                            <div class="input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </div>
                            <input type="date" id="end_date" name="end_date" class="premium-input" required>
                        </div>
                    </div>
                </div>

                <label class="form-label">Görevlendirme Amacı</label>
                <div class="premium-input-wrap">
                    <div class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <circle cx="12" cy="12" r="6"></circle>
                            <circle cx="12" cy="12" r="2"></circle>
                        </svg>
                    </div>
                    <select id="purpose" name="purpose" class="premium-select" required>
                        <option value="" disabled selected>Amacı Seçiniz...</option>
                        <option value="Toplantı ve Görüşmeler">Toplantı ve Görüşmeler</option>
                        <option value="Eğitim ve Gelişim">Eğitim ve Gelişim</option>
                        <option value="Satış ve Pazarlama">Satış ve Pazarlama</option>
                        <option value="Denetim ve Kontrol">Denetim ve Kontrol</option>
                        <option value="Proje ve Operasyonel Faaliyetler">Proje ve Operasyonel Faaliyetler</option>
                        <option value="Fuar ve Organizasyonlar">Fuar ve Organizasyonlar</option>
                        <option value="Görevlendirme ve Geçici Çalışma">Görevlendirme ve Geçici Çalışma</option>
                    </select>
                    <svg class="premium-select-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </div>

                <label class="form-label">Açıklama</label>
                <div class="premium-input-wrap">
                    <div class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 20h9"></path>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                        </svg>
                    </div>
                    <textarea name="extra_request" class="premium-input" maxlength="256"
                        placeholder="Örn: Erken giriş talebi, vejetaryen yemek vb." required
                        oninvalid="this.setCustomValidity('Lütfen ekstra talebinizi belirtiniz, hiçbir talebiniz yoksa \'Yok\' yazabilirsiniz.')"
                        oninput="this.setCustomValidity('')"
                        style="height: 100px; padding-top: 15px; resize: none;"></textarea>
                </div>

                <?php if ($my_roles['is_manager']): ?>
                    <!-- Liderin kendi formu, otomatik onaylanacak -->
                    <div class="premium-alert premium-alert-info"
                        style="margin-top:20px; margin-bottom: 15px; border-radius:12px; background: rgba(99, 102, 241, 0.08); border: 1px solid rgba(99, 102, 241, 0.2); padding: 16px; display: flex; align-items: flex-start; gap: 14px;">
                        <div class="premium-alert-icon"
                            style="color:#6366f1; flex-shrink: 0; display: flex; align-items: center; justify-content: center; padding-top: 2px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                style="width: 38px; height: 38px;">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        </div>
                        <div>
                            <h4 style="margin:0 0 4px 0; color:#c7d2fe; font-size:1.05rem; font-weight: 700;">Otomatik Onay
                            </h4>
                            <p style="margin:0; font-size:0.85rem; color:#94a3b8; line-height: 1.45;">Departman Lideri
                                olduğunuz için bu talep departman onayı aşamasını doğrudan geçip İK onayına düşecektir.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="modal-btn-glow">Formu Gönder</button>
            </form>
        </div>
    </div>

    <!-- İNCELE MODAL -->
    <div class="modal-overlay" id="reviewModal">
        <div class="modal-container">
            <div class="modal-header">
                <h3 class="modal-title" style="color:var(--primary-color);">Talebi İncele</h3>
                <button type="button" class="modal-close" onclick="closeModal('reviewModal')">&times;</button>
            </div>

            <form action="process_request.php" method="POST" id="reviewForm" enctype="multipart/form-data">
                <div class="review-content-scroll">
                    <input type="hidden" name="action" value="process_request">
                    <input type="hidden" name="request_id" id="review_req_id" value="">
                    <input type="hidden" name="decision" id="review_decision" value="">

                    <div id="reviewDetails"
                        style="background:#f1f5f9; padding: 1rem; border-radius:12px; margin-bottom: 1.25rem; font-size:0.95rem; color: #0f172a; line-height:1.5;">
                        <!-- JS ile doldurulacak -->
                    </div>

                    <!-- Açıklama Alanı -->
                    <div style="margin-bottom: 1rem;">
                        <label style="display:flex; align-items:center; gap:0.4rem; font-weight:700; margin-bottom:0.5rem; color:var(--text-dark); font-size:0.9rem;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            Açıklama / Not
                            <span id="commentRequired" style="display:none; color:#ef4444; font-size:0.78rem; font-weight:600;">(Revizyon için zorunlu)</span>
                        </label>
                        <textarea name="comment" id="review_comment" rows="3"
                            style="width:100%; border:2px solid #e2e8f0; border-radius:10px; padding:0.75rem; background:var(--card-bg); color:var(--text-dark); transition:border-color 0.2s; resize:none; font-size:0.9rem;"
                            placeholder="Onay notu veya revizyon açıklaması yazınız..."
                            oninput="document.getElementById('revizyonWarn').style.display='none'; this.style.borderColor='#e2e8f0';"></textarea>

                        <!-- Modern inline uyarı banner (revizyon zorunlu açıklama) -->
                        <div id="revizyonWarn" style="display:none; margin-top:0.6rem; background:linear-gradient(135deg,#fff7ed,#fef3c7); border:1.5px solid #f59e0b; border-radius:10px; padding:0.7rem 1rem; display:none; align-items:center; gap:0.75rem;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.5" style="width:20px;height:20px;flex-shrink:0;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            <span style="font-size:0.85rem; font-weight:600; color:#92400e;">Revizyon istemek için lütfen bir açıklama yazınız. Bu not başvurana e-posta ile iletilecektir.</span>
                        </div>
                    </div>
                </div>

                <!-- Yükleme Animasyonu -->
                <div id="loadingOverlay"
                    style="display:none; position:absolute; top:0; left:-10px; width:calc(100% + 20px); height:110%; background:rgba(255,255,255,0.9); z-index:10; border-radius: 12px; align-items:center; justify-content:center; flex-direction:column; backdrop-filter: blur(4px);">
                    <div class="spinner"
                        style="width: 45px; height: 45px; border: 5px solid #e2e8f0; border-top: 5px solid #8b5cf6; border-radius: 50%; animation: spin 1s linear infinite;">
                    </div>
                    <p style="margin-top: 1rem; font-weight: 700; color: #8b5cf6; text-align:center;" id="loadingText">
                        İşlem Yapılıyor...</p>
                    <style>
                        @keyframes spin {
                            0% { transform: rotate(0deg); }
                            100% { transform: rotate(360deg); }
                        }
                        body.dark-mode #loadingOverlay {
                            background: rgba(15, 23, 42, 0.9) !important;
                        }
                        #revizyonWarn {
                            animation: fadeInWarn 0.25s ease forwards;
                        }
                        @keyframes fadeInWarn {
                            from { opacity: 0; transform: translateY(-6px); }
                            to   { opacity: 1; transform: translateY(0); }
                        }
                    </style>
                </div>

                <div style="display:flex; gap: 0.75rem; padding-top: 0.75rem; border-top: 1px solid var(--border-color); flex-shrink:0;">
                    <button type="submit" id="btnReviewApprove" class="btn-primary"
                        style="background:var(--c-green); flex:1;"
                        onclick="document.getElementById('review_decision').value='onay'">Onayla</button>
                    <button type="button" id="btnReviewRevision" class="btn-primary"
                        style="background:#f59e0b; flex:1; display:none;"
                        onclick="
                            var c = document.getElementById('review_comment');
                            var warn = document.getElementById('revizyonWarn');
                            if(!c.value.trim()){
                                warn.style.display='flex';
                                c.style.borderColor='#f59e0b';
                                c.focus();
                                return;
                            }
                            document.getElementById('review_decision').value='revizyon';
                            document.getElementById('reviewForm').submit();
                        ">🔄 Revizyon İste</button>
                    <button type="submit" id="btnReviewReject" class="btn-primary"
                        style="background:var(--c-red); flex:1;"
                        onclick="document.getElementById('review_decision').value='ret'">Reddet</button>
                    <button type="button" class="btn-primary" style="background:#94a3b8; flex:1;"
                        onclick="closeModal('reviewModal')">Vazgeç</button>
                </div>
            </form>
        </div>
    </div>

    <!-- EVRAK MODAL -->
    <div class="modal-overlay" id="docsModal">
        <div class="modal-container large">
            <div class="modal-header" style="flex-shrink:0; margin-bottom:0.6rem;">
                <h3 class="modal-title" style="color:var(--primary-color); font-size:1.1rem;">Gerekli Belgeler Listesi
                </h3>
                <button class="modal-close" onclick="closeModal('docsModal')">&times;</button>
            </div>
            <p style="margin-bottom: 0.4rem; color: #475569; font-size: 0.78rem; flex-shrink:0;">Lütfen seyahat onayınız
                için aşağıdaki evrakları eksiksiz bir şekilde <b>.PDF</b> formatında sisteme yükleyiniz.</p>
            <div
                style="background: rgba(239, 68, 68, 0.08); border-left: 3px solid #ef4444; padding: 6px 12px; border-radius: 6px; margin-bottom: 0.6rem; flex-shrink:0;">
                <p style="color: #b91c1c; font-size: 0.76rem; font-weight: 700; margin: 0; line-height: 1.3;">
                    ⚠️ ÖNEMLİ: Pasaport, biyometrik fotoğraf ve vize talep dilekçesinin asıllarını İK birimine "Elden
                    Teslim" etmeyi unutmayınız.
                </p>
            </div>
            <form action="process_request.php" method="POST" enctype="multipart/form-data"
                style="display:flex; flex-direction:column; overflow:hidden; flex:1; min-height:0;">
                <input type="hidden" name="action" value="upload_documents">
                <input type="hidden" name="request_id" id="docs_req_id" value="">

                <div class="doc-grid" style="overflow-y:auto; flex:1;">
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">1</span> Pasaport</div>
                        <div class="file-input-wrapper"><input type="file" name="pasaport"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">2</span> Biyometrik Fotoğraf</div>
                        <div class="file-input-wrapper"><input type="file" name="biyometrik_foto"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">3</span> İşe Giriş Bildirgesi</div>
                        <div class="file-input-wrapper"><input type="file" name="ise_giris"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">4</span> SGK Tescil ve Hizmet Dökümü</div>
                        <div class="file-input-wrapper"><input type="file" name="sgk_tescil"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">5</span> Maaş Bordrosu</div>
                        <div class="file-input-wrapper"><input type="file" name="maas_bordrosu"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">6</span> Yerleşim Yeri Belgesi</div>
                        <div class="file-input-wrapper"><input type="file" name="yerlesim_yeri"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">7</span> Nüfus Kağıt Örneği</div>
                        <div class="file-input-wrapper"><input type="file" name="nufus_ornegi"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">8</span> Kimlik Fotokopisi</div>
                        <div class="file-input-wrapper"><input type="file" name="kimlik_fotokopisi"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">9</span> Otel ve Uçak Rezervasyonu</div>
                        <div class="file-input-wrapper"><input type="file" name="rezervasyon"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title" style="display: flex; justify-content: space-between; width: 100%;">
                            <span><span class="doc-num">10</span> Davet Mektubu</span>
                            <a href="assets/Vize_Basvurusu_Icin_Davet_Mektubu.docx" download class="btn-outline"
                                style="padding: 0.2rem 0.6rem; font-size: 0.75rem; display: flex; align-items: center; gap: 4px; text-decoration: none;">
                                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2"
                                    fill="none">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                Şablonu İndir
                            </a>
                        </div>
                        <p
                            style="color: #3b82f6; font-size: 0.72rem; font-weight: 700; margin-top: -0.2rem; margin-bottom: 0.8rem; line-height: 1.2;">
                            ℹ️ Mecburi Format: Lütfen yukarıdaki şablonu indirip doldurun ve PDF olarak yükleyiniz.
                        </p>
                        <div class="file-input-wrapper"><input type="file" name="davet_mektubu"
                                accept="application/pdf"></div>
                    </div>
                    <div class="doc-item" onclick="this.querySelector('input').click()">
                        <div class="doc-title"><span class="doc-num">11</span> 3 Aylık Hesap Hareketi (Kaşeli ve Islak
                            İmzalı)</div>
                        <div class="file-input-wrapper"><input type="file" name="hesap_hareketi"
                                accept="application/pdf, image/jpeg, image/jpg"></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title" style="display: flex; justify-content: space-between; width: 100%;">
                            <span><span class="doc-num">12</span> Vize Talep Dilekçesi</span>
                            <a href="assets/Vize_Izin_Dilekcesi.doc" download class="btn-outline"
                                style="padding: 0.2rem 0.6rem; font-size: 0.75rem; display: flex; align-items: center; gap: 4px; text-decoration: none;">
                                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2"
                                    fill="none">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                    <polyline points="7 10 12 15 17 10"></polyline>
                                    <line x1="12" y1="15" x2="12" y2="3"></line>
                                </svg>
                                Şablonu İndir
                            </a>
                        </div>
                        <p
                            style="color: #ef4444; font-size: 0.72rem; font-weight: 700; margin-top: -0.2rem; margin-bottom: 0.4rem; line-height: 1.2;">
                            ⚠️ UYARI: Başvuru tarihini randevu aldıktan 1 hafta içerisin de yüklemeniz gerekmektedir !
                        </p>
                        <p
                            style="color: #3b82f6; font-size: 0.72rem; font-weight: 700; margin-bottom: 0.8rem; line-height: 1.2;">
                            ℹ️ Mecburi Format: Lütfen yukarıdaki şablonu indirip doldurun ve PDF olarak yükleyiniz.
                        </p>
                        <div class="file-input-wrapper"><input type="file" name="vize_talep_dilekcesi"
                                accept="application/pdf"></div>
                    </div>
                    <style>
                        .contact-doc-item {
                            grid-column: 1 / -1;
                            padding: 0.6rem 1rem !important;
                            background: linear-gradient(145deg, rgba(79, 70, 229, 0.03), rgba(139, 92, 246, 0.03)) !important;
                            border-color: rgba(99, 102, 241, 0.2) !important;
                        }

                        .contact-card-inner {
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            background: white;
                            border: 1px solid #e2e8f0;
                            border-radius: 12px;
                            padding: 0.6rem 1rem;
                            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
                            transition: all 0.3s ease;
                        }

                        .contact-icon-box {
                            width: 30px;
                            height: 30px;
                            border-radius: 8px;
                            background: #f1f5f9;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            color: #64748b;
                            flex-shrink: 0;
                        }

                        .contact-edit-btn:hover {
                            background: #f8fafc !important;
                            border-color: #94a3b8 !important;
                            color: #1e293b !important;
                            transform: translateY(-1px);
                        }

                        body.dark-mode .contact-doc-item {
                            background: linear-gradient(145deg, rgba(79, 70, 229, 0.08), rgba(139, 92, 246, 0.08)) !important;
                            border-color: rgba(99, 102, 241, 0.3) !important;
                        }

                        body.dark-mode .contact-card-inner {
                            background: #1e293b;
                            border-color: #334155;
                        }

                        body.dark-mode .contact-icon-box {
                            background: #0f172a;
                            color: #94a3b8;
                        }

                        body.dark-mode .contact-card-inner strong {
                            color: #f8fafc !important;
                        }

                        body.dark-mode .contact-card-inner span {
                            color: #94a3b8 !important;
                        }

                        body.dark-mode .contact-edit-btn {
                            background: #0f172a !important;
                            border-color: #475569 !important;
                            color: #e2e8f0 !important;
                        }

                        body.dark-mode .contact-edit-btn:hover {
                            background: #334155 !important;
                            border-color: #64748b !important;
                        }

                        .contact-edit-form {
                            width: 100%;
                            background: white;
                            border: 1px solid #8b5cf6;
                            border-radius: 16px;
                            padding: 1.25rem 1.5rem;
                            box-shadow: 0 10px 25px rgba(139, 92, 246, 0.15);
                            animation: modalZoomIn 0.3s ease;
                            display: none;
                        }

                        body.dark-mode .contact-edit-form {
                            background: #1e293b;
                            border-color: #a855f7;
                            box-shadow: 0 10px 25px rgba(168, 85, 247, 0.2);
                        }
                    </style>

                    <div class="doc-item contact-doc-item"
                        style="display:flex; flex-direction:column; gap:1.2rem; align-items:flex-start;">
                        <div class="doc-title" style="margin-bottom: 0; font-size:1.05rem;"><span class="doc-num"
                                style="background: rgba(99, 102, 241, 0.1); color: #4f46e5; border: 1px solid rgba(99, 102, 241, 0.2);">13</span>
                            İletişim Bilgileri (Sistemden Çekildi)</div>

                        <div id="contactDisplay" class="contact-card-inner">
                            <div style="display:flex; gap:2rem;">
                                <div style="display:flex; align-items:center; gap:0.75rem;">
                                    <div class="contact-icon-box">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            style="width:18px; height:18px;">
                                            <path
                                                d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z">
                                            </path>
                                        </svg>
                                    </div>
                                    <div><span
                                            style="font-size:0.75rem; font-weight:700; color:#64748b; display:block; text-transform:uppercase; letter-spacing:0.5px;">Telefon</span>
                                        <strong id="dispPhone"
                                            style="font-size:1rem; color:#1e293b;"><?= htmlspecialchars($myPhone ?: 'Belirtilmemiş') ?></strong>
                                    </div>
                                </div>
                                <div style="display:flex; align-items:center; gap:0.75rem;">
                                    <div class="contact-icon-box">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                            style="width:18px; height:18px;">
                                            <path
                                                d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z">
                                            </path>
                                            <polyline points="22,6 12,13 2,6"></polyline>
                                        </svg>
                                    </div>
                                    <div><span
                                            style="font-size:0.75rem; font-weight:700; color:#64748b; display:block; text-transform:uppercase; letter-spacing:0.5px;">E-Posta</span>
                                        <strong id="dispEmail"
                                            style="font-size:1rem; color:#1e293b;"><?= htmlspecialchars($myEmail ?: 'Belirtilmemiş') ?></strong>
                                    </div>
                                </div>
                            </div>

                            <div
                                style="display:flex; align-items:center; gap:1.25rem; border-left: 1px dashed #cbd5e1; padding-left: 1.5rem;">
                                <span
                                    style="font-size: 0.8rem; color: #94a3b8; max-width: 140px; text-align:right; line-height:1.4;">Numaranız
                                    veya E-Postanız eksikse güncelleyin.</span>
                                <button type="button" class="btn-outline contact-edit-btn"
                                    style="display:flex; align-items:center; gap:0.4rem; padding:0.45rem 1rem; font-size:0.8rem; font-weight:600; border-color:#cbd5e1; border-radius:10px; transition:all 0.2s;"
                                    onclick="toggleContactEdit()">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        style="width:14px; height:14px;">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                    Düzenle
                                </button>
                            </div>
                        </div>

                        <div id="contactEdit" class="contact-edit-form">
                            <div style="display:flex; flex-direction:column; gap:1.25rem; width:100%;">
                                <div style="display:flex; gap:1rem; width:100%;">
                                    <div class="premium-input-wrap" style="flex:1; margin-bottom:0;">
                                        <div class="input-icon"><svg viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2">
                                                <path
                                                    d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z">
                                                </path>
                                            </svg></div>
                                        <input type="text" name="iletisim_telefon" id="inpPhone"
                                            value="<?= htmlspecialchars($myPhone) ?>" placeholder="Cep Telefonu"
                                            class="premium-input">
                                    </div>
                                    <div class="premium-input-wrap" style="flex:1; margin-bottom:0;">
                                        <div class="input-icon"><svg viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2">
                                                <path
                                                    d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z">
                                                </path>
                                                <polyline points="22,6 12,13 2,6"></polyline>
                                            </svg></div>
                                        <input type="email" name="iletisim_mail" id="inpEmail"
                                            value="<?= htmlspecialchars($myEmail) ?>" placeholder="Mail Adresi"
                                            class="premium-input" required>
                                    </div>
                                </div>
                                <div style="display:flex; justify-content:flex-end; gap:0.75rem;">
                                    <button type="button"
                                        style="padding:0.7rem 1.25rem; font-size:0.85rem; background: #f1f5f9; color: #475569; border: none; border-radius: 12px; font-weight:700; cursor:pointer; transition:0.2s;"
                                        onmouseover="this.style.background='#e2e8f0'"
                                        onmouseout="this.style.background='#f1f5f9'"
                                        onclick="toggleContactEdit()">İptal</button>
                                    <button type="button"
                                        style="padding:0.7rem 1.25rem; font-size:0.85rem; background: linear-gradient(135deg, #22c55e, #16a34a); color: white; border: none; border-radius: 12px; font-weight:700; cursor:pointer; box-shadow:0 4px 12px rgba(34,197,94,0.3); transition:0.2s;"
                                        onmouseover="this.style.transform='translateY(-1px)'; this.style.boxShadow='0 6px 15px rgba(34,197,94,0.4)'"
                                        onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 12px rgba(34,197,94,0.3)'"
                                        onclick="saveContactEdit()">Değişiklikleri Kaydet</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div
                    style="display:flex; gap:0.75rem; margin-top:0.75rem; flex-shrink:0; padding-top:0.5rem; border-top: 1px solid var(--border-color);">
                    <button type="submit" name="submit_action" value="save_draft" class="btn-warning"
                        style="flex:1; padding:0.7rem;">Taslak Olarak Kaydet</button>
                    <button type="submit" name="submit_action" value="send_reception" class="modal-btn-glow"
                        style="flex:2; padding:0.7rem;">Hepsini Tamamla ve Gönder</button>
                </div>
            </form>
        </div>
    </div>

    <!-- RESEPSİYON EVRAK YÜKLEME MODAL -->
    <div class="modal-overlay" id="receptionDocsModal">
        <div class="modal-container" style="max-width: 800px;">
            <div class="modal-header">
                <h3 class="modal-title" style="color:var(--primary-color);">İK Görevlisi Evrak Yükleme</h3>
                <button class="modal-close" onclick="closeModal('receptionDocsModal')">&times;</button>
            </div>
            <p style="margin-bottom: 0.75rem; color: #475569; font-size: 0.9rem;">Talebi onaylamak için lütfen aşağıdaki
                evrakları sisteme yükleyiniz.</p>
            <div
                style="background: rgba(239, 68, 68, 0.08); border-left: 4px solid #ef4444; padding: 12px 16px; border-radius: 8px; margin-bottom: 1.5rem;">
                <p style="color: #b91c1c; font-size: 0.88rem; font-weight: 700; margin: 0; line-height: 1.4;">
                    ⚠️ DİKKAT: Pasaport, biyometrik fotoğraf ve ıslak imzalı vize talep dilekçesinin asıllarını "Elden
                    Teslim" etmeyi unutmayınız.
                </p>
            </div>
            <style>
                .switch-toggle input:checked + .slider-round {
                    background-color: #22c55e !important;
                }
                .switch-toggle input:focus + .slider-round {
                    box-shadow: 0 0 1px #22c55e;
                }
                .switch-toggle .slider-round:before {
                    position: absolute;
                    content: "";
                    height: 18px;
                    width: 18px;
                    left: 4px;
                    bottom: 4px;
                    background-color: white;
                    transition: .4s;
                    border-radius: 50%;
                }
                .switch-toggle input:checked + .slider-round:before {
                    transform: translateX(22px);
                }
            </style>
            <form action="process_request.php" method="POST" enctype="multipart/form-data" id="receptionDocsForm">
                <input type="hidden" name="action" value="upload_reception_documents">
                <input type="hidden" name="request_id" id="rec_docs_req_id" value="">
                <input type="hidden" name="decision" value="onay">

                <div class="doc-grid" style="grid-template-columns: repeat(2, 1fr);">
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">1</span> Ticari Sicil Gazetesi</div>
                        <div class="file-input-wrapper"><input type="file" name="ticari_sicil_gazetesi"
                                accept="application/pdf, image/jpeg, image/jpg" required></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">2</span> Vergi Levhası</div>
                        <div class="file-input-wrapper"><input type="file" name="vergi_levhasi"
                                accept="application/pdf, image/jpeg, image/jpg" required></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">3</span> Faaliyet Belgesi</div>
                        <div class="file-input-wrapper"><input type="file" name="faaliyet_belgesi"
                                accept="application/pdf, image/jpeg, image/jpg" required></div>
                    </div>
                    <div class="doc-item">
                        <div class="doc-title"><span class="doc-num">4</span> İmza Sirküleri</div>
                        <div class="file-input-wrapper"><input type="file" name="imza_sirkuleri"
                                accept="application/pdf, image/jpeg, image/jpg" required></div>
                    </div>
                </div>

                <!-- Danışman Şirket Mail Seçeneği (Switch/Checkbox) -->
                <div style="margin-top: 1.5rem; background: rgba(99, 102, 241, 0.05); border: 1px solid rgba(99, 102, 241, 0.2); padding: 16px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="background: rgba(99, 102, 241, 0.1); color: #6366f1; width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                            ✉️
                        </div>
                        <div>
                            <h4 style="margin: 0; color: var(--text-color); font-size: 0.95rem; font-weight: 600;">Danışman Şirket Bildirimi</h4>
                            <p style="margin: 2px 0 0 0; color: #64748b; font-size: 0.8rem;">Tüm evrakları e-posta ekinde danışman şirkete (ali.vize@hotmail.com) ilet.</p>
                        </div>
                    </div>
                    <label class="switch-toggle" style="position: relative; display: inline-block; width: 48px; height: 26px; flex-shrink: 0;">
                        <input type="checkbox" name="send_to_consultant" id="sendToConsultant" value="1" style="opacity: 0; width: 0; height: 0;">
                        <span class="slider-round" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; border-radius: 34px;"></span>
                    </label>
                </div>

                <div style="display:flex; gap:1rem; margin-top:2rem;">
                    <button type="submit" class="modal-btn-glow" style="flex:1;">Evrakları Yükle ve Onayla</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (false /* GİZLENDİ: Sistem Evrakları Modalı İptal */): ?>
        <!-- ADMIN DOCS MODAL -->
        <style>
            .vault-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 1.5rem;
                max-height: 55vh;
                overflow-y: auto;
                padding-right: 10px;
            }

            .vault-card {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                padding: 1.5rem;
                transition: 0.3s;
            }

            body.dark-mode .vault-card {
                background: #0f172a;
                border-color: #334155;
            }

            .vault-header {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                margin-bottom: 1.5rem;
                border-bottom: 1px solid #e2e8f0;
                padding-bottom: 1rem;
            }

            body.dark-mode .vault-header {
                border-color: #334155;
            }

            .vault-docs {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 1rem;
            }

            .vault-doc-btn {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                padding: 0.75rem 1rem;
                background: white;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                color: var(--text-dark);
                text-decoration: none;
                font-size: 0.85rem;
                font-weight: 600;
                transition: 0.2s;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
            }

            body.dark-mode .vault-doc-btn {
                background: #1e293b;
                border-color: #475569;
                color: #f8fafc;
            }

            .vault-doc-btn:hover {
                border-color: var(--primary-color);
                color: var(--primary-color);
                transform: translateY(-2px);
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            }

            body.dark-mode .vault-doc-btn:hover {
                border-color: #8b5cf6;
                color: #a78bfa;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            }

            /* Webkit scrollbar for vault */
            .vault-grid::-webkit-scrollbar {
                width: 8px;
            }

            .vault-grid::-webkit-scrollbar-track {
                background: transparent;
            }

            .vault-grid::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 4px;
            }

            body.dark-mode .vault-grid::-webkit-scrollbar-thumb {
                background: #475569;
            }
        </style>

        <div class="modal-overlay" id="adminDocsModal">
            <div class="modal-container large" style="max-width: 1000px;">
                <div class="modal-header">
                    <h3 class="modal-title" style="color:#8b5cf6; display:flex; align-items:center; gap:0.5rem;">
                        <svg viewBox="0 0 24 24" style="width:28px; height:28px; fill:currentColor">
                            <path
                                d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14zm-5-4h3v-2h-3v-2l-4 3 4 3zM6 7h5v2H6zm0 4h5v2H6z" />
                        </svg>
                        Merkezi Evrak Havuzu
                    </h3>
                    <button type="button" class="modal-close" onclick="closeModal('adminDocsModal')">&times;</button>
                </div>
                <p style="margin-bottom: 2rem; color: var(--text-muted); font-size: 0.95rem;">
                    Sistemdeki tüm onay süreçlerinden geçmiş ve sisteme resmi dosyalarını (PDF) tam olarak yüklemiş
                    personellerin asıl belgeleri ve talepleri bu havuzda tutulur. İstediğiniz belgeyi dilediğiniz gibi
                    görüntüleyebilirsiniz.
                </p>

                <div class="vault-grid">
                    <?php if (empty($requestsWithDocs)): ?>
                        <div style="text-align:center; padding: 3rem; color:var(--text-muted); font-weight:600;">📝 Henüz
                            sisteme evrak yükleyen personel bulunmuyor.</div>
                    <?php else: ?>
                        <?php foreach ($requestsWithDocs as $rDoc): ?>
                            <div class="vault-card">
                                <div class="vault-header">
                                    <div>
                                        <h4
                                            style="font-size:1.15rem; font-weight:800; color:var(--text-dark); margin-bottom:0.3rem;">
                                            <?= htmlspecialchars($rDoc['user_name']) ?> <span
                                                style="font-size:0.85rem; color:var(--text-muted); font-weight:600;">(Talep
                                                #<?= $rDoc['req_id'] ?>)</span>
                                        </h4>
                                        <p style="color:var(--text-muted); font-size:0.85rem; font-weight:500;">
                                            <?= htmlspecialchars($rDoc['destination']) ?> —
                                            <?= htmlspecialchars($rDoc['purpose']) ?> <br>
                                            <?= date('d.m.Y', strtotime($rDoc['start_date'])) ?> /
                                            <?= date('d.m.Y', strtotime($rDoc['end_date'])) ?>
                                        </p>
                                    </div>
                                    <div
                                        style="background:#f0fdf4; color:#166534; padding:0.4rem 0.8rem; border-radius:12px; font-size:0.75rem; font-weight:800; border:1px solid #bbf7d0; display:flex; align-items:center; gap:0.3rem;">
                                        <svg viewBox="0 0 24 24" style="width:14px; height:14px; fill:currentColor">
                                            <path
                                                d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" />
                                        </svg> 10/10 EKSİKSİZ
                                    </div>
                                </div>

                                <div class="vault-docs">
                                    <?php
                                    $thisDocs = $allDocs[$rDoc['req_id']] ?? [];
                                    $docLabels = [
                                        'pasaport' => '1. Pasaport',
                                        'biyometrik_foto' => '2. Biyometrik Foto',
                                        'ise_giris' => '3. İşe Giriş Bild.',
                                        'sgk_tescil' => '4. SGK Dökümü',
                                        'yerlesim_yeri' => '5. Yerleşim Yeri',
                                        'nufus_ornegi' => '6. Nüfus Kayıt',
                                        'kimlik_fotokopisi' => '7. Kimlik Fotokopisi',
                                        'rezervasyon' => '8. Uçak / Otel',
                                        'davet_mektubu' => '9. Davet Mektubu',
                                        'iletisim_bilgileri' => '10. İletişim Bilgileri',
                                        'vize_talep_dilekcesi' => 'R1. Vize Talep Dilekçesi',
                                        'sirket_ticaret_sicil' => 'R2. Ticaret Sicil Kaydı',
                                        'sirket_banka_hesap' => 'R3. Banka Hesap Hareketi'
                                    ];
                                    ?>
                                    <?php foreach ($thisDocs as $d): ?>
                                        <?php if ($d['doc_type'] === 'iletisim_bilgileri'): ?>
                                            <div class="vault-doc-btn" style="background:#f8fafc; cursor:default;">
                                                <svg viewBox="0 0 24 24" style="width:20px; height:20px; fill:currentColor">
                                                    <path
                                                        d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z" />
                                                </svg>
                                                <?= htmlspecialchars($d['file_path']) ?>
                                            </div>
                                        <?php else: ?>
                                            <a href="view_doc.php?file=<?= urlencode($d['file_path']) ?>" target="_blank"
                                                class="vault-doc-btn">
                                                <svg viewBox="0 0 24 24" style="width:20px; height:20px; fill:currentColor">
                                                    <path
                                                        d="M20 2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8.5 7.5c0 .83-.67 1.5-1.5 1.5H9v2H7.5V7H10c.83 0 1.5.67 1.5 1.5v1zm5 2c0 .83-.67 1.5-1.5 1.5h-2.5V7H15c.83 0 1.5.67 1.5 1.5v3zm4-3H19v1h1.5V11H19v2h-1.5V7h3v1.5zM9 9.5h1v-1H9v1zM16.5 9h-1v2h1V9z" />
                                                    <path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6z" />
                                                </svg>
                                                <?= $docLabels[$d['doc_type']] ?? $d['doc_type'] ?>
                                            </a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    <?php if (empty($thisDocs)): ?>
                                        <span style="font-size:0.85rem; color:var(--text-muted);">PDF kaydı yok.</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        function toggleManagerCard(card) {
            const cb = card.querySelector('input[type="checkbox"]');
            cb.checked = !cb.checked;
            card.classList.toggle('selected', cb.checked);
            // Sayacı güncelle
            const total = document.querySelectorAll('.manager-card.selected').length;
            const counter = document.getElementById('managerCounter');
            counter.textContent = total + ' seçili';
            counter.classList.toggle('has-sel', total > 0);
        }
        const allVaultDocs = <?= json_encode($allDocs) ?>;
        const allApprovalComments = <?= json_encode($allApprovalComments) ?>;
        const isUserReception = <?= $my_roles['is_reception'] ? 'true' : 'false' ?>;

        const docLabelMap = {
            'pasaport': 'Pasaport', 'biyometrik_foto': 'Biyometrik Foto',
            'ise_giris': 'İşe Giriş Bildirgesi', 'sgk_tescil': 'SGK Dökümü',
            'yerlesim_yeri': 'Yerleşim Yeri',
            'nufus_ornegi': 'Nüfus Kayıt', 'kimlik_fotokopisi': 'Kimlik Fotokopisi',
            'rezervasyon': 'Uçak / Otel', 'davet_mektubu': 'Davet Mektubu',
            'iletisim_bilgileri': 'İletişim Bilgileri'
        };

        function openReviewModal(reqId, dest, purpose, extra_req, start, end, requesterName, status) {
            document.getElementById('review_req_id').value = reqId;

            let html = `
              <strong>Başvuran Kişi:</strong> ${requesterName} <br><br>
              <strong>Gideceği Yer:</strong> ${dest} <br>
              <strong>Ziyaret Amacı:</strong> ${purpose} <br>
              <strong>Açıklama:</strong> ${extra_req || '<em style="color:#94a3b8">Belirtilmemiş</em>'} <br>
              <strong>Tarih:</strong> ${start} — ${end}
          `;

            // Önceki onay notlarını göster
            const comments = allApprovalComments[reqId] || [];
            if (comments.length > 0) {
                const stageLabels = { manager: 'D. Müdürü', ik: 'İK Müdürü', gm: 'Genel Müdür', reception: 'İK Görevlisi' };
                const statusColors = { onaylandi: '#22c55e', reddedildi: '#ef4444', revizyon: '#f59e0b' };
                const statusLabels = { onaylandi: 'Onayladı', reddedildi: 'Reddetti', revizyon: 'Revizyon İstedi' };
                html += `<br><div style="border-top: 1px solid #e2e8f0; margin-top: 12px; padding-top: 12px;">`;
                html += `<strong style="font-size:0.9rem; color:#475569;">📋 Onaylayan Notları</strong>`;
                comments.forEach(c => {
                    const stageLabel = stageLabels[c.stage] || c.stage;
                    const color = statusColors[c.status] || '#64748b';
                    const statusLabel = statusLabels[c.status] || c.status;
                    html += `<div style="background:#f8fafc; border-left: 3px solid ${color}; border-radius: 6px; padding: 10px 14px; margin-top: 10px;">
                      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                          <span style="font-weight:700; font-size:0.85rem; color:#1e293b;">${c.name} <span style="font-weight:400; color:#64748b;">(${stageLabel})</span></span>
                          <span style="font-size:0.78rem; color:${color}; font-weight:600;">${statusLabel} · ${c.date}</span>
                      </div>
                      <p style="margin:0; font-size:0.88rem; color:#334155; line-height:1.5;">${c.comment}</p>
                  </div>`;
                });
                html += `</div>`;
            }

            const container = document.getElementById('reviewModal').querySelector('.modal-container');
            if (isUserReception && status === 'reception_bekliyor') {
                container.classList.add('review-large');
                let docs = allVaultDocs[reqId] || [];
                html += `<br><br><h4 style="color:var(--primary-color); margin-bottom:12px; font-size:1.05rem;">Personelin Yüklediği Evraklar</h4>`;
                html += `<div style="display:flex; flex-wrap:wrap; gap:10px;">`;
                if (docs.length === 0) {
                    html += `<span style="font-size:0.85rem; color:var(--text-muted);">Henüz evrak yüklenmemiş.</span>`;
                } else {
                    docs.forEach(doc => {
                        if (doc.doc_type === 'iletisim_bilgileri') {
                            html += `<div class="review-doc-item"><span>İletişim Bilgileri</span>${doc.file_path}</div>`;
                        } else if (doc.doc_type !== 'hesap_hareketi') {
                            let label = docLabelMap[doc.doc_type] || doc.doc_type;
                            html += `<a href="view_doc.php?file=${encodeURIComponent(doc.file_path)}" target="_blank" class="review-doc-link"><svg viewBox="0 0 24 24" style="width:16px; height:16px; fill:currentColor"><path d="M20 2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8.5 7.5c0 .83-.67 1.5-1.5 1.5H9v2H7.5V7H10c.83 0 1.5.67 1.5 1.5v1zm5 2c0 .83-.67 1.5-1.5 1.5h-2.5V7H15c.83 0 1.5.67 1.5 1.5v3zm4-3H19v1h1.5V11H19v2h-1.5V7h3v1.5zM9 9.5h1v-1H9v1zM16.5 9h-1v2h1V9z"/><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6z"/></svg> ${label}</a>`;
                        }
                    });
                }
                html += `</div>`;

                document.getElementById('btnReviewApprove').textContent = '✅ Onayla ve Sıraya Al';
                document.getElementById('btnReviewReject').style.display = 'none';
                document.getElementById('btnReviewRevision').style.display = 'block';
                document.getElementById('btnReviewRevision').textContent = '🔄 Revizyon İste (Başvurana Bildirim Gider)';
            } else {
                container.classList.remove('review-large');
                document.getElementById('btnReviewApprove').textContent = 'Onayla';
                document.getElementById('btnReviewReject').style.display = 'block';
                document.getElementById('btnReviewRevision').style.display = 'none';
            }

            document.getElementById('reviewDetails').innerHTML = html;
            openModal('reviewModal');
        }

        // Safe event delegation for İncele buttons (avoids inline onclick string escaping issues)
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-incele');
            if (!btn) return;
            const d = btn.dataset;
            openReviewModal(
                d.id, d.dest, d.purpose, d.extra, d.start, d.end, d.name, d.status
            );
        });

        function openDocsModal(reqId, uploadedDocs = []) {
            document.getElementById('docs_req_id').value = reqId;

            document.querySelectorAll('.doc-item').forEach(item => {
                item.classList.remove('file-selected');
                let titleSpan = item.querySelector('.doc-title span.status-text');
                if (titleSpan) titleSpan.remove();
                item.style.borderColor = '';
            });

            uploadedDocs.forEach(docType => {
                if (docType === 'iletisim_bilgileri') {
                    let inputTel = document.querySelector('input[name="iletisim_telefon"]');
                    if (inputTel) {
                        let item = inputTel.closest('.doc-item');
                        item.style.borderColor = '#22c55e';
                        let title = item.querySelector('.doc-title');
                        if (!title.querySelector('.status-text')) {
                            title.innerHTML += ' <span class="status-text" style="margin-left:auto; font-size:0.75rem; background:#dcfce7; color:#16a34a; padding:2px 6px; border-radius:4px;">Girildi</span>';
                        }
                    }
                } else {
                    let input = document.querySelector('input[name="' + docType + '"]');
                    if (input) {
                        let item = input.closest('.doc-item');
                        item.classList.add('file-selected');
                        item.style.borderColor = '#22c55e';
                        let title = item.querySelector('.doc-title');
                        if (!title.querySelector('.status-text')) {
                            title.innerHTML += ' <span class="status-text" style="margin-left:auto; font-size:0.75rem; background:#dcfce7; color:#16a34a; padding:2px 6px; border-radius:4px;">Yüklendi</span>';
                        }
                    }
                }
            });

            openModal('docsModal');
        }

        // Close modal when clicking outside
        window.onclick = function (event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.classList.remove('active');
            }
        }
        // JS Date Validation
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');

        startDateInput.addEventListener('change', function () {
            endDateInput.min = this.value;
            if (endDateInput.value && endDateInput.value < this.value) {
                endDateInput.value = this.value;
            }
        });

        function validateForm() {
            if (endDateInput.value < startDateInput.value) {
                alert("Bitiş tarihi, başlangıç tarihinden daha erken olamaz!");
                return false;
            }
            return true;
        }

        // Update styling when file is selected
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function () {
                const docItem = this.closest('.doc-item');
                if (this.files && this.files.length > 0) {
                    docItem.classList.add('file-selected');
                } else {
                    docItem.classList.remove('file-selected');
                }
            });
        });

        // Notification Logic
        function toggleNotif() {
            const dd = document.getElementById('notifDropdown');
            dd.classList.toggle('show');
            if (dd.classList.contains('show')) {
                fetch('clear_notifs.php'); // arka planda sessizce okundu yap
                const badge = document.getElementById('notifBadge');
                if (badge) badge.style.display = 'none';

                // menü kapanınca (örneğin modal dışına tıklanınca) item'ların unread sınıfını silebiliriz
                setTimeout(() => {
                    document.querySelectorAll('.notif-item').forEach(i => i.classList.remove('unread'));
                }, 2000);
            }
        }

        // Form Submit Yükleme Animasyonu ve Danışman Onay Kontrolü
        document.getElementById('receptionDocsForm')?.addEventListener('submit', function (e) {
            const isChecked = document.getElementById('sendToConsultant').checked;
            if (!isChecked) {
                e.preventDefault(); // Form gönderimini durdur
                const userInput = prompt("⚠️ Danışman şirketi işaretlemediniz, mail gitmeyecektir.\n\nOnaylayıp devam etmek için 'onayla' yazın veya vazgeçmek için iptal edin:");
                if (userInput && userInput.trim().toLowerCase() === 'onayla') {
                    this.submit();
                }
            }
        });

        // Close modals/dropdowns when clicking outside
        window.onclick = function (event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.classList.remove('active');
            }
            if (!event.target.closest('#notifWrapper')) {
                const dd = document.getElementById('notifDropdown');
                if (dd && dd.classList.contains('show')) dd.classList.remove('show');
            }
        }

        // Dark Mode Logic
        const darkModeBtn = document.getElementById('darkModeToggle');
        if (localStorage.getItem('dark_mode') === 'true') {
            document.body.classList.add('dark-mode');
            darkModeBtn.innerText = '☀️ Açık Mod';
        }

        darkModeBtn.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            if (document.body.classList.contains('dark-mode')) {
                localStorage.setItem('dark_mode', 'true');
                darkModeBtn.innerText = '☀️ Açık Mod';
            } else {
                localStorage.setItem('dark_mode', 'false');
                darkModeBtn.innerText = '🌙 Koyu Mod';
            }
        });

        // Contact Edit Logic
        function toggleContactEdit() {
            document.getElementById('contactDisplay').style.display = 'none';
            document.getElementById('contactEdit').style.display = 'flex';
        }
        function saveContactEdit() {
            let p = document.getElementById('inpPhone').value;
            let e = document.getElementById('inpEmail').value;
            document.getElementById('dispPhone').textContent = p ? p : 'Belirtilmemiş';
            document.getElementById('dispEmail').textContent = e ? e : 'Belirtilmemiş';

            document.getElementById('contactDisplay').style.display = 'block';
            document.getElementById('contactEdit').style.display = 'none';
        }

        // Filter Logic
        function filterCards(type, el) {
            // Update active class
            document.querySelectorAll('.stat-box').forEach(box => box.classList.remove('active-filter'));
            if (el) el.classList.add('active-filter');

            const cards = document.querySelectorAll('.filter-card');
            cards.forEach(card => {
                const status = card.getAttribute('data-status');
                if (type === 'all') {
                    card.style.display = 'block';
                } else if (type === 'rejected' && status === 'reddedildi') {
                    card.style.display = 'block';
                } else if (type === 'completed' && status === 'onaylandi') {
                    card.style.display = 'block';
                } else if (type === 'active' && status !== 'onaylandi' && status !== 'reddedildi') {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>

    <div class="signature-watermark">Yalaz</div>
</body>

</html>