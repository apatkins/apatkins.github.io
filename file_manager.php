<?php
/*
 * Simple PHP File Manager
 * Features:
 * - View files/folders
 * - Subfolder navigation
 * - Download files
 * - Upload files
 * - Rename files/folders
 * - Delete files/folders
 * - Create folders
 */

$root = __DIR__;

function sanitizePath($path, $root)
{
    $full = realpath($root . '/' . ltrim($path, '/'));

    if ($full === false) {
        return false;
    }

    if (strpos($full, realpath($root)) !== 0) {
        return false;
    }

    return $full;
}

$currentRel = $_GET['path'] ?? '';
$currentDir = sanitizePath($currentRel, $root);

if (!$currentDir) {
    die('Invalid path');
}

/* DOWNLOAD */
if (isset($_GET['download'])) {
    $file = sanitizePath($currentRel . '/' . $_GET['download'], $root);

    if ($file && is_file($file)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

/* DELETE */
if (isset($_GET['delete'])) {
    $target = sanitizePath($currentRel . '/' . $_GET['delete'], $root);

    if ($target) {
        if (is_file($target)) {
            unlink($target);
        } elseif (is_dir($target)) {
            deleteDirectory($target);
        }
    }

    header("Location: ?path=" . urlencode($currentRel));
    exit;
}

/* RENAME */
if (isset($_POST['rename_old']) && isset($_POST['rename_new'])) {

    $old = sanitizePath($currentRel . '/' . $_POST['rename_old'], $root);

    if ($old) {
        $new = dirname($old) . DIRECTORY_SEPARATOR . basename($_POST['rename_new']);
        rename($old, $new);
    }

    header("Location: ?path=" . urlencode($currentRel));
    exit;
}

/* CREATE FOLDER */
if (!empty($_POST['new_folder'])) {

    $folder = $currentDir . DIRECTORY_SEPARATOR . basename($_POST['new_folder']);

    if (!file_exists($folder)) {
        mkdir($folder, 0755);
    }

    header("Location: ?path=" . urlencode($currentRel));
    exit;
}

/* UPLOAD */
if (!empty($_FILES['upload']['name'])) {

    $destination = $currentDir . DIRECTORY_SEPARATOR . basename($_FILES['upload']['name']);

    move_uploaded_file(
        $_FILES['upload']['tmp_name'],
        $destination
    );

    header("Location: ?path=" . urlencode($currentRel));
    exit;
}

function deleteDirectory($dir)
{
    $items = scandir($dir);

    foreach ($items as $item) {

        if ($item == '.' || $item == '..') {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $item;

        if (is_dir($path)) {
            deleteDirectory($path);
        } else {
            unlink($path);
        }
    }

    rmdir($dir);
}

function formatBytes($bytes)
{
    if ($bytes <= 0) return '0 B';

    $units = ['B', 'KB', 'MB', 'GB', 'TB'];

    $power = floor(log($bytes, 1024));

    return round($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
}

$items = scandir($currentDir);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>PHP File Manager</title>

<style>
body{
    font-family:Arial,sans-serif;
    margin:20px;
    background:#f5f5f5;
}
table{
    width:100%;
    border-collapse:collapse;
    background:white;
}
th,td{
    padding:10px;
    border:1px solid #ddd;
}
a{
    text-decoration:none;
}
.actions a{
    margin-right:10px;
}
form{
    margin-bottom:15px;
}
</style>
</head>
<body>

<h2>PHP File Manager</h2>

<p>
Current Folder:
<strong><?php echo htmlspecialchars('/' . $currentRel); ?></strong>
</p>

<?php
if ($currentRel !== '') {
    $parent = dirname($currentRel);

    if ($parent === '.') {
        $parent = '';
    }

    echo '<p><a href="?path=' . urlencode($parent) . '">⬅ Parent Folder</a></p>';
}
?>

<h3>Upload File</h3>

<form method="post" enctype="multipart/form-data">
    <input type="file" name="upload" required>
    <button type="submit">Upload</button>
</form>

<h3>Create Folder</h3>

<form method="post">
    <input type="text" name="new_folder" required>
    <button type="submit">Create</button>
</form>

<table>
<tr>
    <th>Name</th>
    <th>Type</th>
    <th>Size</th>
    <th>Actions</th>
</tr>

<?php foreach ($items as $item): ?>
<?php
if ($item === '.' || $item === '..') {
    continue;
}

$fullPath = $currentDir . DIRECTORY_SEPARATOR . $item;
$isDir = is_dir($fullPath);

$childRel = trim($currentRel . '/' . $item, '/');
?>

<tr>

<td>
<?php if ($isDir): ?>
<a href="?path=<?php echo urlencode($childRel); ?>">
📁 <?php echo htmlspecialchars($item); ?>
</a>
<?php else: ?>
📄 <?php echo htmlspecialchars($item); ?>
<?php endif; ?>
</td>

<td>
<?php echo $isDir ? 'Folder' : 'File'; ?>
</td>

<td>
<?php
echo $isDir
    ? '-'
    : formatBytes(filesize($fullPath));
?>
</td>

<td class="actions">

<?php if (!$isDir): ?>
<a href="?path=<?php echo urlencode($currentRel); ?>&download=<?php echo urlencode($item); ?>">
Download
</a>
<?php endif; ?>

<a
onclick="return confirm('Delete this item?');"
href="?path=<?php echo urlencode($currentRel); ?>&delete=<?php echo urlencode($item); ?>">
Delete
</a>

<form method="post" style="display:inline;">
    <input type="hidden" name="rename_old"
           value="<?php echo htmlspecialchars($item); ?>">

    <input type="text"
           name="rename_new"
           value="<?php echo htmlspecialchars($item); ?>">

    <button type="submit">Rename</button>
</form>

</td>
</tr>

<?php endforeach; ?>

</table>

</body>
</html>