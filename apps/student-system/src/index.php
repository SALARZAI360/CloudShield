<?php
ob_start();
session_start();
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$token = $_SESSION['csrf'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, $_POST['csrf'] ?? '')) { http_response_code(403); exit('Invalid token'); }
    if (isset($_POST['login']) && hash_equals(getenv('SIS_ADMIN_PASSWORD'), $_POST['password'] ?? '')) {
        session_regenerate_id(true); $_SESSION['auth'] = true;
    }
    if (isset($_POST['logout'])) { session_destroy(); header('Location: /'); exit; }
}
?><!doctype html><html><meta charset="utf-8"><title>CloudShield SIS</title>
<style>body{font:16px system-ui;margin:40px;max-width:960px}table{border-collapse:collapse}td,th{padding:10px;border:1px solid #ccc}input,select,button{padding:7px;margin:4px}</style>
<h1>CloudShield Student Information System</h1>
<?php if (empty($_SESSION['auth'])): ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h($token)?>"><input type="password" name="password" required placeholder="Lab admin password"><button name="login">Sign in</button></form>
<?php exit; endif;
$db = new PDO('mysql:host='.getenv('DB_HOST').';dbname='.getenv('DB_NAME').';charset=utf8mb4',getenv('DB_USER'),getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['save'])) {
    $name=trim($_POST['name']??''); $course=trim($_POST['course']??''); $status=$_POST['status']??''; $id=(int)($_POST['id']??0);
    if ($name==='' || $course==='' || strlen($name)>100 || strlen($course)>100 || !in_array($status,['Active','Inactive'],true)) { http_response_code(400); exit('Invalid input'); }
    if ($id>0) $db->prepare('UPDATE students SET name=?,course=?,status=? WHERE id=?')->execute([$name,$course,$status,$id]);
    else $db->prepare('INSERT INTO students(name,course,status) VALUES (?,?,?)')->execute([$name,$course,$status]);
    header('Location: /'); exit;
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete'])) {
    $db->prepare('DELETE FROM students WHERE id=?')->execute([(int)$_POST['delete']]); header('Location: /'); exit;
}
$edit=['id'=>0,'name'=>'','course'=>'','status'=>'Active'];
if (isset($_GET['edit'])) {$s=$db->prepare('SELECT * FROM students WHERE id=?');$s->execute([(int)$_GET['edit']]);$edit=$s->fetch(PDO::FETCH_ASSOC)?:$edit;}
?>
<form method="post"><input type="hidden" name="csrf" value="<?=h($token)?>"><button name="logout">Logout</button></form>
<h2>Add / edit student</h2><form method="post"><input type="hidden" name="csrf" value="<?=h($token)?>"><input type="hidden" name="id" value="<?=h($edit['id'])?>"><input name="name" value="<?=h($edit['name'])?>" placeholder="Name" maxlength="100" required><input name="course" value="<?=h($edit['course'])?>" placeholder="Course" maxlength="100" required><select name="status"><option <?= $edit['status']==='Active'?'selected':'' ?>>Active</option><option <?= $edit['status']==='Inactive'?'selected':'' ?>>Inactive</option></select><button name="save">Save</button></form>
<table><tr><th>ID</th><th>Name</th><th>Course</th><th>Status</th><th>Action</th></tr><?php foreach($db->query('SELECT * FROM students ORDER BY id') as $r): ?><tr><td><?=h($r['id'])?></td><td><?=h($r['name'])?></td><td><?=h($r['course'])?></td><td><?=h($r['status'])?></td><td><a href="?edit=<?=h($r['id'])?>">Edit</a><form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?=h($token)?>"><button name="delete" value="<?=h($r['id'])?>">Delete</button></form></td></tr><?php endforeach; ?></table></html>
