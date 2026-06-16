<?php


class RJF_Data_Handler {

    protected $source ;
    public function __construct(){

    }

    public function fetch($config){

        if(is_array($config)){
            $endpoint = $config["endpoint"];
        }else{
            $endpoint = $config ;
        }
        $source = $this->resolve_source($endpoint);
        if(!$source) return null;

        $result = $source->get($endpoint);

        if(!$result) return  null;
        $type = $source->get_Type($endpoint,$result["headers"]);
        $parser = $this->resolve_parser($type);

        return $parser ? $parser->parse($result["body"]):null;
    }

    private function resolve_source($source){
        // detect url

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

}
