<?php

    class Job_Inserter {

        public function __construct(){
            add_action('init', [$this, 'register_taxonomies']);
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

        public function insert($jobs, RJF_Results $StatsLog){

            foreach($jobs as $job){
                if(empty($job["hashValue"])) continue;

                $existing = $this->find_existing($job["hashValue"]);

                if($existing){


                    $StatsLog->job_skipped();
                    continue;

                }

                try{
                    $this->create($job);
                    $StatsLog->job_inserted();
                }
                catch (Exception $e) {
                    $logger = new RJF_Logger();
                    $logger->log($e->getMessage());
                    echo "<p> ERROR " . $e->getMessage() . "</p>";
                    continue; // skip bad job, keep going
                }

            }
        }

        private function create($job){
            $post_id =wp_insert_post([

                'post_title' => sanitize_text_field( $job['title']),
                'post_content' => $job['description'],
                'post_type' => 'job',
                'post_status' => 'publish',
                ],true);

            // 🔴 Handle insert failure
                if (is_wp_error($post_id)) {
                    throw new Exception('Job insert failed: ' . $post_id->get_error_message());
                }
                if (!$post_id) {
                    throw new Exception('Job insert failed: invalid post ID (0)');
                }

                    update_post_meta($post_id,'job_hash',$job['hashValue']);
                    update_post_meta($post_id,'department',$job['department']);
                    update_post_meta($post_id,'location',$job['location']);
                    update_post_meta($post_id,'industry' ,$job['industry']);
                    update_post_meta($post_id,'jobType' ,$job['jobType']);
                    update_post_meta($post_id,'salary' ,$job['salary']);

                    $industry = $job['industry'];
                    $jobType = $job['jobType'];
                    $location =$job['location'];
                    $department= $job['department'];

                    $this->assign_taxonomy($post_id, $location, 'job_location');
                    $this->assign_taxonomy($post_id, $jobType, 'job_type');
                    $this->assign_taxonomy($post_id, $industry, 'job_industry');
                    $this->assign_taxonomy($post_id, $department, 'job_department');


        }
        private function assign_taxonomy($post_id, $term, $taxonomy) {

            $term = trim($term);

            if (empty($term)) {
                return;
            }

            // Create term if it doesn't exist
            if (!term_exists($term, $taxonomy)) {
                wp_insert_term($term, $taxonomy);
            }

            // Assign term to post
            wp_set_object_terms($post_id, $term, $taxonomy, false);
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
    }
