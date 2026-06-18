<?php

class RJF_Feed_Manager {

    protected $use_local ;
    protected $feed_urls ;

    protected $config ;

    public function  __construct(array $config =[]){
        $this->config = wp_parse_args($config,[
            'type' => 'remote',
            'feeds' =>'',
            'batch_size' => 50 ,
            'endpoint' => '' ,
            'auuth_token' => null ,
            'provider'=> null
        ]);
    }

    public function process_feed(){

        $output = "";
        $jobBatch =[] ;
        switch($this->config['type']){

            case "local":
                $output .= "<p>Local</p>";
                $output .= $this->fetch_local_source($jobBatch);
                break;
            case "remote":
                $output .= "<p>Remote </p>";
                $output .= $this->fetch_remote_source($jobBatch);
                break;
            case "api":
                $output .= "<p>Remote API Sources</p>";
                $output .= $this->fetch_api_source($jobBatch);
                break;
            default:
                $output .= "<p>Local</p>";
                $output .= $this->fetch_local_source($jobBatch);
                break;

        }

        // Batch sizes

        $batch_size =  $this->config['batch_size'];

        $jobBatch = array_splice($jobBatch, 0 , $batch_size);
        // Insert jobs
        if(!empty($jobBatch)){
            foreach($jobBatch as $jobs){
                $inserter = new  Job_Inserter();
                $inserter->insert($jobs);
            }

        }
        return $output;

    }

    private function fetch_api_source(&$batch){
        $output="";
        $handler = new RJF_Data_Handler();
        $data = $handler->fetch($this->config);
        $feed =$this->config["endpoint"] ?? 'unknown';
        if(!empty($data)){
            $batch[$feed] = $data;
        }
        else{
            $output .= "<p>Feed {$feed} failed to process</p>" ;
        }

    }
    private function fetch_remote_source(&$batch){
        $output = "";
        if(empty($this->config['feeds']) ){
            return "<p>No remote Feeds provided </p>";
        }
        $feed_urls = preg_split('/\r\n|\r|\n/', trim($this->config['feeds'] ));

        foreach($feed_urls as $feed){
            $feed_url = trim($feed);
            if(empty($feed_url)){
                continue;
            }

            $handler = new RJF_Data_Handler();
            $data = $handler->fetch($feed);
            if(!empty($data)){
                $batch[$feed] = $data;
            }
            else{
                $output .= "<p>Feed {$feed} failed to process</p>" ;
            }
        }
    }

    private function fetch_local_source(&$batch){
        // get directory you to lopp through with scandir
        echo "Local Source";
        $directory_of_jobs = plugin_dir_path(__DIR__)."job_roles/";
        // look at file extention (.xml, .rss .json)
        $job_files = scandir($directory_of_jobs,1) ;
        $output = "";
        foreach($job_files as $jobFile){


            if ($jobFile === '.' || $jobFile === '..') continue;

            $handler = new RJF_Data_Handler();
            $settings = array(
                "endpoint" => $directory_of_jobs.$jobFile
            ) ;
            $data = $handler->fetch($settings);


            if(empty($data["Errors"])){
                $batch[$jobFile] = $data;
                $output .= "<p>file {$jobFile} processed  </p>";
            }
        }
        return $output;

    }
}
