<?php
/**
* Plugin Name: Jobs XML Feed Display
* Description: Displays jobs from an external XML feed using a shortcode.
* Version: 1.0
* Author: William Pritchard
*/
//Will never find xml file in plug-in folder

require_once __DIR__. '/inc/rjf-admin.php';



//abstraction load intefaces
require_once __DIR__. '/inc/abstraction/rjf-data-source.php';
require_once __DIR__. '/inc/abstraction/rjf-local-source.php';
require_once __DIR__. '/inc/abstraction/rjf-remote-source.php';

// parsers

require_once __DIR__. '/inc/rjf-json-parser.php';
require_once __DIR__. '/inc/rjf-xml-parser.php';

//providers

require_once __DIR__. '/inc/rjf-xml-parser.php';


//insert functions
require_once __DIR__. '/inc/rjf-job-inserter.php';

//providers

require_once __DIR__. '/inc/parsers/rjf-provider-interface.php';

require_once __DIR__. '/inc/parsers/rjf-default-provider.php';

// Data Handler

require_once __DIR__. '/inc/rjf-data-handler.php';

// Feed Manager
require_once __DIR__. '/inc/rjf-feed-manager.php';

///Error  Handler
require_once __DIR__. '/inc/rjf-error-handler.php';


//Logger
require_once __DIR__. '/inc/rjf-logger.php';


if (!defined('ABSPATH')) exit;


class recruitment_job_feed {
    public function __construct(){
        //Activate plug-in

        // Deactivate plug-in
        register_deactivation_hook(__FILE__, [ $this,'wp_deactivate_jobFeed']);

        // admin menu setup

        new RJF_Admin();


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

}


new recruitment_job_feed();
