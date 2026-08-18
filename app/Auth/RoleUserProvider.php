<?php

namespace App\Auth;

use App\Models\AdminUser;
use App\Models\Siswa;
use App\Models\Walas;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

class RoleUserProvider implements UserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        if (!$identifier || strpos($identifier, '|') === false) {
            return null;
        }

        [$role, $id] = explode('|', $identifier, 2);
        $record = $this->findRecord($role, $id);

        return $record ? $this->mapToRoleUser($role, $record) : null;
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        // Not used.
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        return null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return false;
    }

    protected function findRecord(string $role, $id)
    {
        return match ($role) {
            'admin' => AdminUser::find($id),
            'guru' => Walas::find($id),
            'siswa' => Siswa::find($id),
            default => null,
        };
    }

    public function mapToRoleUser(string $role, $record): RoleUser
    {
        $attributes = [
            'identifier' => sprintf('%s|%s', $role, $record->getKey()),
            'role' => $role,
            'name' => $record->name ?? $record->namawalas ?? $record->nama ?? '',
            'namawalas' => $record->namawalas ?? $record->name ?? $record->nama ?? '',
            'username' => $record->username ?? $record->email ?? $record->nis ?? $record->nisn ?? '',
            'id_kelas' => $record->id_kelas ?? $record->kelas ?? null,
            'id_mapel' => $record->id_mapel ?? null,
            'id_walas' => $record->id_walas ?? null,
            'reference_id' => $record->getKey(),
            'password' => in_array($role, ['admin', 'guru'], true) ? $record->password : null,
            'student_keys' => $role === 'siswa'
                ? array_filter([$record->nis ?? null, $record->nisn ?? null])
                : [],
        ];

        return new RoleUser($attributes);
    }

}

