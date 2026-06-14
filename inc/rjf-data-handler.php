<?php


class RJF_Data_Handler {

    protected $source ;
    public function __construct(){

    }

    public function fetch($path){
        $source = $this->resolve_source($path);
        if(!$source) return null;

        $result = $source->get($path);

        if(!$result) return  null;
        $type = $source->get_Type($path,$result["headers"]);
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
