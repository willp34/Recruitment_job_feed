<?php
/**
* Plugin Name: Jobs XML Feed Display
* Description: Displays jobs from an external XML feed using a shortcode.
* Version: 1.0
* Author: William Pritchard
*/
//Will never find xml file in plug-in folder

if (!defined('ABSPATH')) exit;
// Register shortcode
add_shortcode('jobs_feed', 'jxf_display_jobs');

function jxf_display_jobs($atts) {
    $atts = shortcode_atts([ 'url' => '' ], $atts);
    if (empty($atts['url'])) {
        return '<p>No XML feed URL provided.</p>';

    }
    $xml_file = plugin_dir_path(__FILE__) . 'jobs.xml';

    if (!file_exists($xml_file)) {
        return '<p>XML file not found in plugin folder.</p>';
    }

    $body = file_get_contents($xml_file);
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
        $output .= " <div class='job-item'>
        <h3><a href='{$link}' target='_blank'>{$title}</a></h3>
        <p><strong>{$company}</strong> - {$location}</p>
        </div> ";

    }
    $output .= '</div>';
    return $output;

}
