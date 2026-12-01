<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

class UserModel extends Model
{
    protected $table = 'users';
    protected $allowedFields = ['name', 'housing_complex', 'block_address', 'rt_rw'];
    protected $useTimestamps = true;
    protected $createdField = '';

    public function createPasswordAccount(string $number, string $hash, array $profile): bool
    {
        $created = $this->db->query(
            'INSERT INTO users (whatsapp_number, password_hash, name, housing_complex, block_address, rt_rw)
             VALUES (?, ?, ?, ?, ?, ?)
             ON CONFLICT (whatsapp_number) DO NOTHING',
            [$number, $hash, $profile['name'], $profile['housing_complex'], $profile['block_address'], $profile['rt_rw']],
        );

        if ($created === false) {
            throw new RuntimeException('Gagal menyimpan akun.');
        }

        return $this->db->affectedRows() === 1;
    }

    public function signedInUser(): ?array
    {
        $id = session()->get('user_id');

        $user = $id === null ? null : $this
            ->select('id, whatsapp_number, name, housing_complex, block_address, rt_rw, role, is_verified, is_active, auth_version')
            ->where('is_active', true)
            ->find($id);

        return $user !== null && (int) $user['auth_version'] === (int) (session()->get('auth_version') ?? 0)
            ? $user : null;
    }
}
