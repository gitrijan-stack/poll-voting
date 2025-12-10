<?php
include '../includes/config.php';
include '../includes/auth.php';

if(!isAdmin()) {
    redirect('index.php');
}

$poll_id = $_GET['id'] ?? 0;

// Get poll details
$stmt = $pdo->prepare("SELECT * FROM polls WHERE id = ?");
$stmt->execute([$poll_id]);
$poll = $stmt->fetch();

if(!$poll) {
    $_SESSION['error'] = "Poll not found!";
    redirect('manage_polls.php');
}

// Get candidates and results
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(v.id) as vote_count 
    FROM candidates c 
    LEFT JOIN votes v ON c.id = v.candidate_id 
    WHERE c.poll_id = ? 
    GROUP BY c.id 
    ORDER BY vote_count DESC
");
$stmt->execute([$poll_id]);
$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_votes = 0;
foreach($candidates as $candidate) {
    $total_votes += $candidate['vote_count'];
}

// SIMPLE: Get users who voted in this poll (without JOIN)
$stmt = $pdo->prepare("
    SELECT v.user_id, v.voted_at, v.candidate_id
    FROM votes v 
    WHERE v.poll_id = ? 
    ORDER BY v.voted_at DESC
");
$stmt->execute([$poll_id]);
$votes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get names separately
$voters = [];
foreach($votes as $vote) {
    // Get name
    $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmt->execute([$vote['user_id']]);
    $user = $stmt->fetch();
    
    // Get candidate name
    $stmt = $pdo->prepare("SELECT name FROM candidates WHERE id = ?");
    $stmt->execute([$vote['candidate_id']]);
    $candidate = $stmt->fetch();
    
    $voters[] = [
        'name' => $user['name'] ?? 'Unknown User',
        'candidate_name' => $candidate['name'] ?? 'Unknown Candidate',
        'voted_at' => $vote['voted_at']
    ];
}
?>

<?php include '../includes/header_admin.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Poll Results</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .voters-section {
            margin-top: 2rem;
        }
        
        .voters-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .voters-table th {
            background: #2c3e50;
            color: white;
            padding: 12px;
            text-align: left;
        }
        
        .voters-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .voters-table tr:hover {
            background: #f8f9fa;
        }
        
        .voter-count {
            background: #3498db;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            margin-left: 10px;
        }
        
        .empty-state {
            text-align: center;
            color: #666;
            padding: 40px 20px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-top: 1rem;
        }
    </style>
</head>
<body>

<div class="card">
    <h2>Poll Details: <?php echo htmlspecialchars($poll['title']); ?></h2>
    <p><strong>Description:</strong> <?php echo htmlspecialchars($poll['description']); ?></p>
    <p><strong>Status:</strong> <?php echo ucfirst($poll['status']); ?></p>
    <p><strong>Period:</strong> <?php echo date('M j, Y g:i A', strtotime($poll['start_date'])); ?> to <?php echo date('M j, Y g:i A', strtotime($poll['end_date'])); ?></p>
    <p><strong>Total Votes:</strong> <?php echo $total_votes; ?></p>
</div>

<div class="card">
    <h3>Results</h3>
    <table class="results-table">
        <thead>
            <tr>
                <th>Candidate</th>
                <th>Description</th>
                <th>Votes</th>
                <th>Percentage</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($candidates as $candidate): 
                $percentage = $total_votes > 0 ? ($candidate['vote_count'] / $total_votes) * 100 : 0;
            ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($candidate['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($candidate['description']); ?></td>
                    <td><?php echo $candidate['vote_count']; ?></td>
                    <td style="width: 200px;">
                        <?php echo number_format($percentage, 1); ?>%
                        <div class="progress-bar">
                            <div class="progress" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card voters-section">
    <h3>Users Who Voted <span class="voter-count"><?php echo count($voters); ?> users</span></h3>
    
    <?php if (empty($voters)): ?>
        <div class="empty-state">
            <p>No one has voted yet.</p>
        </div>
    <?php else: ?>
        <table class="voters-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>name</th>
                    <th>Voted For</th>
                    
                </tr>
            </thead>
            <tbody>
                <?php foreach($voters as $index => $voter): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><strong><?php echo htmlspecialchars($voter['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($voter['candidate_name']); ?></td>
                        
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div style="margin-top: 2rem;">
    <a href="manage_polls.php" class="btn">← Back to Polls</a>
</div>

</body>
</html>
<?php include '../includes/footer.php'; ?>