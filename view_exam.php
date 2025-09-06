<?php
require_once 'config.php';
requireAdmin();

$exam_id = $_GET['id'] ?? 0;

if (empty($exam_id)) {
    addMessage('error', 'ไม่พบชุดข้อสอบ');
    header('Location: exam_sets.php');
    exit;
}

try {
    $pdo = getDBConnection();
    
    // ดึงข้อมูลชุดข้อสอบ
    $stmt = $pdo->prepare("
        SELECT es.*, t.topic_name, s.subject_name, s.subject_code
        FROM exam_sets es 
        JOIN topics t ON es.topic_id = t.id 
        JOIN subjects s ON t.subject_id = s.id 
        WHERE es.id = ?
    ");
    $stmt->execute([$exam_id]);
    $exam_set = $stmt->fetch();
    
    if (!$exam_set) {
        addMessage('error', 'ไม่พบชุดข้อสอบ');
        header('Location: exam_sets.php');
        exit;
    }
    
    // ดึงข้อสอบในชุด
    $stmt = $pdo->prepare("
        SELECT q.*, eq.question_order
        FROM questions q 
        JOIN exam_questions eq ON q.id = eq.question_id 
        WHERE eq.exam_set_id = ?
        ORDER BY eq.question_order
    ");
    $stmt->execute([$exam_id]);
    $questions = $stmt->fetchAll();
    
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูล');
    header('Location: exam_sets.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ดูข้อสอบ - <?= sanitize($exam_set['exam_name']) ?></title>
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
        .content-area {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .question-card {
            border-left: 4px solid #667eea;
            margin-bottom: 2rem;
        }
        .option-label {
            font-weight: bold;
            color: #667eea;
            min-width: 30px;
            display: inline-block;
        }
        .correct-answer {
            background-color: #d4edda;
            border-color: #c3e6cb;
            border-width: 2px;
        }
        .exam-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            .question-card {
                page-break-inside: avoid;
                margin-bottom: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark no-print">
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
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <!-- Back Button -->
                <div class="mb-3 no-print">
                    <a href="exam_sets.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-2"></i>
                        กลับไปยังชุดข้อสอบ
                    </a>
                    <button class="btn btn-outline-primary ms-2" onclick="window.print()">
                        <i class="bi bi-printer me-2"></i>
                        พิมพ์ข้อสอบ
                    </button>
                </div>

                <div class="content-area">
                    <!-- Exam Header -->
                    <div class="exam-header p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h2 class="mb-2">
                                    <i class="bi bi-collection me-2"></i>
                                    <?= sanitize($exam_set['exam_name']) ?>
                                </h2>
                                <h5 class="mb-1">
                                    <?= sanitize($exam_set['subject_code']) ?> - <?= sanitize($exam_set['subject_name']) ?>
                                </h5>
                                <p class="mb-0">
                                    <i class="bi bi-bookmark me-2"></i>
                                    หัวข้อ: <?= sanitize($exam_set['topic_name']) ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="bg-white bg-opacity-20 rounded p-3">
                                    <h4 class="mb-1"><?= count($questions) ?> ข้อ</h4>
                                    <small>จำนวนข้อสอบ</small>
                                    <?php if (!empty($exam_set['difficulty_level'])): ?>
                                        <br><span class="badge bg-light text-dark mt-2">
                                            <?= $exam_set['difficulty_level'] == 'easy' ? 'ง่าย' : ($exam_set['difficulty_level'] == 'medium' ? 'ปานกลาง' : 'ยาก') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Questions -->
                    <div class="p-4">
                        <?php if (empty($questions)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-exclamation-triangle fs-1 text-warning"></i>
                                <h5 class="text-muted mt-3">ไม่มีข้อสอบในชุดนี้</h5>
                                <p class="text-muted">อาจเกิดข้อผิดพลาดในการสร้างชุดข้อสอบ</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($questions as $index => $question): ?>
                                <div class="card question-card">
                                    <div class="card-header bg-light">
                                        <div class="row align-items-center">
                                            <div class="col">
                                                <h6 class="mb-0">
                                                    <span class="badge bg-primary me-2">ข้อ <?= $question['question_order'] ?></span>
                                                    <span class="badge bg-<?= $question['difficulty_level'] == 'easy' ? 'success' : ($question['difficulty_level'] == 'medium' ? 'warning' : 'danger') ?>">
                                                        <?= $question['difficulty_level'] == 'easy' ? 'ง่าย' : ($question['difficulty_level'] == 'medium' ? 'ปานกลาง' : 'ยาก') ?>
                                                    </span>
                                                </h6>
                                            </div>
                                            <div class="col-auto no-print">
                                                <small class="text-muted">
                                                    สร้างเมื่อ: <?= date('d/m/Y H:i', strtotime($question['created_at'])) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="question-text mb-4"><?= sanitize($question['question_text']) ?></h5>
                                        
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <div class="p-3 border rounded <?= $question['correct_answer'] == 'A' ? 'correct-answer' : '' ?>">
                                                    <span class="option-label">A.</span> 
                                                    <?= sanitize($question['option_a']) ?>
                                                    <?= $question['correct_answer'] == 'A' ? '<i class="bi bi-check-circle-fill text-success ms-2 float-end"></i>' : '' ?>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="p-3 border rounded <?= $question['correct_answer'] == 'B' ? 'correct-answer' : '' ?>">
                                                    <span class="option-label">B.</span> 
                                                    <?= sanitize($question['option_b']) ?>
                                                    <?= $question['correct_answer'] == 'B' ? '<i class="bi bi-check-circle-fill text-success ms-2 float-end"></i>' : '' ?>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="p-3 border rounded <?= $question['correct_answer'] == 'C' ? 'correct-answer' : '' ?>">
                                                    <span class="option-label">C.</span> 
                                                    <?= sanitize($question['option_c']) ?>
                                                    <?= $question['correct_answer'] == 'C' ? '<i class="bi bi-check-circle-fill text-success ms-2 float-end"></i>' : '' ?>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="p-3 border rounded <?= $question['correct_answer'] == 'D' ? 'correct-answer' : '' ?>">
                                                    <span class="option-label">D.</span> 
                                                    <?= sanitize($question['option_d']) ?>
                                                    <?= $question['correct_answer'] == 'D' ? '<i class="bi bi-check-circle-fill text-success ms-2 float-end"></i>' : '' ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mt-3 p-2 bg-light rounded no-print">
                                            <small class="text-muted">
                                                <i class="bi bi-info-circle me-1"></i>
                                                <strong>คำตอบที่ถูกต้อง:</strong> 
                                                <span class="badge bg-success"><?= $question['correct_answer'] ?></span>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <!-- Summary -->
                        <div class="card mt-4 no-print">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="bi bi-clipboard-data me-2"></i>
                                    สรุปข้อมูลชุดข้อสอบ
                                </h6>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-primary bg-opacity-10 rounded">
                                            <h4 class="text-primary mb-1"><?= count($questions) ?></h4>
                                            <small class="text-muted">ข้อสอบทั้งหมด</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-success bg-opacity-10 rounded">
                                            <h4 class="text-success mb-1"><?= count(array_filter($questions, fn($q) => $q['difficulty_level'] == 'easy')) ?></h4>
                                            <small class="text-muted">ข้อง่าย</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-warning bg-opacity-10 rounded">
                                            <h4 class="text-warning mb-1"><?= count(array_filter($questions, fn($q) => $q['difficulty_level'] == 'medium')) ?></h4>
                                            <small class="text-muted">ข้อปานกลาง</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-3 bg-danger bg-opacity-10 rounded">
                                            <h4 class="text-danger mb-1"><?= count(array_filter($questions, fn($q) => $q['difficulty_level'] == 'hard')) ?></h4>
                                            <small class="text-muted">ข้อยาก</small>
                                        </div>
                                    </div>
                                </div>
                                <hr>
                                <small class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    สร้างเมื่อ: <?= date('d/m/Y H:i', strtotime($exam_set['created_at'])) ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>