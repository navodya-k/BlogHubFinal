<?php
// includes/functions.php - Reusable helper functions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function escape($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

function format_date($datetime) {
    if (!$datetime) {
        return '';
    }

    return date('M j, Y', strtotime($datetime));
}

function format_datetime($datetime) {
    if (!$datetime) {
        return '';
    }

    return date('M j, Y \a\t g:i a', strtotime($datetime));
}

function set_flash_message($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function get_flash_message() {
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function get_cover_image_url($cover_filename) {
    if (
        !empty($cover_filename) &&
        file_exists(__DIR__ . '/../uploads/' . $cover_filename)
    ) {
        return 'uploads/' . escape($cover_filename);
    }

    return 'assets/images/default-cover.jpg';
}

function get_excerpt($text, $limit = 140) {
    $clean_text = strip_tags($text);

    if (strlen($clean_text) <= $limit) {
        return $clean_text;
    }

    return substr($clean_text, 0, $limit) . '...';
}

function format_blog_content($text) {
    // Escape HTML first for security.
    $text = escape($text);

    // Supported lightweight Markdown: bold, italic and level-2 headings.
    $text = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/\*(.*?)\*/s', '<em>$1</em>', $text);
    $text = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $text);

    return nl2br($text);
}
?>
