<?php
require_once 'config.php';
requireAdmin();

// ประมวลผลการดำเนินการ
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        addMessage('error', 'Token ไม่ถูกต้อง');
    } else {
        try {
            $pdo = getDBConnection();
            
            if ($action == 'add') {
                $topic_id = $_POST['topic_id'] ?? 0;
                $question_text = trim($_POST['question_text'] ?? '');
                $option_a = trim($_POST['option_a'] ?? '');
                $option_b = trim($_POST['option_b'] ?? '');
                $option_c = trim($_POST['option_c'] ?? '');
                $option_d = trim($_POST['option_d'] ?? '');
                $correct_answer = $_POST['correct_answer'] ?? '';
                $difficulty_level = $_POST['difficulty_level'] ?? 'medium';
                
                if (empty($topic_id) || empty($question_text) || empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d) || empty($correct_answer)) {
                    addMessage('error', 'กรุณากรอกข้อมูลให้ครบถ้วน');
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO questions (topic_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty_level) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$topic_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $difficulty_level]);
                    addMessage('success', 'เพิ่มข้อสอบสำเร็จ');
                }
            } elseif ($action == 'edit') {
                $id = $_POST['id'] ?? 0;
                $topic_id = $_POST['topic_id'] ?? 0;
                $question_text = trim($_POST['question_text'] ?? '');
                $option_a = trim($_POST['option_a'] ?? '');
                $option_b = trim($_POST['option_b'] ?? '');
                $option_c = trim($_POST['option_c'] ?? '');
                $option_d = trim($_POST['option_d'] ?? '');
                $correct_answer = $_POST['correct_answer'] ?? '';
                $difficulty_level = $_POST['difficulty_level'] ?? 'medium';
                
                if (empty($topic_id) || empty($question_text) || empty($option_a) || empty($option_b) || empty($option_c) || empty($option_d) || empty($correct_answer)) {
                    addMessage('error', 'กรุณากรอกข้อมูลให้ครบถ้วน');
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE questions SET topic_id = ?, question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct_answer = ?, difficulty_level = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute([$topic_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct_answer, $difficulty_level, $id]);
                    addMessage('success', 'แก้ไขข้อสอบสำเร็จ');
                }
            } elseif ($action == 'delete') {
                $id = $_POST['id'] ?? 0;
                
                $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
                $stmt->execute([$id]);
                addMessage('success', 'ลบข้อสอบสำเร็จ');
            }
        } catch (PDOException $e) {
            addMessage('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }
}

// ดึงข้อมูลรายวิชาและหัวข้อ
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("
        SELECT s.id as subject_id, s.subject_name, s.subject_code,
               t.id as topic_id, t.topic_name
        FROM subjects s 
        LEFT JOIN topics t ON s.id = t.subject_id 
        ORDER BY s.subject_name, t.topic_name
    ");
    $subjectsTopics = $stmt->fetchAll();
    
    // จัดกลุ่มข้อมูล
    $subjects = [];
    foreach ($subjectsTopics as $row) {
        if (!isset($subjects[$row['subject_id']])) {
            $subjects[$row['subject_id']] = [
                'id' => $row['subject_id'],
                'name' => $row['subject_name'],
                'code' => $row['subject_code'],
                'topics' => []
            ];
        }
        if ($row['topic_id']) {
            $subjects[$row['subject_id']]['topics'][] = [
                'id' => $row['topic_id'],
                'name' => $row['topic_name']
            ];
        }
    }
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูล');
    $subjects = [];
}

// กรองข้อมูล
$selectedTopicId = $_GET['topic_id'] ?? '';
$selectedSubjectId = $_GET['subject_id'] ?? '';
$whereClause = '';
$params = [];

if (!empty($selectedTopicId)) {
    $whereClause = 'WHERE q.topic_id = ?';
    $params[] = $selectedTopicId;
} elseif (!empty($selectedSubjectId)) {
    $whereClause = 'WHERE t.subject_id = ?';
    $params[] = $selectedSubjectId;
}

// ดึงข้อมูลข้อสอบ
try {
    $sql = "
        SELECT q.*, t.topic_name, s.subject_name, s.subject_code
        FROM questions q 
        JOIN topics t ON q.topic_id = t.id 
        JOIN subjects s ON t.subject_id = s.id 
        $whereClause
        ORDER BY s.subject_name, t.topic_name, q.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $questions = $stmt->fetchAll();
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูลข้อสอบ');
    $questions = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการข้อสอบ - ระบบจัดการคลังข้อสอบ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .sidebar {
            background: white;
            min-height: calc(100vh - 76px);
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .nav-link {
            color: #6c757d;
            border-radius: 10px;
            margin: 2px 0;
            transition: all 0.3s ease;
        }
        .nav-link:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .content-area {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .question-card {
            border-left: 4px solid #667eea;
            margin-bottom: 1rem;
        }
        .option-label {
            font-weight: bold;
            color: #667eea;
        }
        .correct-answer {
            background-color: #d4edda;
            border-color: #c3e6cb;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-journal-text me-2"></i>
                ระบบจัดการคลังข้อสอบ
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= sanitize($_SESSION['full_name']) ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 mb-4">
                <div class="sidebar p-3">
                    <h5 class="mb-3">เมนูหลัก</h5>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i>แดชบอร์ด
                        </a>
                        <a class="nav-link" href="subjects.php">
                            <i class="bi bi-book me-2"></i>จัดการรายวิชา
                        </a>
                        <a class="nav-link" href="topics.php">
                            <i class="bi bi-list-ul me-2"></i>จัดการหัวข้อ
                        </a>
                        <a class="nav-link active" href="questions.php">
                            <i class="bi bi-question-circle me-2"></i>จัดการข้อสอบ
                        </a>
                        <a class="nav-link" href="exam_sets.php">
                            <i class="bi bi-collection me-2"></i>สร้างชุดข้อสอบ
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <div class="content-area p-4">
                    <?php displayMessages(); ?>
                    
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2>
                            <i class="bi bi-question-circle me-2"></i>
                            จัดการข้อสอบ
                        </h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                            <i class="bi bi-plus-circle me-2"></i>
                            เพิ่มข้อสอบ
                        </button>
                    </div>

                    <!-- Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label for="subject_id" class="form-label">กรองตามรายวิชา</label>
                                    <select class="form-select" id="subject_id" name="subject_id" onchange="updateTopics(); this.form.submit()">
                                        <option value="">ทุกรายวิชา</option>
                                        <?php foreach ($subjects as $subject): ?>
                                            <option value="<?= $subject['id'] ?>" <?= $selectedSubjectId == $subject['id'] ? 'selected' : '' ?>>
                                                <?= sanitize($subject['code']) ?> - <?= sanitize($subject['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="topic_id" class="form-label">กรองตามหัวข้อ</label>
                                    <select class="form-select" id="topic_id" name="topic_id" onchange="this.form.submit()">
                                        <option value="">ทุกหัวข้อ</option>
                                        <?php 
                                        if (!empty($selectedSubjectId) && isset($subjects[$selectedSubjectId])) {
                                            foreach ($subjects[$selectedSubjectId]['topics'] as $topic) {
                                                echo '<option value="' . $topic['id'] . '"' . ($selectedTopicId == $topic['id'] ? ' selected' : '') . '>';
                                                echo sanitize($topic['name']);
                                                echo '</option>';
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <a href="questions.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise me-1"></i>
                                        รีเซ็ต
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Questions List -->
                    <?php if (empty($questions)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-question-circle fs-1 text-muted"></i>
                                <h5 class="text-muted mt-3">ยังไม่มีข้อสอบ</h5>
                                <p class="text-muted">เริ่มต้นด้วยการเพิ่มข้อสอบใหม่</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($questions as $index => $question): ?>
                            <div class="card question-card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">
                                            <span class="badge bg-primary me-2"><?= $index + 1 ?></span>
                                            <?= sanitize($question['subject_code']) ?> - <?= sanitize($question['topic_name']) ?>
                                        </h6>
                                        <small class="text-muted">
                                            ระดับความยาก: 
                                            <span class="badge bg-<?= $question['difficulty_level'] == 'easy' ? 'success' : ($question['difficulty_level'] == 'medium' ? 'warning' : 'danger') ?>">
                                                <?= $question['difficulty_level'] == 'easy' ? 'ง่าย' : ($question['difficulty_level'] == 'medium' ? 'ปานกลาง' : 'ยาก') ?>
                                            </span>
                                        </small>
                                    </div>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-outline-warning" onclick="editQuestion(<?= htmlspecialchars(json_encode($question)) ?>)" title="แก้ไข">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-outline-danger" onclick="deleteQuestion(<?= $question['id'] ?>, '<?= sanitize(substr($question['question_text'], 0, 30)) ?>...')" title="ลบ">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h6 class="question-text mb-3"><?= sanitize($question['question_text']) ?></h6>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <div class="p-2 border rounded <?= $question['correct_answer'] == 'A' ? 'correct-answer' : '' ?>">
                                                <span class="option-label">A.</span> <?= sanitize($question['option_a']) ?>
                                                <?= $question['correct_answer'] == 'A' ? '<i class="bi bi-check-circle-fill text-success ms-2"></i>' : '' ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <div class="p-2 border rounded <?= $question['correct_answer'] == 'B' ? 'correct-answer' : '' ?>">
                                                <span class="option-label">B.</span> <?= sanitize($question['option_b']) ?>
                                                <?= $question['correct_answer'] == 'B' ? '<i class="bi bi-check-circle-fill text-success ms-2"></i>' : '' ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <div class="p-2 border rounded <?= $question['correct_answer'] == 'C' ? 'correct-answer' : '' ?>">
                                                <span class="option-label">C.</span> <?= sanitize($question['option_c']) ?>
                                                <?= $question['correct_answer'] == 'C' ? '<i class="bi bi-check-circle-fill text-success ms-2"></i>' : '' ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <div class="p-2 border rounded <?= $question['correct_answer'] == 'D' ? 'correct-answer' : '' ?>">
                                                <span class="option-label">D.</span> <?= sanitize($question['option_d']) ?>
                                                <?= $question['correct_answer'] == 'D' ? '<i class="bi bi-check-circle-fill text-success ms-2"></i>' : '' ?>
                                            </div>
                                        </div>
                                    </div>
                                    <small class="text-muted">สร้างเมื่อ: <?= date('d/m/Y H:i', strtotime($question['created_at'])) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Question Modal -->
    <div class="modal fade" id="addQuestionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>
                        เพิ่มข้อสอบใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="add_subject_select" class="form-label">รายวิชา *</label>
                                <select class="form-select" id="add_subject_select" onchange="updateAddTopics()" required>
                                    <option value="">เลือกรายวิชา</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?= $subject['id'] ?>">
                                            <?= sanitize($subject['code']) ?> - <?= sanitize($subject['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="add_topic_id" class="form-label">หัวข้อ *</label>
                                <select class="form-select" id="add_topic_id" name="topic_id" required>
                                    <option value="">เลือกหัวข้อ</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="add_question_text" class="form-label">คำถาม *</label>
                            <textarea class="form-control" id="add_question_text" name="question_text" rows="3" required></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="add_option_a" class="form-label">ตัวเลือก A *</label>
                                <input type="text" class="form-control" id="add_option_a" name="option_a" required>
                            </div>
                            <div class="col-md-6">
                                <label for="add_option_b" class="form-label">ตัวเลือก B *</label>
                                <input type="text" class="form-control" id="add_option_b" name="option_b" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="add_option_c" class="form-label">ตัวเลือก C *</label>
                                <input type="text" class="form-control" id="add_option_c" name="option_c" required>
                            </div>
                            <div class="col-md-6">
                                <label for="add_option_d" class="form-label">ตัวเลือก D *</label>
                                <input type="text" class="form-control" id="add_option_d" name="option_d" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="add_correct_answer" class="form-label">คำตอบที่ถูกต้อง *</label>
                                <select class="form-select" id="add_correct_answer" name="correct_answer" required>
                                    <option value="">เลือกคำตอบ</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="add_difficulty_level" class="form-label">ระดับความยาก</label>
                                <select class="form-select" id="add_difficulty_level" name="difficulty_level">
                                    <option value="easy">ง่าย</option>
                                    <option value="medium" selected>ปานกลาง</option>
                                    <option value="hard">ยาก</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">เพิ่มข้อสอบ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Question Modal -->
    <div class="modal fade" id="editQuestionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>
                        แก้ไขข้อสอบ
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_subject_select" class="form-label">รายวิชา *</label>
                                <select class="form-select" id="edit_subject_select" onchange="updateEditTopics()" required>
                                    <option value="">เลือกรายวิชา</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?= $subject['id'] ?>">
                                            <?= sanitize($subject['code']) ?> - <?= sanitize($subject['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_topic_id" class="form-label">หัวข้อ *</label>
                                <select class="form-select" id="edit_topic_id" name="topic_id" required>
                                    <option value="">เลือกหัวข้อ</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_question_text" class="form-label">คำถาม *</label>
                            <textarea class="form-control" id="edit_question_text" name="question_text" rows="3" required></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_option_a" class="form-label">ตัวเลือก A *</label>
                                <input type="text" class="form-control" id="edit_option_a" name="option_a" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_option_b" class="form-label">ตัวเลือก B *</label>
                                <input type="text" class="form-control" id="edit_option_b" name="option_b" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_option_c" class="form-label">ตัวเลือก C *</label>
                                <input type="text" class="form-control" id="edit_option_c" name="option_c" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_option_d" class="form-label">ตัวเลือก D *</label>
                                <input type="text" class="form-control" id="edit_option_d" name="option_d" required>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_correct_answer" class="form-label">คำตอบที่ถูกต้อง *</label>
                                <select class="form-select" id="edit_correct_answer" name="correct_answer" required>
                                    <option value="">เลือกคำตอบ</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="C">C</option>
                                    <option value="D">D</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_difficulty_level" class="form-label">ระดับความยาก</label>
                                <select class="form-select" id="edit_difficulty_level" name="difficulty_level">
                                    <option value="easy">ง่าย</option>
                                    <option value="medium">ปานกลาง</option>
                                    <option value="hard">ยาก</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-warning">บันทึกการแก้ไข</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Question Modal -->
    <div class="modal fade" id="deleteQuestionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        ยืนยันการลบ
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="delete_question_id">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <p>คุณต้องการลบข้อสอบ <strong id="delete_question_text"></strong> หรือไม่?</p>
                        <p class="text-danger"><small>การลบจะไม่สามารถกู้คืนได้</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger">ลบข้อสอบ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const subjects = <?= json_encode($subjects) ?>;
        
        function updateAddTopics() {
            const subjectId = document.getElementById('add_subject_select').value;
            const topicSelect = document.getElementById('add_topic_id');
            
            topicSelect.innerHTML = '<option value="">เลือกหัวข้อ</option>';
            
            if (subjectId && subjects[subjectId]) {
                subjects[subjectId].topics.forEach(topic => {
                    const option = document.createElement('option');
                    option.value = topic.id;
                    option.textContent = topic.name;
                    topicSelect.appendChild(option);
                });
            }
        }
        
        function updateEditTopics() {
            const subjectId = document.getElementById('edit_subject_select').value;
            const topicSelect = document.getElementById('edit_topic_id');
            const currentTopicId = topicSelect.dataset.currentValue;
            
            topicSelect.innerHTML = '<option value="">เลือกหัวข้อ</option>';
            
            if (subjectId && subjects[subjectId]) {
                subjects[subjectId].topics.forEach(topic => {
                    const option = document.createElement('option');
                    option.value = topic.id;
                    option.textContent = topic.name;
                    if (topic.id == currentTopicId) {
                        option.selected = true;
                    }
                    topicSelect.appendChild(option);
                });
            }
        }
        
        function editQuestion(question) {
            // หา subject_id จาก topic_id
            let subjectId = null;
            for (const [sId, subject] of Object.entries(subjects)) {
                if (subject.topics.some(topic => topic.id == question.topic_id)) {
                    subjectId = sId;
                    break;
                }
            }
            
            document.getElementById('edit_id').value = question.id;
            document.getElementById('edit_subject_select').value = subjectId;
            document.getElementById('edit_topic_id').dataset.currentValue = question.topic_id;
            document.getElementById('edit_question_text').value = question.question_text;
            document.getElementById('edit_option_a').value = question.option_a;
            document.getElementById('edit_option_b').value = question.option_b;
            document.getElementById('edit_option_c').value = question.option_c;
            document.getElementById('edit_option_d').value = question.option_d;
            document.getElementById('edit_correct_answer').value = question.correct_answer;
            document.getElementById('edit_difficulty_level').value = question.difficulty_level;
            
            updateEditTopics();
            
            new bootstrap.Modal(document.getElementById('editQuestionModal')).show();
        }
        
        function deleteQuestion(id, text) {
            document.getElementById('delete_question_id').value = id;
            document.getElementById('delete_question_text').textContent = text;
            new bootstrap.Modal(document.getElementById('deleteQuestionModal')).show();
        }
    </script>
</body>
</html>