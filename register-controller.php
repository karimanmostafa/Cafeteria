<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $config['base_url'] . 'register');
    exit();
}

$name     = trim($_POST['Name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$ext      = trim($_POST['extension'] ?? '');
$room_id  = $_POST['Room_ID'] ?? '';

$fail = function ($msg) use ($config) {
    header('Location: ' . $config['base_url'] . 'register?error=' . urlencode($msg));
    exit();
};

if ($name === '' || $email === '' || $password === '' || $room_id === '') {
    $fail('Please fill in all required fields.');
}
if (strlen($password) < 6) {
    $fail('Password must be at least 6 characters.');
}
if ($password !== $confirm) {
    $fail('Passwords do not match.');
}

$existing = $db->query("SELECT ID FROM users WHERE `E-mail` = :email", ['email' => $email])->find();
if ($existing) {
    $fail('An account with this email already exists.');
}

$profile_picture = 'images/default_avatar.png';

if (!empty($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $_FILES['profile_picture']['tmp_name']);
    finfo_close($finfo);

    if (in_array($mime, $allowed) && $_FILES['profile_picture']['size'] <= 2 * 1024 * 1024) {
        $target_dir = BASE_PATH . 'images/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $safe_name   = uniqid('user_') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '', basename($_FILES['profile_picture']['name']));
        $target_file = $target_dir . $safe_name;
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $target_file)) {
            $profile_picture = 'images/' . $safe_name;
        }
    }
}

$db->query(
    "INSERT INTO users (Name, `E-mail`, Password, Profile_picture, role, Ext, Room_ID)
     VALUES (?, ?, ?, ?, 'user', ?, ?)",
    [$name, $email, password_hash($password, PASSWORD_BCRYPT), $profile_picture, $ext, $room_id]
);

$newUser = $db->query("SELECT * FROM users WHERE `E-mail` = :email", ['email' => $email])->find();

$_SESSION['user'] = [
    'id'    => $newUser['ID'],
    'name'  => $newUser['Name'],
    'role'  => $newUser['role'],
    'email' => $newUser['E-mail'],
    'ext'   => $newUser['Ext'] ?? '',
    'image' => $newUser['Profile_picture'] ?? '',
];

header('Location: ' . $config['base_url'] . 'home');
exit();