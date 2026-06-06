<?php
/**
* Plugin Name: Jobs XML Feed Display
* Description: Displays jobs from an external XML feed using a shortcode.
* Version: 1.0
* Author: William Pritchard
*/
//Will never find xml file in plug-in folder

if (!defined('ABSPATH')) exit;

add_action('init', 'jxf_register_jobs_cpt');

function jxf_register_jobs_cpt() {
    register_post_type('job', [
        'labels' => [
            'name' => 'Jobs',
            'singular_name' => 'Job'
        ],
        'public' => true,
        'has_archive' => true,
        'rewrite' => ['slug' => 'jobs'],
        'supports' => ['title', 'editor'],
    ]);
}

// Register shortcode
add_shortcode('jobs_feed', 'jxf_display_jobs');

function jxf_display_jobs($atts) {
    $atts = shortcode_atts([ 'url' => '' ], $atts);
    if (empty($atts['url'])) {
        return '<p>No XML feed URL provided.</p>';

    }

    if (filter_var($atts['url'], FILTER_VALIDATE_URL)) {
        // Remote XML
        $response = wp_remote_get($atts['url']);

        if (is_wp_error($response)) {
            return '<p>Failed to fetch jobs.</p>';
        }

        $body = wp_remote_retrieve_body($response);

    } else {
        // Local XML
        $xml_file = plugin_dir_path(__FILE__) . $atts['url'];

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
        return '<p>Invalid XML format.</p>';

    }
    $output = '<div class="jobs-feed">';
    foreach ($xml->channel->item as $job) {
        $vacancy = $job->content->Vacancy;
        $title = esc_html((string)$vacancy->Title);
        $company = esc_html((string)$vacancy->Company);
        $location = esc_html((string)$vacancy->Location);
        $link = esc_url((string)$vacancy->Url);
        $description = (string)$vacancy->Description;
        // insert into post job
        wp_insert_post([
            'post_type' => 'job',
            'post_title' => $title,
            'post_content' => $description,
            'post_status' => 'publish',
            'meta_input' => [
                'company' => $company,
                'location' => $location,
            ]
        ]);

        $output .= " <div class='job-item'>
        <h3><a href='{$link}' target='_blank'>{$title}</a></h3>
        <p><strong>{$company}</strong> - {$location}</p>
        </div> ";

    }
    $output .= '</div>';
    return $output;

}
