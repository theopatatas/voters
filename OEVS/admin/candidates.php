<?php
include('session.php');
include('dbcon.php');

// Session and security setup
if (session_status() !== PHP_SESSION_ACTIVE) { 
    session_start(); 
}
if (empty($_SESSION['csrf_token'])) { 
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); 
}

$csrf = $_SESSION['csrf_token'];
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

// Database configuration
define('TABLE_CANDIDATE', 'candidate');
define('CANDIDATE_ID', 'CandidateID');
define('COL_POSITION', 'Position');
define('COL_PARTY', 'Party');
define('COL_FIRST_NAME', 'FirstName');
define('COL_LAST_NAME', 'LastName');
define('COL_MIDDLE_INITIAL', 'MiddleInitial');
define('COL_YEAR', 'Year');
define('COL_COURSE', 'Course');
define('COL_DEPARTMENT', 'Department');
define('COL_PHOTO', 'Photo');
define('COL_QUALIFICATION', 'qualification');
define('COL_CAMPUS', 'Campus');

// Position configuration
$POSITION_ORDER = [
    'Governor',
    'Vice-Governor', 
    'Treasurer',
    'Auditor',
    'Social Media Manager',
    'Representative',
];

// Course acronyms mapping
$COURSE_ACRONYMS = [
    'Bachelor of Science in Accountancy' => 'BSA',
    'Bachelor of Science in Hospitality Management' => 'BSHM',
    'Bachelor of Science in Tourism Management' => 'BSTM',
    'Bachelor of Science in Entrepreneurship' => 'BSEntrep',
    'Bachelor of Science in Business Administration' => 'BSBA',
    'Bachelor of Science in Management Accounting' => 'BSMA',
    'Bachelor of Science in Accounting Information System' => 'BSAIS',
    'Bachelor of Elementary Education' => 'BEEd',
    'Bachelor of Secondary Education' => 'BSEd',
    'Bachelor of Arts in Political Science' => 'AB PolSci',
    'Bachelor of Science in Criminology' => 'BSCrim',
    'Bachelor of Science in Civil Engineering' => 'BSCE',
    'Bachelor of Science in Nursing' => 'BSN',
    'Bachelor of Science in Pharmacy' => 'BSP',
    'Bachelor of Science in Information Technology' => 'BSIT',
];

// Input parameters
$filters = [
    'department' => $_GET['department'] ?? 'All',
    'course' => $_GET['course'] ?? 'All',
    'position' => $_GET['position'] ?? 'All',
    'search' => $_GET['q'] ?? '',
    'campus' => 'Au South', // Hardcoded
    'page' => max(1, (int)($_GET['page'] ?? 1)),
    'per_page' => max(10, min(100, (int)($_GET['per_page'] ?? 10)))
];

// Handle delete operation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    handleDeleteCandidate($conn, $filters);
}

// Get distinct values for filters
$filterData = getFilterData($conn);
$candidatesData = getCandidates($conn, $filters);

