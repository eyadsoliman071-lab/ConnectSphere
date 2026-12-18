<?php
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirect(string $url = 'index.php'): never {
    header('Location: ' . $url);
    exit;
}
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function require_login(): void {
    if (!current_user()) {
        flash('error', 'Please log in first.');
        redirect('index.php?page=login');
    }
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid form token. Refresh the page and try again.');
    }
}
function is_friend(PDO $pdo, int $a, int $b): bool {
    $q = $pdo->prepare("SELECT 1 FROM friendships WHERE status='Accepted' AND
        ((requester_id=? AND addressee_id=?) OR (requester_id=? AND addressee_id=?))");
    $q->execute([$a, $b, $b, $a]);
    return (bool)$q->fetchColumn();
}
function upload_image(string $field): ?string {
    if (empty($_FILES[$field]['name'])) return null;
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed.');
    if ($_FILES[$field]['size'] > 4 * 1024 * 1024) throw new RuntimeException('Image must be 4 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
    if (!isset($allowed[$mime])) throw new RuntimeException('Only JPG, PNG, GIF, and WEBP images are allowed.');
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Could not save uploaded image.');
    }
    return UPLOAD_URL . '/' . $name;
}
function page_title(string $page): string {
    return match ($page) {
        'login' => 'Log in', 'register' => 'Create account', 'profile' => 'Profile',
        'friends' => 'Friends', 'search' => 'Find people', 'groups' => 'Groups',
        'group' => 'Group feed', 'edit-profile' => 'Edit profile',
        default => 'Home feed'
    };
}
