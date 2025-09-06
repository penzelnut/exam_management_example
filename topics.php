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
                $subject_id = $_POST['subject_id'] ?? 0;
                $topic_name = trim($_POST['topic_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($topic_name) || empty($subject_id)) {
                    addMessage('error', 'กรุณากรอกชื่อหัวข้อและเลือกรายวิชา');
                } else {
                    $stmt = $pdo->prepare("INSERT INTO topics (subject_id, topic_name, description) VALUES (?, ?, ?)");
                    $stmt->execute([$subject_id, $topic_name, $description]);
                    addMessage('success', 'เพิ่มหัวข้อสำเร็จ');
                }
            } elseif ($action == 'edit') {
                $id = $_POST['id'] ?? 0;
                $subject_id = $_POST['subject_id'] ?? 0;
                $topic_name = trim($_POST['topic_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($topic_name) || empty($subject_id)) {
                    addMessage('error', 'กรุณากรอกชื่อหัวข้อและเลือกรายวิชา');
                } else {
                    $stmt = $pdo->prepare("UPDATE topics SET subject_id = ?, topic_name = ?, description = ? WHERE id = ?");
                    $stmt->execute([$subject_id, $topic_name, $description, $id]);
                    addMessage('success', 'แก้ไขหัวข้อสำเร็จ');
                }
            } elseif ($action == 'delete') {
                $id = $_POST['id'] ?? 0;
                
                // ตรวจสอบว่ามีข้อสอบในหัวข้อนี้หรือไม่
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM questions WHERE topic_id = ?");
                $stmt->execute([$id]);
                $questionCount = $stmt->fetch()['count'];
                
                if ($questionCount > 0) {
                    addMessage('error', 'ไม่สามารถลบหัวข้อได้ เนื่องจากมีข้อสอบในหัวข้อนี้');
                } else {
                    $stmt = $pdo->prepare("DELETE FROM topics WHERE id = ?");
                    $stmt->execute([$id]);
                    addMessage('success', 'ลบหัวข้อสำเร็จ');
                }
            }
        } catch (PDOException $e) {
            addMessage('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }
}

// ดึงข้อมูลรายวิชาทั้งหมด
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT * FROM subjects ORDER BY subject_name");
    $subjects = $stmt->fetchAll();
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูลรายวิชา');
    $subjects = [];
}

// กรองตามรายวิชา
$selectedSubjectId = $_GET['subject_id'] ?? '';
$whereClause = '';
$params = [];

if (!empty($selectedSubjectId)) {
    $whereClause = 'WHERE t.subject_id = ?';
    $params[] = $selectedSubjectId;
}

