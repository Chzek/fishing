<?php

namespace Fishinglog\Policies;

use Fishinglog\Models\Record;
use Fishinglog\Models\User;

class RecordPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Record $record): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->angler !== null && (string) $record->anglers_id === (string) $user->angler->id;
    }

    public function delete(User $user, Record $record): bool
    {
        return $this->update($user, $record);
    }
}
