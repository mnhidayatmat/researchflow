<?php

namespace App\Jobs;

use App\Models\AiResult;
use App\Services\Ai\AiServiceFactory;
use App\Services\Ai\AiWriter;
use Illuminate\Foundation\Bus\Dispatchable;

class GenerateAiResult
{
    use Dispatchable;

    public function __construct(private AiResult $result)
    {
    }

    public function handle(): void
    {
        set_time_limit(200);

        try {
            $output = (new AiWriter(AiServiceFactory::getProvider()))->write($this->result->feature, $this->result->subject);

            $this->result->update(['status' => 'completed', 'output' => $output]);
        } catch (\Throwable $e) {
            report($e);
            $this->result->update(['status' => 'failed']);
        }
    }
}
