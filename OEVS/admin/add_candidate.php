<?php
declare(strict_types=1);

include('session.php');
include('dbcon.php');

class CandidateFormConfig {
    public const ALLOWED_POSITIONS = [
        'Governor', 'Vice-Governor', 'Secretary', 'Treasurer', 
        'Auditor', 'Social-Media Manager', 'Representative'
    ];

    public const ALLOWED_YEARS = ['1st year', '2nd year', '3rd year', '4th year'];
    
    public const ALLOWED_GENDERS = ['Male', 'Female', 'Other'];
    
    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    public const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB

    public const DEPT_COURSES = [
        'CMA' => [
            '__COLLEGE__' => 'College of Management and Accountancy',
            'Bachelor of Science in Accountancy',
            'Bachelor of Science in Business Administration',
            'Bachelor of Science in Management Accounting',
            'Bachelor of Science in Accounting Information System',
            'Bachelor of Science in Entrepreneurship',
            'Bachelor of Science in Hospitality Management',
            'Bachelor of Science in Tourism Management',
        ],
        'CELA' => [
            '__COLLEGE__' => 'College of Education and Liberal Arts',
            'Bachelor of Science in Elementary Education',
            'Bachelor of Science in Secondary Education',
            'Bachelor of Science in Political Science',
        ],
        'CCJE' => [
            '__COLLEGE__' => 'College of Criminal Justice Education',
            'Bachelor of Science in Criminology',
        ],
        'COE' => [
            '__COLLEGE__' => 'College of Engineering',
            'Bachelor of Science in Civil Engineering',
        ],
        'CAHS' => [
            '__COLLEGE__' => 'College of Allied Health Sciences',
            'Bachelor of Science in Nursing',
            'Bachelor of Science in Pharmacy',
            'Bachelor of Science in Midwifery',
        ],
        'CIT' => [
            '__COLLEGE__' => 'College of Information Technology',
            'Bachelor of Science in Information Technology',
        ],
        'CAS' => [
            '__COLLEGE__' => 'College of Arts and Sciences',
        ],
    ];

    public static function getAllCourses(): array {
        $all = [];
        foreach (self::DEPT_COURSES as $dept => $list) {
            foreach ($list as $k => $v) {
                if ($k === '__COLLEGE__') continue;
                $all[] = $v;
            }
        }
        return array_unique($all);
    }
}

class FormHelper {
    public static function slugify(string $s): string {
        return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $s), '-'));
    }

    public static function isNumericType(string $type): bool {
        $numericTypes = ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'decimal', 'float', 'double', 'real', 'bit'];
        return in_array(strtolower($type), $numericTypes);
    }

    public static function isDatetimeType(string $type): bool {
        $datetimeTypes = ['timestamp', 'datetime', 'date', 'time', 'year'];
        return in_array(strtolower($type), $datetimeTypes);
    }

    public static function getParamType(string $type): string {
        $type = strtolower($type);
        if (in_array($type, ['decimal', 'float', 'double', 'real'])) return 'd';
        if (in_array($type, ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'bit'])) return 'i';
        return 's';
    }
}

class FileUploader {
    private string $uploadDir;
    private array $errors = [];

    public function __construct(string $uploadDir) {
        $this->uploadDir = $uploadDir;
        $this->ensureUploadDir();
    }

    private function ensureUploadDir(): void {
        if (!is_dir($this->uploadDir)) {
            @mkdir($this->uploadDir, 0775, true);
        }
        
        if (!is_dir($this->uploadDir) || !is_writable($this->uploadDir)) {
            $this->errors[] = 'Upload folder not writable: ' . htmlspecialchars($this->uploadDir);
        }
    }

    public function upload(array $file): ?string {
        if (empty($file) || (int)($file['error'] ?? 0) === UPLOAD_ERR_NO_FILE) {
            $this->errors[] = 'Candidate photo is required.';
            return null;
        }

        $error = (int)$file['error'];
        if ($error !== UPLOAD_ERR_OK) {
            $this->errors[] = 'Error uploading file (code: ' . $error . ').';
            return null;
        }

        if ($file['size'] > CandidateFormConfig::MAX_FILE_SIZE) {
            $this->errors[] = 'Photo must be 5MB or smaller.';
            return null;
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || !in_array($imageInfo['mime'], CandidateFormConfig::ALLOWED_MIME_TYPES, true)) {
            $this->errors[] = 'Allowed image types: JPG, PNG, WEBP.';
            return null;
        }

        return $this->saveFile($file, $imageInfo['mime']);
    }