// Extract data for template
$candidates = $candidatesData['candidates'];
$voteCounts = $candidatesData['vote_counts'];
$totalRecords = $candidatesData['total_records'];
$totalPages = $candidatesData['total_pages'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Candidates Management</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #002f6c;
            --accent: #0056b3;
            --bg: #f4f6f8;
            --white: #fff;
            --shadow: 0 4px 12px rgba(0,0,0,.08);
            --font: 'Inter', sans-serif;
            --muted: #39557a;
            --radius: 14px;
            --success: #1e8f4b;
            --error: #dc2626;
        }

        * { box-sizing: border-box; }
        
        body {
            font-family: var(--font);
            background: var(--bg);
            margin: 0;
            color: #23374d;
        }

        .container {
            max-width: 1400px;
            margin: 16px auto;
            padding: 0 20px;
        }

        .card {
            background: #fff;
            border: 1px solid #e8eef7;
            box-shadow: var(--shadow);
            border-radius: var(--radius);
            padding: 12px;
        }

        /* Filter Styles */
        .filters .row {
            display: grid;
            grid-template-columns: repeat(4, minmax(220px, 1fr)) auto;
            gap: 10px;
            align-items: end;
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field label {
            font-size: 12px;
            color: var(--muted);
            font-weight: 600;
        }

        select, input {
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid #d8e2f0;
            background: #fff;
            color: #0d2f66;
            outline: none;
            font-family: inherit;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 12px;
            border: 1px solid #d8e2f0;
            background: #fff;
            color: #0d2f66;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
            font-size: 14px;
        }

        .btn:hover {
            background: #f6f9ff;
        }

        .btn-danger {
            color: #b42318;
            border-color: #fecaca;
        }

        .btn-danger:hover {
            background: #fef2f2;
        }

        /* Controls */
        .controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: 10px;
        }

        .search-container {
            position: relative;
            flex: 1 1 520px;
            min-width: 260px;
        }

        .search-container input {
            width: 100%;
            padding: 12px 40px;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            opacity: .7;
        }

        .search-clear {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            opacity: .55;
            display: none;
        }

        /* Table Styles */
        .table-container {
            margin-top: 12px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border: 1px solid #e8eef7;
            border-radius: var(--radius);
            overflow: hidden;
            min-width: 1200px;
        }

        thead {
            background: var(--primary);
        }

        th {
            padding: 14px 12px;
            text-align: left;
            font-weight: 600;
            color: #fff;
            font-size: 13px;
            white-space: nowrap;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #f0f4f8;
            font-size: 13px;
            vertical-align: middle;
        }

        tbody tr {
            transition: background .15s ease;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        tbody tr:nth-child(even):hover {
            background: #f4f6f8;
        }

        /* Badge Styles */
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-position { background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd; }
        .badge-party { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }
        .badge-year { background: #e0e7ff; color: #4338ca; border: 1px solid #c7d2fe; }
        .badge-course { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-department { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-campus { background: #fed7aa; color: #9a3412; border: 1px solid #fdba74; }

        .votes-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 8px;
            border-radius: 16px;
            font-size: 13px;
            font-weight: 700;
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #7dd3fc;
        }

        .name-cell {
            font-weight: 600;
            color: #111827;
        }

        /* Action buttons */
        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .action-buttons .btn {
            padding: 6px 10px;
            font-size: 12px;
            border-radius: 6px;
            transition: all .15s;
            white-space: nowrap;
        }

        .action-buttons .btn:hover {
            background: #e0f2fe;
            border-color: #0284c7;
        }

        /* Flash messages */
        .flash {
            position: fixed;
            top: 18px;
            right: 18px;
            z-index: 3000;
            padding: 12px 16px;
            border-radius: 10px;
            box-shadow: 0 6px 20px rgba(29,41,74,0.18);
            color: white;
            font-weight: 600;
            opacity: 1;
        }

        .flash.success { background: linear-gradient(90deg, var(--success), #12935a); }
        .flash.error { background: linear-gradient(90deg, var(--error), #b91c1c); }
        .flash.hide { 
            opacity: 0; 
            pointer-events: none; 
            transform: translateY(-8px); 
            transition: opacity .35s, transform .35s; 
        }

        /* Pagination */
        .pagination {
            display: flex;
            gap: 12px;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .page-info {
            color: var(--muted);
            font-size: 14px;
            font-weight: 600;
        }

        .page-btn {
            padding: 8px 14px;
            background: #fff;
            border: 1px solid #d6e0ef;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: var(--primary);
            text-decoration: none;
            transition: all .2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .page-btn:hover:not(.disabled) {
            background: #f6f9ff;
            border-color: var(--primary);
            transform: translateY(-1px);
        }

        .page-btn.active {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .page-btn.disabled {
            opacity: .4;
            cursor: not-allowed;
            pointer-events: none;
        }

        .per-page-selector {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .per-page-selector label {
            font-size: 14px;
            color: var(--muted);
            font-weight: 600;
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.45);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }

        .modal {
            background: #fff;
            border-radius: 12px;
            max-width: 720px;
            width: 92%;
            padding: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,.25);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .modal-close {
            border: 0;
            background: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--muted);
        }

        .modal-body {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .modal-photo {
            flex: 0 0 140px;
        }

        .modal-photo img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e9eef6;
        }

        .modal-content {
            flex: 1;
        }

        .modal-title {
            margin: 0 0 8px;
            font-size: 20px;
            color: var(--primary);
        }

        .modal-meta {
            color: #456;
            font-size: 14px;
            margin-bottom: 6px;
        }

        .modal-qualification {
            margin-top: 12px;
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .filters .row { grid-template-columns: 1fr 1fr 1fr; }
        }

        @media (max-width: 700px) {
            .filters .row { grid-template-columns: 1fr; }
            .modal-body { flex-direction: column; align-items: center; text-align: center; }
            .pagination { gap: 8px; padding: 16px 0; }
            .pagination .page-btn { padding: 8px 12px; font-size: 13px; }
            .page-info { width: 100%; text-align: center; font-size: 13px; }
        }
    </style>
</head>
<body>
    <?php
        $activePage = 'candidates';
        include 'header.php';
    ?>

    <!-- Flash Messages -->
    <?php if (!empty($_SESSION['flash_success'])): ?>
        <div id="flash" class="flash success"><?php echo $esc($_SESSION['flash_success']); ?></div>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
        <div id="flash" class="flash error"><?php echo $esc($_SESSION['flash_error']); ?></div>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="container">
        <!-- Filter Form -->
        <form id="filtersForm" class="card filters" method="GET" action="<?php echo $esc($_SERVER['PHP_SELF']); ?>">
            <div class="row">
                <div class="field">
                    <label for="department">Department</label>
                    <select id="department" name="department">
                        <?php foreach ($filterData['departments'] as $dept): ?>
                            <option value="<?php echo $esc($dept); ?>" <?php echo $dept === $filters['department'] ? 'selected' : ''; ?>>
                                <?php echo $esc($dept); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="course">Course</label>
                    <select id="course" name="course">
                        <?php foreach ($filterData['courses'] as $course): ?>
                            <option value="<?php echo $esc($course); ?>" <?php echo $course === $filters['course'] ? 'selected' : ''; ?>>
                                <?php echo $esc($course); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="position">Position</label>
                    <select id="position" name="position">
                        <?php foreach ($filterData['positions'] as $pos): ?>
                            <option value="<?php echo $esc($pos); ?>" <?php echo $pos === $filters['position'] ? 'selected' : ''; ?>>
                                <?php echo $esc($pos); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Controls -->
            <div class="controls">
                <div class="search-container">
                    <i class="fa fa-search search-icon"></i>
                    <input id="liveSearch" name="q" type="text" 
                           value="<?php echo $esc($filters['search']); ?>" 
                           placeholder="Search name, party, position, course, department, year…">
                    <i id="clearSearch" class="fa fa-xmark search-clear" title="Clear"></i>
                </div>

                <a class="btn" href="add_candidate.php">
                    <i class="fa fa-user-plus"></i> Add Candidate
                </a>
                <button class="btn" type="button" onclick="window.print()">
                    <i class="fa fa-print"></i> Print
                </button>
                <button class="btn" type="submit" form="exportForm">
                    <i class="fa fa-file-excel"></i> Export Excel
                </button>
            </div>
        </form>

        <!-- Export Form -->
        <form id="exportForm" method="POST" action="canvassing_excel.php" style="display:none">
            <input type="hidden" name="id_excel" value="<?php echo $esc($candidates[0][CANDIDATE_ID] ?? ''); ?>">
            <input type="hidden" name="position" value="<?php echo $esc($filters['position']); ?>">
            <input type="hidden" name="course" value="<?php echo $esc($filters['course']); ?>">
            <input type="hidden" name="department" value="<?php echo $esc($filters['department']); ?>">
            <input type="hidden" name="campus" value="<?php echo $esc($filters['campus']); ?>">
            <input id="exportQ" type="hidden" name="q" value="<?php echo $esc($filters['search']); ?>">
        </form>

        <!-- Candidates Table -->
        <div class="table-container">
            <table id="candidateTable">
                <thead>
                    <tr>
                        <th>Position</th>
                        <th>Party</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Year</th>
                        <th>Course</th>
                        <th>Department</th>
                        <th>Votes</th>
                        <th style="width:200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($candidates)): ?>
                        <tr class="no-rows">
                            <td colspan="9" style="text-align:center;color:#666;padding:24px;">
                                No candidates found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($candidates as $candidate): ?>
                            <tr class="row">
                                <td>
                                    <span class="badge badge-position">
                                        <?php echo $esc($candidate[COL_POSITION]); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-party">
                                        <?php echo $esc($candidate[COL_PARTY] ?: 'Independent'); ?>
                                    </span>
                                </td>
                                <td class="name-cell"><?php echo $esc($candidate[COL_FIRST_NAME]); ?></td>
                                <td class="name-cell"><?php echo $esc($candidate[COL_LAST_NAME]); ?></td>
                                <td>
                                    <span class="badge badge-year">
                                        <?php echo $esc($candidate[COL_YEAR]); ?>
                                    </span>
                                </td>
                                <td title="<?php echo $esc($candidate[COL_COURSE]); ?>">
                                    <span class="badge badge-course">
                                        <?php echo $esc($COURSE_ACRONYMS[$candidate[COL_COURSE]] ?? $candidate[COL_COURSE]); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-department">
                                        <?php echo $esc($candidate[COL_DEPARTMENT]); ?>
                                    </span>
                                </td>
                                <td style="text-align:center;">
                                    <span class="votes-count">
                                        <?php echo $voteCounts[$candidate[CANDIDATE_ID]] ?? 0; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn js-view" 
                                                data-candidate='<?php echo json_encode($candidate, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>'>
                                            <i class="fa fa-eye"></i> View
                                        </button>

                                        <a class="btn" href="edit_candidate.php?id=<?php echo $candidate[CANDIDATE_ID]; ?>">
                                            <i class="fa fa-pen"></i> Edit
                                        </a>

                                        <form method="POST" action="<?php echo $esc($_SERVER['PHP_SELF']); ?>" 
                                              style="display:inline" 
                                              onsubmit="return confirmDelete(this)">
                                            <input type="hidden" name="csrf_token" value="<?php echo $esc($csrf); ?>">
                                            <input type="hidden" name="delete_id" value="<?php echo $candidate[CANDIDATE_ID]; ?>">
                                            <input type="hidden" name="page" value="<?php echo $filters['page']; ?>">
                                            <input type="hidden" name="per_page" value="<?php echo $filters['per_page']; ?>">
                                            <button type="submit" class="btn btn-danger">
                                                <i class="fa fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalRecords > 0): ?>
            <div class="pagination">
                <div class="per-page-selector">
                    <label for="perPageSelect">Rows per page:</label>
                    <select id="perPageSelect" onchange="changePerPage(this.value)">
                        <option value="10" <?php echo $filters['per_page'] == 10 ? 'selected' : ''; ?>>10</option>
                        <option value="25" <?php echo $filters['per_page'] == 25 ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo $filters['per_page'] == 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $filters['per_page'] == 100 ? 'selected' : ''; ?>>100</option>
                    </select>
                </div>

                <div class="page-info">
                    Showing <?php echo min(($filters['page'] - 1) * $filters['per_page'] + 1, $totalRecords); ?> 
                    to <?php echo min($filters['page'] * $filters['per_page'], $totalRecords); ?> 
                    of <?php echo $totalRecords; ?>
                </div>

                <div class="pagination-controls">
                    <?php if ($filters['page'] > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>" class="page-btn">
                            <i class="fa fa-angles-left"></i> First
                        </a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $filters['page'] - 1])); ?>" class="page-btn">
                            <i class="fa fa-angle-left"></i> Prev
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">
                            <i class="fa fa-angles-left"></i> First
                        </span>
                        <span class="page-btn disabled">
                            <i class="fa fa-angle-left"></i> Prev
                        </span>
                    <?php endif; ?>

                    <?php for ($i = max(1, $filters['page'] - 2); $i <= min($totalPages, $filters['page'] + 2); $i++): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                           class="page-btn <?php echo $i == $filters['page'] ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($filters['page'] < $totalPages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $filters['page'] + 1])); ?>" class="page-btn">
                            Next <i class="fa fa-angle-right"></i>
                        </a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $totalPages])); ?>" class="page-btn">
                            Last <i class="fa fa-angles-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">
                            Next <i class="fa fa-angle-right"></i>
                        </span>
                        <span class="page-btn disabled">
                            Last <i class="fa fa-angles-right"></i>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- View Modal -->
    <div id="viewModalOverlay" class="modal-overlay" aria-hidden="true">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="viewModalTitle">
            <div class="modal-header">
                <h3 id="viewModalTitle">Candidate Details</h3>
                <button class="modal-close" id="viewModalClose" title="Close">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-photo">
                    <img id="viewPhoto" src="" alt="Candidate photo">
                </div>
                <div class="modal-content">
                    <div class="modal-meta"><strong>Position:</strong> <span id="viewPos"></span></div>
                    <div class="modal-meta"><strong>Party:</strong> <span id="viewParty"></span></div>
                    <div class="modal-meta"><strong>Name:</strong> <span id="viewName"></span></div>
                    <div class="modal-meta"><strong>Year:</strong> <span id="viewYear"></span></div>
                    <div class="modal-meta"><strong>Course:</strong> <span id="viewCourse"></span></div>
                    <div class="modal-meta"><strong>Department:</strong> <span id="viewDept"></span></div>
                    <div class="modal-meta"><strong>Campus:</strong> <span id="viewCampus"></span></div>
                    <div class="modal-qualification">
                        <strong>Qualification:</strong>
                        <div id="viewQual" style="margin-top:6px;color:#334;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Filter functionality
        document.addEventListener('DOMContentLoaded', function() {
            initializeFilters();
            initializeSearch();
            initializeModal();
            initializePagination();
        });

        function initializeFilters() {
            const departmentSelect = document.getElementById('department');
            const courseSelect = document.getElementById('course');
            
            if (departmentSelect) {
                departmentSelect.addEventListener('change', function() {
                    updateCourses(this.value);
                    submitFilters();
                });
            }

            if (courseSelect) {
                courseSelect.addEventListener('change', submitFilters);
            }

            document.getElementById('position').addEventListener('change', submitFilters);
        }

        function updateCourses(department) {
            // This would typically fetch courses via AJAX based on department
            // For now, we'll rely on the server-side rendering
        }

        function submitFilters() {
            document.getElementById('filtersForm').submit();
        }

        function initializeSearch() {
            const searchInput = document.getElementById('liveSearch');
            const clearButton = document.getElementById('clearSearch');
            const tableBody = document.querySelector('#candidateTable tbody');

            if (!searchInput || !tableBody) return;

            const rows = Array.from(tableBody.querySelectorAll('tr.row'));

            searchInput.addEventListener('input', function() {
                const term = this.value.trim().toLowerCase();
                clearButton.style.display = term ? 'block' : 'none';
                
                filterTableRows(term, rows, tableBody);
                updateExportQuery(term);
            });

            clearButton.addEventListener('click', function() {
                searchInput.value = '';
                clearButton.style.display = 'none';
                filterTableRows('', rows, tableBody);
                updateExportQuery('');
            });

            clearButton.style.display = searchInput.value ? 'block' : 'none';
        }

        function filterTableRows(term, rows, tableBody) {
            let visibleCount = 0;

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const isVisible = !term || text.includes(term);
                row.style.display = isVisible ? '' : 'none';
                if (isVisible) visibleCount++;
            });

            // Show/hide no results message
            let noResults = tableBody.querySelector('.no-rows');
            if (visibleCount === 0 && !noResults) {
                noResults = document.createElement('tr');
                noResults.className = 'no-rows';
                noResults.innerHTML = '<td colspan="9" style="text-align:center;color:#666;padding:24px;">No candidates match your search.</td>';
                tableBody.appendChild(noResults);
            } else if (visibleCount > 0 && noResults) {
                noResults.remove();
            }
        }

        function updateExportQuery(term) {
            const exportInput = document.getElementById('exportQ');
            if (exportInput) {
                exportInput.value = term;
            }
        }

        function initializeModal() {
            const modal = document.getElementById('viewModalOverlay');
            const closeBtn = document.getElementById('viewModalClose');

            if (!modal) return;

            // Close modal handlers
            closeBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
            });

            // View button handlers
            document.addEventListener('click', function(e) {
                if (e.target.closest('.js-view')) {
                    e.preventDefault();
                    const button = e.target.closest('.js-view');
                    const candidateData = JSON.parse(button.dataset.candidate);
                    openModal(candidateData);
                }
            });
        }

        function openModal(candidate) {
            const modal = document.getElementById('viewModalOverlay');
            const photo = document.getElementById('viewPhoto');
            const title = document.getElementById('viewModalTitle');
            
            // Set modal content
            photo.src = candidate.Photo ? candidate.Photo : 'upload/placeholder.png';
            photo.alt = `${candidate.FirstName} ${candidate.LastName}`;
            title.textContent = `${candidate.FirstName} ${candidate.LastName}`;
            
            document.getElementById('viewPos').textContent = candidate.Position || 'N/A';
            document.getElementById('viewParty').textContent = candidate.Party || 'Independent';
            document.getElementById('viewName').textContent = `${candidate.FirstName} ${candidate.MiddleInitial || ''} ${candidate.LastName}`.trim();
            document.getElementById('viewYear').textContent = candidate.Year || 'N/A';
            document.getElementById('viewCourse').textContent = candidate.Course || 'N/A';
            document.getElementById('viewDept').textContent = candidate.Department || 'N/A';
            document.getElementById('viewCampus').textContent = candidate.Campus || 'N/A';
            document.getElementById('viewQual').textContent = candidate.qualification || 'No qualifications provided.';

            // Show modal
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
        }

        function closeModal() {
            const modal = document.getElementById('viewModalOverlay');
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
        }

        function initializePagination() {
            // Per page selector is handled by the onchange attribute
        }

        function changePerPage(value) {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.set('per_page', value);
            urlParams.set('page', '1');
            window.location.search = urlParams.toString();
        }

        function confirmDelete(form) {
            if (!confirm('Are you sure you want to delete this candidate? This action cannot be undone.')) {
                return false;
            }
            
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Deleting...';
            submitBtn.disabled = true;
            
            return true;
        }

        // Auto-dismiss flash messages
        const flash = document.getElementById('flash');
        if (flash) {
            setTimeout(() => {
                flash.classList.add('hide');
                setTimeout(() => flash.remove(), 400);
            }, 3000);
        }
    </script>
</body>
</html>

<?php
// PHP Functions

function handleDeleteCandidate($conn, $filters) {
    $delete_id = (int)($_POST['delete_id'] ?? 0);
    $posted_csrf = $_POST['csrf_token'] ?? '';

    // CSRF validation
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $_SESSION['flash_error'] = 'Invalid security token.';
        redirectBack($filters);
    }

    mysqli_begin_transaction($conn);
    
    try {
        // Get photo for cleanup
        $photo = getCandidatePhoto($conn, $delete_id);
        
        // Delete votes
        deleteVotes($conn, $delete_id);
        
        // Delete candidate
        deleteCandidate($conn, $delete_id);
        
        mysqli_commit($conn);
        
        // Clean up photo file
        if (!empty($photo)) {
            deletePhotoFile($photo);
        }
        
        $_SESSION['flash_success'] = 'Candidate deleted successfully.';
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        error_log('Delete error: ' . $e->getMessage());
        $_SESSION['flash_error'] = 'Failed to delete candidate.';
    }
    
    redirectBack($filters);
}

