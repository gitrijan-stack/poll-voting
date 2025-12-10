<?php
include 'includes/config.php';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = $_POST['student_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (student_id, name, email, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$student_id, $name, $email, $password]);
        
        $success = "Registration successful! You can now login.";
    } catch(PDOException $e) {
        if($e->getCode() == 23000) {
            $error = "Student ID or Email already exists!";
        } else {
            $error = "Registration failed: " . $e->getMessage();
        }
    }
}
?>

<?php include 'includes/header.php'; ?>
<div class="card">
    <h2>Student Registration</h2>
    
    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label>Student ID:</label>
            <input type="text" name="student_id" required>
        </div>
        
        <div class="form-group">
            <label>Full Name:</label>
            <input type="text" name="name" required>
        </div>
        
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" required>
        </div>
        
        <button type="submit" class="btn">Register</button>
    </form>
    
    <p style="margin-top: 1rem;">Already have an account? <a href="login.php">Login here</a></p>
</div>
<?php include 'includes/footer.php'; ?>