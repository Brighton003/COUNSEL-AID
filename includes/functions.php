<?php
// includes/functions.php

function sanitize($conn, $input)
{
    return mysqli_real_escape_string($conn, htmlspecialchars(trim($input)));
}

function redirect($url)
{
    header("Location: " . $url);
    exit();
}

function get_random_quote($conn)
{
    $result = $conn->query("SELECT * FROM quotes ORDER BY RAND() LIMIT 1");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return [
        'quote_text' => 'Believe you can and you\'re halfway there.',
        'author' => 'Theodore Roosevelt'
    ];
}
