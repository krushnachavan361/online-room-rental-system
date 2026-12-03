<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

const CATEGORIES   = ['Single Room', 'PG Accommodation', '1 BHK', '2 BHK', '3 BHK', 'Flat', 'Shared Room'];
const FACILITIES   = ['WiFi', 'AC', 'Parking', 'Laundry', 'Kitchen', 'Power Backup', 'Lift', 'Security', 'Meals', 'Geyser', 'Gym'];
const FURNISHINGS  = ['Furnished', 'Semi-Furnished', 'Unfurnished'];
const PREFERRED    = ['Anyone', 'Male', 'Female', 'Family'];
const ROLE_TABLE   = ['admin' => 'admins', 'owner' => 'owners', 'customer' => 'users'];
const ROLE_NOTIFY  = ['admin' => 'admin', 'owner' => 'owner', 'customer' => 'user'];
const ROLE_HOME    = ['admin' => 'admin/dashboard.php', 'owner' => 'owner/dashboard.php', 'customer' => 'customer/dashboard.php'];

/* ------------------------------------------------------------------ output */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path)
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function money($n): string
{
    return '₹' . number_format((float)$n, 0, '.', ',');
}

function date_fmt(?string $d, string $f = 'd M Y'): string
{
    return $d ? date($f, strtotime($d)) : '-';
}

/* ------------------------------------------------------------------- input */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get_str(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? null;
    return (is_string($v) && ctype_digit($v)) ? (int)$v : $default;
}

function post_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? null;
    return (is_string($v) && ctype_digit($v)) ? (int)$v : $default;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function valid_phone(string $p): bool
{
    return (bool)preg_match('/^[0-9+\-\s]{7,15}$/', $p);
}

/** Returns an error string or null when the password is acceptable. */
function password_problem(string $p): ?string
{
    if (strlen($p) < 8) return 'Password must be at least 8 characters.';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'Password must contain letters and numbers.';
    return null;
}

/* -------------------------------------------------------------------- CSRF */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Your session token expired. Please go back, refresh the page and try again.');
    }
}