    private function saveFile(array $file, string $mime): ?string {
        $ext = $this->getFileExtension($file['name'], $mime);
        $uniqueName = $this->generateUniqueFilename($file['name'], $ext);
        $destination = $this->uploadDir . DIRECTORY_SEPARATOR . $uniqueName;

        if (!@move_uploaded_file($file['tmp_name'], $destination)) {
            $this->errors[] = 'Failed to save uploaded image.';
            return null;
        }

        @chmod($destination, 0644);
        return 'images/candidates/' . $uniqueName;
    }

    private function getFileExtension(string $filename, string $mime): string {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (!in_array($ext, $allowedExts)) {
            return match($mime) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg'
            };
        }
        
        return $ext;
    }

    private function generateUniqueFilename(string $originalName, string $ext): string {
        $safeName = FormHelper::slugify(pathinfo($originalName, PATHINFO_FILENAME));
        $unique = date('YmdHis') . '-' . bin2hex(random_bytes(4));
        return $safeName . '-' . $unique . '.' . $ext;
    }

    public function getErrors(): array {
        return $this->errors;
    }
}

class CandidateValidator {
    private array $errors = [];
    private array $data;

    public function __construct(array $postData) {
        $this->data = $postData;
    }

    public function validate(): bool {
        $this->validatePosition();
        $this->validateRequiredFields();
        $this->validateGender();
        $this->validateYear();
        $this->validateDepartment();
        $this->validateCourse();
        
        return empty($this->errors);
    }

    private function validatePosition(): void {
        if (empty($this->data['position']) || 
            !in_array($this->data['position'], CandidateFormConfig::ALLOWED_POSITIONS, true)) {
            $this->errors[] = 'Please choose a valid Position.';
        }
    }

    private function validateRequiredFields(): void {
        if (empty($this->data['firstname'])) $this->errors[] = 'First Name is required.';
        if (empty($this->data['lastname'])) $this->errors[] = 'Last Name is required.';
    }

    private function validateGender(): void {
        if (empty($this->data['gender']) || 
            !in_array($this->data['gender'], CandidateFormConfig::ALLOWED_GENDERS, true)) {
            $this->errors[] = 'Please select a valid Gender.';
        }
    }

    private function validateYear(): void {
        if (empty($this->data['year']) || 
            !in_array($this->data['year'], CandidateFormConfig::ALLOWED_YEARS, true)) {
            $this->errors[] = 'Please select a valid Year level.';
        }
    }

    private function validateDepartment(): void {
        $deptKeys = array_keys(CandidateFormConfig::DEPT_COURSES);
        if (empty($this->data['department']) || !in_array($this->data['department'], $deptKeys, true)) {
            $this->errors[] = 'Please choose a valid Department.';
        }
    }

    private function validateCourse(): void {
        if (empty($this->data['department']) || empty($this->data['course'])) {
            return;
        }

        $validCourses = $this->getValidCoursesForDepartment($this->data['department']);
        if (!in_array($this->data['course'], $validCourses, true)) {
            $this->errors[] = 'Please choose a valid Course for the selected Department.';
        }
    }

    private function getValidCoursesForDepartment(string $department): array {
        if ($department === 'CAS') {
            return CandidateFormConfig::getAllCourses();
        }
        
        $courses = [];
        foreach (CandidateFormConfig::DEPT_COURSES[$department] as $k => $v) {
            if ($k === '__COLLEGE__') continue;
            $courses[] = $v;
        }
        return $courses;
    }

    public function getErrors(): array {
        return $this->errors;
    }
}

class CandidateManager {
    private mysqli $conn;
    private array $errors = [];

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    public function insertCandidate(array $data): bool {
        $columnInfo = $this->getTableMetadata();
        if (!$columnInfo) {
            $this->errors[] = 'Cannot read table metadata for `candidate`.';
            return false;
        }

        $insertData = $this->buildInsertData($data, $columnInfo);
        if (empty($insertData)) {
            $this->errors[] = 'No insertable columns resolved from table metadata.';
            return false;
        }

        return $this->executeInsert($insertData, $columnInfo);
    }

