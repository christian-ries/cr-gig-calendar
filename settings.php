<?php
namespace CRGigCalendar;
if (!defined('ABSPATH')) exit;

function calendar_pages() {
    static $pages = null;
    if ($pages !== null) return $pages;
    $pages = [];
    foreach (get_pages(['post_status'=>'publish','sort_column'=>'post_title,ID']) as $page) {
        if (has_shortcode($page->post_content,'crgigcal_list') && !post_password_required($page) && $page->post_password === '') $pages[$page->ID] = $page;
    }
    return $pages;
}
function calendar_page_id() {
    $pages = calendar_pages();
    if (count($pages) === 1) return (int) array_key_first($pages);
    $settings = (array) get_option('crgigcal_settings', []);
    $id = absint($settings['calendar_page'] ?? 0);
    return isset($pages[$id]) ? $id : 0;
}
function calendar_page_url() {
    $id = calendar_page_id();
    return $id ? (string) get_permalink($id) : '';
}
add_action('admin_menu', function() {
    add_submenu_page('crgigcal', __('Events','cr-gig-calendar'), __('Events','cr-gig-calendar'), 'edit_others_posts', 'crgigcal', __NAMESPACE__.'\\page');
    add_submenu_page('crgigcal', __('Settings','cr-gig-calendar'), __('Settings','cr-gig-calendar'), 'manage_options', 'crgigcal-settings', __NAMESPACE__.'\\settings_page');
});
add_action('admin_init', function() {
    register_setting('crgigcal_settings_group','crgigcal_settings', ['type'=>'array','sanitize_callback'=>__NAMESPACE__.'\\sanitize_settings']);
});
function sanitize_settings($input) {
    $settings = (array) get_option('crgigcal_settings', []);
    $id = absint(is_array($input) ? ($input['calendar_page'] ?? 0) : 0);
    $settings['calendar_page'] = isset(calendar_pages()[$id]) ? $id : 0;
    $input = is_array($input) ? $input : [];
    $settings['default_view'] = ($input['default_view'] ?? '') === 'table' ? 'table' : 'text';
    foreach (['text','table','archive','statistics','search'] as $view) $settings['enable_'.$view] = !empty($input['enable_'.$view]) ? 1 : 0;
    if (!$settings['enable_text'] && !$settings['enable_table']) {
        add_settings_error('crgigcal_settings','crgigcal_views',__('At least one of Text view and Table view must remain enabled.','cr-gig-calendar'));
        return (array) get_option('crgigcal_settings', []);
    }
    if (!$settings['enable_'.$settings['default_view']]) $settings['default_view'] = $settings['enable_text'] ? 'text' : 'table';
    foreach (['show_publication_date','show_event_id'] as $key) $settings[$key] = !empty($input[$key]) ? 1 : 0;
    $sy = absint($input['statistics_start_year'] ?? 0);
    $settings['statistics_start_year'] =
        ($sy >= 1000 && $sy <= 9999) ? $sy : 0;
    $settings['statistics_organiser'] =
        sanitize_text_field($input['statistics_organiser'] ?? '');
    $settings['copyright_notice'] = sanitize_text_field($input['copyright_notice'] ?? '');
    foreach (['rss_link','rss_details'] as $key) $settings[$key] = !empty($input[$key]) ? 1 : 0;
    $settings['rss_date_format'] = in_array($input['rss_date_format'] ?? '', ['iso','mdy','dmy'], true) ? $input['rss_date_format'] : 'iso';
    return $settings;
}
function general_settings() {
    return wp_parse_args((array) get_option('crgigcal_settings', []), ['default_view'=>'text','enable_text'=>1,'enable_table'=>1,'enable_archive'=>1,'enable_search'=>1,'enable_statistics'=>0,'statistics_start_year'=>0,'statistics_organiser'=>'','show_publication_date'=>1,'show_event_id'=>1,'copyright_notice'=>'']);
}
function settings_page() {
    if (!current_user_can('manage_options')) return;
    $pages = calendar_pages();
    $id = calendar_page_id();
    echo '<div class="wrap"><h1>'.esc_html__('CR Gig Calendar settings','cr-gig-calendar').'</h1>';
    settings_errors();
    echo '<form method="post" action="options.php">';
    settings_fields('crgigcal_settings_group');
    echo '<h2>'.esc_html__('Calendar page','cr-gig-calendar').'</h2>';
    if (!$pages) {
        echo '<p>'.esc_html__('Create and publish a public WordPress page containing the following shortcode:','cr-gig-calendar').' <code>[crgigcal_list]</code></p>';
    } elseif (count($pages) === 1) {
        echo '<p>'.esc_html__('Automatically detected:','cr-gig-calendar').' <a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></p>';
    } else {
        echo '<p>'.esc_html__('Multiple calendar pages detected. Select the primary calendar page for external links and widgets.','cr-gig-calendar').'</p>';
        echo '<label for="crgigcal-calendar-page">'.esc_html__('Primary calendar page','cr-gig-calendar').'</label> <select id="crgigcal-calendar-page" name="crgigcal_settings[calendar_page]"><option value="0">'.esc_html__('Select a page','cr-gig-calendar').'</option>';
        foreach ($pages as $page) echo '<option value="'.esc_attr($page->ID).'" '.selected($id,$page->ID,false).'>'.esc_html($page->post_title.' (#'.$page->ID.')').'</option>';
        echo '</select>';
    }
    echo '<p class="description">'.esc_html__('Existing legacy calendar URLs take precedence. No page content is modified.','cr-gig-calendar').'</p>';
    $settings = general_settings();
    echo '<h2>'.esc_html__('General settings','cr-gig-calendar').'</h2><table class="form-table"><tr><th scope="row" class="crg-settings-label"><label for="crg-default-view">'.esc_html__('Default calendar view','cr-gig-calendar').'</label></th><td><select id="crg-default-view" name="crgigcal_settings[default_view]">';
    foreach (['text'=>__('Text view','cr-gig-calendar'),'table'=>__('Table view','cr-gig-calendar')] as $value=>$label) echo '<option value="'.esc_attr($value).'" '.selected($settings['default_view'],$value,false).'>'.esc_html($label).'</option>';
    echo '</select></td></tr><tr><th scope="row" class="crg-settings-label">'.esc_html__('Calendar navigation','cr-gig-calendar').'</th><td><fieldset>';
    foreach (['text'=>__('Text view','cr-gig-calendar'),'table'=>__('Table view','cr-gig-calendar'),'archive'=>__('Archives','cr-gig-calendar'),'statistics'=>__('Event statistics','cr-gig-calendar'),'search'=>__('Search events','cr-gig-calendar')] as $view=>$label) {
        $key='enable_'.$view;
        echo '<label><input type="checkbox" name="crgigcal_settings['.esc_attr($key).']" value="1" '.checked($settings[$key],1,false).'> '.esc_html($label).'</label><br>';
    }
    echo '<p class="description">'.esc_html__('At least one of Text view and Table view must remain enabled.','cr-gig-calendar').'</p></fieldset></td></tr></table>';
    echo '<h2>'.esc_html__('Statistics settings','cr-gig-calendar').'</h2>';
    echo '<table class="form-table"><tr><th scope="row"><label for="crg-stats-year">'
        .esc_html__('Statistics starting year','cr-gig-calendar')
        .'</label></th><td><input type="number" min="1000" max="9999" '
        .'id="crg-stats-year" name="crgigcal_settings[statistics_start_year]" value="'
        .esc_attr($settings['statistics_start_year'] ?: '').'">'
        .'<p class="description">'
        .esc_html__('Leave empty to include all recorded events.','cr-gig-calendar')
        .'</p></td></tr>';
    echo '<tr><th scope="row"><label for="crg-stats-organiser">'
        .esc_html__('Organisation name','cr-gig-calendar')
        .'</label></th><td><input type="text" class="regular-text" '
        .'id="crg-stats-organiser" name="crgigcal_settings[statistics_organiser]" value="'
        .esc_attr($settings['statistics_organiser']).'"></td></tr></table>';
    echo '<h2>'.esc_html__('Event footer information','cr-gig-calendar').'</h2><table class="form-table">';
    foreach (['show_publication_date'=>__('Display publication date','cr-gig-calendar'),'show_event_id'=>__('Display event ID','cr-gig-calendar')] as $key=>$label) echo '<tr><th scope="row" class="crg-settings-label"><label for="crg-'.esc_attr($key).'">'.esc_html($label).'</label></th><td><input type="checkbox" id="crg-'.esc_attr($key).'" name="crgigcal_settings['.esc_attr($key).']" value="1" '.checked($settings[$key],1,false).'></td></tr>';
    echo '<tr><th scope="row" class="crg-settings-label"><label for="crg-copyright">'.esc_html__('Copyright notice','cr-gig-calendar').'</label></th><td><input type="text" class="regular-text" id="crg-copyright" name="crgigcal_settings[copyright_notice]" value="'.esc_attr($settings['copyright_notice']).'"></td></tr></table>';
    $rss = rss_settings();
    echo '<h2>'.esc_html__('RSS feed','cr-gig-calendar').'</h2><table class="form-table">';
    foreach (['rss_link'=>__('Display RSS feed link','cr-gig-calendar'),'rss_details'=>__('Include full event details','cr-gig-calendar')] as $key=>$label) echo '<tr><th scope="row" class="crg-settings-label"><label for="crg-'.esc_attr($key).'">'.esc_html($label).'</label></th><td><input type="checkbox" id="crg-'.esc_attr($key).'" name="crgigcal_settings['.esc_attr($key).']" value="1" '.checked($rss[$key],1,false).'></td></tr>';
    echo '<tr><th scope="row" class="crg-settings-label"><label for="crg-rss-format">'.esc_html__('Event date format in feed','cr-gig-calendar').'</label></th><td><select id="crg-rss-format" name="crgigcal_settings[rss_date_format]">';
    foreach (['iso'=>'2026-12-08','dmy'=>'08-12-2026','mdy'=>'Dec 8, 2026'] as $value=>$label) echo '<option value="'.esc_attr($value).'" '.selected($rss['rss_date_format'],$value,false).'>'.esc_html($label).'</option>';
    echo '</select></td></tr></table><p><a href="'.esc_url(rss_url()).'">'.esc_html__('Open RSS feed','cr-gig-calendar').'</a></p>';
    submit_button();
    echo '</form></div>';
}
