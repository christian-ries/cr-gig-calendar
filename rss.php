<?php
namespace CRGigCalendar;
if (!defined('ABSPATH')) exit;
function rss_settings() {
    $old=(array)get_option('mfgigcal_settings',[]);
    return wp_parse_args((array)get_option('crgigcal_settings',[]),['rss_link'=>!empty($old['rss'])?1:0,'rss_details'=>!empty($old['rss_details'])?1:0,'rss_date_format'=>'iso']);
}
function rss_url($legacy=false) { return add_query_arg('feed',$legacy?'mfgigcal':'crgigcal',home_url('/')); }
function rss_link($legacy=false) { return '<a class="rss-link" href="'.esc_url(rss_url($legacy)).'">RSS</a>'; }
function rss_event_date($row,$format) {
    $pattern=['mdy'=>'M j, Y','dmy'=>'d-m-Y','iso'=>'Y-m-d'][$format]??'Y-m-d';
    $date=static function($v) use ($pattern) { return wp_date($pattern,(new \DateTimeImmutable($v,wp_timezone()))->getTimestamp()); };
    return $date($row->start_date).(date_valid((string)$row->end_date)&&$row->end_date!==$row->start_date?' – '.$date($row->end_date):'');
}
function rss_xml($value) { return htmlspecialchars(wp_check_invalid_utf8((string)$value),ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function rss_feed() {
    global $wpdb;
    $legacy=get_query_var('feed')==='mfgigcal';
    $old=(array)get_option('mfgigcal_settings',[]);
    $old_url=preg_replace('/\s+/','',(string)($old['calendar_url']??''));
    $base=calendar_page_url() ?: $old_url;
    if (!$base) { status_header(404); exit; }
    $settings=rss_settings(); $t=table();
    $rows=exists($t)?$wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s ORDER BY start_date ASC,id ASC",$t,current_time('Y-m-d'))):[];
    header('Content-Type: application/rss+xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    echo '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:mfgigcal="http://wordpress.org/extend/plugins/mf-gig-calendar/"><channel>';
    echo '<title>'.rss_xml(get_bloginfo('name').' – '.__('Events','cr-gig-calendar')).'</title><link>'.rss_xml($base).'</link><description>'.rss_xml(__('Upcoming events','cr-gig-calendar')).'</description><atom:link href="'.rss_xml(rss_url($legacy)).'" rel="self" type="application/rss+xml" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rss_xml escapes XML text and attributes including existing HTML entities.
    foreach($rows as $row) {
        if (!date_valid($row->start_date)) continue;
        $link=add_query_arg('event_id',$row->id,$base);
        $guid=$old_url?add_query_arg('event_id',$row->id,$old_url):$link;
        $date=rss_event_date($row,$settings['rss_date_format']);
        $venue=wp_kses_post($row->venue??''); $details=wp_kses_post($row->details??'');
        $description='<p>'.esc_html($date.' '.($row->time??'')).'</p>'.$venue.(!empty($settings['rss_details'])?$details:'');
        echo '<item><title>'.rss_xml($row->title).'</title><link>'.rss_xml($link).'</link><guid isPermaLink="false">'.rss_xml($guid).'</guid>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rss_xml escapes XML text and attributes including existing HTML entities.
        $stamp=strtotime($row->pub_date.' UTC'); if ($stamp!==false) echo '<pubDate>'.rss_xml(gmdate('D, d M Y H:i:s +0000',$stamp)).'</pubDate>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rss_xml escapes XML text and attributes including existing HTML entities.
        echo '<description>'.rss_xml($description).'</description><mfgigcal:event-date>'.rss_xml($date).'</mfgigcal:event-date><mfgigcal:event-time>'.rss_xml($row->time??'').'</mfgigcal:event-time><mfgigcal:location>'.rss_xml($venue).'</mfgigcal:location><mfgigcal:content>'.rss_xml(!empty($settings['rss_details'])?$details:'').'</mfgigcal:content></item>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rss_xml escapes XML text and attributes including existing HTML entities.
    }
    echo '</channel></rss>'; exit;
}
add_action('init',function(){
    add_feed('crgigcal',__NAMESPACE__.'\\rss_feed');
    if (!function_exists('create_my_customfeed')) add_feed('mfgigcal',__NAMESPACE__.'\\rss_feed');
    add_rewrite_rule('^mfgigcal\.xml$','index.php?feed=mfgigcal','top');
},99);
add_action('init',function(){
    if (get_option('crgigcal_rss_rewrite_version')!=='1') { flush_rewrite_rules(false); update_option('crgigcal_rss_rewrite_version','1',false); }
},100);
