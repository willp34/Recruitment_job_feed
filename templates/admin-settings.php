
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

        <?php foreach ($testFeeds as $id => $feed) : ?>
        <p>
            <label>
            <input
            type="checkbox"
            name="feed_jobs[<?php echo esc_attr($id); ?>][selected]"
            value="1"
            />
            <?php echo esc_html($id); ?>
            <small>(<?php echo esc_html($feed['provider']); ?>)</small>

            <input
            type="hidden"
            name="feed_jobs[<?php echo esc_attr($id); ?>][provider]"
            value="<?php echo esc_attr($feed['provider']); ?>"
            />

            <input
            type="hidden"
            name="feed_jobs[<?php echo esc_attr($id); ?>][url]"
            value="<?php echo esc_url($feed['url']); ?>"
            />
            </label>
        </p>
        <?php endforeach; ?>

        <p>
            <label >
                <input type="checkbox"
                name="feed_ck_folder"
                value="1"
                <?php checked($checked, '1'); ?>
                />
                Files are stored in plugin folder
            </label>
        </p>

        <button type="submit" name="save_feed">Save</button>
        <button type="submit" name="test_feed">Test Feed</button>
    </form>
</div>
