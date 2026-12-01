<?php

namespace App\Commands;

use App\Models\AdminModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class GrantAdmin extends BaseCommand
{
    protected $group = 'Admin';
    protected $name = 'admin:grant';
    protected $description = 'Memberikan akses admin pertama ke akun terdaftar melalui terminal server.';
    protected $usage = 'admin:grant <nomor-whatsapp-628...>';

    public function run(array $params): int
    {
        $number = $params[0] ?? '';
        if (! preg_match('/\A628[0-9]{1,17}\z/', $number)) {
            CLI::error('Gunakan nomor akun dalam format 628... yang sudah terdaftar.');
            return EXIT_ERROR;
        }
        $db = db_connect();
        $db->transBegin();
        try {
            $db->query("SELECT pg_advisory_xact_lock(hashtextextended('dapur-admin-writes', 0))");
            if ($db->table('users')->where('role', 'ADMIN')->where('is_active', true)->countAllResults() > 0) {
                throw new \RuntimeException('Admin aktif sudah tersedia. Kelola akses berikutnya melalui panel admin.');
            }
            $user = $db->query('SELECT * FROM users WHERE whatsapp_number = ? AND is_active AND password_hash IS NOT NULL FOR UPDATE', [$number])->getRowArray();
            if ($user === null) {
                throw new \RuntimeException('Akun aktif dengan kata sandi tidak ditemukan. Daftarkan akun terlebih dahulu.');
            }
            $before = $user;
            unset($before['password_hash']);
            $db->table('users')->where('id', $user['id'])->update(['role' => 'ADMIN', 'updated_at' => date(DATE_ATOM)]);
            $after = (new AdminModel())->record('warga', (int) $user['id']);
            $db->table('admin_activity')->insert(['admin_id' => $user['id'], 'entity' => 'warga',
                'entity_id' => $user['id'], 'action' => 'admin-pertama', 'reason' => 'Penetapan admin pertama melalui terminal server.',
                'before_data' => json_encode($before, JSON_THROW_ON_ERROR), 'after_data' => json_encode($after, JSON_THROW_ON_ERROR)]);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \RuntimeException('Penetapan admin belum tersimpan.');
            }
            CLI::write('Akses admin pertama berhasil diberikan. Masuk melalui /masuk, lalu buka /admin.', 'green');
            return EXIT_SUCCESS;
        } catch (\Throwable $error) {
            $db->transRollback();
            CLI::error($error->getMessage());
            return EXIT_ERROR;
        }
    }
}
