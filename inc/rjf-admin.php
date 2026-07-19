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

                // ✅ Checkbox handling
                $checked = isset($_POST['feed_ck_folder']) ? '1' : '0';

                $settings = [
                    'feed_url'       => sanitize_textarea_field($_POST['feed_url']),
                    'feed_ck_folder' => $checked,
                ];

                update_option('rjf_settings', $settings);


              //  update_option('rjf_feed_url', sanitize_textarea_field($_POST['feed_url']));

                //update_option('rjf_feed_ck_folder', $checked);
                echo "<div class='notice notice-success'><p>Settings saved</p></div>";
            }
            // Test feed
            if (isset($_POST['test_feed'])) {


                if(isset($_POST['feed_ck_folder'])){
                    echo "<div class='notice notice-success'><p>Test files are stored in plug-in folder </p></div>";

                }

                $settings = get_option('rjf_settings', []);
                if(isset($_POST['feed_jobs'])){
                    $api_endpoints = $_POST['feed_jobs'];

                    foreach($api_endpoints as $endpoint){
                        $feedManager = new RJF_Feed_Manager(
                            new RJF_Data_Handler(),
                            new Job_Inserter(),
                            [
                            'type'  =>  'api' ,
                            'endpoint' => $endpoint,
                        ],

                        );
                        $results = $feedManager->process_feed();

                    }

                }else{
                        $feedManager = new RJF_Feed_Manager(
                            new RJF_Data_Handler(),
                            new Job_Inserter(),
                            [
                                'type'  =>'local'
                            ]
                        );
                        $results = $feedManager->process_feed();

                }

                /* Fetch_url = sanitize_text_field($_POST['feed_url']);

               // $fetch = $feedManager->process_feed();
                // add admin Notices

                $settings = get_option('rjf_settings', []);

                 */
                $outputLog = "" ;
                $errorLog = "";
                echo "<div class='notice notice-success'> " ;
                printf(
                    '<p>Processed %d feeds.</p>',
                    $results->get_feeds_processed()
                );

                printf(
                    '<p>Inserted %d jobs.</p></div>',
                    $results->get_jobs_inserted()
                );

                foreach ($results->get_errors() as $err) {
                    foreach($err as $message)
                    {
                        $errorLog .= " <p>{$message} </p>" ;
                    }

                }

                foreach($results->get_messages() as $message){
                  $outputLog .= "<p> {$message} </p>";
                }


                echo "<div class='notice notice-error'>{$errorLog}</div>";
                echo "<div class='notice notice-success'>{$outputLog} </div>";
            }
        }
        $settings = get_option('rjf_settings', []);

        $feed_url = $settings['feed_url'] ?? '';
        $checked  = $settings['feed_ck_folder'];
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
      <p>
        <label>
        <input type="checkbox"
        name="feed_jobs[]"
        value="https://www.lekka-media.co.uk/job_roles/jobs.xml"
        <?php checked($checked, '1'); ?> />
        jobs.xml
        </label>
        </p>
        <p>
            <label>
            <input type="checkbox"
            name="feed_jobs[]"
            value="https://www.lekka-media.co.uk/job_roles/jobs-testdata-1-malformed.xml"
            />
            job-testdata-1-malformed.xml
            </label>
        </p>
        <p>
            <label>
            <input type="checkbox"
            name="feed_jobs[]"
            value="https://www.lekka-media.co.uk/job_roles/job-testdata-1.xml"
            />
            job-testdata-1.xml
            </label>
    </p>
    <p>
      <label>
      <input type="checkbox"
      name="feed_jobs[]"
      value="https://www.lekka-media.co.uk/job_roles/job-testdata-1-semi.xml"
      />
      job-testdata-1-semi.xml
      </label>
    </p>
    <p>
            <label>
            <input type="checkbox"
            name="feed_jobs[]"
            value="https://www.lekka-media.co.uk/job_roles/job-testdata-1.json"
            />
            job-testdata-1.json
            </label>
        </p>
    <p>
            <label>
            <input type="checkbox"
            name="feed_jobs[]"
            value="https://www.lekka-media.co.uk/job_roles/job-random.json"
            />
            job-random.json
            </label>
        </p>
    <p>
        <label>
        <input type="checkbox"
        name="feed_jobs[]"
        value="https://www.lekka-media.co.uk/job_roles/job-meaningful-10.json"
        />
        job-meaningful-10.json
        </label>
      </p>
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

}
