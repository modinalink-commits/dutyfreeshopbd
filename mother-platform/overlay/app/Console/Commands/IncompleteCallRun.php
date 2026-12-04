<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;

/** Runs one incomplete-order AI call to the end (started in the background by IncompleteCall). */
class IncompleteCallRun extends Command
{
  protected $signature = 'incall:run {id}';
  protected $description = 'Run one incomplete-order AI call';
  public function handle(): int { \App\Support\IncompleteCall::session((int)$this->argument('id')); return 0; }
}