    private function getTableMetadata(): array {
        $metadata = [];
        $query = $this->conn->query("
            SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'candidate'
            ORDER BY ORDINAL_POSITION
        ");

        if (!$query) return [];

        while ($row = $query->fetch_assoc()) {
            $metadata[$row['COLUMN_NAME']] = $row;
        }
        $query->free();

        return $metadata;
    }

    private function buildInsertData(array $formData, array $columnInfo): array {
        $baseData = [
            'Position' => $formData['position'],
            'Party' => $formData['party'] ?? '',
            'FirstName' => $formData['firstname'],
            'LastName' => $formData['lastname'],
            'MiddleName' => $formData['middlename'] ?? '',
            'Gender' => $formData['gender'],
            'Year' => $formData['year'],
            'Department' => $formData['department'],
            'Course' => $formData['course'],
            'Photo' => $formData['photo'],
            'Qualification' => $formData['qualification'] ?? '',
            'Campus' => 'Au South'
        ];

        $insertData = [];
        foreach ($columnInfo as $column => $info) {
            if (str_contains(strtolower($info['EXTRA']), 'auto_increment')) {
                continue;
            }

            if (array_key_exists($column, $baseData)) {
                $insertData[$column] = $baseData[$column];
                continue;
            }

            if ($this->shouldSkipColumn($info)) {
                continue;
            }

            $insertData[$column] = $this->getDefaultValue($info['DATA_TYPE']);
        }

        return $insertData;
    }

    private function shouldSkipColumn(array $columnInfo): bool {
        $nullable = strtoupper($columnInfo['IS_NULLABLE']) === 'YES';
        $hasDefault = !is_null($columnInfo['COLUMN_DEFAULT']);
        return $nullable || $hasDefault;
    }

    private function getDefaultValue(string $dataType): mixed {
        return match(strtolower($dataType)) {
            'json' => '{}',
            'date' => date('Y-m-d'),
            'time' => date('H:i:s'),
            'timestamp', 'datetime' => date('Y-m-d H:i:s'),
            default => (FormHelper::isNumericType($dataType) ? 0 : '')
        };
    }

    private function executeInsert(array $insertData, array $columnInfo): bool {
        $columns = array_keys($insertData);
        $placeholders = array_fill(0, count($columns), '?');
        $values = array_values($insertData);
        
        $types = '';
        foreach ($columns as $column) {
            $dataType = $columnInfo[$column]['DATA_TYPE'] ?? 'varchar';
            $types .= FormHelper::getParamType($dataType);
        }

        $sql = "INSERT INTO `candidate` (`" . implode('`,`', $columns) . "`) 
                VALUES (" . implode(',', $placeholders) . ")";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->errors[] = 'Database error preparing statement.';
            return false;
        }

        $stmt->bind_param($types, ...$values);
        
        try {
            $result = $stmt->execute();
            $stmt->close();
            return $result;
        } catch (Throwable $e) {
            $this->errors[] = 'Database error: ' . htmlspecialchars($e->getMessage());
            $stmt->close();
            return false;
        }
    }

    public function getErrors(): array {
        return $this->errors;
    }
}

