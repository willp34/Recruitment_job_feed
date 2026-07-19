<?php
class RJF_Results
{
    protected array $messages = [];
    protected array $errors = [];

    protected int $feedsProcessed = 0;
    protected int $jobsInserted = 0;
    protected int $jobsUpdated = 0;
    protected int $jobsSkipped = 0;

    public function add_message( $message): void
    {
        $this->messages[] = $message;
    }

    public function add_error( $error): void
    {
        $this->errors[] = $error;
    }

    public function feed_processed(): void
    {
        $this->feedsProcessed++;
    }

    public function job_inserted(): void
    {
        $this->jobsInserted++;
    }

    public function job_updated(): void
    {
        $this->jobsUpdated++;
    }

    public function job_skipped(): void
    {
        $this->jobsSkipped++;
    }

    public function get_messages(): array
    {
        return $this->messages;
    }

    public function get_errors(): array
    {
        return $this->errors;
    }

    public function get_feeds_processed(): int
    {
        return $this->feedsProcessed;
    }

    public function get_jobs_inserted(): int
    {
        return $this->jobsInserted;
    }

    public function get_jobs_updated(): int
    {
        return $this->jobsUpdated;
    }

    public function get_jobs_skipped(): int
    {
        return $this->jobsSkipped;
    }

    public function has_errors(): bool
    {
        return !empty($this->errors);
    }
}
