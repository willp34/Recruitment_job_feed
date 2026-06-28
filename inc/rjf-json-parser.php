<?php

class Json_Parser {

    public function __construct(){

    }

    public function parse($jsonString, $provider){
        $data = json_decode($jsonString,true);

        if( !$data) return [];

        $items = [];

        //handle different API shapes

        $jobs = $data['jobs'] ?? $data['data'] ?? $data[0]  ?? $data;
       // $jobs =$jobs["content"];


        $items = $provider->Json_parser($data);

        $JSonResults["data"] = $items;
        return $items ;
    }


}
