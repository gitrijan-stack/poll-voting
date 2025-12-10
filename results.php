<?php
include 'includes/config.php';
include 'includes/auth.php';
include 'includes/functions.php';
include 'includes/header.php';

// Get all completed polls
$stmt = $pdo->prepare("SELECT * FROM polls WHERE status = 'completed' OR end_date < NOW() ORDER BY created_at DESC");
$stmt->execute();
$polls = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card">
    <h2>Election Results</h2>
    
    <?php if($polls): 
        foreach($polls as $poll): 
            $results = getPollResults($poll['id']);
            $total_votes = 0;
            foreach($results as $result) {
                $total_votes += $result['vote_count'];
            }
            ?>
            <div style="margin-bottom: 3rem;">
                <h3><?php echo htmlspecialchars($poll['title']); ?></h3>
                <p><?php echo htmlspecialchars($poll['description']); ?></p>
                
                <table class="results-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Votes</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($results as $result): 
                            $percentage = $total_votes > 0 ? ($result['vote_count'] / $total_votes) * 100 : 0;
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($result['name']); ?></strong>
                                    <br><small><?php echo htmlspecialchars($result['description']); ?></small>
                                </td>
                                <td><?php echo $result['vote_count']; ?></td>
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
                <p><strong>Total Votes:</strong> <?php echo $total_votes; ?></p>
            </div>
        <?php endforeach; 
    else: ?>
        <p>No results available at the moment.</p>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>