<?php
/**
* Plugin Name: Jobs XML Feed Display
* Description: Displays jobs from an external XML feed using a shortcode.
* Version: 1.0
* Author: William Pritchard
*/
//Will never find xml file in plug-in folder


require_once __DIR__. '/inc/rjf-job-display.php';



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

require_once __DIR__. '/inc/rjf-results.php';

// wpforms

require_once __DIR__. '/inc/wpforms/rjf-applicationForm.php';


//Applicants / jobs
require_once __DIR__. '/inc/wpforms/rjf-admin-applications.php';
require_once __DIR__. '/inc/wpforms/rjf-application-manager.php';
require_once __DIR__. '/inc/wpforms/rjf-application-list-table.php';


if (!defined('ABSPATH')) exit;


class recruitment_job_feed {


    private RJF_Application_Form $applicationForm;

    public function __construct(){
        //Activate plug-in

        // Deactivate plug-in
        register_deactivation_hook(__FILE__, [ $this,'wp_deactivate_jobFeed']);

        // admin menu setup

        new RJF_Admin();


        // initialise on page load
        add_action('init', [$this,'jxf_register_jobs_cpt']);
        add_action('init', [$this, 'register_taxonomies']);
        // Register shortcode and css
        new RJF_Job_Display();

         $this->applicationForm = new RJF_Application_Form();

    }


    public function register_taxonomies(){


        register_taxonomy('job_location', 'job', [
            'label' => 'Location',
            'public' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
        ]);

        register_taxonomy('job_type', 'job', [
            'label' => 'Job Type',
            'public' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
        ]);

        register_taxonomy('job_industry', 'job', [
            'label' => 'Industry',
            'public' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
        ]);

        register_taxonomy('job_department', 'job', [
            'label' => 'Department',
            'public' => true,
            'hierarchical' => true,
            'show_in_rest' => true,
        ]);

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

        $this->rjf_register_application_pt();
    }

    private function rjf_register_application_pt(){
        register_post_type('applicant', [
            'label' => 'Applicants',
            'public' => false,
            'show_ui' => true,
            'supports' => ['title', 'custom-fields']
        ]);
    }


}


new recruitment_job_feed();
