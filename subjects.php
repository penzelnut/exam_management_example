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
                $subject_code = trim($_POST['subject_code'] ?? '');
                $subject_name = trim($_POST['subject_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($subject_code) || empty($subject_name)) {
                    addMessage('error', 'กรุณากรอกรหัสวิชาและชื่อวิชา');
                } else {
                    $stmt = $pdo->prepare("INSERT INTO subjects (subject_code, subject_name, description) VALUES (?, ?, ?)");
                    $stmt->execute([$subject_code, $subject_name, $description]);
                    addMessage('success', 'เพิ่มรายวิชาสำเร็จ');
                }
            } elseif ($action == 'edit') {
                $id = $_POST['id'] ?? 0;
                $subject_code = trim($_POST['subject_code'] ?? '');
                $subject_name = trim($_POST['subject_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($subject_code) || empty($subject_name)) {
                    addMessage('error', 'กรุณากรอกรหัสวิชาและชื่อวิชา');
                } else {
                    $stmt = $pdo->prepare("UPDATE subjects SET subject_code = ?, subject_name = ?, description = ? WHERE id = ?");
                    $stmt->execute([$subject_code, $subject_name, $description, $id]);
                    addMessage('success', 'แก้ไขรายวิชาสำเร็จ');
                }
            } elseif ($action == 'delete') {
                $id = $_POST['id'] ?? 0;
                
                // ตรวจสอบว่ามีหัวข้อในรายวิชานี้หรือไม่
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM topics WHERE subject_id = ?");
                $stmt->execute([$id]);
                $topicCount = $stmt->fetch()['count'];
                
                if ($topicCount > 0) {
                    addMessage('error', 'ไม่สามารถลบรายวิชาได้ เนื่องจากมีหัวข้อในรายวิชานี้');
                } else {
                    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
                    $stmt->execute([$id]);
                    addMessage('success', 'ลบรายวิชาสำเร็จ');
                }
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                addMessage('error', 'รหัสวิชาซ้ำ กรุณาใช้รหัสวิชาอื่น');
            } else {
                addMessage('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
            }
        }
    }
}

// ดึงข้อมูลรายวิชาทั้งหมด
try {
    $pdo = getDBConnection();
    $stmt = $pdo->query("
        SELECT s.*, 
               COUNT(t.id) as topic_count,
               COUNT(q.id) as question_count
        FROM subjects s 
        LEFT JOIN topics t ON s.id = t.subject_id 
        LEFT JOIN questions q ON t.id = q.topic_id 
        GROUP BY s.id 
        ORDER BY s.created_at DESC
    ");
    $subjects = $stmt->fetchAll();
} catch (PDOException $e) {
    addMessage('error', 'เกิดข้อผิดพลาดในการดึงข้อมูล');
    $subjects = [];
}

// ดึงข้อมูลสำหรับแก้ไข
$editSubject = null;
if (isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $editSubject = $stmt->fetch();
    } catch (PDOException $e) {
        addMessage('error', 'ไม่พบข้อมูลรายวิชา');
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการรายวิชา - ระบบจัดการคลังข้อสอบ</title>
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
                        <a class="nav-link active" href="subjects.php">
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
                        <h2>
                            <i class="bi bi-book me-2"></i>
                            จัดการรายวิชา
                        </h2>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                            <i class="bi bi-plus-circle me-2"></i>
                            เพิ่มรายวิชา
                        </button>
                    </div>

                    <!-- Subjects Table -->
                    <div class="card">
                        <div class="card-body">
                            <?php if (empty($subjects)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-book fs-1 text-muted"></i>
                                    <h5 class="text-muted mt-3">ยังไม่มีรายวิชา</h5>
                                    <p class="text-muted">เริ่มต้นด้วยการเพิ่มรายวิชาใหม่</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-primary">
                                            <tr>
                                                <th>รหัสวิชา</th>
                                                <th>ชื่อวิชา</th>
                                                <th>คำอธิบาย</th>
                                                <th>หัวข้อ</th>
                                                <th>ข้อสอบ</th>
                                                <th>วันที่สร้าง</th>
                                                <th>การดำเนินการ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($subjects as $subject): ?>
                                                <tr>
                                                    <td><strong><?= sanitize($subject['subject_code']) ?></strong></td>
                                                    <td><?= sanitize($subject['subject_name']) ?></td>
                                                    <td><?= sanitize(substr($subject['description'] ?? '', 0, 50)) ?><?= strlen($subject['description'] ?? '') > 50 ? '...' : '' ?></td>
                                                    <td>
                                                        <span class="badge bg-info"><?= $subject['topic_count'] ?> หัวข้อ</span>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-success"><?= $subject['question_count'] ?> ข้อ</span>
                                                    </td>
                                                    <td><?= date('d/m/Y', strtotime($subject['created_at'])) ?></td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="topics.php?subject_id=<?= $subject['id'] ?>" class="btn btn-outline-info" title="ดูหัวข้อ">
                                                                <i class="bi bi-list-ul"></i>
                                                            </a>
                                                            <button class="btn btn-outline-warning" onclick="editSubject(<?= $subject['id'] ?>, '<?= sanitize($subject['subject_code']) ?>', '<?= sanitize($subject['subject_name']) ?>', '<?= sanitize($subject['description'] ?? '') ?>')" title="แก้ไข">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <button class="btn btn-outline-danger" onclick="deleteSubject(<?= $subject['id'] ?>, '<?= sanitize($subject['subject_name']) ?>')" title="ลบ">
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

    <!-- Add Subject Modal -->
    <div class="modal fade" id="addSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>
                        เพิ่มรายวิชาใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="mb-3">
                            <label for="subject_code" class="form-label">รหัสวิชา *</label>
                            <input type="text" class="form-control" id="subject_code" name="subject_code" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subject_name" class="form-label">ชื่อวิชา *</label>
                            <input type="text" class="form-control" id="subject_name" name="subject_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">คำอธิบาย</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">เพิ่มรายวิชา</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Subject Modal -->
    <div class="modal fade" id="editSubjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>
                        แก้ไขรายวิชา
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        
                        <div class="mb-3">
                            <label for="edit_subject_code" class="form-label">รหัสวิชา *</label>
                            <input type="text" class="form-control" id="edit_subject_code" name="subject_code" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_subject_name" class="form-label">ชื่อวิชา *</label>
                            <input type="text" class="form-control" id="edit_subject_name" name="subject_name" required>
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

    <!-- Delete Subject Modal -->
    <div class="modal fade" id="deleteSubjectModal" tabindex="-1">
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
                        
                        <p>คุณต้องการลบรายวิชา <strong id="delete_subject_name"></strong> หรือไม่?</p>
                        <p class="text-danger"><small>การลบจะไม่สามารถกู้คืนได้</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger">ลบรายวิชา</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editSubject(id, code, name, description) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_subject_code').value = code;
            document.getElementById('edit_subject_name').value = name;
            document.getElementById('edit_description').value = description;
            new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
        }
        
        function deleteSubject(id, name) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_subject_name').textContent = name;
            new bootstrap.Modal(document.getElementById('deleteSubjectModal')).show();
        }
    </script>
</body>
</html>