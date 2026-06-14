<?php

class RJF_Feed_Manager {

    protected $use_local ;
    protected $feed_urls ;

    protected $config ;

    public function  __construct(array $config =[]){
        $this->config = wp_parse_args($config,[
            'type' => 'remote',
            'feeds' =>'',
        ]);
    }

    public function process_feed(){

        $output = "";
        $jobBatch =[] ;
        if($this->config['type'] ==='local'){
            $output .= "<p>Local</p>";
            $output .= $this->fetch_local_source($jobBatch);
        }
        ///Remote
        else{
            $output .= "<p>Remote </p>";
            $output .= $this->fetch_remote_source($jobBatch);

        }


        // Insert jobs
        if(!empty($jobBatch)){
            foreach($jobBatch as $jobs){
                $inserter = new  Job_Inserter();
                $inserter->insert($jobs);
            }

        }
        return $output;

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
            $data = $handler->fetch($directory_of_jobs.$jobFile);


            if(empty($data["Errors"])){
                $batch[$jobFile] = $data;
                $output .= "<p>file {$jobFile} processed  </p>";
            }
        }
        return $output;

    }
}
