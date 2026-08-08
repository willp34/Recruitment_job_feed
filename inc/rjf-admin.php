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

        add_submenu_page(
            'job-feed-settings',
            'Applications',
            'Applications',
            'manage_options',
            'job-feed-applications',
            function () {
                (new RJF_Admin_Applications())->render();
            }
        );
    }


    public  function render_settings_page(){

        $this->handle_post();

        $settings = get_option('rjf_settings', []);

        echo $this->render_form($settings);
    }

    private function handle_post(){
        // Handle form submission FIRST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }
    // Verify nonce
        if (!isset($_POST['rjf_nonce']) || !wp_verify_nonce($_POST['rjf_nonce'], 'rjf_save_settings')) {
            return;
        }
        // Save settings
        if (isset($_POST['save_feed'])) {
            $this->save_setting();
        }
        // Test feed
        if (isset($_POST['test_feed'])) {
            $this->test_feed();
        }

    }

    private function save_setting(){

        $settings = [
            'feed_url'       => sanitize_textarea_field($_POST['feed_url']),
            'feed_ck_folder' => isset($_POST['feed_ck_folder']) ? '1' : '0'
        ];
        update_option('rjf_settings', $settings);

        echo "<div class='notice notice-success'><p>Settings saved</p></div>";
    }

    private function test_feed(){

        if(isset($_POST['feed_ck_folder'])){
            echo "<div class='notice notice-success'><p>Test files are stored in plug-in folder </p></div>";

        }

        $settings = get_option('rjf_settings', []);
        $dashbord = new RJF_Results() ;
        if(isset($_POST['feed_jobs'])){
            echo "<div class='notice notice-success'><p>API process </p></div>";
            $api_endpoints = $_POST['feed_jobs'];

            foreach($api_endpoints as $feed){
                if (empty($feed['selected'])) {
                    continue;
                }

                $results = $this->processApiFeed($feed, $dashbord);
            }
        }else{
            echo "<div class='notice notice-success'><p>Local Plugin Folder </p></div>";
            $results = $this->processLocalFeed($dashbord);
        }

        $outputLog = "" ;
        $errorLog = "";
        echo "<div class='notice notice-success'> " ;
        printf(
            '<p>Processed %d feeds.</p>',
            $results->get_feeds_processed()
        );

        printf(
            '<p>Inserted %d jobs.</p>',
            $results->get_jobs_inserted()
        );
        printf(
            '<p>Duplicated %d jobs.</p></div>',
            $results->get_jobs_skipped()
        );

            foreach ($results->get_errors() as $err) {

                if(!empty($err)){
                    $errorLog .= "<div class='notice notice-error'>";
                    foreach($err as $message)
                    {
                        $errorLog .= " <p>{$message} </p>" ;
                    }
                    $errorLog .= " </div>" ;

                }

            }



        foreach($results->get_messages() as $message){
            $outputLog .= "<p> {$message} </p>";
        }


        if($results->get_errors() !=null){


            echo "{$errorLog}";

        }

        echo "<div class='notice notice-success'>{$outputLog} </div>";
    }

    private function processApiFeed(array $config, RJF_Results $resultLog): RJF_Results
    {
        $manager = new RJF_Feed_Manager(
            new RJF_Data_Handler(),
            new Job_Inserter(),
            $resultLog,
            [
            'type' => 'api',
            'provider' => $config['provider'],
            'endpoint' => $config['url'],
            ]
        );

        return $manager->process_feed();
    }

    private function processLocalFeed(RJF_Results $resultLog): RJF_Results
    {
        $manager = new RJF_Feed_Manager(
            new RJF_Data_Handler(),
                new Job_Inserter(),
                $resultLog,
                ['type' => 'local']
        );
        return $manager->process_feed();
    }

    private function render_form( array $settings){

        $feed_url = $settings['feed_url'] ?? '';
        $checked  = $settings['feed_ck_folder'];
        $template = locate_template('rjf/templates');
        $testFeeds = [
            'jobs.xml' => [
                'provider' => 'Default',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/jobs.xml',
            ],
            'malformed.xml' => [
                'provider' => 'Default',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/jobs-testdata-1-malformed.xml',
            ],
            'job-testdata-1.xml' => [
                'provider' => 'Default',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/job-testdata-1.xml',
            ],
            'job-testdata-1-semi.xml' => [
                'provider' => 'Lekka Media',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/job-testdata-1-semi.xml',
            ],
            'job-testdata-1.json' => [
                'provider' => 'Default',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/job-testdata-1.json',
            ],
            'job-random.json' => [
                'provider' => 'Default',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/job-random.json',
            ],
            'job-meaningful-10.json' => [
                'provider' => 'Default',
                'url'      => 'https://www.lekka-media.co.uk/job_roles/job-meaningful-10.json',
            ],
        ];
        if(!$template){

            $template = plugin_dir_path(__DIR__) . 'templates/admin-settings.php';
        }
        ob_start();
        include $template ;
        return ob_get_clean();

    }
}