// ดึงข้อมูลหัวข้อ
try {
    $sql = "
        SELECT t.*, s.subject_name, s.subject_code,
               COUNT(q.id) as question_count
        FROM topics t 
        JOIN subjects s ON t.subject_id = s.id 
        LEFT JOIN questions q ON t.id = q.topic_id 
        $whereClause
        GROUP BY t.id 
        ORDER BY s.subject_name, t.topic_name
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $topics = $stmt->fetchAll();
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูลหัวข้อ');
    $topics = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการหัวข้อ - ระบบจัดการคลังข้อสอบ</title>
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
                        <a class="nav-link active" href="topics.php">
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
                        <h2>
                            <i class="bi bi-list-ul me-2"></i>
                            จัดการหัวข้อ
                        </h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTopicModal">
                            <i class="bi bi-plus-circle me-2"></i>
                            เพิ่มหัวข้อ
                        </button>
                    </div>

                    <!-- Filter -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-6">
                                    <label for="subject_id" class="form-label">กรองตามรายวิชา</label>
                                    <select class="form-select" id="subject_id" name="subject_id" onchange="this.form.submit()">
                                        <option value="">ทุกรายวิชา</option>
                                        <?php foreach ($subjects as $subject): ?>
                                            <option value="<?= $subject['id'] ?>" <?= $selectedSubjectId == $subject['id'] ? 'selected' : '' ?>>
                                                <?= sanitize($subject['subject_code']) ?> - <?= sanitize($subject['subject_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <a href="topics.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-clockwise me-1"></i>
                                        รีเซ็ต
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Topics Table -->
                    <div class="card">
                        <div class="card-body">
                            <?php if (empty($topics)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-list-ul fs-1 text-muted"></i>
                                    <h5 class="text-muted mt-3">ยังไม่มีหัวข้อ</h5>
                                    <p class="text-muted">เริ่มต้นด้วยการเพิ่มหัวข้อใหม่</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-success">
                                            <tr>
                                                <th>รายวิชา</th>
                                                <th>ชื่อหัวข้อ</th>
                                                <th>คำอธิบาย</th>
                                                <th>ข้อสอบ</th>
                                                <th>วันที่สร้าง</th>
                                                <th>การดำเนินการ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($topics as $topic): ?>
                                                <tr>
                                                    <td>
                                                        <div>
                                                            <strong><?= sanitize($topic['subject_code']) ?></strong><br>
                                                            <small class="text-muted"><?= sanitize($topic['subject_name']) ?></small>
                                                        </div>
                                                    </td>
                                                    <td><strong><?= sanitize($topic['topic_name']) ?></strong></td>
                                                    <td><?= sanitize(substr($topic['description'] ?? '', 0, 50)) ?><?= strlen($topic['description'] ?? '') > 50 ? '...' : '' ?></td>
                                                    <td>
                                                        <span class="badge bg-success"><?= $topic['question_count'] ?> ข้อ</span>
                                                    </td>
                                                    <td><?= date('d/m/Y', strtotime($topic['created_at'])) ?></td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="questions.php?topic_id=<?= $topic['id'] ?>" class="btn btn-outline-info" title="ดูข้อสอบ">
                                                                <i class="bi bi-question-circle"></i>
                                                            </a>
                                                            <button class="btn btn-outline-warning" onclick="editTopic(<?= $topic['id'] ?>, <?= $topic['subject_id'] ?>, '<?= sanitize($topic['topic_name']) ?>', '<?= sanitize($topic['description'] ?? '') ?>')" title="แก้ไข">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <button class="btn btn-outline-danger" onclick="deleteTopic(<?= $topic['id'] ?>, '<?= sanitize($topic['topic_name']) ?>')" title="ลบ">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Topic Modal -->
    <div class="modal fade" id="addTopicModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>
                        เพิ่มหัวข้อใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="mb-3">
                            <label for="add_subject_id" class="form-label">รายวิชา *</label>
                            <select class="form-select" id="add_subject_id" name="subject_id" required>
                                <option value="">เลือกรายวิชา</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= $subject['id'] ?>" <?= $selectedSubjectId == $subject['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($subject['subject_code']) ?> - <?= sanitize($subject['subject_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="topic_name" class="form-label">ชื่อหัวข้อ *</label>
                            <input type="text" class="form-control" id="topic_name" name="topic_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">คำอธิบาย</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">เพิ่มหัวข้อ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Topic Modal -->
    <div class="modal fade" id="editTopicModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>
                        แก้ไขหัวข้อ
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="mb-3">
                            <label for="edit_subject_id" class="form-label">รายวิชา *</label>
                            <select class="form-select" id="edit_subject_id" name="subject_id" required>
                                <option value="">เลือกรายวิชา</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= $subject['id'] ?>">
                                        <?= sanitize($subject['subject_code']) ?> - <?= sanitize($subject['subject_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_topic_name" class="form-label">ชื่อหัวข้อ *</label>
                            <input type="text" class="form-control" id="edit_topic_name" name="topic_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">คำอธิบาย</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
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

    <!-- Delete Topic Modal -->
    <div class="modal fade" id="deleteTopicModal" tabindex="-1">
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
                        <input type="hidden" name="id" id="delete_id">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <p>คุณต้องการลบหัวข้อ <strong id="delete_topic_name"></strong> หรือไม่?</p>
                        <p class="text-danger"><small>การลบจะไม่สามารถกู้คืนได้</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger">ลบหัวข้อ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editTopic(id, subjectId, name, description) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_subject_id').value = subjectId;
            document.getElementById('edit_topic_name').value = name;
            document.getElementById('edit_description').value = description;
            new bootstrap.Modal(document.getElementById('editTopicModal')).show();
        }
        
        function deleteTopic(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_topic_name').textContent = name;
            new bootstrap.Modal(document.getElementById('deleteTopicModal')).show();
        }
    </script>
</body>
</html>