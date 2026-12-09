<?php
require_once 'db_connect.php';
require_once 'includes/layout.php';

$stats = db_one($conn, "SELECT (SELECT COUNT(*) FROM internships WHERE status = 'Active') AS internships,
                               (SELECT COUNT(DISTINCT company) FROM internships WHERE status = 'Active') AS companies,
                               (SELECT COUNT(*) FROM students) AS students");
$featured = db_all($conn, "SELECT * FROM internships WHERE status = 'Active' AND deadline >= CURDATE() ORDER BY id DESC LIMIT 6");
$applied  = applied_ids($conn);

render_header('Find Your Dream Internship');
?>
<section class="hero"><div class="container hero-grid">
    <div>
        <span class="eyebrow">✨ Your career starts here</span>
        <h1>Find your next <span class="gradient">big opportunity.</span></h1>
        <p class="lead">Discover exciting internships, build real-world skills, and take the first step toward your dream career. Your future is waiting!</p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:28px">
            <a class="btn" href="internships.php">Explore Internships →</a>
<?php if (student_logged_in()): ?>
            <a class="btn outline" href="student-dashboard.php">My Dashboard</a>
<?php else: ?>
            <a class="btn outline" href="register.php">Join for Free</a>
<?php endif; ?>
        </div>
        <div class="stats">
            <div><strong><?= (int)$stats['internships'] ?></strong><small>Opportunities</small></div>
            <div><strong><?= (int)$stats['companies'] ?></strong><small>Companies</small></div>
            <div><strong><?= (int)$stats['students'] ?></strong><small>Students</small></div>
        </div>
    </div>
    <div class="hero-art"><div class="art-card"><div class="art-icon">🚀</div><strong>Your dream role awaits!</strong><p>Discover • Apply • Grow</p>
        <div class="tags"><span class="tag">💜 Build skills</span><span class="tag">✨ Get hired</span></div></div></div>
</div></section>

<?php main_open(); ?>
    <div class="section-head">
        <div><span class="eyebrow">Handpicked for you</span><h2>Featured internships</h2></div>
        <a class="btn light" href="internships.php">View All →</a>
    </div>
    <div class="grid">
<?php foreach ($featured as $job): echo internship_card($job, $applied); endforeach; ?>
<?php if (!$featured): ?><p class="empty">No open internships right now. Please check back soon.</p><?php endif; ?>
    </div>
<?php if (!student_logged_in()): ?>
    <section style="background:#edeaff;padding:45px;border-radius:25px;text-align:center;margin-top:65px">
        <h2>Ready to launch your career?</h2>
        <p class="muted">Join Internify and start exploring opportunities today.</p>
        <a class="btn" href="register.php">Create Your Account →</a>
    </section>
<?php endif; ?>
<?php main_close(); render_footer(); ?>