// Main execution
$errors = [];
$uploadDir = dirname(__DIR__) . '/images/candidates';
$ALL_COURSES = CandidateFormConfig::getAllCourses();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input data
    $postData = array_map('trim', $_POST);
    
    // Validate form data
    $validator = new CandidateValidator($postData);
    if (!$validator->validate()) {
        $errors = $validator->getErrors();
    }

    // Handle file upload
    $photoPath = null;
    if (empty($errors)) {
        $uploader = new FileUploader($uploadDir);
        $photoPath = $uploader->upload($_FILES['photo'] ?? []);
        $errors = array_merge($errors, $uploader->getErrors());
    }

    // Insert into database
    if (empty($errors) && $photoPath) {
        $postData['photo'] = $photoPath;
        $candidateManager = new CandidateManager($conn);
        
        if ($candidateManager->insertCandidate($postData)) {
            header("Location: candidates.php?added=1&name=" . 
                   urlencode($postData['firstname'] . ' ' . $postData['lastname']));
            exit;
        } else {
            $errors = array_merge($errors, $candidateManager->getErrors());
            // Clean up uploaded file if database insert failed
            if ($photoPath) {
                $fullPath = dirname(__DIR__) . '/' . $photoPath;
                if (file_exists($fullPath)) {
                    @unlink($fullPath);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Candidate - Online Voting System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #0b4bb3;
            --primary-600: #0a43a1;
            --bg: #f5f7fb;
            --card: #ffffff;
            --border: #e5e7eb;
            --ink: #0f172a;
            --ink-60: #475569;
            --shadow: 0 8px 24px rgba(15,23,42,.06);
            --radius: 14px;
            --error: #dc2626;
            --error-bg: #fef2f2;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--bg);
            font-family: 'Inter', system-ui, sans-serif;
            color: var(--ink);
            line-height: 1.5;
        }

        .container {
            max-width: 1000px;
            margin: 28px auto;
            padding: 0 18px;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 20px;
            border-bottom: 1px solid var(--border);
            background: var(--bg);
        }

        .card-header i {
            color: var(--primary);
            font-size: 1.25rem;
        }

        .card-header h1 {
            font-size: 1.25rem;
            font-weight: 600;
            margin: 0;
        }

        .card-body {
            padding: 24px;
        }

        .alert-error {
            padding: 16px;
            border-radius: 12px;
            border: 1px solid var(--error);
            background: var(--error-bg);
            color: var(--error);
            margin-bottom: 20px;
        }

        .alert-error strong {
            display: block;
            margin-bottom: 8px;
        }

        .alert-error ul {
            margin: 8px 0 0 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-section {
            grid-column: 1 / -1;
            margin: 24px 0 8px;
            font-size: 0.75rem;
            color: var(--ink-60);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            font-weight: 700;
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-field.full-width {
            grid-column: 1 / -1;
        }

        label {
            font-weight: 600;
            font-size: 0.875rem;
        }

        .help-text {
            font-size: 0.75rem;
            color: var(--ink-60);
            margin-top: -4px;
        }

        input[type="text"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 0.875rem;
            outline: none;
            background: #fff;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        input[type="text"]:focus,
        select:focus,
        textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(11, 75, 179, 0.1);
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .image-preview {
            margin-top: 12px;
            max-height: 120px;
            border-radius: 10px;
            border: 1px solid var(--border);
            display: none;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border-radius: 10px;
            border: 1px solid transparent;
            font-weight: 600;
            font-size: 0.875rem;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: var(--primary);
            color: #fff;
        }

        .btn-primary:hover {
            background: var(--primary-600);
        }

        .btn-secondary {
            background: #eef2ff;
            color: #1e3a8a;
            border-color: #c7d2fe;
        }

        .btn-secondary:hover {
            background: #e0e7ff;
        }
    </style>
</head>
<body>

<?php include('header.php'); ?>

<div class="container">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-user-plus"></i>
            <h1>Add Candidate</h1>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <strong>Please fix the following errors:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" autocomplete="off" novalidate>
                <div class="form-grid">
                    <div class="form-section">Basic Details</div>

                    <div class="form-field">
                        <label for="position">Position *</label>
                        <select id="position" name="position" required>
                            <option value="">Select position</option>
                            <?php foreach (CandidateFormConfig::ALLOWED_POSITIONS as $position): ?>
                                <option value="<?= htmlspecialchars($position) ?>" 
                                    <?= ($_POST['position'] ?? '') === $position ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($position) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="party">Party</label>
                        <input type="text" id="party" name="party" 
                               value="<?= htmlspecialchars($_POST['party'] ?? '') ?>" 
                               placeholder="e.g., Team 2">
                        <div class="help-text">Leave blank if independent</div>
                    </div>

                    <div class="form-field">
                        <label for="firstname">First Name *</label>
                        <input type="text" id="firstname" name="firstname" 
                               value="<?= htmlspecialchars($_POST['firstname'] ?? '') ?>" 
                               placeholder="e.g., Juan" required>
                    </div>

                    <div class="form-field">
                        <label for="lastname">Last Name *</label>
                        <input type="text" id="lastname" name="lastname" 
                               value="<?= htmlspecialchars($_POST['lastname'] ?? '') ?>" 
                               placeholder="e.g., Dela Cruz" required>
                    </div>

                    <div class="form-field">
                        <label for="middlename">Middle Name</label>
                        <input type="text" id="middlename" name="middlename" 
                               value="<?= htmlspecialchars($_POST['middlename'] ?? '') ?>" 
                               placeholder="Optional">
                    </div>

                    <div class="form-field">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required>
                            <option value="">Select gender</option>
                            <?php foreach (CandidateFormConfig::ALLOWED_GENDERS as $gender): ?>
                                <option value="<?= $gender ?>" 
                                    <?= ($_POST['gender'] ?? '') === $gender ? 'selected' : '' ?>>
                                    <?= $gender ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-field">
                        <label for="year">Year Level *</label>
                        <select id="year" name="year" required>
                            <option value="">Select year level</option>
                            <?php foreach (CandidateFormConfig::ALLOWED_YEARS as $year): ?>
                                <option value="<?= $year ?>" 
                                    <?= ($_POST['year'] ?? '') === $year ? 'selected' : '' ?>>
                                    <?= $year ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-section">Academic Information</div>

                    <div class="form-field">
                        <label for="department">Department *</label>
                        <select id="department" name="department" required>
                            <option value="">Select department</option>
                            <?php foreach (CandidateFormConfig::DEPT_COURSES as $deptKey => $list): ?>
                                <option value="<?= $deptKey ?>" 
                                    <?= ($_POST['department'] ?? '') === $deptKey ? 'selected' : '' ?>>
                                    <?= $deptKey ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="help-text">Saves acronym (e.g., CMA, CAS, CIT)</div>
                    </div>

                    <div class="form-field">
                        <label for="course">Course *</label>
                        <select id="course" name="course" required>
                            <option value="">Select course</option>
                            <?php
                            $selectedDept = $_POST['department'] ?? '';
                            $selectedCourse = $_POST['course'] ?? '';
                            
                            if ($selectedDept) {
                                $courses = ($selectedDept === 'CAS') 
                                    ? $ALL_COURSES 
                                    : array_filter(
                                        CandidateFormConfig::DEPT_COURSES[$selectedDept],
                                        fn($k) => $k !== '__COLLEGE__',
                                        ARRAY_FILTER_USE_KEY
                                    );
                                
                                foreach ($courses as $course) {
                                    $selected = ($selectedCourse === $course) ? 'selected' : '';
                                    echo '<option value="' . htmlspecialchars($course) . '" ' . $selected . '>' . htmlspecialchars($course) . '</option>';
                                }
                            }
                            ?>
                        </select>
                        <div class="help-text">CAS lists every course across colleges</div>
                    </div>

                    <div class="form-section">About the Candidate</div>

                    <div class="form-field full-width">
                        <label for="qualification">Qualification / Bio</label>
                        <textarea id="qualification" name="qualification" 
                                  placeholder="Optional: short candidate bio/qualification"><?= htmlspecialchars($_POST['qualification'] ?? '') ?></textarea>
                    </div>

                    <div class="form-field full-width">
                        <label for="photo">Photo * (JPG/PNG/WEBP, ≤ 5MB)</label>
                        <input type="file" id="photo" name="photo" 
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                        <img id="preview" class="image-preview" alt="Preview">
                        <div class="help-text">Required field. Supported formats: JPG, PNG, WEBP</div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Candidate
                    </button>
                    <a href="candidates.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Candidates
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const departmentCourses = <?= json_encode(array_map(
        fn($dept) => array_filter($dept, fn($k) => $k !== '__COLLEGE__', ARRAY_FILTER_USE_KEY),
        CandidateFormConfig::DEPT_COURSES
    ), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;

    const allCourses = <?= json_encode($ALL_COURSES, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;
    departmentCourses.CAS = allCourses;

    document.getElementById('department').addEventListener('change', function() {
        const department = this.value;
        const courseSelect = document.getElementById('course');
        
        // Clear existing options
        courseSelect.innerHTML = '<option value="">Select course</option>';
        
        if (department && departmentCourses[department]) {
            departmentCourses[department].forEach(course => {
                const option = document.createElement('option');
                option.value = course;
                option.textContent = course;
                courseSelect.appendChild(option);
            });
        }
    });

    // Image preview functionality
    document.getElementById('photo').addEventListener('change', function(event) {
        const file = event.target.files[0];
        const preview = document.getElementById('preview');
        
        if (file && file.type.startsWith('image/')) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        } else {
            preview.style.display = 'none';
        }
    });
</script>
</body>
</html>