<?php
class RJF_Error_Handler {

    protected array $errors = [];


    public function register()
    {

        set_error_handler([$this, 'handle']);
    }

    public function unregister()
    {
        restore_error_handler();
    }

    public function handle($severity, $message, $file, $line)
    {
        $this->errors[] = [
            'severity' => $severity,
            'message'  => $message,
            'file'     => $file,
            'line'     => $line,
        ];

        return true; // Prevent PHP displaying it
    }

    public function get_errors()
    {
        return $this->errors;
    }

    public function store($errors){

        set_transient('job_feed_storage', $errors, 60) ; // 60 seconds
    }

    public function display_notices(){

        $display  = "";
        $errors = get_transient('job_feed_storage');
        if (!$errors) return ;

        return $errors;


    }
}
