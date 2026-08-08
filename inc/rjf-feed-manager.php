<?php

class RJF_Feed_Manager {
    protected $config ;
    protected $handler;
    protected $inserter;

    protected $resultLog;
    public function  __construct(RJF_Data_Handler $handler,
                                 Job_Inserter $inserter,
                                 RJF_Results $results,
                                 array $config =[]
                                 ){

        $this->handler = $handler;
        $this->inserter = $inserter;
        $this->resultLog = $results;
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

        $method = match ($this->config['type']) {
        'remote' => 'fetch_remote_source',
        'api'    => 'fetch_api_source',
        default  => 'fetch_local_source',
        };

        $this->$method($batch, $this->resultLog );
       // $jobBatch = array_splice($jobBatch, 0 , $batch_size);

        // Insert jobs
        foreach (array_chunk($batch,$this->config['batch_size'] , true) as $chunk) {
            foreach ($chunk as $jobs) {
                //var_dump($jobs);
                if($jobs !==null){
                     $this->inserter->insert($jobs, $this->resultLog );
                }

            }
        }

        return $this->resultLog ;
    }

    private function fetch_api_source(&$batch): RJF_Results
    {
        $feed = $this->config['endpoint'] ?: 'API';
        $this->processSource(
            $feed,
            $this->config,
            $batch
        );
        return $this->resultLog ;
    }
    private function fetch_remote_source(&$batch) :RJF_Results
    {
        $feeds = preg_split('/\r\n|\r|\n/', trim($this->config['feeds'] ));
        foreach($feeds as $feed){
            $feed = trim($feed);
            if ($feed === '') {
                continue;
            }

            $this->processSource($feed, $feed, $batch);
        }
        return $this->resultLog ;
    }

    private function fetch_local_source(&$batch):RJF_Results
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
                $batch
            );
        }
        return $this->resultLog ;
    }

    private function processSource($identifier, $request, array &$batch): void{


        $fetchData =$this->handler->fetch($request);
        $data = $fetchData['data'];

      //  print_r($fetchData);
        $this->resultLog->feed_processed();

        if(!empty($fetchData["Errors"])){

            foreach($fetchData["Errors"] as $wrnings){

                $msg="";
                foreach($wrnings as $item => $value){
                    $msg .= "<p>{$item } : {$value}</p>" ;
                }

                $this->resultLog->add_error(["message"=>$msg]);
            }

        }
        if(!empty($data["Errors"])  || !empty( $fetchData["Errors"])){
            $this->resultLog->add_error($data["Error_msg"]);
            $this->resultLog->add_message("Feed {$identifier} processed with <strong>Errors !!!</strong>");
           return;
        }

        $batch[$identifier] = $data;

        $this->resultLog->add_message("Feed {$identifier} processed");

    }
}
