<?php


class RJF_Data_Handler {

    protected $source ;
    public function __construct(){

    }

    public function fetch($config){


       $source = $this->resolve_source($config);
        if(!$source) return null;
        $result = $source->get($config);
        if(!$result) return  null;

        $type = $source->get_Type($config["endpoint"],
        $result["headers"]);
        $parser = $this->resolve_parser($type);

        $Job_provider = $this->getProvider();

        //Add custom error handler
        $errorHandler = new RJF_Error_Handler();
        $errorHandler->register();
        $data = $parser ? $parser->parse($result["body"], $Job_provider):null;

        return  [
            'data'   => $data,
            'Errors' => $errorHandler->get_errors(),
        ];
    }

    private function resolve_source($settings){
        // detect url
        $source  = $settings['endpoint'];
        if(filter_var($source, FILTER_VALIDATE_URL )){
            // remote url

            return new Remote_Source();
        }

        //local storage
        if(file_exists($source) ){

            // return "<p> Local XML file not found </p>";
            return new Local_source() ;
        }
        return null;
    }

    private function resolve_parser($type){
        return match($type){
            'json' => new Json_Parser(),
            'xml' => new Xml_Parser(),
            default => null
        };
    }
    /*
     * find provider
     */

    private function getProvider($provider="default"){

        switch($provider){
            case 'reed':
                return "reed";
            default:
                return new RJF_Default_provider();
        }

    }

}