function getCandidatePhoto($conn, $candidateId) {
    $sql = "SELECT " . COL_PHOTO . " FROM " . TABLE_CANDIDATE . " WHERE " . CANDIDATE_ID . " = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) return '';
    
    mysqli_stmt_bind_param($stmt, 'i', $candidateId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $photo = '';
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        $photo = $row[COL_PHOTO] ?? '';
    }
    
    mysqli_stmt_close($stmt);
    return $photo;
}

function deleteVotes($conn, $candidateId) {
    $sql = "DELETE FROM votes WHERE CandidateID = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $candidateId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function deleteCandidate($conn, $candidateId) {
    $sql = "DELETE FROM " . TABLE_CANDIDATE . " WHERE " . CANDIDATE_ID . " = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $candidateId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

function deletePhotoFile($photo) {
    if (empty($photo)) return;
    
    $filePath = __DIR__ . '/' . ltrim($photo, '/');
    $realPath = realpath($filePath);
    $rootDir = realpath(__DIR__);
    
    // Security check: ensure file is within application directory
    if ($realPath && $rootDir && strpos($realPath, $rootDir) === 0 && is_file($realPath)) {
        @unlink($realPath);
    }
}

function redirectBack($filters) {
    $queryParams = [
        'department' => $filters['department'],
        'course' => $filters['course'],
        'position' => $filters['position'],
        'campus' => $filters['campus'],
        'q' => $filters['search'],
        'page' => $filters['page'],
        'per_page' => $filters['per_page']
    ];
    
    $queryString = http_build_query($queryParams);
    header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $queryString);
    exit;
}

