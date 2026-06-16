<?php
// api/get_quote.php
// Returns a random quote as JSON — used by the student dashboard "New Quote" button.

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Only allow logged-in users
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$result = $conn->query("SELECT quote_text, author FROM quotes ORDER BY RAND() LIMIT 1");
if ($result && $result->num_rows > 0) {
    $quote = $result->fetch_assoc();
    echo json_encode([
        'quote_text' => $quote['quote_text'],
        'author'     => $quote['author'] ?: 'Unknown'
    ]);
} else {
    // Fallback quote
    echo json_encode([
        'quote_text' => 'Believe you can and you\'re halfway there.',
        'author'     => 'Theodore Roosevelt'
    ]);
}
?>
