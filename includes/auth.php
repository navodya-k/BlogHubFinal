<?php
// includes/auth.php - Authentication and authorization helpers

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_logged_in_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function require_login() {
    if (!is_logged_in()) {
        set_flash_message('error', 'Please log in to access this page.');
        header('Location: login.php');
        exit();
    }
}

function is_blog_owner($blog_user_id) {
    return is_logged_in() &&
           (int)$_SESSION['user_id'] === (int)$blog_user_id;
}

function require_blog_ownership($blog_user_id) {
    require_login();

    if (!is_blog_owner($blog_user_id)) {
        set_flash_message(
            'error',
            'Unauthorized Access: You can only edit or delete your own blogs.'
        );
        header('Location: index.php');
        exit();
    }
}
?>
