<?php

namespace App\Services;

use App\Jobs\SendEmailJob;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\UserActivityLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class UserActivityService
{
    private const PRODUCT_VIEW_ACTION = 'view_product';
    private const MIN_PRODUCT_VIEWS = 3;
    private const BATCH_SIZE = 300;

    public function processActivityUsers(): void
    {
        $since = Carbon::now()->subDay();

        $this->createTempEmailTable();

        $this->processMongoUsers($since);
        $this->processMysqlUsers($since);
    }

    private function createTempEmailTable(): void
    {
        DB::statement("
            CREATE TEMPORARY TABLE IF NOT EXISTS temp_email_queue (
                email VARCHAR(255) PRIMARY KEY
        )
    ");
    }

    private function processMongoUsers(Carbon $since): void
    {
        $batch = [];
        foreach ($this->getMongoUserIdsCursor($since) as $doc) {
            $batch[] = (int)$doc->_id;

            if (count($batch) >= self::BATCH_SIZE) {
                $this->dispatchEmailsByUserIds($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $this->dispatchEmailsByUserIds($batch);
        }
    }

    private function processMysqlUsers(Carbon $since): void
    {
        $batch = [];
        foreach ($this->getMysqlUserIdsCursor($since) as $row) {
            $batch[] = (int)$row->user_id;

            if (count($batch) >= self::BATCH_SIZE) {
                $this->dispatchEmailsByUserIds($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $this->dispatchEmailsByUserIds($batch);
        }
    }

    private function getMongoUserIdsCursor(Carbon $since): \Illuminate\Database\Eloquent\Collection|array|\MongoDB\Builder\Expression
    {
        return UserActivityLog::raw(function ($collection) use ($since) {
            return $collection->aggregate([
                ['$match' => ['action' => self::PRODUCT_VIEW_ACTION, 'created_at' => ['$gte' => $since]]],
                ['$group' => ['_id' => '$user_id', 'count' => ['$sum' => 1]]],
                ['$match' => ['count' => ['$gte' => self::MIN_PRODUCT_VIEWS]]],
            ], ['cursor' => ['batchSize' => self::BATCH_SIZE]]);
        });
    }

    private function getMysqlUserIdsCursor(Carbon $since): \Illuminate\Support\LazyCollection
    {
        return UserActivity::query()
            ->where('created_at', '>=', $since)
            ->distinct()
            ->select('user_id')
            ->cursor();
    }

    private function dispatchEmailsByUserIds(array $userIds): void
    {
        $users = User::query()
            ->whereIn('id', $userIds)
            ->isActive()
            ->select('id', 'email')
            ->get();

        foreach ($users as $user) {
            try {
                $inserted = DB::table('temp_email_queue')->insertOrIgnore(['email' => $user->email]);

                if ($inserted) {
                    dispatch(new SendEmailJob($user));
                }
            } catch (\Exception $e) {

            }
        }
    }
}
