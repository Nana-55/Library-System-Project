<?php
header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/session.php";
require_once __DIR__ . "/includes/authz.php";

$method = $_SERVER["REQUEST_METHOD"] ?? "GET";

function escape_like(string $value): string
{
    return addcslashes($value, "\\%_");
}

if ($method === "GET") {
    $search = trim($_GET["q"] ?? "");
    $genre = trim($_GET["genre"] ?? "");

    if ($search !== "" && $genre !== "" && strtolower($genre) !== "all") {
        $like = "%" . escape_like($search) . "%";
        $stmt = $conn->prepare(
            "SELECT id, title, author, genre, publication_year, description, cover_image, book_file, created_at
             FROM books
             WHERE (title LIKE ? ESCAPE '\\\\' OR author LIKE ? ESCAPE '\\\\') AND genre = ?
             ORDER BY id DESC"
        );
        $stmt->bind_param("sss", $like, $like, $genre);
    } elseif ($search !== "") {
        $like = "%" . escape_like($search) . "%";
        $stmt = $conn->prepare(
            "SELECT id, title, author, genre, publication_year, description, cover_image, book_file, created_at
             FROM books
             WHERE title LIKE ? ESCAPE '\\\\' OR author LIKE ? ESCAPE '\\\\'
             ORDER BY id DESC"
        );
        $stmt->bind_param("ss", $like, $like);
    } elseif ($genre !== "" && strtolower($genre) !== "all") {
        $stmt = $conn->prepare(
            "SELECT id, title, author, genre, publication_year, description, cover_image, book_file, created_at
             FROM books
             WHERE genre = ?
             ORDER BY id DESC"
        );
        $stmt->bind_param("s", $genre);
    } else {
        $stmt = $conn->prepare(
            "SELECT id, title, author, genre, publication_year, description, cover_image, book_file, created_at
             FROM books
             ORDER BY id DESC"
        );
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $books = [];
    while ($row = $res->fetch_assoc()) {
        $books[] = $row;
    }
    $stmt->close();

    echo json_encode(["ok" => true, "books" => $books]);
    exit;
}

// Admin + CSRF protection for state-changing requests
require_admin(true);

$postedToken = $_POST["csrf_token"] ?? $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
if (!is_string($postedToken) || empty($_SESSION["csrf_token"]) || !hash_equals($_SESSION["csrf_token"], $postedToken)) {
    http_response_code(403);
    echo json_encode(["ok" => false, "error" => "Invalid CSRF token."]);
    exit;
}

function validate_book_fields(array $source, int $maxYear): ?array
{
    $title = trim($source["title"] ?? "");
    $author = trim($source["author"] ?? "");
    $genre = trim($source["genre"] ?? "");
    $year = filter_var($source["year"] ?? 0, FILTER_VALIDATE_INT);
    $description = trim($source["description"] ?? "");

    if (
        $title === "" || mb_strlen($title) > 120 ||
        $author === "" || mb_strlen($author) > 120 ||
        $genre === "" || mb_strlen($genre) > 60 ||
        $description === "" || mb_strlen($description) > 2000 ||
        $year === false || $year < 1000 || $year > $maxYear
    ) {
        return null;
    }

    return [
        "title" => $title,
        "author" => $author,
        "genre" => $genre,
        "year" => (int)$year,
        "description" => $description,
    ];
}

function sanitize_asset_filename(?string $raw, array $allowedExts, string $default): ?string
{
    if ($raw === null || trim($raw) === "") {
        return $default;
    }

    $trimmed = trim($raw);
    $base = basename($trimmed);
    $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));

    if (
        $base !== $trimmed ||
        strpos($trimmed, "..") !== false ||
        !preg_match('/^[a-zA-Z0-9._-]+$/', $base) ||
        !in_array($ext, $allowedExts, true)
    ) {
        return null;
    }

    return $base;
}

$action = $_POST["action"] ?? "create";
$maxYear = (int)date("Y");
$allowedImageExts = ["png", "jpg", "jpeg", "webp", "gif"];
$allowedBookExts = ["txt"];

if ($action === "create") {
    $fields = validate_book_fields($_POST, $maxYear);
    $cover = sanitize_asset_filename($_POST["cover_image"] ?? null, $allowedImageExts, "little-women.png");
    $bookFile = sanitize_asset_filename($_POST["book_file"] ?? null, $allowedBookExts, "little-women.txt");

    if ($fields === null || $cover === null || $bookFile === null) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Invalid book data or file format."]);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO books (title, author, genre, publication_year, description, cover_image, book_file)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        "sssissi",
        $fields["title"],
        $fields["author"],
        $fields["genre"],
        $fields["year"],
        $fields["description"],
        $cover,
        $bookFile
    );
    $ok = $stmt->execute();
    $newId = $stmt->insert_id;
    $stmt->close();

    if (!$ok) {
        http_response_code(500);
        echo json_encode(["ok" => false, "error" => "Failed to create book."]);
        exit;
    }

    echo json_encode(["ok" => true, "id" => $newId]);
    exit;
}

if ($action === "update") {
    $id = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT);
    $fields = validate_book_fields($_POST, $maxYear);

    if ($id === false || $id <= 0 || $fields === null) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Invalid update input."]);
        exit;
    }

    $hasCover = array_key_exists("cover_image", $_POST) && trim((string)$_POST["cover_image"]) !== "";
    $hasBookFile = array_key_exists("book_file", $_POST) && trim((string)$_POST["book_file"]) !== "";

    if ($hasCover || $hasBookFile) {
        $cur = $conn->prepare("SELECT cover_image, book_file FROM books WHERE id = ?");
        $cur->bind_param("i", $id);
        $cur->execute();
        $existing = $cur->get_result()->fetch_assoc();
        $cur->close();

        if (!$existing) {
            http_response_code(404);
            echo json_encode(["ok" => false, "error" => "Book not found."]);
            exit;
        }

        $cover = $hasCover
            ? sanitize_asset_filename($_POST["cover_image"], $allowedImageExts, $existing["cover_image"])
            : $existing["cover_image"];
        $bookFile = $hasBookFile
            ? sanitize_asset_filename($_POST["book_file"], $allowedBookExts, $existing["book_file"])
            : $existing["book_file"];

        if ($cover === null || $bookFile === null) {
            http_response_code(400);
            echo json_encode(["ok" => false, "error" => "Invalid cover image or book file."]);
            exit;
        }

        $stmt = $conn->prepare(
            "UPDATE books
             SET title = ?, author = ?, genre = ?, publication_year = ?, description = ?, cover_image = ?, book_file = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            "sssisssi",
            $fields["title"],
            $fields["author"],
            $fields["genre"],
            $fields["year"],
            $fields["description"],
            $cover,
            $bookFile,
            $id
        );
    } else {
        $stmt = $conn->prepare(
            "UPDATE books
             SET title = ?, author = ?, genre = ?, publication_year = ?, description = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            "sssisi",
            $fields["title"],
            $fields["author"],
            $fields["genre"],
            $fields["year"],
            $fields["description"],
            $id
        );
    }

    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        http_response_code(500);
        echo json_encode(["ok" => false, "error" => "Failed to update book."]);
        exit;
    }

    echo json_encode(["ok" => true]);
    exit;
}

if ($action === "delete") {
    $id = filter_var($_POST["id"] ?? 0, FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Invalid book ID."]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        http_response_code(500);
        echo json_encode(["ok" => false, "error" => "Failed to delete book."]);
        exit;
    }

    echo json_encode(["ok" => true]);
    exit;
}

http_response_code(400);
echo json_encode(["ok" => false, "error" => "Unsupported action."]);
