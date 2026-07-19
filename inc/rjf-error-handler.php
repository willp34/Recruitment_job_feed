<?php
class RJF_Error_Handler {

    public function store($errors){

        set_transient('job_feed_storage', $errors, 60) ; // 60 seconds
    }

    public function display_notices(){

        $display  = "";
        $errors = get_transient('job_feed_storage');
        if (!$errors) return ;
          //print_r($errors);

        // Optional: delete after showing once
        //delete_transient('job_feed_storage');

        $display .= "<div class='notice notice-error '>";
        $display .= "<p><strong>Job Feed Error:</strong> Invalid XML detected.</p>";


        foreach ($errors as $error) {
            $display .= "<p >" . esc_html($error) . "</p>";
        }

        $display .= "</div>" ;
        $display = get_transient('job_feed_storage');
        return $display;
    }
}
