<?php 
include 'includes/config.php';
include 'includes/auth.php';
include 'includes/functions.php';
include 'includes/header.php'; 

// Get stats for the homepage
$total_polls = $pdo->query("SELECT COUNT(*) FROM polls")->fetchColumn();
$active_polls = $pdo->query("SELECT COUNT(*) FROM polls WHERE status = 'active' AND end_date > NOW()")->fetchColumn();
$total_votes = $pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>

<div class="welcome-header">
    <h1>Welcome to BCA Voting System</h1>
    <p>A secure and modern online voting platform</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_polls; ?></div>
        <div class="stat-label">Total Polls</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $active_polls; ?></div>
        <div class="stat-label">Active Polls</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_votes; ?></div>
        <div class="stat-label">Total Votes</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $total_users; ?></div>
        <div class="stat-label">Registered Users</div>
    </div>
</div>

<?php if(!!isset($_SESSION['user_id']) && !isAdmin()): ?>
<div class="card" style="text-align: center;">
    <h2>Get Started</h2>
    <p>Join our secure voting platform and make your voice heard</p>
    <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; margin-top: 2rem;">
        <a href="login.php" class="btn btn-success">
            <i class="fas fa-sign-in-alt"></i> Student Login
        </a>
        <a href="register.php" class="btn">
            <i class="fas fa-user-plus"></i> Student Register
        </a>
        <a href="admin/index.php" class="btn btn-warning">
            <i class="fas fa-user-shield"></i> Admin Login
        </a>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <h2><i class="fas fa-fire"></i> Active Polls</h2>
    <?php
    $activePolls = getActivePolls();
    if($activePolls): 
        foreach($activePolls as $poll): ?>
            <div style="border: 1px solid var(--border); padding: 1.5rem; margin: 1rem 0; border-radius: var(--radius); background: white;">
                <h3 style="color: var(--primary); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($poll['title']); ?></h3>
                <p style="color: var(--gray); margin-bottom: 1rem;"><?php echo htmlspecialchars($poll['description']); ?></p>
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <span class="status-badge status-active">Active</span>
                        <span style="margin-left: 1rem; color: var(--gray);">
                            <i class="fas fa-clock"></i> Ends: <?php echo date('M j, Y g:i A', strtotime($poll['end_date'])); ?>
                        </span>
                    </div>
                    <?php if(!isLoggedIn()): ?>
                        <a href="login.php" class="btn btn-success">
                            <i class="fas fa-sign-in-alt"></i> Login to Vote
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; 
    else: ?>
        <div style="text-align: center; padding: 2rem; color: var(--gray);">
            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;"></i>
            <h3>No Active Polls</h3>
            <p>There are no active polls at the moment. Please check back later.</p>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>