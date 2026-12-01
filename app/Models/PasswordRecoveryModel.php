<?php

namespace App\Models;

use App\Libraries\AccountCredentials;
use App\Libraries\DemoIdentity;
use DomainException;
use RuntimeException;
use Throwable;

final class PasswordRecoveryModel
{
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function request(string $number): void
    {
        if (ENVIRONMENT === 'production' && DemoIdentity::reserved($number)) {
            return;
        }
        $this->transaction(function () use ($number): void {
            $user = $this->db->query('SELECT id FROM users WHERE whatsapp_number = ? AND is_active FOR UPDATE', [$number])->getRowArray();
            if ($user === null) {
                return;
            }
            // A public request never invalidates a link already issued to the rightful owner.
            $this->db->query("INSERT INTO password_recoveries (user_id) VALUES (?)
                ON CONFLICT (user_id) WHERE status IN ('PENDING', 'ISSUED') DO NOTHING", [$user['id']]);
        });
    }

    public function listing(int $page): array
    {
        $query = $this->db->table('password_recoveries r')->select('r.id, r.user_id, r.status, r.created_at,
            r.expires_at, u.name, u.whatsapp_number, u.is_active')->join('users u', 'u.id = r.user_id');

        return ['total' => (clone $query)->countAllResults(),
            'rows' => $query->orderBy("CASE WHEN r.status IN ('PENDING', 'ISSUED') THEN 0 ELSE 1 END", '', false)
                ->orderBy('r.id', 'DESC')->get(25, ($page - 1) * 25)->getResultArray()];
    }

    public function act(int $id, int $actor, string $action, string $reason): ?array
    {
        if (! in_array($action, ['issue', 'reject'], true) || trim($reason) === '' || mb_strlen($reason) > 500
            || ! mb_check_encoding($reason, 'UTF-8') || preg_match('/\p{Cc}/u', $reason)) {
            throw new DomainException('Pilih tindakan dan isi catatan verifikasi maksimal 500 karakter.', 422);
        }

        return $this->transaction(function () use ($id, $actor, $action, $reason): ?array {
            $this->db->query("SELECT pg_advisory_xact_lock(hashtextextended('dapur-admin-writes', 0))");
            $admin = $this->db->query("SELECT id FROM users WHERE id = ? AND role = 'ADMIN' AND is_active FOR SHARE", [$actor])->getRowArray();
            if ($admin === null) {
                throw new DomainException('Akses admin tidak tersedia.', 403);
            }
            $target = $this->db->table('password_recoveries')->select('user_id')->where('id', $id)->get()->getRowArray();
            if ($target === null) {
                throw new DomainException('Permintaan tidak ditemukan.', 404);
            }
            // All paths lock user then recovery, including token redemption.
            $user = $this->db->query('SELECT id, whatsapp_number, is_active FROM users WHERE id = ? FOR UPDATE', [$target['user_id']])->getRowArray();
            $request = $this->db->query('SELECT * FROM password_recoveries WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if (! in_array($request['status'], ['PENDING', 'ISSUED'], true)) {
                throw new DomainException('Permintaan sudah diselesaikan atau ditolak.', 409);
            }
            $token = null;
            if ($action === 'issue') {
                if ($user['is_active'] !== 't') {
                    throw new DomainException('Akun nonaktif tidak dapat dipulihkan.', 422);
                }
                // Avoid silent invalidation from a duplicate click or an old admin tab.
                if ($request['status'] === 'ISSUED' && $this->db->query('SELECT ?::timestamptz > clock_timestamp() AS valid', [$request['expires_at']])->getRowArray()['valid'] === 't') {
                    throw new DomainException('Tautan yang diterbitkan masih berlaku. Tunggu kedaluwarsa sebelum membuat tautan baru.', 409);
                }
                $token = bin2hex(random_bytes(32));
                $this->db->query("UPDATE password_recoveries SET status = 'ISSUED', token_hash = ?,
                    expires_at = clock_timestamp() + interval '30 minutes', issued_by = ?, updated_at = clock_timestamp()
                    WHERE id = ?", [hash('sha256', $token), $actor, $id]);
            } else {
                $this->db->query("UPDATE password_recoveries SET status = 'REJECTED', token_hash = NULL,
                    expires_at = NULL, updated_at = clock_timestamp() WHERE id = ?", [$id]);
            }
            $after = $this->db->table('password_recoveries')->where('id', $id)->get()->getRowArray();
            unset($request['token_hash'], $after['token_hash']);
            $this->db->table('admin_activity')->insert(['admin_id' => $actor, 'entity' => 'pemulihan', 'entity_id' => $id,
                'action' => $action === 'issue' ? 'tautan-pemulihan' : 'tolak-pemulihan', 'reason' => trim($reason),
                'before_data' => json_encode($request, JSON_THROW_ON_ERROR), 'after_data' => json_encode($after, JSON_THROW_ON_ERROR)]);

            return $token === null ? null : ['token' => $token, 'number' => $user['whatsapp_number'], 'expires_at' => $after['expires_at']];
        });
    }

    public function reset(mixed $token, mixed $password, mixed $confirmation): void
    {
        if (! AccountCredentials::validPassword($password)) {
            throw new DomainException('Kata sandi minimal 8 karakter dan maksimal 72 byte.', 422);
        }
        if ($password !== $confirmation) {
            throw new DomainException('Ulangi kata sandi yang sama.', 422);
        }
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            throw new DomainException('Tautan pemulihan tidak valid atau sudah kedaluwarsa.', 422);
        }
        $hash = hash('sha256', $token);
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $this->transaction(function () use ($hash, $passwordHash): void {
            $target = $this->db->table('password_recoveries')->select('id, user_id')->where('token_hash', $hash)->get()->getRowArray();
            if ($target === null) {
                throw new DomainException('Tautan pemulihan tidak valid atau sudah kedaluwarsa.', 422);
            }
            $user = $this->db->query('SELECT id, is_active FROM users WHERE id = ? FOR UPDATE', [$target['user_id']])->getRowArray();
            $request = $this->db->query("SELECT id FROM password_recoveries WHERE id = ? AND token_hash = ?
                AND status = 'ISSUED' AND expires_at > clock_timestamp() FOR UPDATE", [$target['id'], $hash])->getRowArray();
            if ($request === null || $user['is_active'] !== 't') {
                throw new DomainException('Tautan pemulihan tidak valid atau sudah kedaluwarsa.', 422);
            }
            $this->db->query('UPDATE users SET password_hash = ?, auth_version = auth_version + 1,
                updated_at = clock_timestamp() WHERE id = ?', [$passwordHash, $user['id']]);
            $this->db->query("UPDATE password_recoveries SET status = 'COMPLETED', token_hash = NULL,
                completed_at = clock_timestamp(), updated_at = clock_timestamp() WHERE id = ?", [$request['id']]);
        });
    }

    private function transaction(callable $callback): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Pemulihan akun belum dapat diproses.');
        }
        try {
            $result = $callback();
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Pemulihan akun belum tersimpan.');
            }
            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            throw $error;
        }
    }
}
