<?php

// Integration checks run against a disposable PostgreSQL schema in the configured database.
// No account, product, or transaction in the application's public schema is modified.
define('FCPATH', dirname(__DIR__) . '/public/');
define('ENVIRONMENT', 'development');
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);

use App\Libraries\BatchSchedule;
use App\Models\AdminModel;
use App\Models\CheckoutModel;
use App\Models\MarketplaceModel;

$db = db_connect();
$schema = 'admin_test_' . bin2hex(random_bytes(6));
$checks = 0;
$server = null;
$log = tempnam(sys_get_temp_dir(), 'dapur-admin-');
$cookieFiles = [];
$runtime = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $schema;
mkdir($runtime);
mkdir($runtime . '/cache');
mkdir($runtime . '/session');
function check(bool $condition, string $message): void
{
    global $checks;
    if (! $condition) {
        throw new RuntimeException($message);
    }
    $checks++;
    echo "PASS $message\n";
}
function rejected(callable $callback, string $message, int $code = 422): void
{
    try {
        $callback();
    } catch (DomainException $error) {
        check($error->getCode() === $code, $message);
        return;
    }
    throw new RuntimeException('Expected rejection: ' . $message);
}
function formData(string $section, array $row): array
{
    $input = ['version' => AdminModel::version($row), 'reason' => 'Pemeriksaan integrasi admin'];
    foreach (AdminModel::fields($section) as $key => [$label, $type]) {
        $input[$key] = match ($type) {
            'bool' => ($row[$key] ?? 'f') === 't' ? '1' : '0',
            'delta' => '0',
            'datetime' => empty($row[$key]) ? '' : BatchSchedule::display($row[$key], 'Y-m-d\TH:i'),
            default => (string) ($row[$key] ?? ''),
        };
    }
    return $input;
}
function request(string $url, string $cookie, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 15]);
    if ($post !== null) {
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
    }
    $body = curl_exec($ch);
    if ($body === false) {
        throw new RuntimeException(curl_error($ch));
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$status, $body];
}
function token(string $html): array
{
    preg_match('/name="csrf_test_name" value="([^"]+)"/', $html, $match);
    if (! isset($match[1])) {
        throw new RuntimeException('CSRF field missing');
    }
    return ['csrf_test_name' => html_entity_decode($match[1])];
}

