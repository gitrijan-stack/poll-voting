<?php
include 'includes/config.php';
include 'includes/auth.php';
include 'includes/functions.php';
include 'includes/header.php';

if(!isset($_SESSION['user_id'])) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Get active polls (assuming getActivePolls() exists or create it)
// If getActivePolls() doesn't exist, use this instead:
// $stmt = $pdo->prepare("SELECT * FROM polls WHERE is_active = TRUE AND (ends_at IS NULL OR ends_at > NOW()) ORDER BY created_at DESC");
// $stmt->execute();
// $activePolls = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activePolls = getActivePolls();
?>

<div class="card">
    <h2>Welcome, <?php echo htmlspecialchars($user_name); ?>!</h2>
    
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>
    
    <?php 
    // Check if user has voted in ANY poll (optional - you might remove this)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_votes FROM votes WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $vote_count = $stmt->fetch();
    
    if($vote_count['total_votes'] > 0): ?>
        <div class="alert alert-success">
            <strong>You have participated in voting!</strong> Thank you for your contribution to our polls.
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <strong>Welcome to our polling system!</strong> Cast your vote in the active polls below.
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Active Polls</h3>
    <?php if($activePolls && count($activePolls) > 0): 
        foreach($activePolls as $poll): 
            // Check if user has voted in THIS specific poll
            $hasVoted = false;
            $stmt = $pdo->prepare("SELECT COUNT(*) as has_voted FROM votes WHERE user_id = ? AND poll_id = ?");
            $stmt->execute([$user_id, $poll['id']]);
            $result = $stmt->fetch();
            $hasVoted = ($result['has_voted'] > 0);
            ?>
            <div style="border: 1px solid #ddd; padding: 1.5rem; margin: 1rem 0; border-radius: 8px; background: #f9f9f9;">
                <h4><?php echo htmlspecialchars($poll['question'] ?? $poll['title']); ?></h4>
                <?php if(isset($poll['description'])): ?>
                    <p><?php echo htmlspecialchars($poll['description']); ?></p>
                <?php endif; ?>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                    <div>
                        <p style="margin: 0.5rem 0;">
                            <strong>Status:</strong> 
                            <?php if($hasVoted): ?>
                                <span style="color: green; font-weight: bold;">✓ You have voted</span>
                            <?php else: ?>
                                <span style="color: #e67e22; font-weight: bold;">○ Not voted yet</span>
                            <?php endif; ?>
                        </p>
                        <?php if(isset($poll['ends_at'])): ?>
                        <p style="margin: 0.5rem 0;">
                            <strong>Ends:</strong> <?php echo date('M j, Y g:i A', strtotime($poll['ends_at'] ?? $poll['end_date'])); ?>
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <div>
                        <?php if(!$hasVoted): ?>
                            <a href="vote.php?poll_id=<?php echo $poll['id']; ?>" class="btn btn-success">Vote Now</a>
                        <?php else: ?>
                            <a href="results.php?poll_id=<?php echo $poll['id']; ?>" class="btn btn-primary">View Results</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; 
    else: ?>
        <div style="text-align: center; padding: 2rem;">
            <p style="font-size: 1.2rem; color: #666;">No active polls at the moment.</p>
            <p>Please check back later for new voting opportunities.</p>
        </div>
    <?php endif; ?>
</div>

<?php if($vote_count['total_votes'] > 0): ?>
<div class="card">
    <h3>Your Voting History</h3>
    <p>You can view the results of all polls you've participated in.</p>
    <a href="results.php" class="btn btn-secondary">View All Results</a>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>