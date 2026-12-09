<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

require_admin($conn);

// ---------- 1. Date range ----------
$ranges = ['all' => 'All Time', 'today' => 'Today', '7d' => 'Last 7 Days', '30d' => 'Last 30 Days',
           'month' => 'This Month', 'year' => 'This Year', 'custom' => 'Custom Range'];
$range = get_str('range');
if (!isset($ranges[$range])) {
    $range = 'all';
}
$today = date('Y-m-d');
$from = '2000-01-01';
$to = $today;
$customFrom = get_str('from');
$customTo = get_str('to');
switch ($range) {
    case 'today': $from = $today; break;
    case '7d':    $from = date('Y-m-d', strtotime('-6 days')); break;
    case '30d':   $from = date('Y-m-d', strtotime('-29 days')); break;
    case 'month': $from = date('Y-m-01'); break;
    case 'year':  $from = date('Y-01-01'); break;
    case 'custom':
        if (valid_date($customFrom) && valid_date($customTo) && $customFrom <= $customTo) {
            $from = $customFrom;
            $to = $customTo;
        } else {
            flash_set('warning', 'Please choose a valid custom date range (From must not be after To). Showing all time instead.');
            $range = 'all';
        }
        break;
}
$start = $from . ' 00:00:00';
$end = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';       // exclusive
$rangeLabel = $range === 'all' ? 'All Time' : ($range === 'custom' ? fmt_date($from) . ' – ' . fmt_date($to) : $ranges[$range]);
$exportLoginQs = http_build_query(['type' => 'logins'] + ($range === 'all' ? [] : ['from' => $from, 'to' => $to]));

