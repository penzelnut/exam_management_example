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
            
            if ($action == 'create') {
                $exam_name = trim($_POST['exam_name'] ?? '');
                $topic_id = $_POST['topic_id'] ?? 0;
                $num_questions = intval($_POST['num_questions'] ?? 0);
                $difficulty_level = $_POST['difficulty_level'] ?? '';
                
                if (empty($exam_name) || empty($topic_id) || $num_questions < 1 || $num_questions > 10) {
                    addMessage('error', 'กรุณากรอกข้อมูลให้ถูกต้อง (จำนวนข้อสอบ 1-10 ข้อ)');
                } else {
                    // ตรวจสอบจำนวนข้อสอบที่มีในหัวข้อ
                    $whereClause = 'WHERE topic_id = ?';
                    $params = [$topic_id];
                    
                    if (!empty($difficulty_level)) {
                        $whereClause .= ' AND difficulty_level = ?';
                        $params[] = $difficulty_level;
                    }
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM questions $whereClause");
                    $stmt->execute($params);
                    $available_questions = $stmt->fetchColumn();
                    
                    if ($available_questions < $num_questions) {
                        addMessage('error', "ข้อสอบในหัวข้อนี้มีเพียง $available_questions ข้อ ไม่เพียงพอสำหรับการสร้างชุดข้อสอบ $num_questions ข้อ");
                    } else {
                        // สร้างชุดข้อสอบ
                        $stmt = $pdo->prepare("
                            INSERT INTO exam_sets (exam_name, topic_id, num_questions, difficulty_level) 
                            VALUES (?, ?, ?, ?)
                        ");
                        $stmt->execute([$exam_name, $topic_id, $num_questions, $difficulty_level]);
                        $exam_set_id = $pdo->lastInsertId();
                        
                        // สุ่มเลือกข้อสอบ
                        $orderBy = 'ORDER BY RAND()';
                        $stmt = $pdo->prepare("
                            SELECT id FROM questions 
                            $whereClause 
                            $orderBy 
                            LIMIT ?
                        ");
                        $params[] = $num_questions;
                        $stmt->execute($params);
                        $selected_questions = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        
                        // เพิ่มข้อสอบลงในชุดข้อสอบ
                        $stmt = $pdo->prepare("INSERT INTO exam_questions (exam_set_id, question_id, question_order) VALUES (?, ?, ?)");
                        foreach ($selected_questions as $index => $question_id) {
                            $stmt->execute([$exam_set_id, $question_id, $index + 1]);
                        }
                        
                        addMessage('success', 'สร้างชุดข้อสอบสำเร็จ');
                    }
                }
            } elseif ($action == 'delete') {
                $id = $_POST['id'] ?? 0;
                
                // ลบข้อสอบในชุด
                $stmt = $pdo->prepare("DELETE FROM exam_questions WHERE exam_set_id = ?");
                $stmt->execute([$id]);
                
                // ลบชุดข้อสอบ
                $stmt = $pdo->prepare("DELETE FROM exam_sets WHERE id = ?");
                $stmt->execute([$id]);
                
                addMessage('success', 'ลบชุดข้อสอบสำเร็จ');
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

// ดึงข้อมูลชุดข้อสอบ
try {
    $stmt = $pdo->query("
        SELECT es.*, t.topic_name, s.subject_name, s.subject_code,
               COUNT(eq.question_id) as actual_questions
        FROM exam_sets es 
        JOIN topics t ON es.topic_id = t.id 
        JOIN subjects s ON t.subject_id = s.id 
        LEFT JOIN exam_questions eq ON es.id = eq.exam_set_id
        GROUP BY es.id
        ORDER BY es.created_at DESC
    ");
    $exam_sets = $stmt->fetchAll();
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูลชุดข้อสอบ');
    $exam_sets = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สร้างชุดข้อสอบ - ระบบจัดการคลังข้อสอบ</title>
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
        .exam-card {
            border-left: 4px solid #667eea;
            margin-bottom: 1rem;
        }
        .question-count {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50px;
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
            font-weight: bold;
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
                        <a class="nav-link" href="questions.php">
                            <i class="bi bi-question-circle me-2"></i>จัดการข้อสอบ
                        </a>
                        <a class="nav-link active" href="exam_sets.php">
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
                            <i class="bi bi-collection me-2"></i>
                            สร้างชุดข้อสอบ
                        </h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createExamModal">
                            <i class="bi bi-plus-circle me-2"></i>
                            สร้างชุดข้อสอบใหม่
                        </button>
                    </div>

                    <!-- Exam Sets List -->
                    <?php if (empty($exam_sets)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="bi bi-collection fs-1 text-muted"></i>
                                <h5 class="text-muted mt-3">ยังไม่มีชุดข้อสอบ</h5>
                                <p class="text-muted">เริ่มต้นด้วยการสร้างชุดข้อสอบใหม่</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($exam_sets as $exam_set): ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card exam-card h-100">
                                        <div class="card-header d-flex justify-content-between align-items-center">
                                            <h6 class="mb-0">
                                                <i class="bi bi-collection me-2"></i>
                                                <?= sanitize($exam_set['exam_name']) ?>
                                            </h6>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots-vertical"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="view_exam.php?id=<?= $exam_set['id'] ?>">
                                                        <i class="bi bi-eye me-2"></i>ดูข้อสอบ
                                                    </a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-danger" href="#" onclick="deleteExamSet(<?= $exam_set['id'] ?>, '<?= sanitize($exam_set['exam_name']) ?>')">
                                                        <i class="bi bi-trash me-2"></i>ลบชุดข้อสอบ
                                                    </a></li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="mb-2">
                                                <small class="text-muted">รายวิชา:</small><br>
                                                <strong><?= sanitize($exam_set['subject_code']) ?> - <?= sanitize($exam_set['subject_name']) ?></strong>
                                            </div>
                                            <div class="mb-2">
                                                <small class="text-muted">หัวข้อ:</small><br>
                                                <span class="badge bg-info"><?= sanitize($exam_set['topic_name']) ?></span>
                                            </div>
                                            <div class="mb-2">
                                                <small class="text-muted">จำนวนข้อสอบ:</small><br>
                                                <span class="question-count"><?= $exam_set['actual_questions'] ?> ข้อ</span>
                                            </div>
                                            <?php if (!empty($exam_set['difficulty_level'])): ?>
                                                <div class="mb-2">
                                                    <small class="text-muted">ระดับความยาก:</small><br>
                                                    <span class="badge bg-<?= $exam_set['difficulty_level'] == 'easy' ? 'success' : ($exam_set['difficulty_level'] == 'medium' ? 'warning' : 'danger') ?>">
                                                        <?= $exam_set['difficulty_level'] == 'easy' ? 'ง่าย' : ($exam_set['difficulty_level'] == 'medium' ? 'ปานกลาง' : 'ยาก') ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <small class="text-muted">สร้างเมื่อ: <?= date('d/m/Y H:i', strtotime($exam_set['created_at'])) ?></small>
                                        </div>
                                        <div class="card-footer bg-transparent">
                                            <a href="view_exam.php?id=<?= $exam_set['id'] ?>" class="btn btn-outline-primary btn-sm w-100">
                                                <i class="bi bi-eye me-2"></i>ดูข้อสอบ
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Exam Modal -->
    <div class="modal fade" id="createExamModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>
                        สร้างชุดข้อสอบใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="mb-3">
                            <label for="exam_name" class="form-label">ชื่อชุดข้อสอบ *</label>
                            <input type="text" class="form-control" id="exam_name" name="exam_name" required>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="subject_select" class="form-label">รายวิชา *</label>
                                <select class="form-select" id="subject_select" onchange="updateTopics()" required>
                                    <option value="">เลือกรายวิชา</option>
                                    <?php foreach ($subjects as $subject): ?>
                                        <option value="<?= $subject['id'] ?>">
                                            <?= sanitize($subject['code']) ?> - <?= sanitize($subject['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="topic_id" class="form-label">หัวข้อ *</label>
                                <select class="form-select" id="topic_id" name="topic_id" onchange="checkAvailableQuestions()" required>
                                    <option value="">เลือกหัวข้อ</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="num_questions" class="form-label">จำนวนข้อสอบ (1-10 ข้อ) *</label>
                                <select class="form-select" id="num_questions" name="num_questions" required>
                                    <option value="">เลือกจำนวนข้อสอบ</option>
                                    <?php for ($i = 1; $i <= 10; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?> ข้อ</option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="difficulty_level" class="form-label">ระดับความยาก</label>
                                <select class="form-select" id="difficulty_level" name="difficulty_level" onchange="checkAvailableQuestions()">
                                    <option value="">ทุกระดับ</option>
                                    <option value="easy">ง่าย</option>
                                    <option value="medium">ปานกลาง</option>
                                    <option value="hard">ยาก</option>
                                </select>
                            </div>
                        </div>
                        
                        <div id="question_info" class="alert alert-info" style="display: none;">
                            <i class="bi bi-info-circle me-2"></i>
                            <span id="question_count_text"></span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary" id="create_exam_btn">สร้างชุดข้อสอบ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Exam Set Modal -->
    <div class="modal fade" id="deleteExamModal" tabindex="-1">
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
                        <input type="hidden" name="id" id="delete_exam_id">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <p>คุณต้องการลบชุดข้อสอบ <strong id="delete_exam_name"></strong> หรือไม่?</p>
                        <p class="text-danger"><small>การลบจะไม่สามารถกู้คืนได้</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger">ลบชุดข้อสอบ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const subjects = <?= json_encode($subjects) ?>;
        
        function updateTopics() {
            const subjectId = document.getElementById('subject_select').value;
            const topicSelect = document.getElementById('topic_id');
            
            topicSelect.innerHTML = '<option value="">เลือกหัวข้อ</option>';
            
            if (subjectId && subjects[subjectId]) {
                subjects[subjectId].topics.forEach(topic => {
                    const option = document.createElement('option');
                    option.value = topic.id;
                    option.textContent = topic.name;
                    topicSelect.appendChild(option);
                });
            }
            
            // รีเซ็ตข้อมูลข้อสอบ
            document.getElementById('question_info').style.display = 'none';
        }
        
        function checkAvailableQuestions() {
            const topicId = document.getElementById('topic_id').value;
            const difficultyLevel = document.getElementById('difficulty_level').value;
            
            if (!topicId) {
                document.getElementById('question_info').style.display = 'none';
                return;
            }
            
            // ส่งคำขอ AJAX เพื่อตรวจสอบจำนวนข้อสอบ
            const formData = new FormData();
            formData.append('action', 'check_questions');
            formData.append('topic_id', topicId);
            formData.append('difficulty_level', difficultyLevel);
            
            fetch('check_questions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const infoDiv = document.getElementById('question_info');
                const countText = document.getElementById('question_count_text');
                const createBtn = document.getElementById('create_exam_btn');
                
                if (data.count > 0) {
                    countText.textContent = `มีข้อสอบในหัวข้อนี้ทั้งหมด ${data.count} ข้อ`;
                    infoDiv.className = 'alert alert-info';
                    createBtn.disabled = false;
                } else {
                    countText.textContent = 'ไม่มีข้อสอบในหัวข้อนี้';
                    infoDiv.className = 'alert alert-warning';
                    createBtn.disabled = true;
                }
                
                infoDiv.style.display = 'block';
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
        
        function deleteExamSet(id, name) {
            document.getElementById('delete_exam_id').value = id;
            document.getElementById('delete_exam_name').textContent = name;
            new bootstrap.Modal(document.getElementById('deleteExamModal')).show();
        }
    </script>
</body>
</html>