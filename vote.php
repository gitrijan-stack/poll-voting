<?php
include 'includes/config.php';
include 'includes/auth.php';
include 'includes/functions.php';

if(!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$poll_id = $_GET['poll_id'] ?? 0;

// Get poll details
$stmt = $pdo->prepare("SELECT * FROM polls WHERE id = ? AND status = 'active' AND end_date > NOW()");
$stmt->execute([$poll_id]);
$poll = $stmt->fetch();

if(!$poll) {
    $_SESSION['error'] = "Invalid poll or poll has ended!";
    redirect('dashboard.php');
}

// Check if user already voted in this specific poll
$stmt = $pdo->prepare("SELECT COUNT(*) as vote_count FROM votes WHERE user_id = ? AND poll_id = ?");
$stmt->execute([$user_id, $poll_id]);
$vote_check = $stmt->fetch();

if($vote_check['vote_count'] > 0) {
    $_SESSION['error'] = "You have already voted in this poll! You can still vote in other polls.";
    redirect('results.php?poll_id=' . $poll_id);
}

// Get candidates
$stmt = $pdo->prepare("SELECT * FROM candidates WHERE poll_id = ?");
$stmt->execute([$poll_id]);
$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

if(empty($candidates)) {
    $_SESSION['error'] = "No candidates available for this poll!";
    redirect('dashboard.php');
}

// Handle voting
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $candidate_id = $_POST['candidate_id'];
    
    // Validate candidate belongs to this poll
    $validCandidate = false;
    foreach($candidates as $candidate) {
        if($candidate['id'] == $candidate_id) {
            $validCandidate = true;
            break;
        }
    }
    
    if(!$validCandidate) {
        $error = "Invalid candidate selection!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Double-check user hasn't voted in this poll (prevent race condition)
            $stmt = $pdo->prepare("SELECT COUNT(*) as vote_count FROM votes WHERE user_id = ? AND poll_id = ?");
            $stmt->execute([$user_id, $poll_id]);
            $double_check = $stmt->fetch();
            
            if($double_check['vote_count'] > 0) {
                throw new Exception("You have already voted in this poll!");
            }
            
            // Record vote (only for this specific poll)
            $stmt = $pdo->prepare("INSERT INTO votes (user_id, poll_id, candidate_id) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $poll_id, $candidate_id]);
            
            // Update candidate vote count
            $stmt = $pdo->prepare("UPDATE candidates SET votes = votes + 1 WHERE id = ?");
            $stmt->execute([$candidate_id]);
            
            $pdo->commit();
            
            $_SESSION['success'] = "Vote cast successfully! You can still vote in other polls.";
            redirect('results.php?poll_id=' . $poll_id);
            
        } catch(Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = "Voting failed: " . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="card">
    <h2>Cast Your Vote</h2>
    
    <!-- Voting Rules -->
    <div style="background: #e8f4fd; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
        <h4>📊 Voting Rules:</h4>
        <ul style="margin: 0.5rem 0 0 1.5rem;">
            <li>You can vote in each poll only once</li>
            <li>You can vote in multiple different polls</li>
            <li>Your vote in this poll is final and cannot be changed</li>
        </ul>
    </div>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div style="background: #e8f4fd; padding: 1.5rem; border-radius: 8px; margin-bottom: 2rem;">
        <h3><?php echo htmlspecialchars($poll['title']); ?></h3>
        <?php if(!empty($poll['description'])): ?>
            <p><?php echo htmlspecialchars($poll['description']); ?></p>
        <?php endif; ?>
        <p><strong>Poll ends:</strong> <?php echo date('M j, Y g:i A', strtotime($poll['end_date'])); ?></p>
    </div>
    
    <form method="POST" action="">
        <div class="candidates-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
            <?php foreach($candidates as $candidate): ?>
                <div class="candidate-card" style="border: 2px solid #ddd; border-radius: 8px; padding: 1.5rem; background: white; transition: all 0.3s; cursor: pointer;">
                    <label style="display: block; cursor: pointer;">
                        <div style="text-align: center;">
                            <input type="radio" name="candidate_id" value="<?php echo $candidate['id']; ?>" required 
                                   style="transform: scale(1.5); margin-bottom: 1rem;">
                            <h4 style="margin: 1rem 0 0.5rem 0; color: #2c3e50;"><?php echo htmlspecialchars($candidate['name']); ?></h4>
                            <?php if(!empty($candidate['description'])): ?>
                                <p style="color: #666; font-size: 0.9rem; margin-bottom: 0.5rem;">
                                    <?php echo htmlspecialchars($candidate['description']); ?>
                                </p>
                            <?php endif; ?>
                            <?php if(isset($candidate['votes'])): ?>
                                <p style="color: #3498db; font-size: 0.8rem; font-weight: bold;">
                                    Current votes: <?php echo $candidate['votes']; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #ddd;">
            <p style="color: #e74c3c; font-weight: bold; margin-bottom: 1rem;">
                ⚠️ Note: You cannot change your vote in this poll after submission!
            </p>
            
            <div style="display: flex; justify-content: center; gap: 1rem; flex-wrap: wrap;">
                <button type="submit" class="btn btn-success" style="padding: 1rem 2rem; font-size: 1.1rem;">
                    Submit Vote
                </button>
                <a href="results.php?poll_id=<?php echo $poll_id; ?>" class="btn" style="padding: 1rem 2rem;">
                    View Results
                </a>
                <a href="dashboard.php" class="btn" style="padding: 1rem 2rem;">Back to Dashboard</a>
            </div>
            
            <div style="margin-top: 2rem; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                <p>Want to vote in other polls? <a href="polls.php">Browse all active polls</a></p>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const radioButtons = document.querySelectorAll('input[type="radio"]');
    const candidateCards = document.querySelectorAll('.candidate-card');
    
    radioButtons.forEach((radio, index) => {
        // Add click event to the entire card
        candidateCards[index].addEventListener('click', function(e) {
            if (e.target.type !== 'radio') {
                radio.checked = true;
                radio.dispatchEvent(new Event('change'));
            }
        });
        
        radio.addEventListener('change', function() {
            // Remove selected style from all cards
            candidateCards.forEach(card => {
                card.style.borderColor = '#ddd';
                card.style.backgroundColor = 'white';
                card.style.boxShadow = 'none';
            });
            
            // Add selected style to chosen card
            if (this.checked) {
                candidateCards[index].style.borderColor = '#3498db';
                candidateCards[index].style.backgroundColor = '#f0f8ff';
                candidateCards[index].style.boxShadow = '0 4px 12px rgba(52, 152, 219, 0.2)';
            }
        });
    });
});
</script>
<?php include 'includes/footer.php'; ?>