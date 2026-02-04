<?php

namespace App\Jobs;

use App\Mail\ClientProblem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendClientProblem implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $email = 'user@example.com';
    protected $client_email;
    protected $problem_text;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($client_email, $problem_text)
    {
        $this->client_email =$client_email;
        $this->problem_text = $problem_text;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Mail::to($this->email)->send(new ClientProblem(['problem_text' => $this->problem_text, 'client_email' => $this->client_email]));
    }
}