/* ------------------------------------------------------------------- flash */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $msg];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $type = in_array($f['t'], ['success', 'danger', 'warning', 'info'], true) ? $f['t'] : 'info';
        $out .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
              . e($f['m'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/* -------------------------------------------------------------------- auth */
function auth(): ?array
{
    return $_SESSION['auth'] ?? null;
}

function auth_role(): ?string
{
    return $_SESSION['auth']['role'] ?? null;
}

function auth_id(): int
{
    return (int)($_SESSION['auth']['id'] ?? 0);
}

function login_user(string $role, array $row): void
{
    session_regenerate_id(true);
    $_SESSION['auth'] = ['id' => (int)$row['id'], 'role' => $role, 'name' => $row['name']];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/** Blocks access unless a user with the given role is signed in and still active. */
function require_role(string $role): void
{
    $a = auth();
    if (!$a || $a['role'] !== $role || !isset(ROLE_TABLE[$role])) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php?role=' . urlencode($role));
    }
    if ($role !== 'admin') {
        $st = db()->prepare('SELECT status FROM ' . ROLE_TABLE[$role] . ' WHERE id = ?');
        $st->execute([$a['id']]);
        $status = $st->fetchColumn();
        if ($status !== 'active') {
            $_SESSION = [];
            session_destroy();
            session_start();
            flash('danger', 'This account is not active. Please contact support.');
            redirect('login.php');
        }
    }
}

/** Any signed-in customer or owner. Returns the role. */
function require_any(array $roles): string
{
    $r = auth_role();
    if (!$r || !in_array($r, $roles, true)) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
    require_role($r);
    return $r;
}

/* ----------------------------------------------------------- notifications */
function notify(string $role, int $id, string $message, string $link = ''): void
{
    $type = ROLE_NOTIFY[$role] ?? null;
    if (!$type) return;
    $st = db()->prepare('INSERT INTO notifications (recipient_type, recipient_id, message, link) VALUES (?,?,?,?)');
    $st->execute([$type, $id, mb_substr($message, 0, 255), $link !== '' ? $link : null]);
}

function notify_admins(string $message, string $link = ''): void
{
    foreach (db()->query('SELECT id FROM admins')->fetchAll(PDO::FETCH_COLUMN) as $aid) {
        notify('admin', (int)$aid, $message, $link);
    }
}

function unread_notifications(): int
{
    $a = auth();
    if (!$a) return 0;
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0');
    $st->execute([ROLE_NOTIFY[$a['role']], $a['id']]);
    return (int)$st->fetchColumn();
}

function unread_messages(): int
{
    $a = auth();
    if (!$a || $a['role'] === 'admin') return 0;
    if ($a['role'] === 'customer') {
        $st = db()->prepare("SELECT COUNT(*) FROM messages WHERE user_id = ? AND sender = 'owner' AND is_read = 0");
    } else {
        $st = db()->prepare("SELECT COUNT(*) FROM messages WHERE owner_id = ? AND sender = 'user' AND is_read = 0");
    }
    $st->execute([$a['id']]);
    return (int)$st->fetchColumn();
}

/* ----------------------------------------------------------------- display */
function status_badge(string $s): string
{
    $map = [
        'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger',
        'cancelled' => 'secondary', 'active' => 'success', 'blocked' => 'danger',
        'available' => 'success', 'unavailable' => 'secondary',
    ];
    $cls = $map[$s] ?? 'secondary';
    return '<span class="badge badge-soft-' . $cls . '">' . e(ucfirst($s)) . '</span>';
}

function img_url(?string $file): string
{
    return $file ? UPLOAD_URL . rawurlencode($file) : url('assets/images/placeholder.svg');
}

function stars(float $rating): string
{
    $out = '';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<i class="bi ' . ($rating >= $i ? 'bi-star-fill' : ($rating >= $i - 0.5 ? 'bi-star-half' : 'bi-star')) . '"></i>';
    }
    return '<span class="stars">' . $out . '</span>';
}

function facilities_list(?string $csv): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string)$csv)), 'strlen'));
}

function facility_icon(string $f): string
{
    $icons = [
        'WiFi' => 'wifi', 'AC' => 'snow', 'Parking' => 'car-front', 'Laundry' => 'basket',
        'Kitchen' => 'egg-fried', 'Power Backup' => 'lightning-charge', 'Lift' => 'arrow-down-up',
        'Security' => 'shield-check', 'Meals' => 'cup-hot', 'Geyser' => 'droplet-half', 'Gym' => 'heart-pulse',
    ];
    return 'bi-' . ($icons[$f] ?? 'check2-circle');
}

/** Builds pagination links, preserving the current query string. */
function paginate(int $page, int $pages): string
{
    if ($pages <= 1) return '';
    $q = $_GET;
    $html = '<nav aria-label="Pages"><ul class="pagination justify-content-center">';
    $make = function (int $p, string $label, bool $active = false, bool $disabled = false) use ($q): string {
        $q['page'] = $p;
        $href = '?' . http_build_query($q);
        return '<li class="page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '') . '">'
             . '<a class="page-link" href="' . e($href) . '">' . $label . '</a></li>';
    };
    $html .= $make(max(1, $page - 1), '&laquo;', false, $page <= 1);
    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
        $html .= $make($i, (string)$i, $i === $page);
    }
    $html .= $make(min($pages, $page + 1), '&raquo;', false, $page >= $pages);
    return $html . '</ul></nav>';
}

/**
 * Base SELECT for property cards. $uid (int) lets us flag the viewer's favourites.
 */
function property_select(int $uid = 0): string
{
    $uid = (int)$uid;
    return "SELECT p.*, o.name AS owner_name,
            (SELECT image_path FROM property_images i WHERE i.property_id = p.id ORDER BY i.is_primary DESC, i.id ASC LIMIT 1) AS img,
            (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.property_id = p.id) AS rating,
            (SELECT COUNT(*) FROM reviews r WHERE r.property_id = p.id) AS review_count,
            (SELECT COUNT(*) FROM favourites f WHERE f.property_id = p.id AND f.user_id = $uid) AS is_fav
            FROM properties p JOIN owners o ON o.id = p.owner_id ";
}

