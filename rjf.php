<?php
/**
* Plugin Name: Jobs XML Feed Display
* Description: Displays jobs from an external XML feed using a shortcode.
* Version: 1.0
* Author: William Pritchard
*/
//Will never find xml file in plug-in folder

if (!defined('ABSPATH')) exit;


class recruitment_job_feed {
    public function __construct(){
        //Activate plug-in

        // Deactivate plug-in
        register_deactivation_hook(__FILE__, [ $this,'wp_deactivate_jobFeed']);

        // initialise on page load
        add_action('init', [$this,'jxf_register_jobs_cpt']);
      //add css
        add_action('wp_enqueue_scripts', [$this, 'add_my_css']);

        // Register shortcode
        add_shortcode('jobs_feed', [$this,'jxf_display_jobs']);

    }
    /**
     * Add css files
     */
    public function add_my_css() {

            wp_enqueue_style(
                'rjf-job-feed-style',
                plugin_dir_url(__FILE__) . 'assets/styles/job_feed.css',
                [],
                '1.0'
            );
        }
    /**
     * deactivate plugin
     */
    public function wp_deactivate_jobFeed(){

        $jobs = get_posts([
            'post_type' => 'job',
            'numberposts'=> -1,
            'post_status' => 'any',
            //'meta_key'       => 'job_hash', // only plugin-created posts
            'fields' => 'ids'
        ]);

        if(!empty($jobs)){
            foreach( $jobs as $job_id){
                wp_delete_post($job_id, true)  ; //force delete
            }
        }
        flush_rewrite_rules();
    }
    public function jxf_register_jobs_cpt() {
        register_post_type('job', [
            'labels' => [
                'name' => 'Jobs',
                'singular_name' => 'Job'
            ],
            'public' => true,
            'has_archive' => true,
            'rewrite' => ['slug' => 'jobs'],
            'supports' => ['title' , 'editor', 'custom-fields'],
        ]);
    }
    public function jxf_display_jobs($atts) {
        $atts = shortcode_atts([ 'url' => '' ], $atts);
        if (empty($atts['url'])) {
            return '<p>No XML feed URL provided.</p>';

        }
        $this->import_jobs($atts['url']);

        return $this->display_jobs();

    }
    /**
    * Display jobs
    */

    private function display_jobs(){

        $jobs = get_posts([
            'post_type' => 'job',
            'posts_per_page' => 10
        ]);

        $number_of_jobs = wp_count_posts('job')->publish;
        $output  = "<div class='jobs-feed' >
        <p>Number of jobs found:(  {$number_of_jobs} )</p>";


        foreach ($jobs as $job) {

            $output .= "<div class='job-item'>";
            $output .= "<h3>" . esc_html($job->post_title) . "</h3>";
            $output .= "<div>" . wp_kses_post($job->post_content) . "</div>";

            // example meta fields
            $output .= "<p><strong>Location:</strong> " . esc_html(get_post_meta($job->ID, 'location', true)) . "</p>";
            $output .= "<p><strong>Salary:</strong> " . esc_html(get_post_meta($job->ID, 'salary', true)) . "</p>";
            $output .= "<p><strong>Department:</strong> " . esc_html(get_post_meta($job->ID, 'department', true)) . "</p>";

            $output .= "<p><strong>Industry:</strong> " . esc_html(get_post_meta($job->ID, 'industry', true)) . "</p>";

            $output .= "<p><strong> Job Type:</strong> " . esc_html(get_post_meta($job->ID, 'jobType', true)) . "</p>";

            $output .= "</div>";
            return $output;
        }

        $output .= '</div>';

        return $output;
    }
    /**
    * Impprt job
    */

    private function import_jobs($xml_url){

        if (filter_var($xml_url, FILTER_VALIDATE_URL)) {
            // Remote XML
            $response = wp_remote_get($xml_url);

            if (is_wp_error($response)) {
                return '<p>Failed to fetch jobs.</p>';
            }

            $body = wp_remote_retrieve_body($response);

        } else {
            // Local XML
            $xml_file = plugin_dir_path(__FILE__) . $xml_url;

            if (!file_exists($xml_file)) {
                return '<p>Local XML file not found.</p>';
            }

            $body = file_get_contents($xml_file);
        }

        if (empty($body)) {
            return '<p>No data found.</p>';

        }

        // Parse XML
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body);
        if (!$xml) {
            return $this->xmlErrors_in_File();

        }

        foreach ($xml->channel->item as $job) {
            $vacancy = $job->content->Vacancy;

            $quid = (string) $vacancy->Id;
            // Build safe unique ID
            if (empty($quid)) {
                $quid = (string) $job->guid;
            }

            if (empty($quid)) {
                $quid = (string) $job->link;
            }

            $existing = $this->find_existing(md5($quid));

            if($existing){
                continue;
                // echo "<p>Duplicate</P>";
            }
            $title = esc_html((string)$vacancy->Title);
            $company = esc_html((string)$vacancy->Company);
            $location = esc_html((string)$vacancy->Location);
            $link = esc_url((string)$vacancy->Url);
            $description = (string)$vacancy->Description;
            $salary = (string)$vacancy->Salary;
            $industry = (string)$vacancy->Industries;
            $jobType = (string)$vacancy->JobTypes;
            $department = (string)$vacancy->Department;
            // insert into post job
            wp_insert_post([
                'post_type' => 'job',
                'post_title' => $title,
                'post_content' => $description,
                'post_status' => 'publish',
                'meta_input' => [
                    'company' => $company,
                    'salary' => $salary ,
                    'location' => $location,
                    'industry' => $industry,
                    'department' => $department,
                    'jobType' => $jobType,
                    'job_hash' => md5($quid)
                ]
            ]);
        }


    }



    private function  find_existing($hash){
        $posts = get_posts([
            'post_type'  => 'job',
            'meta_key'   => 'job_hash',
            'meta_value' => $hash,
            'fields' => 'ids',
            'numberposts' => 1,
        ]);

        return $posts ? $posts[0] : false;
    }

    private function xmlErrors_in_File(){
        $xml_errors = libxml_get_errors();
        $error_messages = [];
        $outputErrors = "<div class='job-feed-error'>";
        $outputErrors .= "<strong>Invalid XML feed detected:</strong><br>"; $outputErrors .="<details><summary>Technical details</summary>" ; foreach($xml_errors as $error){
            $outputErrors .= "Line {$error->line}: ". esc_html($error->message) . "<br />";
            $error_messages[] = "Line {$error->line}: ". esc_html($error->message) ;

        }
        $outputErrors .= "</details>" ;
        $outputErrors .= "</div>";
        //$error_json = json_encode($error_messages);
        libxml_clear_errors();
        set_transient('job_feed_storage', $error_messages, 60) ;
        // 60 seconds
        /* i f(!empty($error_messa*ges)){
         * wp_enqueue_script( 'job-feed-errors', plugin_dir_url(__FILE__) . 'assets/js/feed-errors.js', [], '1.0', true );
         * // Pass PHP → JS wp_localize_script( 'job-feed-errors', 'jobFeedErrors', $error_messages );

    }*/
        $errorDisplay = "<div class='job-feed-error'> <strong>Invalid XML feed detected.</strong> </div>";
        return $errorDisplay;

    }
}


new recruitment_job_feed();