// ---------- 2. Summary cards (live, all time / today) ----------
$m = db_one($conn, "SELECT
    (SELECT COUNT(*) FROM students)                                                    AS students,
    (SELECT COUNT(*) FROM login_logs WHERE status = 'success')                         AS logins,
    (SELECT COUNT(DISTINCT student_id) FROM login_logs WHERE status = 'success')       AS unique_logins,
    (SELECT COUNT(*) FROM students WHERE created_at >= CURDATE())                      AS reg_today,
    (SELECT COUNT(DISTINCT student_id) FROM login_logs WHERE status = 'success' AND created_at >= CURDATE()) AS active_today,
    (SELECT COUNT(*) FROM internships)                                                 AS internships,
    (SELECT COUNT(*) FROM internships WHERE status = 'Active')                         AS active_internships,
    (SELECT COUNT(*) FROM applications)                                                AS applications,
    (SELECT COUNT(*) FROM applications WHERE status = 'Pending')                       AS pending,
    (SELECT COUNT(*) FROM applications WHERE status = 'Approved')                      AS approved,
    (SELECT COUNT(*) FROM applications WHERE status = 'Rejected')                      AS rejected,
    (SELECT COUNT(*) FROM student_resumes)                                             AS resumes");
$missingResumes = max(0, (int)$m['students'] - (int)$m['resumes']);

// ---------- 3. Numbers for the selected period ----------
$p = db_one($conn, "SELECT
    (SELECT COUNT(*) FROM students WHERE created_at >= ? AND created_at < ?)                                   AS regs,
    (SELECT COUNT(*) FROM login_logs WHERE status = 'success' AND created_at >= ? AND created_at < ?)          AS logins,
    (SELECT COUNT(*) FROM login_logs WHERE status = 'failed' AND created_at >= ? AND created_at < ?)           AS failed,
    (SELECT COUNT(DISTINCT student_id) FROM login_logs WHERE status = 'success' AND created_at >= ? AND created_at < ?) AS uniq,
    (SELECT COUNT(*) FROM applications WHERE applied_at >= ? AND applied_at < ?)                               AS apps,
    (SELECT COUNT(*) FROM internships WHERE created_at >= ? AND created_at < ?)                                AS jobs",
    'ssssssssssss', [$start, $end, $start, $end, $start, $end, $start, $end, $start, $end, $start, $end]);

// ---------- 4. Chart data ----------
$palette = ['#6555ed', '#9d86ff', '#1e9e5a', '#e8a317', '#e5484d', '#3aa0ff', '#14b8a6', '#f472b6', '#94a3b8', '#a3e635'];
$chart = [];

// 4a. Registrations (daily when the range is short, otherwise monthly)
$spanDays = (int)round((strtotime($to) - strtotime($from)) / 86400) + 1;
$byDay = ($range !== 'all' && $spanDays <= 62);
$fmt = $byDay ? '%Y-%m-%d' : '%Y-%m';
$rows = db_all($conn, "SELECT DATE_FORMAT(created_at, '$fmt') AS k, COUNT(*) AS c FROM students
                       WHERE created_at >= ? AND created_at < ? GROUP BY k ORDER BY k", 'ss', [$start, $end]);
$map = array_column($rows, 'c', 'k');
$labels = []; $vals = [];
if ($byDay) {
    for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
        $k = date('Y-m-d', $t);
        $labels[] = date('d M', $t);
        $vals[] = (int)($map[$k] ?? 0);
    }
} elseif ($rows) {
    $first = $rows[0]['k'] . '-01';
    $last = $rows[count($rows) - 1]['k'] . '-01';
    for ($t = strtotime($first); $t <= strtotime($last); $t = strtotime(date('Y-m-01', $t) . ' +1 month')) {
        $k = date('Y-m', $t);
        $labels[] = date('M Y', $t);
        $vals[] = (int)($map[$k] ?? 0);
    }
}
$chart['reg'] = ['labels' => $labels, 'values' => $vals, 'title' => $byDay ? 'Daily Student Registrations' : 'Monthly Student Registrations'];

// 4b. Daily logins (last 60 days of the range, successful + failed)
$dFrom = max($from, date('Y-m-d', strtotime($to . ' -59 days')));
$rows = db_all($conn, "SELECT DATE(created_at) AS d, SUM(status = 'success') AS ok, SUM(status = 'failed') AS bad
                       FROM login_logs WHERE created_at >= ? AND created_at < ? GROUP BY d ORDER BY d",
               'ss', [$dFrom . ' 00:00:00', $end]);
$okMap = []; $badMap = [];
foreach ($rows as $r) { $okMap[$r['d']] = (int)$r['ok']; $badMap[$r['d']] = (int)$r['bad']; }
$labels = []; $ok = []; $bad = [];
for ($t = strtotime($dFrom); $t <= strtotime($to); $t += 86400) {
    $k = date('Y-m-d', $t);
    $labels[] = date('d M', $t);
    $ok[] = $okMap[$k] ?? 0;
    $bad[] = $badMap[$k] ?? 0;
}
$chart['daily'] = ['labels' => $labels, 'ok' => $ok, 'bad' => $bad];

// 4c. Monthly logins (12 months ending with the month of the range end)
$mFrom = date('Y-m-01', strtotime(date('Y-m-01', strtotime($to)) . ' -11 months'));
$rows = db_all($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') AS k,
                              COUNT(*) AS ok,
                              COUNT(DISTINCT student_id) AS uniq
                       FROM login_logs WHERE status = 'success' AND created_at >= ? AND created_at < ?
                       GROUP BY k ORDER BY k", 'ss', [$mFrom . ' 00:00:00', $end]);
$okMap = array_column($rows, 'ok', 'k');
$uqMap = array_column($rows, 'uniq', 'k');
$labels = []; $ok = []; $uq = [];
for ($i = 0; $i < 12; $i++) {
    $t = strtotime($mFrom . " +$i months");
    $k = date('Y-m', $t);
    $labels[] = date('M Y', $t);
    $ok[] = (int)($okMap[$k] ?? 0);
    $uq[] = (int)($uqMap[$k] ?? 0);
}
$chart['monthly'] = ['labels' => $labels, 'ok' => $ok, 'uniq' => $uq];

// 4d. Course / semester / college (students registered in the range)
$rows = db_all($conn, 'SELECT course AS k, COUNT(*) AS c FROM students WHERE created_at >= ? AND created_at < ? GROUP BY course ORDER BY c DESC', 'ss', [$start, $end]);
$chart['course'] = ['labels' => array_column($rows, 'k'), 'values' => array_map('intval', array_column($rows, 'c'))];
$rows = db_all($conn, 'SELECT semester AS k, COUNT(*) AS c FROM students WHERE created_at >= ? AND created_at < ? GROUP BY semester ORDER BY semester', 'ss', [$start, $end]);
$chart['semester'] = ['labels' => array_map(function ($x) { return 'Sem ' . $x; }, array_column($rows, 'k')), 'values' => array_map('intval', array_column($rows, 'c'))];
$rows = db_all($conn, 'SELECT college AS k, COUNT(*) AS c FROM students WHERE created_at >= ? AND created_at < ? GROUP BY college ORDER BY c DESC LIMIT 10', 'ss', [$start, $end]);
$chart['college'] = ['labels' => array_column($rows, 'k'), 'values' => array_map('intval', array_column($rows, 'c'))];

// 4e. Application status (applications made in the range)
$rows = db_all($conn, 'SELECT status AS k, COUNT(*) AS c FROM applications WHERE applied_at >= ? AND applied_at < ? GROUP BY status', 'ss', [$start, $end]);
$map = array_column($rows, 'c', 'k');
$chart['status'] = ['labels' => STATUSES, 'values' => array_map(function ($s) use ($map) { return (int)($map[$s] ?? 0); }, STATUSES)];

// 4f. Internship categories (internships created in the range)
$rows = db_all($conn, 'SELECT category AS k, COUNT(*) AS c FROM internships WHERE created_at >= ? AND created_at < ? GROUP BY category ORDER BY c DESC', 'ss', [$start, $end]);
$chart['category'] = ['labels' => array_column($rows, 'k'), 'values' => array_map('intval', array_column($rows, 'c'))];

// 4g. Resume uploads (students registered in the range)
$r = db_one($conn, 'SELECT COUNT(*) AS total, COUNT(r.id) AS uploaded
                    FROM students s LEFT JOIN student_resumes r ON r.student_id = s.id
                    WHERE s.created_at >= ? AND s.created_at < ?', 'ss', [$start, $end]);
$chart['resume'] = ['labels' => ['Uploaded', 'Missing'], 'values' => [(int)$r['uploaded'], max(0, (int)$r['total'] - (int)$r['uploaded'])]];
$chart['palette'] = $palette;

// ---------- 5. Tables ----------
$active = db_all($conn, "SELECT s.id, s.full_name, s.email, COUNT(*) AS logins, MAX(l.created_at) AS last_login
                         FROM login_logs l JOIN students s ON s.id = l.student_id
                         WHERE l.status = 'success' AND l.created_at >= ? AND l.created_at < ?
                         GROUP BY s.id, s.full_name, s.email ORDER BY logins DESC, last_login DESC LIMIT 10", 'ss', [$start, $end]);
$events = db_all($conn, 'SELECT l.status, l.email, l.ip_address, l.created_at, s.full_name
                         FROM login_logs l LEFT JOIN students s ON s.id = l.student_id
                         WHERE l.created_at >= ? AND l.created_at < ? ORDER BY l.id DESC LIMIT 15', 'ss', [$start, $end]);

// Chart.js: use a local copy if you put one in assets/js/, otherwise load it from the CDN.
$chartSrc = is_file(__DIR__ . '/assets/js/chart.umd.min.js')
    ? 'assets/js/chart.umd.min.js'
    : 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
$json = json_encode($chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

render_header('Reports & Analytics', 'admin');
page_banner('Admin', 'Reports & Analytics', 'Live statistics from the MySQL database.');
main_open();
?>
    <form class="filters no-print" method="get" action="admin-reports.php">
        <select name="range" aria-label="Date range">
            <?php foreach ($ranges as $k => $label): ?><option value="<?= e($k) ?>" <?= $k === $range ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <label class="inline-label">From <input type="date" name="from" value="<?= e($customFrom) ?>"></label>
        <label class="inline-label">To <input type="date" name="to" value="<?= e($customTo) ?>"></label>
        <button class="btn" type="submit">Apply</button>
        <a class="btn outline" href="admin-reports.php">Reset</a>
        <a class="btn outline" href="admin-export.php?<?= e($exportLoginQs) ?>">⬇ Export Logins CSV</a>
        <button class="btn outline" type="button" data-print>🖨 Print Report</button>
    </form>
    <p class="result-info">Period shown: <b><?= e($rangeLabel) ?></b> (the "From / To" boxes are used when <b>Custom Range</b> is selected). Report generated <?= e(fmt_datetime(date('Y-m-d H:i:s'))) ?>.</p>

    <h2>Overall Statistics</h2>
    <div class="dashboard six">
        <div class="metric"><small>👥 Total Registered Students</small><b><?= (int)$m['students'] ?></b></div>
        <div class="metric"><small>🔑 Total Successful Logins</small><b><?= (int)$m['logins'] ?></b></div>
        <div class="metric"><small>🙋 Unique Students Logged In</small><b><?= (int)$m['unique_logins'] ?></b></div>
        <div class="metric"><small>🆕 Today's Registrations</small><b><?= (int)$m['reg_today'] ?></b></div>
        <div class="metric"><small>🟢 Today's Active Students</small><b><?= (int)$m['active_today'] ?></b></div>
        <div class="metric"><small>💼 Total Internships</small><b><?= (int)$m['internships'] ?></b></div>
        <div class="metric m-approved"><small>✅ Active Internships</small><b><?= (int)$m['active_internships'] ?></b></div>
        <div class="metric"><small>📋 Total Applications</small><b><?= (int)$m['applications'] ?></b></div>
        <div class="metric m-pending"><small>⏳ Pending Applications</small><b><?= (int)$m['pending'] ?></b></div>
        <div class="metric m-approved"><small>👍 Approved Applications</small><b><?= (int)$m['approved'] ?></b></div>
        <div class="metric m-rejected"><small>👎 Rejected Applications</small><b><?= (int)$m['rejected'] ?></b></div>
        <div class="metric"><small>📄 Uploaded Resumes</small><b><?= (int)$m['resumes'] ?></b></div>
        <div class="metric m-rejected"><small>📭 Missing Resumes</small><b><?= $missingResumes ?></b></div>
    </div>

    <h2 style="margin-top:36px">In the Selected Period: <?= e($rangeLabel) ?></h2>
    <div class="dashboard six">
        <div class="metric"><small>New Registrations</small><b><?= (int)$p['regs'] ?></b></div>
        <div class="metric"><small>Successful Logins</small><b><?= (int)$p['logins'] ?></b></div>
        <div class="metric"><small>Unique Students Logged In</small><b><?= (int)$p['uniq'] ?></b></div>
        <div class="metric m-rejected"><small>Failed Login Attempts</small><b><?= (int)$p['failed'] ?></b></div>
        <div class="metric"><small>Applications Submitted</small><b><?= (int)$p['apps'] ?></b></div>
        <div class="metric"><small>Internships Added</small><b><?= (int)$p['jobs'] ?></b></div>
    </div>

    <h2 style="margin-top:36px">Charts</h2>
    <p class="muted">Student charts use students registered in the period, application charts use applications made in the period, and the category chart uses internships added in the period.</p>
    <div class="chart-grid">
        <div class="card static"><h3><?= e($chart['reg']['title']) ?></h3><div class="chart-box"><canvas id="c_reg"></canvas></div></div>
        <div class="card static"><h3>Daily Logins (up to last 60 days)</h3><div class="chart-box"><canvas id="c_daily"></canvas></div></div>
        <div class="card static"><h3>Monthly Logins (12 months)</h3><div class="chart-box"><canvas id="c_monthly"></canvas></div></div>
        <div class="card static"><h3>Course-wise Students</h3><div class="chart-box"><canvas id="c_course"></canvas></div></div>
        <div class="card static"><h3>Semester-wise Students</h3><div class="chart-box"><canvas id="c_semester"></canvas></div></div>
        <div class="card static"><h3>College-wise Students (top 10)</h3><div class="chart-box"><canvas id="c_college"></canvas></div></div>
        <div class="card static"><h3>Application Status Distribution</h3><div class="chart-box"><canvas id="c_status"></canvas></div></div>
        <div class="card static"><h3>Internship Category Distribution</h3><div class="chart-box"><canvas id="c_category"></canvas></div></div>
        <div class="card static"><h3>Resume Upload Statistics</h3><div class="chart-box"><canvas id="c_resume"></canvas></div></div>
    </div>

    <div class="profile-grid" style="margin-top:30px">
        <div class="card static">
            <h3>🏆 Most Active Students (by logins)</h3>
            <div class="table-wrap"><table style="min-width:420px"><thead><tr><th>Student</th><th>Logins</th><th>Last Login</th></tr></thead><tbody>
<?php foreach ($active as $a): ?>
                <tr><td><a href="admin-view-student.php?id=<?= (int)$a['id'] ?>"><b><?= e($a['full_name']) ?></b></a><br><small class="muted"><?= e($a['email']) ?></small></td>
                    <td><?= (int)$a['logins'] ?></td><td><?= e(fmt_datetime($a['last_login'])) ?></td></tr>
<?php endforeach; ?>
<?php if (!$active): ?><tr><td colspan="3" class="empty">No logins in this period.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
        <div class="card static">
            <h3>🔑 Recent Login Events</h3>
            <div class="table-wrap"><table style="min-width:420px"><thead><tr><th>When</th><th>Student / Email</th><th>Result</th></tr></thead><tbody>
<?php foreach ($events as $ev): ?>
                <tr><td><?= e(fmt_datetime($ev['created_at'])) ?></td>
                    <td><?= $ev['full_name'] !== null ? '<b>' . e($ev['full_name']) . '</b><br>' : '' ?><small class="muted"><?= e($ev['email']) ?> · <?= e($ev['ip_address']) ?></small></td>
                    <td><?= $ev['status'] === 'success' ? '<span class="badge badge-approved">Success</span>' : '<span class="badge badge-rejected">Failed</span>' ?></td></tr>
<?php endforeach; ?>
<?php if (!$events): ?><tr><td colspan="3" class="empty">No login events in this period.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
    </div>
<?php
main_close();
$script = '<script src="' . e($chartSrc) . '"></script>' . "\n" . '<script>
var D = ' . $json . ';
function hasData(a){ for (var i=0;i<a.length;i++){ if (a[i] > 0) return true; } return false; }
function mk(id, cfg, values){
    var el = document.getElementById(id);
    if (!el) return;
    if (typeof Chart === "undefined") {
        el.parentNode.innerHTML = "<p class=\"empty\">Chart.js could not be loaded. Connect to the internet, or save chart.umd.min.js into assets/js/.</p>";
        return;
    }
    if (values && !hasData(values)) {
        el.parentNode.innerHTML = "<p class=\"empty\">No data for this period.</p>";
        return;
    }
    new Chart(el, cfg);
}
var P = D.palette;
var noGrid = { y: { beginAtZero: true, ticks: { precision: 0 } } };
mk("c_reg", { type: "bar", data: { labels: D.reg.labels, datasets: [{ label: "Registrations", data: D.reg.values, backgroundColor: P[0] }] },
    options: { responsive: true, maintainAspectRatio: false, scales: noGrid } }, D.reg.values);
mk("c_daily", { type: "line", data: { labels: D.daily.labels, datasets: [
        { label: "Successful", data: D.daily.ok, borderColor: P[2], backgroundColor: P[2], tension: 0.3 },
        { label: "Failed", data: D.daily.bad, borderColor: P[4], backgroundColor: P[4], tension: 0.3 }] },
    options: { responsive: true, maintainAspectRatio: false, scales: noGrid } }, D.daily.ok.concat(D.daily.bad));
mk("c_monthly", { type: "bar", data: { labels: D.monthly.labels, datasets: [
        { label: "Login events", data: D.monthly.ok, backgroundColor: P[0] },
        { label: "Unique students", data: D.monthly.uniq, backgroundColor: P[1] }] },
    options: { responsive: true, maintainAspectRatio: false, scales: noGrid } }, D.monthly.ok);
mk("c_course", { type: "doughnut", data: { labels: D.course.labels, datasets: [{ data: D.course.values, backgroundColor: P }] },
    options: { responsive: true, maintainAspectRatio: false } }, D.course.values);
mk("c_semester", { type: "bar", data: { labels: D.semester.labels, datasets: [{ label: "Students", data: D.semester.values, backgroundColor: P[5] }] },
    options: { responsive: true, maintainAspectRatio: false, scales: noGrid } }, D.semester.values);
mk("c_college", { type: "bar", data: { labels: D.college.labels, datasets: [{ label: "Students", data: D.college.values, backgroundColor: P[6] }] },
    options: { indexAxis: "y", responsive: true, maintainAspectRatio: false, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } } }, D.college.values);
mk("c_status", { type: "doughnut", data: { labels: D.status.labels, datasets: [{ data: D.status.values, backgroundColor: [P[3], P[2], P[4]] }] },
    options: { responsive: true, maintainAspectRatio: false } }, D.status.values);
mk("c_category", { type: "pie", data: { labels: D.category.labels, datasets: [{ data: D.category.values, backgroundColor: P }] },
    options: { responsive: true, maintainAspectRatio: false } }, D.category.values);
mk("c_resume", { type: "pie", data: { labels: D.resume.labels, datasets: [{ data: D.resume.values, backgroundColor: [P[2], P[4]] }] },
    options: { responsive: true, maintainAspectRatio: false } }, D.resume.values);
</script>';
render_footer($script);
