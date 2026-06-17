<?php
include_once __DIR__ .'/BaseRepository.php';
include_once __DIR__ .'/../entity/User.php';

class UserRepository extends BaseRepository
{
    // --- Properties ---
    protected string $table = 'users';
    protected string $modelClass = User::class;

    // --- Fetch ---
    public function getByUid($uid): User
    {
        return $this->getOne([
            ['uid', '=', $uid]
        ]);
    }

    // --- Create ---
    // --- Update ---
    // --- Delete ---

}