<?php
date_default_timezone_set('Asia/Dhaka');
include 'auth.php';
include '../db_connect.php';

// Create table if not exists (image removed)
$conn->query("
    CREATE TABLE IF NOT EXISTS notices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        message TEXT,
        youtube_url VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Handle POST request (edit or new notice)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Edit notice
    if (isset($_POST['edit_id']) && isset($_POST['edit_message'])) {
        $edit_id = (int)$_POST['edit_id'];
        $edit_message = $conn->real_escape_string($_POST['edit_message']);
        $edit_youtube_url = isset($_POST['edit_youtube_url']) ? $conn->real_escape_string($_POST['edit_youtube_url']) : null;

        $conn->query("UPDATE notices SET message='$edit_message', youtube_url='$edit_youtube_url' WHERE id=$edit_id");

        header("Location: notices_home.php");
        exit();
    }
    // New notice
    elseif (!empty($_POST['new_notice']) || !empty($_POST['youtube_url'])) {

        $new_notice = !empty($_POST['new_notice']) ? $conn->real_escape_string($_POST['new_notice']) : null;
        $youtube_url = !empty($_POST['youtube_url']) ? $conn->real_escape_string($_POST['youtube_url']) : null;

        $stmt = $conn->prepare("INSERT INTO notices (message, youtube_url) VALUES (?, ?)");
        $stmt->bind_param("ss", $new_notice, $youtube_url);
        $stmt->execute();

        header("Location: notices_home.php");
        exit();
    }
}

// Delete notice
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $conn->query("DELETE FROM notices WHERE id=$del_id");

    header("Location: notices_home.php");
    exit();
}

// Fetch all notices
$result = $conn->query("SELECT * FROM notices ORDER BY created_at DESC");

function parse_youtube_id($url) {
    preg_match('/(?:https?:\/\/(?:www\.)?youtube\.com\/(?:[^\/\n\s]+\/\S+\/|(?:v|e(?:mbed)?)\/|\S+[\?&]v=))([^"&?\/\s]{11})/', $url, $matches);
    return $matches[1] ?? '';
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <!-- Favicons -->
    <link rel="icon" type="image/jpeg" href="../assets/pust_logo.jpg">
    <link rel="apple-touch-icon" href="../assets/pust_logo.jpg">
    <title>Input Notices</title>
    <style>
        body { font-family: Arial; padding: 30px; background: #f0f0f0; }
        .container { max-width: 800px; margin: auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px #ccc; }
        .notice { background: #f7f7f7; padding: 10px 15px; margin-bottom: 10px; border-left: 5px solid #2980b9; position: relative; }
        .notice time { font-size: 12px; color: #7f8c8d; display: block; margin-top: 5px; }
        .notice .actions { position: absolute; top: 10px; right: 10px; }
        textarea, input[type="text"] { width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ccc; border-radius: 5px; }
        button { padding: 8px 20px; background: #2980b9; color: white; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
<div style="text-align: right;">
    <a class="btn-back-dasboard" href="controller_dasboard.php">Back to Dashboard</a>
</div>

<div class="container">
    <h1>Exam Control Office Home Page Notice Input</h1>

    <h2>🗒 Latest Notices</h2>
    <?php while($row = $result->fetch_assoc()): ?>
        <div class="notice">
            <?php if (isset($_GET['edit']) && $_GET['edit'] == $row['id']): ?>
                <!-- Edit notice -->
                <form method="post" action="">
                    <input type="hidden" name="edit_id" value="<?= $row['id'] ?>">
                    <textarea name="edit_message" rows="3"><?= htmlspecialchars($row['message']) ?></textarea>
                    <input type="text" name="edit_youtube_url" value="<?= htmlspecialchars($row['youtube_url']) ?>" placeholder="Edit YouTube URL">
                    <button type="submit">Update</button>
                    <a href="notices_home.php">Cancel</a>
                </form>
            <?php else: ?>
                
                <?php if (!empty($row['message'])): ?>
                    <?= nl2br(htmlspecialchars($row['message'])) ?>
                <?php endif; ?>

                <?php if ($row['youtube_url']): ?>
                    <div class="youtube-embed">
                        <iframe width="80%" height="450"
                            src="https://www.youtube.com/embed/<?= parse_youtube_id($row['youtube_url']) ?>"
                            frameborder="0" allowfullscreen></iframe>
                    </div>
                <?php endif; ?>

                <time><?= date("F j, Y, g:i a", strtotime($row['created_at'])) ?></time>

                <div class="actions">
                    <a href="?edit=<?= $row['id'] ?>">✏️ Edit</a>
                    <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this notice?')">🗑 Delete</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>

    <form method="post">
        <h3>➕ Add New Notice</h3>
        <textarea name="new_notice" rows="4" placeholder="Write a message"></textarea>
        <input type="text" name="youtube_url" placeholder="Enter YouTube URL">
        <button type="submit">Post Notice</button>
    </form>
</div>
</body>
</html>
