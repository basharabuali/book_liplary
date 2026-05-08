<?php
session_start();

/* =========================
   البيانات
========================= */

$books = [
    ["id"=>1,"title"=>"Clean Code","author"=>"Robert Martin","genre"=>"Technology","year"=>2008,"pages"=>464],
    ["id"=>2,"title"=>"1984","author"=>"George Orwell","genre"=>"Fiction","year"=>1949,"pages"=>328],
    ["id"=>3,"title"=>"Sapiens","author"=>"Yuval Noah","genre"=>"History","year"=>2011,"pages"=>443],
];

$genres = ["Fiction","Non-Fiction","Science","History","Biography","Technology"];

$errors = [];
$submittedData = [];

$editMode = false;
$editId = null;

/* =========================
   وضع التعديل
========================= */

if (isset($_GET["edit_id"])) {
    $editMode = true;
    $editId = $_GET["edit_id"];

    foreach ($books as $b) {
        if ($b["id"] == $editId) {
            $submittedData = $b;
            break;
        }
    }
}

/* =========================
   حذف
========================= */

if (isset($_POST["delete_id"])) {
    $deleteId = $_POST["delete_id"];

    $books = array_filter($books, function($b) use ($deleteId){
        return $b["id"] != $deleteId;
    });

    $books = array_values($books);

    $_SESSION["success"] = "Book deleted";

    header("Location: index.php");
    exit;
}

/* =========================
   إضافة / تعديل
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["delete_id"])) {

    foreach($_POST as $key => $value){
        $submittedData[$key] = htmlspecialchars(trim($value));
    }

    $title  = $submittedData["title"] ?? "";
    $author = $submittedData["author"] ?? "";
    $genre  = $submittedData["genre"] ?? "";
    $year   = $submittedData["year"] ?? "";
    $pages  = $submittedData["pages"] ?? "";

    // Validation

    if (empty($title)) {
        $errors["title"] = "Title required";
    } elseif (strlen($title) < 3 || strlen($title) > 120) {
        $errors["title"] = "3-120 characters";
    }

    if (empty($author)) {
        $errors["author"] = "Author required";
    } elseif (str_word_count($author) < 2) {
        $errors["author"] = "First and last name required";
    }

    if (empty($genre) || !in_array($genre, $genres)) {
        $errors["genre"] = "Invalid genre";
    }

    $currentYear = date("Y");
    if (empty($year) || !is_numeric($year) || $year < 1000 || $year > $currentYear) {
        $errors["year"] = "Invalid year";
    }

    if (empty($pages) || !is_numeric($pages) || $pages <= 0) {
        $errors["pages"] = "Invalid pages";
    }

    /* =========================
       إذا صحيح
    ========================= */

    if (empty($errors)) {

        if ($editMode) {

            foreach ($books as &$b) {
                if ($b["id"] == $editId) {
                    $b = [
                        "id"=>$editId,
                        "title"=>$title,
                        "author"=>$author,
                        "genre"=>$genre,
                        "year"=>$year,
                        "pages"=>$pages
                    ];
                }
            }

            $_SESSION["success"] = "Book updated";

        } else {

            $maxId = 0;
            foreach($books as $b){
                if ($b["id"] > $maxId) {
                    $maxId = $b["id"];
                }
            }

            $books[] = [
                "id"=>$maxId+1,
                "title"=>$title,
                "author"=>$author,
                "genre"=>$genre,
                "year"=>$year,
                "pages"=>$pages
            ];

            $_SESSION["success"] = "Book added";
        }

        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Book Library</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
<div class="container mt-4">
<div class="row">

<!-- FORM -->
<div class="col-md-4">

<h3><?= $editMode ? "Edit Book" : "Add Book" ?></h3>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger">Fix errors</div>
<?php endif; ?>

<?php if(isset($_SESSION["success"])): ?>
<div class="alert alert-success">
<?= $_SESSION["success"]; unset($_SESSION["success"]); ?>
</div>
<?php endif; ?>

<form method="POST">

<div class="mb-3">
<label>Title</label>
<input type="text" name="title"
class="form-control <?= isset($errors['title'])?'is-invalid':'' ?>"
value="<?= $submittedData['title'] ?? '' ?>">
<div class="invalid-feedback"><?= $errors['title'] ?? '' ?></div>
</div>

<div class="mb-3">
<label>Author</label>
<input type="text" name="author"
class="form-control <?= isset($errors['author'])?'is-invalid':'' ?>"
value="<?= $submittedData['author'] ?? '' ?>">
<div class="invalid-feedback"><?= $errors['author'] ?? '' ?></div>
</div>

<div class="mb-3">
<label>Genre</label>
<select name="genre"
class="form-control <?= isset($errors['genre'])?'is-invalid':'' ?>">
<?php foreach($genres as $g): ?>
<option value="<?= $g ?>"
<?= ($submittedData['genre'] ?? '') == $g ? 'selected' : '' ?>>
<?= $g ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="mb-3">
<label>Year</label>
<input type="number" name="year"
class="form-control <?= isset($errors['year'])?'is-invalid':'' ?>"
value="<?= $submittedData['year'] ?? '' ?>">
<div class="invalid-feedback"><?= $errors['year'] ?? '' ?></div>
</div>

<div class="mb-3">
<label>Pages</label>
<input type="number" name="pages"
class="form-control <?= isset($errors['pages'])?'is-invalid':'' ?>"
value="<?= $submittedData['pages'] ?? '' ?>">
<div class="invalid-feedback"><?= $errors['pages'] ?? '' ?></div>
</div>

<button class="btn btn-primary">
<?= $editMode ? "Update Book" : "Add Book" ?>
</button>

</form>
</div>

<!-- TABLE -->
<div class="col-md-8">

<h3>Books</h3>

<table class="table table-striped table-hover table-bordered">
<tr>
<th>#</th>
<th>Title</th>
<th>Author</th>
<th>Genre</th>
<th>Year</th>
<th>Pages</th>
<th>Actions</th>
</tr>

<?php foreach($books as $book): ?>
<tr>
<td><?= htmlspecialchars($book["id"]) ?></td>
<td><?= htmlspecialchars($book["title"]) ?></td>
<td><?= htmlspecialchars($book["author"]) ?></td>
<td><?= htmlspecialchars($book["genre"]) ?></td>
<td><?= htmlspecialchars($book["year"]) ?></td>
<td><?= htmlspecialchars($book["pages"]) ?></td>

<td>
<a href="?edit_id=<?= $book["id"] ?>" class="btn btn-warning btn-sm">Edit</a>

<button class="btn btn-danger btn-sm"
data-bs-toggle="modal"
data-bs-target="#deleteModal<?= $book["id"] ?>">
Delete
</button>
</td>
</tr>

<!-- MODAL -->
<div class="modal fade" id="deleteModal<?= $book["id"] ?>">
<div class="modal-dialog">
<div class="modal-content">

<div class="modal-header">
<h5>Confirm Delete</h5>
<button class="btn-close" data-bs-dismiss="modal"></button>
</div>

<div class="modal-body">
Are you sure?
</div>

<div class="modal-footer">

<form method="POST">
<input type="hidden" name="delete_id" value="<?= $book["id"] ?>">
<button class="btn btn-danger">Delete</button>
</form>

<button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

</div>

</div>
</div>
</div>

<?php endforeach; ?>

</table>

</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>