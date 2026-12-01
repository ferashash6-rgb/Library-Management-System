<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$db = DatabaseConnection::getInstance()->getConnection();
$message = "";

// Use Case: Add Book (Librarian)
if (isset($_POST['add_book']) && $_SESSION['role'] == 'Librarian') {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $stmt = $db->prepare("INSERT INTO books (title, author) VALUES (?, ?)");
    if ($stmt->execute([$title, $author])) {
        $message = "Book added successfully!";
    }
}

// Use Case: Borrow Book (Member)
if (isset($_POST['borrow_book']) && $_SESSION['role'] == 'Member') {
    $book_id = $_POST['book_id'];
    $stmt = $db->prepare("UPDATE books SET status = 'Borrowed' WHERE id = ? AND status = 'Available'");
    $stmt->execute([$book_id]);
    if ($stmt->rowCount() > 0) {
        $message = "Book borrowed successfully!";
    } else {
        $message = "Book is not available or invalid.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f9f9f9; }
        .box { background: white; border: 1px solid #ccc; padding: 20px; margin-bottom: 20px; border-radius: 5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; background: white; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .msg { color: green; font-weight: bold; }
        .header { display: flex; justify-content: space-between; align-items: center; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Welcome, <?php echo $_SESSION['user']; ?> (<?php echo $_SESSION['role']; ?>)</h2>
        <a href="logout.php">Logout</a>
    </div>
    
    <?php if($message) echo "<p class='msg'>$message</p>"; ?>

    <!-- Librarian Section -->
    <?php if($_SESSION['role'] == 'Librarian'): ?>
    <div class="box">
        <h3>Add New Book</h3>
        <form method="POST">
            <input type="text" name="title" placeholder="Book Title" required>
            <input type="text" name="author" placeholder="Author" required>
            <button type="submit" name="add_book">Add Book</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Member Section -->
    <?php if($_SESSION['role'] == 'Member'): ?>
    <div class="box">
        <h3>Borrow a Book</h3>
        <form method="POST">
            <input type="number" name="book_id" placeholder="Enter Book ID" required>
            <button type="submit" name="borrow_book">Borrow</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Display Books -->
    <div class="box">
        <h3>Books List</h3>
        <table>
            <tr><th>ID</th><th>Title</th><th>Author</th><th>Status</th></tr>
            <?php
            $stmt = $db->query("SELECT * FROM books");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "<tr><td>{$row['id']}</td><td>{$row['title']}</td><td>{$row['author']}</td><td>{$row['status']}</td></tr>";
            }
            ?>
        </table>
    </div>
</body>
</html>