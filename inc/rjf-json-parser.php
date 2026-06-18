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

        /*(foreach($data as $content){
          $job= $content["content"]["Vacancy"];
          $quid = $job["Id"];
          // Build safe unique ID
          if (empty($quid)) {
              $quid = (string) $content["guid"];
          }
          if (empty($quid)) {
              $quid = (string) $content["link"];
          }
            $items[] =[
                'title' => esc_html((string) $job["Title"]) ,
                'description' => (string) $job["Description"],
                'department' => esc_html((string) $job['Department']),
                'industry' => esc_html((string) $job['Industries']),
                'jobType' => esc_html((string) $job['JobTypes']),
                'location' => esc_html((string) $job['Location']),
                'salary' => esc_html((string) $job['Salary']),
                'hashValue' => md5($quid),
                'Id' => $quid,
            ];
        }   */
     //   $JSonResults["Errors"] = "<p>JSON</p>";
        $JSonResults["data"] = $items;
        return $items ;
    }


}
