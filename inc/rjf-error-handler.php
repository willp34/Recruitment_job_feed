<?php
class RJF_Error_Handler {

    public function store($errors){

        set_transient('job_feed_storage', $errors, 60) ; // 60 seconds
    }

    public function display_notices(){

        $errors = get_transient('job_feed_storage');
        if (!$errors) return;


        // Optional: delete after showing once
        delete_transient('job_feed_storage');

        echo "<div class='notice notice-error '>";
        echo "<p><strong>Job Feed Error:</strong> Invalid XML detected.</p>";


        foreach ($errors as $error) {
            echo "<p >" . esc_html($error) . "</p>";
        }

        echo "</div>" ;
    }
}
