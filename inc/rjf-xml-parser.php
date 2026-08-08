<?php

class Xml_parser {

    public function parse($xmlString , $provider){


        $xmlData = $this->xmlContent($xmlString);


        if(!$xmlData)  return [];

        // Always clear after successful parse too
        if($xmlData["xml"] === false){
            $XMLerr = $this->xmlErrors_in_File($xmlData["errors"] );

            $logger = new RJF_Logger();


            //return '<p> Invalid XML - could not parse</p>';

             $logger->log($xmlData["errors"] , 'Error');
            //var_dump();

            $XMLResults["Error_msg"] = $XMLerr->display_notices();
            $XMLResults["Errors"] = "Errors made";
            return $XMLResults;


        }
        // Partial Errors
        if(!empty($xmlData["errors"])){
            $this->xmlErrors_in_File($xmlData["errors"]);
            // continue processing
            $logger = new RJF_Logger();
            $XMLerr =new RJF_Error_Handler();
           // $XMLerr->display_notices();

            $logger->log($XMLerr->display_notices(), 'Warning');
        }
        $items = [];

        // store XML Vacancies in array rss?
        $items = $provider->XML_parser($xmlData);
        $XMLResults["data"] = $items;
        return $items;
    }

    private function xmlContent($body){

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

        foreach($errors as $error){
            $error_messages[] =  "Line {$error->line}: ". esc_html($error->message) ;
        }
        $XMLerr =new RJF_Error_Handler();
        $XMLerr->store($error_messages);


        return $XMLerr;
    }



}
