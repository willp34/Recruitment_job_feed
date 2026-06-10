<?php

class RJF_Admin{

    public function __construct(){
        add_action('admin_menu', array($this, 'register_menu'));

    }

    //  menu functionality
    public function register_menu(){

        add_menu_page(
            'Job Feed Settings',
            'Job Feed',
            'manage_options',
            'job-feed-settings',
            [$this, 'render_settings_page']
        ) ;
    }


    public  function render_settings_page(){
        // Handle form submission FIRST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Verify nonce
            if (!isset($_POST['rjf_nonce']) || !wp_verify_nonce($_POST['rjf_nonce'], 'rjf_save_settings')) {
                return;
            }
            // Save settings
            if (isset($_POST['save_feed'])) {
                update_option('rjf_feed_url', sanitize_textarea_field($_POST['feed_url']));

                // ✅ Checkbox handling
                $checked = isset($_POST['feed_ck_folder']) ? '1' : '0';
                update_option('rjf_feed_ck_folder', $checked);
                echo "<div class='notice notice-success'><p>Settings saved</p></div>";
            }
            // Test feed
            if (isset($_POST['test_feed'])) {


                if(isset($_POST['feed_ck_folder'])){
                    echo "<div class='notice notice-success'><p>Test files are stored in plug-in folder </p></div>";

                }
                $Fetch_url = sanitize_text_field($_POST['feed_url']);

               // $fetch = $feedManager->process_feed();
                // add admin Notices
                $this->rjf_fetch_and_process_feed($Fetch_url);
                echo "<div class='notice notice-success'><p>Feed tested</p> </div>";

            }
        }
        $feed_url = get_option('rjf_feed_url') ;
        $checked = get_option('rjf_feed_ck_folder') ;
      ?>
      <div class="wrap">
      <h1>Job Feed Settings</h1>

      <form method="post">
      <?php wp_nonce_field('rjf_save_settings', 'rjf_nonce'); ?>
      <p class="description">
      Enter one feed URL per line.
      Supports XML and JSON feeds.
      </p>
      <textarea type="text" name="feed_url" rows="8" cols="50" >
      <?php echo esc_textarea($feed_url);?>
      </textarea>
      <label>
      <input type="checkbox"
      name="feed_ck_folder"
      value="1"
      <?php checked($checked, '1'); ?> />
      Are files in folder?
      </label>

      <button type="submit" name="save_feed">Save</button>
      <button type="submit" name="test_feed">Test Feed</button>
      </form>
      </div>
      <?php

    }


    /**
     * Impprt job
     */

    private function rjf_fetch_and_process_feed($xml_url){

        if (filter_var($xml_url, FILTER_VALIDATE_URL)) {
            // Remote XML
            $response = wp_remote_get($xml_url);

            if (is_wp_error($response)) {
                return '<p>Failed to fetch jobs.</p>';
            }

            $body = wp_remote_retrieve_body($response);

        } else {
            // Local XML
            $xml_file = plugin_dir_path(__DIR__) . $xml_url;
                echo $xml_file;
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
         *
    }*/
        $errorDisplay = "<div class='job-feed-error'> <strong>Invalid XML feed detected.</strong> </div>";
        return $errorDisplay;

    }

}
