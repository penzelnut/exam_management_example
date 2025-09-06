<?php
require_once 'config.php';
requireAdmin();

// ดึงข้อมูลสถิติ
try {
    $pdo = getDBConnection();
    
    // นับจำนวนรายวิชา
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM subjects");
    $subjectCount = $stmt->fetch()['count'];
    
    // นับจำนวนหัวข้อ
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM topics");
    $topicCount = $stmt->fetch()['count'];
    
    // นับจำนวนข้อสอบ
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM questions");
    $questionCount = $stmt->fetch()['count'];
    
    // นับจำนวนชุดข้อสอบ
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM exam_sets");
    $examSetCount = $stmt->fetch()['count'];
    
    // ดึงข้อมูลรายวิชาล่าสุด
    $stmt = $pdo->query("SELECT * FROM subjects ORDER BY created_at DESC LIMIT 5");
    $recentSubjects = $stmt->fetchAll();
    
    // ดึงข้อมูลข้อสอบล่าสุด
    $stmt = $pdo->query("
        SELECT q.*, t.topic_name, s.subject_name 
        FROM questions q 
        JOIN topics t ON q.topic_id = t.id 
        JOIN subjects s ON t.subject_id = s.id 
        ORDER BY q.created_at DESC LIMIT 5
    ");
    $recentQuestions = $stmt->fetchAll();
    
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูล');
    $subjectCount = $topicCount = $questionCount = $examSetCount = 0;
    $recentSubjects = $recentQuestions = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ด - ระบบจัดการคลังข้อสอบ</title>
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
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .stat-card-success {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            color: white;
        }
        .stat-card-warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        .stat-card-info {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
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
        .nav-link:hover, .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .content-area {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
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
                        <a class="nav-link active" href="dashboard.php">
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
                        <h2>แดชบอร์ด</h2>
                        <small class="text-muted">วันที่: <?= date('d/m/Y H:i:s') ?></small>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card">
                                <div class="card-body text-center">
                                    <i class="bi bi-book fs-1 mb-2"></i>
                                    <h3><?= $subjectCount ?></h3>
                                    <p class="mb-0">รายวิชา</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card-success">
                                <div class="card-body text-center">
                                    <i class="bi bi-list-ul fs-1 mb-2"></i>
                                    <h3><?= $topicCount ?></h3>
                                    <p class="mb-0">หัวข้อ</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card-warning">
                                <div class="card-body text-center">
                                    <i class="bi bi-question-circle fs-1 mb-2"></i>
                                    <h3><?= $questionCount ?></h3>
                                    <p class="mb-0">ข้อสอบ</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card-info">
                                <div class="card-body text-center">
                                    <i class="bi bi-collection fs-1 mb-2"></i>
                                    <h3><?= $examSetCount ?></h3>
                                    <p class="mb-0">ชุดข้อสอบ</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Recent Subjects -->
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-book me-2"></i>
                                        รายวิชาล่าสุด
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recentSubjects)): ?>
                                        <p class="text-muted text-center">ยังไม่มีรายวิชา</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recentSubjects as $subject): ?>
                                                <div class="list-group-item border-0 px-0">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?= sanitize($subject['subject_name']) ?></h6>
                                                            <small class="text-muted"><?= sanitize($subject['subject_code']) ?></small>
                                                        </div>
                                                        <small class="text-muted"><?= date('d/m/Y', strtotime($subject['created_at'])) ?></small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="text-center mt-3">
                                        <a href="subjects.php" class="btn btn-outline-primary btn-sm">
                                            ดูทั้งหมด
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Questions -->
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0">
                                        <i class="bi bi-question-circle me-2"></i>
                                        ข้อสอบล่าสุด
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recentQuestions)): ?>
                                        <p class="text-muted text-center">ยังไม่มีข้อสอบ</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recentQuestions as $question): ?>
                                                <div class="list-group-item border-0 px-0">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?= sanitize(substr($question['question_text'], 0, 50)) ?>...</h6>
                                                            <small class="text-muted"><?= sanitize($question['subject_name']) ?> - <?= sanitize($question['topic_name']) ?></small>
                                                        </div>
                                                        <small class="text-muted"><?= date('d/m/Y', strtotime($question['created_at'])) ?></small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="text-center mt-3">
                                        <a href="questions.php" class="btn btn-outline-success btn-sm">
                                            ดูทั้งหมด
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-lightning me-2"></i>
                                การดำเนินการด่วน
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <a href="subjects.php?action=add" class="btn btn-outline-primary w-100">
                                        <i class="bi bi-plus-circle me-2"></i>
                                        เพิ่มรายวิชา
                                    </a>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <a href="topics.php?action=add" class="btn btn-outline-success w-100">
                                        <i class="bi bi-plus-circle me-2"></i>
                                        เพิ่มหัวข้อ
                                    </a>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <a href="questions.php?action=add" class="btn btn-outline-warning w-100">
                                        <i class="bi bi-plus-circle me-2"></i>
                                        เพิ่มข้อสอบ
                                    </a>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <a href="exam_sets.php?action=create" class="btn btn-outline-info w-100">
                                        <i class="bi bi-plus-circle me-2"></i>
                                        สร้างชุดข้อสอบ
                                    </a>
                                </div>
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