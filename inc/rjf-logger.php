<?php

class RJF_Logger {

    private $log_file;

    public function __construct(){
        $this->log_file = plugin_dir_path(__DIR__) . 'logs/job-feed-'.date('Y-m-d').'.log';
    }

    public function log($message , $level='INFO'){

        if(!is_dir(dirname($this->log_file))){
            mkdir(dirname($this->log_file), 0755, true);
        }

        $date = date('Y-m-d H:i:s');

        if(is_array($message) || is_object($message)){
            $message = print_r($message, true);
        }

       $formatted = "[{$date}] [{$level}] {$message} ". PHP_EOL ;

       file_put_contents($this->log_file, $formatted , FILE_APPEND);
    }
}
