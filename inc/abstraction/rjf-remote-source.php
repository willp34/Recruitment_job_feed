<?php

class Remote_Source implements Data_Source_Interface {

    public function get($settings){

        $headers = [
            'Accept' => 'application/json, application/xml, text/xml;q=0.9, */*;q=0.8',
        ];

        if(isset($settings['auth_token'])){
            $bearerToken = $settings['auth_token'];
            if (!empty($bearerToken)) {
                $headers['Authorization'] = 'Bearer ' . $bearerToken;
            }
        }
        $response = wp_remote_get($settings["endpoint"], [
            'timeout' => 15,
            'redirection' => 5,
            'sslverify' => true,
            'headers' => $headers
        ]);

        $status = wp_remote_retrieve_response_code($response);


        if(is_wp_error($response)){

            error_log('RJF Feed Error: ' . $response->get_error_message());

            return null;
        }

        if ($status !== 200) {

            error_log('RJF Feed HTTP Error: ' . $status);

            return null;
        }
        return [
          'body' =>  wp_remote_retrieve_body($response),
          'headers' => $response
        ];
    }


    public function get_Type($url, $context=null){


        // 1 check headers for remote calls

        if(str_ends_with($url,'json')) return 'json';
        if(str_ends_with($url,'xml')) return 'xml';

        // stage 3 fall back option
        $contentType = wp_remote_retrieve_header($context, 'content-type');

        if(str_contains($contentType,'application/json')) return 'json';
        if(str_contains($contentType,'xml')) return 'xml';

        return 'unknown';
    }

}
