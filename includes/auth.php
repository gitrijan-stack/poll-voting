<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['admin_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function checkLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function checkAdmin() {
    if (!isAdmin()) {
        redirect('../login.php');
    }
}
?>

