<?php
require_once __DIR__ . '/../config/Config.php';
$config = new Config();
$config->load();
$conn = new mysqli($config->get("database.host"), $config->get("database.user"),  $config->get("database.pass"),  $config->get("database.name"));
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure migrations table exists
$conn->query("
    CREATE TABLE IF NOT EXISTS migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        filename VARCHAR(255) NOT NULL UNIQUE,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
");

$dir = __DIR__ . '/../database/migrations';
$migrations = glob("$dir/*.sql");
sort($migrations);

// Fetch already applied migrations
$result = $conn->query("SELECT filename FROM migrations");
$applied = [];
while ($row = $result->fetch_assoc()) {
    $applied[] = $row['filename'];
}

foreach ($migrations as $file) {
    $filename = basename($file);
    if (in_array($filename, $applied)) {
        echo "Skipping already applied migration: $filename\n";
        continue;
    }

    echo "Applying migration: $filename\n";
    $sql = file_get_contents($file);

    if (!$conn->multi_query($sql)) {
        echo "❌ Error applying $filename: " . $conn->error . "\n";
        exit(1);
    }

    // Flush any remaining results
    while ($conn->more_results() && $conn->next_result()) {;}

    // Record as applied
    $stmt = $conn->prepare("INSERT INTO migrations (filename) VALUES (?)");
    $stmt->bind_param("s", $filename);
    $stmt->execute();
    $stmt->close();

    echo "✅ Migration applied: $filename\n";
}

echo "\nAll done!\n";
$conn->close();
