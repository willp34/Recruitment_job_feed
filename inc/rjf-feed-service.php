<?php
/*
 * No longer needed
 */
class RJF_Feed_Service{

    protected $processor ;
    public function __construct(){
        $this->processor = new RJF_Job_Processor();
    }

    public function run($url){
        if(!$url){
            $url = get_option('rjf_feed_url');
        }

        if(!$url){
            return '<p>No Feed URL configured </p>';
        }

        $body = $this->fetch($url);

        if(empty($body)){
            return '<p>No data found</p>';
        }


        $xml_parsed = $this->parse_xml($body);

        // Always clear after successful parse too
        if($xml_parsed["xml"] === false){

             $this->xmlErrors_in_File($xml_parsed["errors"] );
             //return '<p> Invalid XML - could not parse</p>';
             return false;

        }
        // Partial Errors
        if(!empty($xml_parsed["errors"])){
            $this->xmlErrors_in_File($xml_parsed["errors"]);
            // continue processing
        }
       return $this->processor->process($xml_parsed["xml"]);
    }

    public function fetch($url){
            /// Remote
        if(filter_var($url, FILTER_VALIDATE_URL )){
            // remote url

            /*
             * copied across Remote Source
             */
            $response = wp_remote_get($url);
            if(is_wp_error($response)){
               // return '<p> No XML feed URL provided </p>';
                return false;
            }
            return wp_remote_retrieve_body($response);
        }

            // Local XML
            $file =plugin_dir_path(__DIR__)."job_roles/".$url;
            //echo "<p>File in directory ". (string )$file."</p>";

            /*
             * Local Source
             */
            if(!file_exists($file) ){

               // return "<p> Local XML file not found </p>";
                return false ;
            }
            return  file_get_contents($file);


    }

    public function parse_xml($body){


        libxml_use_internal_errors(true);
        $result = [];
        $result["xml"] = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        $result["errors"] = libxml_get_errors();
        // Always clear after successful parse too
        libxml_clear_errors();
        libxml_use_internal_errors(false);
        return $result;
    }



    private function xmlErrors_in_File($errors){

        if (empty($errors)) {
            return;
        }
        $error_messages = [];
        /*       $outputErrors = "<div class='job-feed-error'>";
        $outputErrors .= "<strong>Invalid XML feed detected:</strong><br>";
        $outputErrors .="<details><summary>Technical details</summary>" ;
        */
        foreach($errors as $error){
            //$outputErrors .= "Line {$error->line}: ". esc_html($error->message) . "<br />";
            $error_messages[] =  "Line {$error->line}: ". esc_html($error->message) ;
        }
        //$outputErrors .= "</details>" ;
       // $outputErrors .= "</div>";
        //$error_json = json_encode($error_messages);

        $XMLerr =new RJF_Error_Handler();
        $XMLerr->store($error_messages);


    }
}
