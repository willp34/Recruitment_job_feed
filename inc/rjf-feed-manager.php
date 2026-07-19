<?php

class RJF_Feed_Manager {
    protected $config ;
    protected $handler;
    protected $inserter;
    public function  __construct(RJF_Data_Handler $handler,
                                 Job_Inserter $inserter,
                                 array $config =[]
                                 ){

        $this->handler = $handler;
        $this->inserter = $inserter;
        $this->config = wp_parse_args($config,[
            'type' => 'remote',
            'feeds' =>'',
            'batch_size' => 50 ,
            'endpoint' => '' ,
            'auuth_token' => null ,
            'provider'=> null
        ]);
    }

    public function process_feed() : RJF_Results
    {

        $batch =[] ;
        $results = new RJF_Results();

        $method = match ($this->config['type']) {
        'remote' => 'fetch_remote_source',
        'api'    => 'fetch_api_source',
        default  => 'fetch_local_source',
        };

        $this->$method($batch, $results);
       // $jobBatch = array_splice($jobBatch, 0 , $batch_size);

        // Insert jobs
        foreach (array_chunk($batch,$this->config['batch_size'] , true) as $chunk) {
            foreach ($chunk as $jobs) {
                $this->inserter->insert($jobs);
            }
        }

        return $results;

    }

    private function fetch_api_source(&$batch, $results): RJF_Results
    {
        $feed = $this->config['endpoint'] ?: 'API';
        $this->processSource(
            $feed,
            $this->config,
            $batch,
            $results
        );
        return $results;
    }
    private function fetch_remote_source(&$batch, $results) :RJF_Results
    {
        $feeds = preg_split('/\r\n|\r|\n/', trim($this->config['feeds'] ));
        foreach($feeds as $feed){
            $feed = trim($feed);
            if ($feed === '') {
                continue;
            }

            $this->processSource($feed, $feed, $batch, $results);
        }
        return $results;
    }

    private function fetch_local_source(&$batch,$results):RJF_Results
    {
        // get directory you to lopp through with scandir

        $directory_of_jobs = plugin_dir_path(__DIR__)."job_roles/";

        // look at file extention (.xml, .rss .json)

        foreach(scandir($directory_of_jobs,1)  as $file){


            if (in_array($file, ['.', '..'])) {
                continue;
            }
            $settings = array(
                "endpoint" => $directory_of_jobs.$file
            ) ;

            $this->processSource(
                $file,
                $settings,
                $batch,
                $results
            );
        }
        return $results;
    }

    private function processSource($identifier, $request, array &$batch,  RJF_Results $results): void{
        $data = $this->handler->fetch($request);

        if(!empty($data["Errors"])){
           $results->add_error($data["Error_msg"]);
           return;
        }

        $batch[$identifier] = $data;
        $results->feed_processed();
        $results->add_message("Feed {$identifier} processed");

    }
}
