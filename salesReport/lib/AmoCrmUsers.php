<?php

use AmoCRM\Client\AmoCRMApiClient;
use AmoCRM\Collections\UsersCollection;
use AmoCRM\Exceptions\AmoCRMApiException;

//require '../../vendor/autoload.php';
//require_once __DIR__ . '/ToolsLog.php';
class AmoCrmUsers
{
    private $apiClient;

    public function __construct(AmoCRMApiClient $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    public function getAllUsers($filterGroupId = 0): UsersCollection
    {
        try {
            $users = $this->apiClient->users()->get();

            $newUsers = new UsersCollection();
            foreach ($users as $user) {
                if ($user->toArray()['rights']['is_active'] != 1) {
                    continue;
                }
                if($user->toArray()['rights']['group_id'] != $filterGroupId)
                {
                    continue;
                }
                $newUsers->add($user);
            }

            return $newUsers;

        } catch (AmoCRMApiException $e) {
            ToolsLog::LogMessage("Class " . static::class . " Error fetching users " . $e->getMessage());
            throw new Exception("Class " . static::class . ' Error fetching users: ' . $e->getMessage());
        }
    }

    public function getUsersById(array $usersId): UsersCollection
    {
        if (count($usersId) == 0) {
            ToolsLog::LogMessage("Class " . static::class . "Error $usersId is empty");
            throw new Exception("Class " . static::class . 'Error $usersId is empty');
        }
        try {
            $users = new UsersCollection();
            foreach ($usersId as $id) {
                $users->add($this->apiClient->users()->getOne($id));
            }
            return $users;
        } catch (AmoCRMApiException $e) {
            ToolsLog::LogMessage("Class " . static::class . " Error fetching users " . $e->getMessage());
            throw new Exception("Class " . static::class . ' Error fetching users: ' . $e->getMessage());
        }
    }
}

?>