<?php

namespace App\Policies;

use App\Models\Umkm;
use App\Models\User;

class UmkmPolicy
{
    public function view(User $user, Umkm $umkm): bool
    {
        return $user->role === 'admin' || (
            $user->role === 'mitra'
            && ! $user->isSuspendedPartner()
            && ! $umkm->trashed()
            && $umkm->owner_id !== null
            && (string) $umkm->owner_id === (string) $user->getKey()
        );
    }

    public function update(User $user, Umkm $umkm): bool
    {
        return $this->view($user, $umkm);
    }
}