function getFilterData($conn) {
    global $POSITION_ORDER;
    
    // Departments
    $departments = ['All'];
    $result = mysqli_query($conn, 
        "SELECT DISTINCT " . COL_DEPARTMENT . " 
         FROM " . TABLE_CANDIDATE . " 
         WHERE " . COL_DEPARTMENT . " IS NOT NULL 
         AND TRIM(" . COL_DEPARTMENT . ") != '' 
         ORDER BY " . COL_DEPARTMENT
    );
    
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $departments[] = $row[COL_DEPARTMENT];
    }
    
    // Positions
    $positions = array_merge(['All'], $POSITION_ORDER);
    
    // Courses (initially all)
    $courses = ['All'];
    $result = mysqli_query($conn,
        "SELECT DISTINCT " . COL_COURSE . " 
         FROM " . TABLE_CANDIDATE . " 
         WHERE " . COL_COURSE . " IS NOT NULL 
         AND TRIM(" . COL_COURSE . ") != '' 
         ORDER BY " . COL_COURSE
    );
    
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $courses[] = $row[COL_COURSE];
    }
    
    return [
        'departments' => $departments,
        'positions' => $positions,
        'courses' => $courses
    ];
}

function getCandidates($conn, $filters) {
    $where = [];
    $params = [];
    $types = '';
    
    // Build WHERE clause
    if ($filters['department'] !== 'All') {
        $where[] = 'c.' . COL_DEPARTMENT . ' = ?';
        $params[] = $filters['department'];
        $types .= 's';
    }
    
    if ($filters['course'] !== 'All') {
        $where[] = 'c.' . COL_COURSE . ' = ?';
        $params[] = $filters['course'];
        $types .= 's';
    }
    
    if ($filters['position'] !== 'All') {
        $where[] = 'c.' . COL_POSITION . ' = ?';
        $params[] = $filters['position'];
        $types .= 's';
    }
    
    $where[] = 'c.' . COL_CAMPUS . ' = ?';
    $params[] = $filters['campus'];
    $types .= 's';
    
    $whereClause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    
    // Get total count
    $countSql = "SELECT COUNT(*) as total FROM " . TABLE_CANDIDATE . " c" . $whereClause;
    $totalRecords = 0;
    
    $stmt = mysqli_prepare($conn, $countSql);
    if ($stmt) {
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $totalRecords = (int)$row['total'];
        }
        mysqli_stmt_close($stmt);
    }
    
    $totalPages = ceil($totalRecords / $filters['per_page']);
    $offset = ($filters['page'] - 1) * $filters['per_page'];
    
    // Get candidates
    $sql = "SELECT c.* FROM " . TABLE_CANDIDATE . " c" . $whereClause . " 
            ORDER BY FIELD(c." . COL_POSITION . ", 'Governor', 'Vice-Governor', 'Treasurer', 'Auditor', 'Social Media Manager', 'Representative'), 
                     c." . COL_PARTY . ", c." . COL_LAST_NAME . ", c." . COL_FIRST_NAME . " 
            LIMIT ? OFFSET ?";
    
    $types .= 'ii';
    $params[] = $filters['per_page'];
    $params[] = $offset;
    
    $candidates = [];
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($result && $row = mysqli_fetch_assoc($result)) {
            $candidates[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    
    // Get vote counts
    $voteCounts = getVoteCounts($conn, $candidates);
    
    return [
        'candidates' => $candidates,
        'vote_counts' => $voteCounts,
        'total_records' => $totalRecords,
        'total_pages' => $totalPages
    ];
}

function getVoteCounts($conn, $candidates) {
    if (empty($candidates)) return [];
    
    $candidateIds = array_map(function($candidate) {
        return (int)$candidate[CANDIDATE_ID];
    }, $candidates);
    
    $idList = implode(',', $candidateIds);
    $voteCounts = [];
    
    $sql = "SELECT CandidateID, COUNT(*) as count 
            FROM votes 
            WHERE CandidateID IN ($idList) 
            GROUP BY CandidateID";
    
    $result = mysqli_query($conn, $sql);
    
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $voteCounts[(int)$row['CandidateID']] = (int)$row['count'];
    }
    
    return $voteCounts;
}
?>