try {
    $db->query('CREATE SCHEMA ' . $schema);
    $db->query('SET search_path TO ' . $schema);
    foreach (glob(APPPATH . 'Database/Migrations/*.php') as $path) {
        require_once $path;
        $class = 'App\\Database\\Migrations\\' . substr(basename($path, '.php'), 18);
        (new $class())->up();
    }
    $migration = new App\Database\Migrations\AddAdminManagement();
    $migration->down();
    $migration->up();
    check(true, 'Admin migration can roll back and apply again in an isolated schema');

    $password = password_hash('AdminTest!2026', PASSWORD_BCRYPT);
    $ids = [];
    foreach (['Admin', 'Penjual', 'Pembeli'] as $i => $name) {
        $db->table('users')->insert(['name' => $name, 'whatsapp_number' => '628123456780' . $i,
            'housing_complex' => 'Perumahan Uji', 'block_address' => 'A1', 'role' => $i === 0 ? 'ADMIN' : 'USER',
            'is_verified' => true, 'password_hash' => $password]);
        $ids[] = (int) $db->insertID();
    }
    [$admin, $seller, $buyer] = $ids;
    $db->table('categories')->insert(['name' => 'Makanan', 'slug' => 'makanan']);
    $category = (int) $db->insertID();
    $db->table('shops')->insert(['user_id' => $seller, 'shop_name' => 'Lapak Uji', 'is_open' => true]);
    $shop = (int) $db->insertID();
    $db->table('products')->insert(['shop_id' => $shop, 'category_id' => $category, 'name' => 'Nasi Uji', 'price' => 12000]);
    $product = (int) $db->insertID();
    $db->table('product_batches')->insert(['product_id' => $product, 'batch_type' => 'MULTI_DAY',
        'sale_date' => BatchSchedule::now()->format('Y-m-d'), 'remaining_stock' => 10, 'is_open' => true,
        'pickup_available' => true, 'delivery_available' => true]);
    $batch = (int) $db->insertID();
    $model = new AdminModel();
    $user = $model->record('warga', $admin);
    $input = formData('warga', $user);
    $input['role'] = 'USER';
    rejected(fn () => $model->save('warga', $admin, $input, $admin), 'Last active administrator cannot be demoted');
    $input = formData('warga', $user);
    $input['is_active'] = '0';
    rejected(fn () => $model->save('warga', $admin, $input, $admin), 'Last active administrator cannot be disabled');
    rejected(fn () => $model->save('warga', $admin, formData('warga', $user), $buyer), 'Non-admin model writes are forbidden', 403);

    $buyerRow = $model->record('warga', $buyer);
    $input = formData('warga', $buyerRow);
    $input['name'] = 'Pembeli <script>alert(1)</script>';
    $model->save('warga', $buyer, $input, $admin);
    rejected(fn () => $model->save('warga', $buyer, $input, $admin), 'Stale profile form cannot overwrite newer data', 409);
    $audit = $db->table('admin_activity')->get()->getRowArray();
    check(! str_contains($audit['before_data'] . $audit['after_data'], 'password_hash'), 'Audit snapshots exclude password hashes');

    $stockRow = $model->record('batch', $batch);
    $adjust = formData('batch', $stockRow);
    $adjust['stock_delta'] = '3';
    $model->save('batch', $batch, $adjust, $admin);
    rejected(fn () => $model->save('batch', $batch, $adjust, $admin), 'Repeated stock submission is rejected', 409);
    check((int) $model->record('batch', $batch)['remaining_stock'] === 13, 'Stock adjustment applied once');
    $adjust = formData('batch', $model->record('batch', $batch));
    $adjust['stock_delta'] = '-14';
    $auditCount = $db->table('admin_activity')->countAllResults();
    rejected(fn () => $model->save('batch', $batch, $adjust, $admin), 'Negative resulting stock is rejected');
    check($auditCount === $db->table('admin_activity')->countAllResults(), 'Rejected changes leave no audit entry');

    $checkout = new CheckoutModel();
    $place = static function () use ($batch, $buyer): int {
        $checkout = new CheckoutModel();
        $items = [$batch => 2];
        $buyerRow = db_connect()->table('users')->where('id', $buyer)->get()->getRowArray();
        $quote = $checkout->quote($items, $checkout->lines($items, BatchSchedule::now()), $buyerRow, 'PICKUP');
        return (int) $checkout->place($buyer, bin2hex(random_bytes(16)), $quote['fingerprint'], 'PICKUP', $items);
    };
    $order = $place();
    check((int) $model->record('batch', $batch)['remaining_stock'] === 11, 'Checkout reserves stock');
    $cancel = formData('pesanan', $model->record('pesanan', $order)) + ['action' => 'batal'];
    $model->save('pesanan', $order, $cancel, $admin);
    rejected(fn () => $model->save('pesanan', $order, $cancel, $admin), 'Repeated cancellation is rejected', 409);
    $freshCancel = formData('pesanan', $model->record('pesanan', $order)) + ['action' => 'batal'];
    rejected(fn () => $model->save('pesanan', $order, $freshCancel, $admin), 'Cancelled order cannot be cancelled again', 409);
    check((int) $model->record('batch', $batch)['remaining_stock'] === 13, 'Cancellation returns reserved stock exactly once');
    check($model->record('pesanan', $order)['cancellation_reason'] === 'ADMIN_CANCELLED', 'Cancellation identifies the admin actor');

    $order2 = $place();
    $invalid = formData('pesanan', $model->record('pesanan', $order2)) + ['action' => 'selesai'];
    rejected(fn () => $model->save('pesanan', $order2, $invalid, $admin), 'Pending order cannot jump to completed', 409);
    foreach (['terima', 'serahkan', 'selesai', 'bayar'] as $action) {
        $model->save('pesanan', $order2, formData('pesanan', $model->record('pesanan', $order2)) + ['action' => $action], $admin);
    }
    check($model->record('pesanan', $order2)['payment_status'] === 'PAID', 'COD confirmation works after completing the normal order workflow');
    $productInput = formData('produk', $model->record('produk', $product));
    $productInput['price'] = '20000';
    $productInput['is_archived'] = '1';
    $model->save('produk', $product, $productInput, $admin);
    check((int) $db->table('order_items')->where('order_id', $order2)->get()->getRowArray()['unit_price'] === 12000,
        'Editing product prices preserves existing order prices');
    check((new MarketplaceModel())->offers(BatchSchedule::now(), '', '') === [], 'Archived products disappear from the catalog');
    $lines = $checkout->lines([$batch => 1], BatchSchedule::now());
    rejected(fn () => $checkout->quote([$batch => 1], $lines, $buyerRow, 'PICKUP'), 'Archived products cannot be purchased', 0);
    $productInput = formData('produk', $model->record('produk', $product));
    $productInput['is_archived'] = '0';
    $model->save('produk', $product, $productInput, $admin);
    $shopInput = formData('lapak', $model->record('lapak', $shop));
    $shopInput['is_suspended'] = '1';
    $model->save('lapak', $shop, $shopInput, $admin);
    (new MarketplaceModel())->updateShop($seller, ['is_open' => true]);
    check((new MarketplaceModel())->offers(BatchSchedule::now(), '', '') === [], 'Seller reopening a suspended shop cannot restore catalog visibility');
    rejected(fn () => $checkout->quote([$batch => 1], $checkout->lines([$batch => 1], BatchSchedule::now()), $buyerRow, 'PICKUP'), 'Suspended shops cannot receive checkout', 0);
    $shopInput = formData('lapak', $model->record('lapak', $shop));
    $shopInput['is_suspended'] = '0';
    $model->save('lapak', $shop, $shopInput, $admin);
    $sellerInput = formData('warga', $model->record('warga', $seller));
    $sellerInput['is_active'] = '0';
    $model->save('warga', $seller, $sellerInput, $admin);
    check((new MarketplaceModel())->offers(BatchSchedule::now(), '', '') === [], 'Inactive seller accounts hide their shop from the catalog');
    $sellerInput = formData('warga', $model->record('warga', $seller));
    $sellerInput['is_active'] = '1';
    $model->save('warga', $seller, $sellerInput, $admin);

    $settings = formData('pengaturan', $model->settings());
    $settings['delivery_fee'] = '5000';
    $settings['seller_response_minutes'] = '15';
    $model->save('pengaturan', 1, $settings, $admin);
    $quote = (new CheckoutModel())->quote([$batch => 1], $checkout->lines([$batch => 1], BatchSchedule::now()), $buyerRow, 'DELIVERY');
    check($quote['delivery_fee'] === 5000, 'Admin settings are used by subsequent checkout');
    check((int) $model->record('pesanan', $order2)['delivery_fee'] === 0, 'Settings preserve historical order fees');
    $categoryInput = formData('kategori', $model->record('kategori', $category));
    $categoryInput['is_archived'] = '1';
    $model->save('kategori', $category, $categoryInput, $admin);
    check((new MarketplaceModel())->offers(BatchSchedule::now(), '', '') === [], 'Archived categories hide their products');
    $categoryInput['version'] = AdminModel::version($model->record('kategori', $category));
    $categoryInput['is_archived'] = '0';
    $model->save('kategori', $category, $categoryInput, $admin);
    $model->save('kategori', 0, ['name' => 'Minuman', 'slug' => 'minuman', 'reason' => 'Tambah kategori'], $admin);
    rejected(fn () => $model->save('kategori', 0, ['name' => 'Duplikat', 'slug' => 'minuman', 'reason' => 'Uji duplikat'], $admin), 'Duplicate category slugs return a validation error');
    foreach (AdminModel::SECTIONS as $section => $_) {
        check(isset($model->listing($section, '', '', 1)['total']), "Listing query works: $section");
    }
    check($model->listing('pesanan', 'Lapak', '', 1)['total'] === 2, 'Joined order search finds shop names');
    check($model->listing('pesanan', '', 'COMPLETED', 1)['total'] === 1, 'Order status filter is applied');

    // Exercise actual HTTP routing, CSRF, permissions and rendered templates in the same isolated schema.
    $listener = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    $address = stream_socket_get_name($listener, false);
    fclose($listener);
    $base = 'http://' . $address;
    $env = getenv();
    $env['database.default.schema'] = $schema;
    $env['app.baseURL'] = $base . '/';
    $env['CI_ENVIRONMENT'] = 'development';
    $env['cache.file.storePath'] = $runtime . '/cache/';
    $env['session.savePath'] = $runtime . '/session/';
    $server = proc_open([PHP_BINARY, '-S', $address, '-t', FCPATH, $paths->systemDirectory . '/rewrite.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes, dirname(__DIR__), $env);
    fclose($pipes[0]);
    $ready = false;
    for ($i = 0; $i < 50; $i++) {
        $socket = @fsockopen(explode(':', $address)[0], (int) explode(':', $address)[1], $errno, $errstr, .1);
        if ($socket) { fclose($socket); $ready = true; break; }
        usleep(100000);
    }
    check($ready, 'Isolated HTTP test server started');
    $adminCookie = tempnam(sys_get_temp_dir(), 'dapur-cookie-');
    $buyerCookie = tempnam(sys_get_temp_dir(), 'dapur-cookie-');
    $cookieFiles = [$adminCookie, $buyerCookie];
    check(request($base . '/admin', $adminCookie)[0] === 302, 'Guest is redirected away from admin');
    foreach ([[$adminCookie, '6281234567800'], [$buyerCookie, '6281234567802']] as [$cookie, $number]) {
        [$status, $html] = request($base . '/masuk', $cookie);
        check($status === 200, 'Login form renders');
        [$loginStatus, $loginHtml] = request($base . '/masuk', $cookie, token($html) + ['whatsapp_number' => $number, 'password' => 'AdminTest!2026']);
        check(in_array($loginStatus, [302, 303], true), 'Isolated test account logs in');
    }
    check(request($base . '/admin/warga', $buyerCookie)[0] === 403, 'Regular user cannot read admin data');
    foreach (['', '/warga?q=Pembeli', '/lapak', '/produk', '/batch', '/pesanan?status=COMPLETED', '/kategori',
        '/pengaturan', '/aktivitas', '/laporan', '/warga/' . $buyer, '/lapak/' . $shop, '/produk/' . $product,
        '/batch/' . $batch, '/pesanan/' . $order2, '/kategori/baru', '/aktivitas/1'] as $path) {
        [$status, $html] = request($base . '/admin' . $path, $adminCookie);
        check($status === 200 && str_contains($html, 'Ruang pengelola'), 'Admin page renders: ' . ($path ?: '/'));
        if (str_starts_with($path, '/warga')) {
            check(! str_contains($html, '<script>alert(1)</script>'), 'User content is escaped in admin views');
        }
    }
    [$status, $csv] = request($base . '/admin/laporan/ekspor', $adminCookie);
    check($status === 200 && str_contains($csv, 'Kode pesanan') && str_contains($csv, 'BT-'), 'CSV export contains real orders');
    [$status, $html] = request($base . '/admin/warga/' . $buyer, $adminCookie);
    $webInput = formData('warga', $model->record('warga', $buyer));
    $webInput['name'] = 'Pembeli diperbarui lewat web';
    check(in_array(request($base . '/admin/warga/' . $buyer, $adminCookie, token($html) + $webInput)[0], [302, 303], true), 'Admin POST with valid CSRF saves data');
    check($model->record('warga', $buyer)['name'] === $webInput['name'], 'HTTP update reaches the isolated database');
    [$status, $html] = request($base . '/profil', $buyerCookie);
    check(request($base . '/admin/warga/' . $buyer, $buyerCookie, token($html) + $webInput)[0] === 403, 'Regular user cannot submit admin mutations');
    $webInput = formData('warga', $model->record('warga', $buyer));
    $webInput['name'] = 'Perubahan tanpa token CSRF';
    request($base . '/admin/warga/' . $buyer, $adminCookie, $webInput);
    check($model->record('warga', $buyer)['name'] !== $webInput['name'], 'Missing CSRF cannot change data');

    // Password recovery: the request is public, but only a verified admin can issue its secret link.
    $recovery = new App\Models\PasswordRecoveryModel();
    $guestCookie = tempnam(sys_get_temp_dir(), 'dapur-cookie-');
    $cookieFiles[] = $guestCookie;
    [$status, $html] = request($base . '/masuk', $guestCookie);
    check(str_contains($html, 'Lupa kata sandi?'), 'Login page offers password recovery');
    [$status, $html] = request($base . '/lupa-kata-sandi', $guestCookie);
    check($status === 200, 'Forgot password page is public');
    check(request($base . '/lupa-kata-sandi', $guestCookie, token($html) + ['whatsapp_number' => '6281999999999'])[0] === 303,
        'Unknown number receives neutral request acknowledgement');
    check($db->table('password_recoveries')->countAllResults() === 0, 'Unknown number creates no recovery data');
    [$status, $html] = request($base . '/lupa-kata-sandi', $guestCookie);
    check(request($base . '/lupa-kata-sandi', $guestCookie, token($html) + ['whatsapp_number' => '0812 3456 7802'])[0] === 303,
        'Registered number receives the same acknowledgement');
    $recoveryRow = $db->table('password_recoveries')->where('user_id', $buyer)->get()->getRowArray();
    check($recoveryRow !== null && $recoveryRow['status'] === 'PENDING', 'Public recovery request waits for admin verification');
    $recoveryId = (int) $recoveryRow['id'];
    $recovery->request('6281234567802');
    check($db->table('password_recoveries')->countAllResults() === 1, 'Duplicate public requests are deduplicated');
    check(request($base . '/admin/pemulihan', $buyerCookie)[0] === 403, 'Regular user cannot view recovery requests');
    [$status, $html] = request($base . '/profil', $buyerCookie);
    check(request($base . '/admin/pemulihan/' . $recoveryId, $buyerCookie, token($html)
        + ['action' => 'issue', 'verified' => '1', 'reason' => 'Uji akses'])[0] === 403, 'Regular user cannot issue recovery links');
    rejected(fn () => $recovery->act($recoveryId, $buyer, 'issue', 'Uji akses'), 'Recovery model enforces administrator role', 403);
    [$status, $html] = request($base . '/admin/pemulihan', $adminCookie);
    check($status === 200, 'Admin recovery list renders');
    check(request($base . '/admin/pemulihan/' . $recoveryId, $adminCookie, token($html)
        + ['action' => 'issue', 'reason' => 'Uji verifikasi'])[0] === 422, 'Issuing a link requires ownership verification acknowledgement');
    [$status, $html] = request($base . '/admin/pemulihan', $adminCookie);
    [$status, $html] = request($base . '/admin/pemulihan/' . $recoveryId, $adminCookie, token($html)
        + ['action' => 'issue', 'verified' => '1', 'reason' => 'Pemilik nomor telah diverifikasi dalam pengujian']);
    check($status === 200, 'Verified admin can issue a recovery link');
    preg_match('/id="reset-link"[^>]*>([^<]+)<\/textarea>/', $html, $linkMatch);
    $link = html_entity_decode($linkMatch[1] ?? '');
    $resetToken = parse_url($link, PHP_URL_FRAGMENT);
    check(is_string($resetToken) && strlen($resetToken) === 64 && ! str_contains($link, '?'), 'Reset secret travels in URL fragment instead of server query string');
    $stored = $db->table('password_recoveries')->where('id', $recoveryId)->get()->getRowArray();
    check($stored['token_hash'] === hash('sha256', $resetToken) && $stored['token_hash'] !== $resetToken, 'Only a hash of the recovery token is stored');
    $recovery->request('6281234567802');
    check($db->table('password_recoveries')->where('id', $recoveryId)->get()->getRowArray()['token_hash'] === $stored['token_hash'],
        'Public requests cannot invalidate a previously issued link');
    rejected(fn () => $recovery->act($recoveryId, $admin, 'issue', 'Percobaan penerbitan ulang'), 'Duplicate admin submission preserves the live recovery link', 409);
    $auditText = json_encode($db->table('admin_activity')->where('entity', 'pemulihan')->get()->getResultArray());
    check(! str_contains($auditText, $resetToken) && ! str_contains($auditText, $stored['token_hash']), 'Recovery audit stores neither token nor token hash');
    rejected(fn () => $recovery->reset(str_repeat('a', 64), 'NewPassword!2026', 'NewPassword!2026'), 'Unknown reset token cannot change a password');
    rejected(fn () => $recovery->reset($resetToken, 'short', 'short'), 'Weak replacement passwords are rejected');
    rejected(fn () => $recovery->reset($resetToken, 'NewPassword!2026', 'DifferentPassword'), 'Password confirmation must match');
    $db->query("UPDATE password_recoveries SET expires_at = clock_timestamp() - interval '1 minute' WHERE id = ?", [$recoveryId]);
    rejected(fn () => $recovery->reset($resetToken, 'NewPassword!2026', 'NewPassword!2026'), 'Expired reset token cannot change a password');
    $db->query("UPDATE password_recoveries SET expires_at = clock_timestamp() + interval '30 minutes' WHERE id = ?", [$recoveryId]);
    $db->table('users')->where('id', $buyer)->update(['is_active' => false]);
    rejected(fn () => $recovery->reset($resetToken, 'NewPassword!2026', 'NewPassword!2026'), 'Reset token cannot reactivate a disabled account');
    $db->table('users')->where('id', $buyer)->update(['is_active' => true]);
    [$status, $html] = request($base . '/atur-ulang-kata-sandi', $guestCookie);
    check($status === 200 && str_contains($html, 'password-recovery.js'), 'Reset form renders without receiving a secret in its URL');
    $resetInput = ['token' => $resetToken, 'password' => 'NewPassword!2026', 'password_confirmation' => 'NewPassword!2026'];
    check(request($base . '/atur-ulang-kata-sandi', $guestCookie, $resetInput)[0] === 403, 'Password reset requires CSRF protection');
    [$status, $html] = request($base . '/atur-ulang-kata-sandi', $guestCookie);
    [$status, $invalidHtml] = request($base . '/atur-ulang-kata-sandi', $guestCookie, token($html)
        + ['token' => $resetToken, 'password' => 'short', 'password_confirmation' => 'short']);
    check($status === 422 && str_contains($invalidHtml, $resetToken), 'Validation failure preserves the reset token without repopulating passwords');
    check(request($base . '/atur-ulang-kata-sandi', $guestCookie, token($invalidHtml) + $resetInput)[0] === 303, 'Valid single-use token resets the password through HTTP');
    $changed = $db->table('users')->where('id', $buyer)->get()->getRowArray();
    check(password_verify('NewPassword!2026', $changed['password_hash']) && ! password_verify('AdminTest!2026', $changed['password_hash']), 'New password replaces the old password hash');
    check((int) $changed['auth_version'] === 1, 'Password reset increments the session credential version');
    check(request($base . '/profil', $buyerCookie)[0] === 302, 'Password reset revokes a different existing login session');
    check(request($base . '/profil', $guestCookie)[0] === 302, 'Password reset does not automatically sign in the token holder');
    rejected(fn () => $recovery->reset($resetToken, 'AnotherPassword!2026', 'AnotherPassword!2026'), 'Consumed recovery token cannot be reused');
    [$status, $html] = request($base . '/masuk', $buyerCookie);
    [$status, $html] = request($base . '/masuk', $buyerCookie, token($html) + ['whatsapp_number' => '6281234567802', 'password' => 'AdminTest!2026']);
    check($status === 422, 'Old password is rejected by the login endpoint');
    check(request($base . '/masuk', $buyerCookie, token($html) + ['whatsapp_number' => '6281234567802', 'password' => 'NewPassword!2026'])[0] === 303,
        'New password can log in');
    $recovery->request('6281234567802');
    $nextRecovery = $db->table('password_recoveries')->where('user_id', $buyer)->where('status', 'PENDING')->get()->getRowArray();
    check($nextRecovery !== null, 'A completed request does not block future recovery');
    $nextLink = $recovery->act((int) $nextRecovery['id'], $admin, 'issue', 'Penerbitan untuk uji pencabutan');
    $recovery->act((int) $nextRecovery['id'], $admin, 'reject', 'Pemulihan dibatalkan pemilik akun');
    rejected(fn () => $recovery->reset($nextLink['token'], 'AnotherPassword!2026', 'AnotherPassword!2026'), 'Admin rejection revokes an issued reset token');
    for ($i = 0; $i < 4; $i++) {
        [$status, $html] = request($base . '/lupa-kata-sandi', $guestCookie);
        [$status, $html] = request($base . '/lupa-kata-sandi', $guestCookie, token($html) + ['whatsapp_number' => '6281999999999']);
    }
    check($status === 429, 'Public recovery requests are rate limited');

    $inactive = formData('warga', $model->record('warga', $buyer));
    $inactive['is_active'] = '0';
    $model->save('warga', $buyer, $inactive, $admin);
    check(request($base . '/profil', $buyerCookie)[0] === 302, 'Disabling an account revokes its existing session access');
    [$status, $html] = request($base . '/masuk', $buyerCookie);
    check(request($base . '/masuk', $buyerCookie, token($html) + ['whatsapp_number' => '6281234567802', 'password' => 'NewPassword!2026'])[0] === 422,
        'Disabled account cannot log in again');
    echo "\n$checks checks passed.\n";
    if (in_array('--preview', $argv, true)) {
        echo "Disposable preview: $base/masuk\nTest account: 6281234567800 / AdminTest!2026\nPress Enter to stop the preview and remove its schema.\n";
        fgets(STDIN);
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: ' . $error->getMessage() . "\n" . $error->getTraceAsString() . "\n");
    if (is_file($log)) { fwrite(STDERR, file_get_contents($log)); }
    $failed = true;
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    // The identifier comes only from the fixed prefix plus cryptographic hex, never from user input.
    if (! preg_match('/\Aadmin_test_[a-f0-9]{12}\z/', $schema)) { throw new RuntimeException('Invalid test schema'); }
    $db->query('SET search_path TO public');
    $db->query('DROP SCHEMA IF EXISTS ' . $schema . ' CASCADE');
    foreach (array_merge($cookieFiles, [$log]) as $path) { if (is_file($path)) { unlink($path); } }
    foreach (['cache', 'session'] as $folder) {
        foreach (glob($runtime . '/' . $folder . '/*') as $path) { if (is_file($path)) { unlink($path); } }
        rmdir($runtime . '/' . $folder);
    }
    rmdir($runtime);
}
exit(isset($failed) ? 1 : 0);
