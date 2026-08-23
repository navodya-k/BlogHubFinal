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


/* Remove Markdown symbols for blog previews */
function strip_markdown_formatting($text) {

    // Remove headings: ## Heading
    $text = preg_replace('/^\s{0,3}#{1,6}\s*/m', '', $text);

    // Remove bold: **text**
    $text = preg_replace('/\*\*(.*?)\*\*/s', '$1', $text);

    // Remove bold: __text__
    $text = preg_replace('/__(.*?)__/s', '$1', $text);

    // Remove italic: *text*
    $text = preg_replace('/\*(.*?)\*/s', '$1', $text);

    // Remove italic: _text_
    $text = preg_replace('/_(.*?)_/s', '$1', $text);

    return trim($text);
}


/* Create short preview for homepage cards */
function get_excerpt($text, $limit = 140) {

    $clean_text = strip_tags($text);

    // Remove Markdown symbols from preview
    $clean_text = strip_markdown_formatting($clean_text);

    // Remove extra line breaks/spaces
    $clean_text = preg_replace('/\s+/', ' ', $clean_text);

    if (strlen($clean_text) <= $limit) {
        return $clean_text;
    }

    return substr($clean_text, 0, $limit) . '...';
}


/* Display formatted blog content on Read Article page */
function format_blog_content($text) {

    // Escape HTML first for security
    $text = escape($text);

    // Heading
    $text = preg_replace(
        '/^##\s+(.+)$/m',
        '<h2>$1</h2>',
        $text
    );

    // Bold
    $text = preg_replace(
        '/\*\*(.*?)\*\*/s',
        '<strong>$1</strong>',
        $text
    );

    // Italic
    $text = preg_replace(
        '/\*(.*?)\*/s',
        '<em>$1</em>',
        $text
    );

    return nl2br($text);
}

?>