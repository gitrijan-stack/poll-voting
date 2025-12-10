<?php
function updatePollStatuses() {
    global $pdo;
    
    // Update polls where end_date has passed to 'completed'
    $stmt = $pdo->prepare("
        UPDATE polls 
        SET status = 'completed' 
        WHERE status IN ('active', 'inactive') 
        AND end_date < NOW()
    ");
    $stmt->execute();
    
    // Update polls where start_date is reached to 'active'
    $stmt = $pdo->prepare("
        UPDATE polls 
        SET status = 'active' 
        WHERE status = 'inactive' 
        AND start_date <= NOW() 
        AND end_date > NOW()
    ");
    $stmt->execute();
    
    return true;
}

function getActivePolls() {
    global $pdo;
    
    // First update statuses
    updatePollStatuses();
    
    $stmt = $pdo->prepare("
        SELECT * FROM polls 
        WHERE status = 'active' 
        AND start_date <= NOW() 
        AND end_date > NOW() 
        ORDER BY end_date ASC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllPolls() {
    global $pdo;
    
    // First update statuses
    updatePollStatuses();
    
    $stmt = $pdo->prepare("
        SELECT * FROM polls 
        ORDER BY 
            CASE 
                WHEN status = 'active' THEN 1
                WHEN status = 'inactive' THEN 2
                WHEN status = 'completed' THEN 3
            END,
            end_date DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCompletedPolls() {
    global $pdo;
    
    // First update statuses
    updatePollStatuses();
    
    $stmt = $pdo->prepare("
        SELECT * FROM polls 
        WHERE status = 'completed' 
        ORDER BY end_date DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function hasUserVoted($user_id, $poll_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM votes WHERE user_id = ? AND poll_id = ?");
    $stmt->execute([$user_id, $poll_id]);
    return $stmt->fetch() ? true : false;
}

function getPollResults($poll_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(v.id) as vote_count 
        FROM candidates c 
        LEFT JOIN votes v ON c.id = v.candidate_id 
        WHERE c.poll_id = ? 
        GROUP BY c.id 
        ORDER BY vote_count DESC
    ");
    $stmt->execute([$poll_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalVotes($poll_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM votes WHERE poll_id = ?");
    $stmt->execute([$poll_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'];
}

// New function to get poll details
function getPollDetails($poll_id) {
    global $pdo;
    
    // First update statuses
    updatePollStatuses();
    
    $stmt = $pdo->prepare("SELECT * FROM polls WHERE id = ?");
    $stmt->execute([$poll_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// New function to get poll candidates
function getPollCandidates($poll_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM candidates WHERE poll_id = ? ORDER BY name ASC");
    $stmt->execute([$poll_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// New function to check if poll is currently active
function isPollActive($poll_id) {
    global $pdo;
    
    // First update statuses
    updatePollStatuses();
    
    $stmt = $pdo->prepare("
        SELECT id FROM polls 
        WHERE id = ? 
        AND status = 'active' 
        AND start_date <= NOW() 
        AND end_date > NOW()
    ");
    $stmt->execute([$poll_id]);
    return $stmt->fetch() ? true : false;
}

// New function to get poll statistics
function getPollStats($poll_id) {
    global $pdo;
    
    $stats = [];
    
    // Get total votes
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM votes WHERE poll_id = ?");
    $stmt->execute([$poll_id]);
    $stats['total_votes'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get total candidates
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM candidates WHERE poll_id = ?");
    $stmt->execute([$poll_id]);
    $stats['total_candidates'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Get poll status
    $stmt = $pdo->prepare("SELECT status, start_date, end_date FROM polls WHERE id = ?");
    $stmt->execute([$poll_id]);
    $poll = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['status'] = $poll['status'];
    $stats['start_date'] = $poll['start_date'];
    $stats['end_date'] = $poll['end_date'];
    
    return $stats;
}

// New function to get user voting history
function getUserVotingHistory($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT p.title as poll_title, c.name as candidate_name, v.voted_at 
        FROM votes v 
        JOIN polls p ON v.poll_id = p.id 
        JOIN candidates c ON v.candidate_id = c.id 
        WHERE v.user_id = ? 
        ORDER BY v.voted_at DESC
    ");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// New function to get recent votes
function getRecentVotes($limit = 10) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT u.name as voter_name, p.title as poll_title, c.name as candidate_name, v.voted_at 
        FROM votes v 
        JOIN users u ON v.user_id = u.id 
        JOIN polls p ON v.poll_id = p.id 
        JOIN candidates c ON v.candidate_id = c.id 
        ORDER BY v.voted_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function has_Voted($user_id, $poll_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as vote_count FROM votes WHERE user_id = ? AND poll_id = ?");
    $stmt->execute([$user_id, $poll_id]);
    $result = $stmt->fetch();
    return $result['vote_count'] > 0;
}
?>