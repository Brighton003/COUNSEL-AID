<?php
// database/migrate_quotes.php
// Run this once to update the quotes table and seed default quotes.
require_once __DIR__ . '/../includes/config.php';

echo "<pre>";

// 1. Add `added_by` column if it doesn't exist
$check = $conn->query("SHOW COLUMNS FROM quotes LIKE 'added_by'");
if ($check->num_rows === 0) {
    $conn->query("ALTER TABLE quotes ADD COLUMN added_by INT NULL, ADD FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL");
    echo "✅ Added 'added_by' column to quotes table.\n";
} else {
    echo "ℹ️  'added_by' column already exists.\n";
}

// 2. Check current count
$count_result = $conn->query("SELECT COUNT(*) as cnt FROM quotes");
$count = $count_result->fetch_assoc()['cnt'];
echo "ℹ️  Current quotes in database: $count\n";

// 3. Seed default quotes if fewer than 5 exist
if ($count < 5) {
    $default_quotes = [
        ["You don't have to be positive all the time. It's perfectly okay to feel sad, angry, annoyed, frustrated, scared and anxious.", "Lori Deschene"],
        ["There is hope, even when your brain tells you there isn't.", "John Green"],
        ["Mental health is not a destination, but a process. It's about how you drive, not where you're going.", "Noam Shpancer"],
        ["You are not your illness. You have an individual story to tell.", "Julian Seifter"],
        ["Healing takes time, and asking for help is a courageous step.", "Mariska Hargitay"],
        ["Recovery is not one and done. It is a lifelong journey that takes place one day, one step at a time.", "Unknown"],
        ["The greatest glory in living lies not in never falling, but in rising every time we fall.", "Nelson Mandela"],
        ["In the middle of difficulty lies opportunity.", "Albert Einstein"],
        ["Believe you can and you're halfway there.", "Theodore Roosevelt"],
        ["You are stronger than you think. You have survived every difficult day so far.", "Unknown"],
        ["Self-care is not selfish. You cannot serve from an empty vessel.", "Eleanor Brownn"],
        ["It is okay to ask for help. It is a sign of strength, not weakness.", "Unknown"],
        ["Tough times never last, but tough people do.", "Robert H. Schuller"],
        ["What mental health needs is more sunlight, more candor, more unashamed conversation.", "Glenn Close"],
        ["The only journey is the journey within.", "Rainer Maria Rilke"],
        ["Start where you are. Use what you have. Do what you can.", "Arthur Ashe"],
        ["Every day may not be good, but there's something good in every day.", "Alice Morse Earle"],
        ["You are enough just as you are.", "Meghan Markle"],
        ["The bravest thing I ever did was continuing my life when I wanted to die.", "Juliette Lewis"],
        ["You are not alone in this. Reach out, lean in, and allow others to help carry the load.", "Unknown"],
    ];

    $stmt = $conn->prepare("INSERT INTO quotes (quote_text, author) VALUES (?, ?)");
    $inserted = 0;
    foreach ($default_quotes as $q) {
        $stmt->bind_param("ss", $q[0], $q[1]);
        $stmt->execute();
        $inserted++;
    }
    echo "✅ Seeded $inserted default quotes.\n";
} else {
    echo "ℹ️  Sufficient quotes exist — no seeding needed.\n";
}

echo "\n✅ Migration complete.";
echo "</pre>";
?>
