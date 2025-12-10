<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

// Check if admin is logged in
if(!isAdmin()) {
    redirect('index.php');
}

// Handle poll creation
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_poll'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO polls (title, description, start_date, end_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $start_date, $end_date, $status, $_SESSION['admin_id']]);
        
        $poll_id = $pdo->lastInsertId();
        
        // Add candidates
        if(isset($_POST['candidate_name'])) {
            foreach($_POST['candidate_name'] as $index => $candidate_name) {
                $candidate_desc = $_POST['candidate_description'][$index];
                if(!empty($candidate_name) && !empty($candidate_desc)) {
                    $stmt = $pdo->prepare("INSERT INTO candidates (poll_id, name, description) VALUES (?, ?, ?)");
                    $stmt->execute([$poll_id, $candidate_name, $candidate_desc]);
                }
            }
        }
        
        $_SESSION['success'] = "Poll created successfully!";
        header("Location: manage_polls.php");
        exit();
        
    } catch(PDOException $e) {
        $error = "Error creating poll: " . $e->getMessage();
    }
}

// Handle poll deletion
if(isset($_GET['delete_poll'])) {
    $poll_id = $_GET['delete_poll'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM polls WHERE id = ?");
        $stmt->execute([$poll_id]);
        
        $_SESSION['success'] = "Poll deleted successfully!";
        header("Location: manage_polls.php");
        exit();
        
    } catch(PDOException $e) {
        $error = "Error deleting poll: " . $e->getMessage();
    }
}

// Get all polls
$stmt = $pdo->prepare("SELECT * FROM polls ORDER BY created_at DESC");
$stmt->execute();
$polls = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include '../includes/header_admin.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    


<div class="card">
    <h2>Manage Polls</h2>
    
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <button onclick="document.getElementById('createPollModal').style.display='block'" class="btn">Create New Poll</button>
</div>

<div class="card">
    <h3>Existing Polls</h3>
    <?php if($polls): ?>
        <table class="results-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($polls as $poll): ?>
                    <tr>
                        <td><?php echo $poll['id']; ?></td>
                        <td><?php echo htmlspecialchars($poll['title']); ?></td>
                        <td>
                            <span style="color: 
                                <?php echo $poll['status'] == 'active' ? 'green' : ($poll['status'] == 'completed' ? 'blue' : 'red'); ?>">
                                <?php echo ucfirst($poll['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M j, Y g:i A', strtotime($poll['start_date'])); ?></td>
                        <td><?php echo date('M j, Y g:i A', strtotime($poll['end_date'])); ?></td>
                        <td>
                            <a href="view_poll.php?id=<?php echo $poll['id']; ?>" class="btn">View</a>
                            <a href="manage_polls.php?delete_poll=<?php echo $poll['id']; ?>" class="btn btn-danger" 
                               onclick="return confirm('Are you sure you want to delete this poll? This action cannot be undone.')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No polls created yet. Create your first poll using the button above.</p>
    <?php endif; ?>
</div>

<!-- Create Poll Modal -->
<div id="createPollModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="background: white; margin: 50px auto; padding: 2rem; border-radius: 8px; max-width: 600px; max-height: 80vh; overflow-y: auto;">
        <h3>Create New Poll</h3>
        <form method="POST" action="">
            <div class="form-group">
                <label>Poll Title:</label>
                <input type="text" name="title" required placeholder="Enter poll title">
            </div>
            
            <div class="form-group">
                <label>Description:</label>
                <textarea name="description" rows="3" required placeholder="Enter poll description"></textarea>
            </div>
            
            <div class="form-group">
                <label>Start Date:</label>
                <input type="datetime-local" name="start_date" required>
            </div>
            
            <div class="form-group">
                <label>End Date:</label>
                <input type="datetime-local" name="end_date" required>
            </div>
            
            <div class="form-group">
                <label>Status:</label>
                <select name="status" required>
                    <option value="inactive">Inactive</option>
                    <option value="active">Active</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            
            <div id="candidatesSection">
                <h4>Candidates (Minimum 2 required)</h4>
                <div class="candidate-input">
                    <div class="form-group">
                        <label>Candidate Name:</label>
                        <input type="text" name="candidate_name[]" required placeholder="Enter candidate name">
                    </div>
                    <div class="form-group">
                        <label>Candidate Description:</label>
                        <input type="text" name="candidate_description[]" required placeholder="Enter candidate description">
                    </div>
                </div>
                
                <div class="candidate-input">
                    <div class="form-group">
                        <label>Candidate Name:</label>
                        <input type="text" name="candidate_name[]" required placeholder="Enter candidate name">
                    </div>
                    <div class="form-group">
                        <label>Candidate Description:</label>
                        <input type="text" name="candidate_description[]" required placeholder="Enter candidate description">
                    </div>
                </div>
            </div>
            
            <button type="button" onclick="addCandidate()" class="btn">Add Another Candidate</button>
            <br><br>
            
            <button type="submit" name="create_poll" class="btn btn-success">Create Poll</button>
            <button type="button" onclick="document.getElementById('createPollModal').style.display='none'" class="btn btn-danger">Cancel</button>
        </form>
    </div>
</div>
</body>
</html>
<script>
function addCandidate() {
    const section = document.getElementById('candidatesSection');
    const newCandidate = document.createElement('div');
    newCandidate.className = 'candidate-input';
    newCandidate.innerHTML = `
        <hr>
        <div class="form-group">
            <label>Candidate Name:</label>
            <input type="text" name="candidate_name[]" required placeholder="Enter candidate name">
        </div>
        <div class="form-group">
            <label>Candidate Description:</label>
            <input type="text" name="candidate_description[]" required placeholder="Enter candidate description">
        </div>
        <button type="button" onclick="this.parentElement.remove()" class="btn btn-danger">Remove Candidate</button>
    `;
    section.appendChild(newCandidate);
}

// Close modal when clicking outside
document.getElementById('createPollModal').addEventListener('click', function(e) {
    if(e.target === this) {
        this.style.display = 'none';
    }
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const candidateNames = document.querySelectorAll('input[name="candidate_name[]"]');
    const candidateDescriptions = document.querySelectorAll('input[name="candidate_description[]"]');
    
    // Check minimum 2 candidates
    if(candidateNames.length < 2) {
        e.preventDefault();
        alert('Please add at least 2 candidates for the poll.');
        return;
    }
    
    // Check all fields are filled
    for(let i = 0; i < candidateNames.length; i++) {
        if(!candidateNames[i].value.trim() || !candidateDescriptions[i].value.trim()) {
            e.preventDefault();
            alert('Please fill in all candidate fields.');
            return;
        }
    }
    
    // Check date validity
    const startDate = new Date(document.querySelector('input[name="start_date"]').value);
    const endDate = new Date(document.querySelector('input[name="end_date"]').value);
    
    if(startDate >= endDate) {
        e.preventDefault();
        alert('End date must be after start date.');
        return;
    }
});
</script>
<?php include '../includes/footer.php'; ?>