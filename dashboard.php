<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$db = DatabaseConnection::getInstance()->getConnection();
$message = "";

// منطق إضافة كتاب (للمدير)
if (isset($_POST['add_book']) && $_SESSION['role'] == 'Librarian') {
    $title = htmlspecialchars($_POST['title']);
    $author = htmlspecialchars($_POST['author']);
    
    if (!empty($title) && !empty($author)) {
        $stmt = $db->prepare("INSERT INTO books (title, author) VALUES (?, ?)");
        if ($stmt->execute([$title, $author])) {
            $message = "<div class='alert alert-success'><i class='fa-solid fa-check-circle'></i> Book added successfully!</div>";
        }
    } else {
        $message = "<div class='alert alert-danger'>Please fill all fields.</div>";
    }
}

// منطق استعارة كتاب (للعضو)
if (isset($_POST['borrow_book']) && $_SESSION['role'] == 'Member') {
    $book_id = intval($_POST['book_id']);
    
    $stmt = $db->prepare("UPDATE books SET status = 'Borrowed' WHERE id = ? AND status = 'Available'");
    $stmt->execute([$book_id]);
    
    if ($stmt->rowCount() > 0) {
        $message = "<div class='alert alert-success'><i class='fa-solid fa-check-circle'></i> Book borrowed successfully!</div>";
    } else {
        $message = "<div class='alert alert-danger'>Book is not available or invalid ID.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar { background-color: #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card { border: none; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.05); }
        .table th { background-color: #f8f9fa; color: #495057; border-bottom: 2px solid #dee2e6; }
        .badge-available { background-color: #28a745; }
        .badge-borrowed { background-color: #dc3545; }
    </style>
</head>
<body>

    <!-- شريط التنقل العلوي -->
    <nav class="navbar navbar-expand-lg mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#"><i class="fa-solid fa-book-open text-primary"></i> Library System</a>
            <div class="d-flex align-items-center">
                <span class="me-3"><i class="fa-solid fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['user']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if($message) echo $message; ?>

        <div class="row">
            <!-- الجزء الأيسر: النماذج (Forms) -->
            <div class="col-md-4 mb-4">
                <?php if($_SESSION['role'] == 'Librarian'): ?>
                <div class="card p-4">
                    <h5 class="card-title text-primary mb-3"><i class="fa-solid fa-plus-circle"></i> Add New Book</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Book Title</label>
                            <input type="text" name="title" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Author Name</label>
                            <input type="text" name="author" class="form-control" required>
                        </div>
                        <button type="submit" name="add_book" class="btn btn-primary w-100"><i class="fa-solid fa-save"></i> Add Book</button>
                    </form>
                </div>
                <?php endif; ?>

                <?php if($_SESSION['role'] == 'Member'): ?>
                <div class="card p-4">
                    <h5 class="card-title text-success mb-3"><i class="fa-solid fa-hand-holding-heart"></i> Borrow a Book</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Book ID</label>
                            <input type="number" name="book_id" class="form-control" placeholder="Enter Book ID" required>
                        </div>
                        <button type="submit" name="borrow_book" class="btn btn-success w-100"><i class="fa-solid fa-book-reader"></i> Borrow Book</button>
                    </form>
                </div>
                <?php endif; ?>
            </div>

            <!-- الجزء الأيمن: جدول الكتب -->
            <div class="col-md-8">
                <div class="card p-4">
                    <h5 class="card-title text-secondary mb-3"><i class="fa-solid fa-list"></i> Books List</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                try {
                                    $stmt = $db->query("SELECT * FROM books");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        $badgeClass = ($row['status'] == 'Available') ? 'badge-available' : 'badge-borrowed';
                                        echo "<tr>
                                                <td>{$row['id']}</td>
                                                <td><strong>{$row['title']}</strong></td>
                                                <td>{$row['author']}</td>
                                                <td><span class='badge {$badgeClass}'>{$row['status']}</span></td>
                                              </tr>";
                                    }
                                } catch (PDOException $e) {
                                    echo "<tr><td colspan='4'>Error loading books: " . $e->getMessage() . "</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