/* ----------------------------------------------------------------- uploads */
/**
 * Securely stores uploaded images for a property.
 * Validates real MIME type, size and image dimensions, and renames each file randomly.
 * Returns a list of error messages (empty on full success).
 */
function save_property_images(int $propertyId, array $files): array
{
    $errors = [];
    if (empty($files['name']) || !is_array($files['name'])) return $errors;

    $st = db()->prepare('SELECT COUNT(*) FROM property_images WHERE property_id = ?');
    $st->execute([$propertyId]);
    $existing = (int)$st->fetchColumn();

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo   = new finfo(FILEINFO_MIME_TYPE);

    foreach ($files['name'] as $i => $origName) {
        $err = $files['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        $label = basename((string)$origName);

        if ($existing >= MAX_IMAGES_PER_PROPERTY) {
            $errors[] = 'Maximum ' . MAX_IMAGES_PER_PROPERTY . ' images per property. Skipped: ' . $label;
            continue;
        }
        if ($err !== UPLOAD_ERR_OK) {
            $errors[] = $label . ': upload failed (code ' . $err . ').';
            continue;
        }
        $tmp = $files['tmp_name'][$i];
        if (!is_uploaded_file($tmp)) continue;
        if ($files['size'][$i] > MAX_IMAGE_BYTES) {
            $errors[] = $label . ' is larger than 3 MB.';
            continue;
        }
        $mime = $finfo->file($tmp);
        if (!isset($allowed[$mime]) || @getimagesize($tmp) === false) {
            $errors[] = $label . ' is not a valid JPG, PNG or WebP image.';
            continue;
        }
        $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmp, UPLOAD_DIR . $name)) {
            $errors[] = $label . ' could not be saved. Check folder permissions.';
            continue;
        }
        $primary = $existing === 0 ? 1 : 0;
        db()->prepare('INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?,?,?)')
            ->execute([$propertyId, $name, $primary]);
        $existing++;
    }
    return $errors;
}

function delete_image_file(string $file): void
{
    $path = UPLOAD_DIR . basename($file);
    if (is_file($path)) @unlink($path);
}

/** Removes a property's image files from disk (DB rows go with ON DELETE CASCADE). */
function delete_property_files(int $propertyId): void
{
    $st = db()->prepare('SELECT image_path FROM property_images WHERE property_id = ?');
    $st->execute([$propertyId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $f) delete_image_file($f);
}

/** Makes sure each property keeps one primary image. */
function ensure_primary_image(int $propertyId): void
{
    $st = db()->prepare('SELECT COUNT(*) FROM property_images WHERE property_id = ? AND is_primary = 1');
    $st->execute([$propertyId]);
    if ((int)$st->fetchColumn() === 0) {
        db()->prepare('UPDATE property_images SET is_primary = 1 WHERE property_id = ? ORDER BY id LIMIT 1')->execute([$propertyId]);
    }
}

/** After a booking is cancelled or rejected, re-open the listing when nobody else holds it. */
function release_property_if_free(int $propertyId): void
{
    $st = db()->prepare("SELECT COUNT(*) FROM bookings WHERE property_id = ? AND status = 'approved'");
    $st->execute([$propertyId]);
    if ((int)$st->fetchColumn() === 0) {
        db()->prepare('UPDATE properties SET is_available = 1 WHERE id = ?')->execute([$propertyId]);
    }
}

/** Returns [page, pages, offset] for a list of $total rows. */
function page_info(int $total, int $perPage): array
{
    $pages  = max(1, (int)ceil($total / $perPage));
    $page   = min(max(1, get_int('page', 1)), $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}

/** Last $n months as ['Y-m' => 'Mon YY'] (oldest first). */
function last_months(int $n): array
{
    $out = [];
    for ($i = $n - 1; $i >= 0; $i--) {
        $ts = strtotime(date('Y-m-01') . " -$i months");
        $out[date('Y-m', $ts)] = date('M y', $ts);
    }
    return $out;
}
