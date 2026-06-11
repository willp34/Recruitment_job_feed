<?php
/*
 * This will be deleted
 */
class RJF_Job_Processor {

    public function __construct(){



    }



    public function process($xmlFile){

      //  echo "<pre>";
        //print_r($xmlFile);
       // echo "</pre>";

        $processed_jobs = [];

        foreach($xmlFile->channel->item as $job){
            if(empty($job->content->Vacancy->Title) || empty($job->content->Vacancy->Description)){

                // log and skip bad record
                continue;
            }

           /* if (!isset($job->content->Vacancy)) {


                continue ;
            }  */
            if(strpos((string) $job->content->Vacancy->Description,'<script') !== false){
                /*    $output .= "<div class='job-feed-warning'>";
                 *           $output  .= "Warning: Feed contains potentially unsafe content (scripts detected).";
                 *           $output .= "</div>"; */
            }

            $vacancy = $job->content->Vacancy;

            //prevent duplicates
            $quid = (string) $vacancy->Id;
            // Build safe unique ID
            if (empty($quid)) {
                $quid = (string) $job->guid;
            }

            if (empty($quid)) {
                $quid = (string) $job->link;
            }
            $hash = md5($quid);
        //check memory
        // 1.  memory duplicate check
            if (isset($processed_jobs[$hash])) {
                continue;
            }
            $processed_jobs[$hash]=true;
            $existing = get_posts([
                'post_type'  => 'job',
                'meta_key'   => 'job_hash',
                'meta_value' => $hash,
                'posts_per_page' => 1,
                'fields' => 'ids'
            ]);

            if (!empty($existing)) {
                continue;
            }


            $this->importJob($job, $hash);
        }
        return "Done !!";
    }

    private function importJob($job,$hashValue){


        $title = esc_html((string) $job->title);

        $vacancy = $job->content->Vacancy;
        $description = (string) $vacancy->Description;
        // 🔥 HARD REMOVE scripts first
        $description_sanitize = preg_replace('#<script\b[^>]*>(.*?)</script>#is', '', $description);

        // Then sanitize
        $description = wp_kses_post($description_sanitize);

        $department = esc_html((string) $vacancy->Department);
        $industry = esc_html((string) $vacancy->Industries);
        $jobType = esc_html((string) $vacancy->JobTypes);
        $location = esc_html((string) $vacancy->Location) ;
        $salary = esc_html((string) $vacancy->Salary);

        $post_id =wp_insert_post([
            'post_type' => 'job',
            'post_title' => $title,
            'post_content' => $description,
            'post_status' => 'publish',
            'meta_input' => [
                'job_hash' => $hashValue,
                'department' => $department,
                'location' => $location,
                'industry' => $industry,
                'jobType' => $jobType,
                'salary' => $salary
            ]
        ]);

        if (!is_wp_error($post_id)) {

            $raw_terms = [$industry, $jobType, $location];

            $terms = [];

            foreach ($raw_terms as $term) {

                $term = trim($term);

                if ($term === '') {
                    continue;
                }

                // ensure term exists
                if (!term_exists($term, 'job_categories')) {
                    wp_insert_term($term, 'job_categories');
                }

                $terms[] = $term;
            }

            if (!empty($terms)) {
                wp_set_object_terms($post_id, $terms, 'job_categories');
            }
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

}
