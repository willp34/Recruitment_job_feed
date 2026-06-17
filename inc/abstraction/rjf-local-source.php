<?php

class Local_source implements Data_Source_Interface{

    public function get($settings){

        if(!file_exists($settings["endpoint"]) )    return null ;

        return [
            'body' =>file_get_contents($settings["endpoint"]),
            'headers' =>null
        ];
    }

    public function get_Type($path, $context=null){
        // 1 check headers for remote calls

        if(str_ends_with($path,'json')) return 'json';
        if(str_ends_with($path,'xml')) return 'xml';

        // stage 2 fall back : try mim option
        $contentType = mime_content_type($path);

        if(str_contains($contentType,'json')) return 'json';
        if(str_contains($contentType,'xml')) return 'xml';

        return 'unknown';
    }

}
