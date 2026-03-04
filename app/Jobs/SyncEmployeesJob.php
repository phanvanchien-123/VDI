<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Artisan;

class SyncEmployeesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    protected $userId;

    public function __construct(?int $userId = null)
    {
        $this->userId = $userId;
        $this->queue = 'zoho-employees'; // Dedicated queue for employee sync
    }

    public function handle(): void
    {
        // TODO: Implement actual sync from Zoho People to local DB.
        Log::info('SyncEmployeesJob started', ['userId' => $this->userId]);
        try {
            $exitCode = Artisan::call('app:sync-employee-data', [
                '--user' => $this->userId,
            ]);
            $output = Artisan::output();

            if ($exitCode === 0) {
                Log::info("Sync all employee data completed successfully", [
                    'user_id' => $this->userId,
                ]);

                // Send success notification
                $user = User::find($this->userId);
                if ($user) {
                    $user->notify(new SystemNotification(
                        'Đồng bộ dữ liệu Employee thành công',
                        'Đã đồng bộ thành công dữ liệu nhân viên từ Zoho People.',
                        'success'
                    ));
                }
            } else {
                throw new \Exception("Command failed with exit code: {$exitCode}. Output: " . trim($output));
            }
        } catch (\Exception $e) {
            Log::error("Sync all employee data failed", [
                'user_id' => $this->userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Send failure notification
            $user = User::find($this->userId);
            if ($user) {
                $user->notify(new SystemNotification(
                    'Đồng bộ toàn bộ dữ liệu Employee thất bại',
                    'Có lỗi xảy ra khi đồng bộ dữ liệu Employee: ' . $e->getMessage(),
                    'error'
                ));
            }

            throw $e; // Re-throw to mark job as failed
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Sync all employee data job failed permanently", [
            'user_id' => $this->userId,
            'error' => $exception->getMessage()
        ]);
    }
}


