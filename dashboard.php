<?php
/**
 * Dashboard — Statistics, charts, and recent activity
 */
$pageTitle = 'Dashboard';
require_once 'config.php';

$db = getDB();

// ── Total Students ──
$totalStudents = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();

// ── Today's Attendance ──
$today = date('Y-m-d');
$presentToday = $db->prepare("SELECT COUNT(*) FROM attendance WHERE date = ? AND status = 'present'");
$presentToday->execute([$today]);
$presentToday = $presentToday->fetchColumn();

$absentToday = $db->prepare("SELECT COUNT(*) FROM attendance WHERE date = ? AND status = 'absent'");
$absentToday->execute([$today]);
$absentToday = $absentToday->fetchColumn();

$totalMarkedToday = $presentToday + $absentToday;
$attendancePercent = $totalMarkedToday > 0 ? round(($presentToday / $totalMarkedToday) * 100, 1) : 0;

// ── Academics ──
$classes = $db->query("SELECT DISTINCT academic FROM students ORDER BY academic")->fetchAll(PDO::FETCH_COLUMN);

// ── Monthly Trend (last 30 days) ──
$trendStmt = $db->prepare("
    SELECT 
        date,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        COUNT(*) as total_count
    FROM attendance 
    WHERE date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY date 
    ORDER BY date ASC
");
$trendStmt->execute();
$trendData = $trendStmt->fetchAll();

// ── Academic Breakdown ──
$classStmt = $db->prepare("
    SELECT 
        s.academic as class,
        COUNT(DISTINCT s.id) as total_students,
        SUM(CASE WHEN a.status = 'present' AND a.date = ? THEN 1 ELSE 0 END) as present_today
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id AND a.date = ?
    GROUP BY s.academic
    ORDER BY s.academic
");
$classStmt->execute([$today, $today]);
$classData = $classStmt->fetchAll();

// ── Recent Activity (last 10 attendance marks) ──
$recentStmt = $db->query("
    SELECT 
        a.date, a.status, a.created_at,
        s.first_name, s.last_name, s.student_id, s.academic,
        ad.full_name as marked_by_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    LEFT JOIN admins ad ON a.marked_by = ad.id
    ORDER BY a.created_at DESC
    LIMIT 10
");
$recentActivity = $recentStmt->fetchAll();

require_once 'includes/header.php';
?>

<!-- Stats Cards -->
<div class="stats-grid">
  <div class="stat-card card-primary">
    <div class="stat-icon">🎓</div>
    <div class="stat-info">
      <div class="stat-label">Total Students</div>
      <div class="stat-value"><?php echo $totalStudents; ?></div>
    </div>
  </div>

  <div class="stat-card card-success">
    <div class="stat-icon">✅</div>
    <div class="stat-info">
      <div class="stat-label">Present Today</div>
      <div class="stat-value"><?php echo $presentToday; ?></div>
    </div>
  </div>

  <div class="stat-card card-danger">
    <div class="stat-icon">❌</div>
    <div class="stat-info">
      <div class="stat-label">Absent Today</div>
      <div class="stat-value"><?php echo $absentToday; ?></div>
    </div>
  </div>

  <div class="stat-card card-info">
    <div class="stat-icon">📊</div>
    <div class="stat-info">
      <div class="stat-label">Attendance Rate</div>
      <div class="stat-value"><?php echo $attendancePercent; ?>%</div>
    </div>
  </div>
</div>

<!-- Today's Summary Bar -->
<?php if ($totalMarkedToday > 0): ?>
<div class="content-card mb-20">
  <div class="card-header">
    <h3>🎯 Today's Attendance Ratio</h3>
    <span class="text-muted" style="font-size:0.85rem;"><?php echo date('D, M d, Y'); ?></span>
  </div>
  <div class="card-body">
    <div style="display:flex; gap:20px; align-items:center; flex-wrap:wrap; margin-bottom:12px;">
      <span style="display:flex; align-items:center; gap:6px;"><span style="width:12px;height:12px;background:#10b981;border-radius:2px;display:inline-block;"></span> Present: <strong><?php echo $presentToday; ?></strong></span>
      <span style="display:flex; align-items:center; gap:6px;"><span style="width:12px;height:12px;background:#ef4444;border-radius:2px;display:inline-block;"></span> Absent: <strong><?php echo $absentToday; ?></strong></span>
      <span class="text-muted">Total Marked: <?php echo $totalMarkedToday; ?></span>
    </div>
    <div class="percentage-bar" style="height:18px;">
      <div class="bar-fill bar-success" style="width:<?php echo $attendancePercent; ?>%; height:18px;"></div>
    </div>
    <div class="percentage-text" style="margin-top:6px;"><?php echo $attendancePercent; ?>% present</div>
  </div>
</div>
<?php endif; ?>

<!-- Monthly Trend Table -->
<?php if (!empty($trendData)): ?>
<div class="content-card mb-20">
  <div class="card-header">
    <h3>📈 Attendance Trend (Last 30 Days)</h3>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Present</th>
            <th>Total Marked</th>
            <th>Rate</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($trendData as $row):
            $rate = $row['total_count'] > 0 ? round(($row['present_count'] / $row['total_count']) * 100, 1) : 0;
            $barClass = $rate >= 75 ? 'bar-success' : ($rate >= 50 ? 'bar-warning' : 'bar-danger');
          ?>
          <tr>
            <td class="fw-600"><?php echo date('D, M d', strtotime($row['date'])); ?></td>
            <td><span class="text-success fw-600"><?php echo $row['present_count']; ?></span></td>
            <td><?php echo $row['total_count']; ?></td>
            <td style="min-width:160px;">
              <div class="percentage-bar">
                <div class="bar-fill <?php echo $barClass; ?>" style="width:<?php echo $rate; ?>%"></div>
              </div>
              <div class="percentage-text"><?php echo $rate; ?>%</div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Academic Breakdown -->
<div class="content-card mb-28">
  <div class="card-header">
    <h3>🏫 Academic Breakdown Today</h3>
  </div>
  <div class="card-body">
    <?php if (empty($classData)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <div class="empty-title">No Data Yet</div>
      <div class="empty-text">Add students and mark attendance to see academic breakdown.</div>
    </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Academic</th>
            <th>Total Students</th>
            <th>Present Today</th>
            <th>Absent Today</th>
            <th>Attendance</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($classData as $row): ?>
          <?php 
            $classAbsent = $row['total_students'] - $row['present_today'];
            $classPercent = $row['total_students'] > 0 ? round(($row['present_today'] / $row['total_students']) * 100, 1) : 0;
            $barClass = $classPercent >= 75 ? 'bar-success' : ($classPercent >= 50 ? 'bar-warning' : 'bar-danger');
          ?>
          <tr>
            <td><span class="badge badge-class"><?php echo e($row['class']); ?></span></td>
            <td class="fw-600"><?php echo $row['total_students']; ?></td>
            <td><span class="text-success fw-600"><?php echo $row['present_today']; ?></span></td>
            <td><span class="text-danger fw-600"><?php echo $classAbsent; ?></span></td>
            <td style="min-width: 160px;">
              <div class="percentage-bar">
                <div class="bar-fill <?php echo $barClass; ?>" style="width: <?php echo $classPercent; ?>%"></div>
              </div>
              <div class="percentage-text"><?php echo $classPercent; ?>%</div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Recent Activity -->
<div class="content-card">
  <div class="card-header">
    <h3>🕐 Recent Activity</h3>
  </div>
  <div class="card-body">
    <?php if (empty($recentActivity)): ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <div class="empty-title">No Recent Activity</div>
      <div class="empty-text">Attendance records will appear here once marked.</div>
    </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Student</th>
            <th>Academic</th>
            <th>Date</th>
            <th>Status</th>
            <th>Marked By</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentActivity as $activity): ?>
          <tr>
            <td>
              <div class="student-info">
                <div class="student-avatar"><?php echo strtoupper(substr($activity['first_name'], 0, 1) . substr($activity['last_name'], 0, 1)); ?></div>
                <div>
                  <div class="student-name"><?php echo e($activity['first_name'] . ' ' . $activity['last_name']); ?></div>
                  <div class="student-id-text"><?php echo e($activity['student_id']); ?></div>
                </div>
              </div>
            </td>
            <td><span class="badge badge-class"><?php echo e($activity['academic']); ?></span></td>
            <td><?php echo date('M d, Y', strtotime($activity['date'])); ?></td>
            <td>
              <span class="badge badge-<?php echo $activity['status']; ?>">
                <?php echo $activity['status'] === 'present' ? '✅ Present' : '❌ Absent'; ?>
              </span>
            </td>
            <td class="text-muted"><?php echo e($activity['marked_by_name'] ?? 'System'); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
