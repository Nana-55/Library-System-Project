<?php
require_once __DIR__ . '/includes/db.php';

$baseDir = __DIR__ . '/book_files';
$realBaseDir = realpath($baseDir);

if ($realBaseDir === false) {
    http_response_code(500);
    echo "Storage directory unavailable.";
    exit;
}

// Block direct file path parameter
if (isset($_GET['file'])) {
    http_response_code(400);
    echo "Direct file access is not allowed.";
    exit;
}

$bookId = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
if ($bookId === false \vert{}\vert{}$bookId <= 0) {
    http_response_code(400);
    echo "Invalid book ID.";
    exit;
}

$stmt =$conn->prepare("SELECT title, book_file FROM books WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo "Database query failed.";
    exit;
}

$stmt->bind_param("i", $bookId);
$stmt->execute();$result = $stmt->get_result();$book = $result->fetch_assoc();$stmt->close();

if (!$book \vert{}\vert{} empty($book['book_file'])) {
    http_response_code(404);
    echo "Book file not found.";
    exit;
}

// Strict filename validation: basename match, no traversal, safe characters, .txt only
$rawFileName =$book['book_file'];
$dbFileName = basename($rawFileName);
$ext = strtolower(pathinfo($dbFileName, PATHINFO_EXTENSION));

if (
    $dbFileName !==$rawFileName ||
    strpos($rawFileName, '..') !== false ||
    !preg_match('/^[a-zA-Z0-9._-]+$/', $dbFileName) \vert{}\vert{}$ext !== 'txt'
) {
    http_response_code(403);
    echo "Access to this file is restricted.";
    exit;
}

$targetPath = $realBaseDir . DIRECTORY_SEPARATOR . $dbFileName;
$realTargetPath = realpath($targetPath);

// Ensure resolved path stays strictly inside book_files/
if (
    $realTargetPath === false ||
    strpos($realTargetPath,$realBaseDir . DIRECTORY_SEPARATOR) !== 0 ||
    !is_file($realTargetPath)
) {
    http_response_code(404);
    echo "Book file not found on server.";
    exit;
}

$mode = (isset($_GET['mode']) &&$_GET['mode'] === 'download') ? 'download' : 'view';
$safeDownloadName = str_replace(['"', "\r", "\n"], '', $dbFileName);

if ($mode === 'download') {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $safeDownloadName . '"');
} else {
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: inline; filename="' . $safeDownloadName . '"');
}

header('X-Content-Type-Options: nosniff');
readfile($realTargetPath);
exit;
