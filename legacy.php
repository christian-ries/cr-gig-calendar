<?php
namespace CRGigCalendar;
if (!defined('ABSPATH')) exit;
// Compatibility renderer for MF Gig Calendar by Matthew Fries (GPL v2 or later).
function legacy_request($key) {
 return isset($_GET[$key]) && is_string($_GET[$key]) ? sanitize_text_field(wp_unslash($_GET[$key])) : '';
}
function legacy_date($value, $today) {
 if ($value === 'today') return $today;
 if (preg_match('/^\d{2}-\d{2}$/D',$value)) $value=substr($today,0,4).'-'.$value;
 return date_valid($value) ? $value : '';
}
function legacy_date_html($start,$end) {
 $out='';
 foreach (($end && $end!=='0000-00-00' && $end!==$start) ? ['start-date'=>$start,'end-date'=>$end] : ['end-date'=>$start] as $class=>$date) {
  if (!date_valid($date)) continue;
  $stamp=(new \DateTimeImmutable($date,wp_timezone()))->getTimestamp();
  $out.='<div class="'.$class.'">';
  foreach (['weekday'=>'D','day'=>'d','month'=>'M','year'=>'Y'] as $c=>$format) $out.='<div class="'.$c.'">'.esc_html(wp_date($format,$stamp)).'</div>';
  $out.='</div>';
 }
 return $out;
}
// Preserve existing block markup; format plain editor lines like WordPress paragraphs.
function legacy_venue_html($value) {
 $html=wp_kses_post((string)$value);
 if (trim($html)==='') return '';
 if (!preg_match('~<(?:p|div|ul|ol|table|blockquote|h[1-6])\b~i',$html)) return wp_kses_post(wpautop($html));
 return $html;
}
function legacy_shortcode($atts=[], $content=null, $tag='crgigcal_legacy') {
 global $wpdb;
 if (!exists(table())) return '';
 $test=$tag==='crgigcal_legacy';
 $settings=(array)get_option('mfgigcal_settings',[]); // read only; never change legacy settings.
 $atts=is_array($atts)?$atts:[];
 $year=legacy_request($test?'crgigcal_ytd':'ytd');
 if (!preg_match('/^[1-9]\d{3}$/D',$year)) $year='';
 $request_id=absint(legacy_request($test?'crgigcal_event_id':'event_id'));
 $a=shortcode_atts(['id'=>$request_id,'date'=>'','range'=>'','offset'=>'0','limit'=>'18576385629384657','days'=>'','rss'=>'','sort'=>$settings['sort_order']??'ASC','title'=>'false','link'=>!isset($settings['event_links']),'details'=>!isset($settings['event_details'])],$atts,'mfgigcal');
 $today=current_time('Y-m-d'); $current=(int)substr($today,0,4); $id=absint($a['id']);
 $end="COALESCE(NULLIF(end_date,'0000-00-00'),start_date)";
 $valid=true;
 $condition='upcoming'; $args=[$today];
 if ($year && !$atts) {
  $condition=(int)$year===$current?'current_archive':'range';
  $args=[$year.'-01-01',(int)$year===$current?$today:$year.'-12-31'];
 } elseif ($id) { $condition='id'; $args=[$id]; }
 elseif ($a['date']!=='') { $d=legacy_date($a['date'],$today); $valid=$d!==''; $condition='range'; $args=[$d,$d]; }
 elseif ($a['range']!=='') { $parts=explode(':',$a['range'],2); $s=legacy_date($parts[0],$today); $e=legacy_date($parts[1]??'',$today); $valid=$s!==''&&$e!==''&&$s<=$e; $condition='range'; $args=[$s,$e]; }
 elseif ($a['days']!=='') { $days=min(365000,max(1,(int)$a['days'])); $e=(new \DateTimeImmutable($today,wp_timezone()))->modify('+'.($days-1).' days')->format('Y-m-d'); $condition='range'; $args=[$today,$e]; }
 $t=table(); $desc=strtoupper($a['sort'])==='DESC';
 $limit=max(0,(int)$a['limit']); $offset=max(0,(int)$a['offset']);
 $rows=[];
 if ($valid) {
  switch ($condition) {
   case 'id':
    $rows=$desc
     ? $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE id = %d ORDER BY start_date DESC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$limit,$offset))
     : $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE id = %d ORDER BY start_date ASC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$limit,$offset));
    break;
   case 'range':
    $rows=$desc
     ? $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s AND start_date <= %s ORDER BY start_date DESC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$args[1],$limit,$offset))
     : $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s AND start_date <= %s ORDER BY start_date ASC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$args[1],$limit,$offset));
    break;
   case 'current_archive':
    $rows=$desc
     ? $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s AND COALESCE(NULLIF(end_date,'0000-00-00'),start_date) < %s ORDER BY start_date DESC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$args[1],$limit,$offset))
     : $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s AND COALESCE(NULLIF(end_date,'0000-00-00'),start_date) < %s ORDER BY start_date ASC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$args[1],$limit,$offset));
    break;
   case 'upcoming':
    $rows=$desc
     ? $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s ORDER BY start_date DESC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$limit,$offset))
     : $wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s ORDER BY start_date ASC,id ASC LIMIT %d OFFSET %d",$t,$args[0],$limit,$offset));
    break;
  }
 }
 $base=get_permalink() ?: home_url('/');
 $linkbase=(!$test && get_option('permalink_structure') && !empty($settings['calendar_url']))?preg_replace('/\s+/', '', $settings['calendar_url']):$base;
 $idkey=$test?'crgigcal_event_id':'event_id'; $yearkey=$test?'crgigcal_ytd':'ytd';
 $out='';
 if (!$atts) {
  $heading=$year?:($request_id?(($settings['event_title']??'')?:__('Event Information','cr-gig-calendar')):(($settings['upcoming_title']??'')?:__('Upcoming Events','cr-gig-calendar')));
  $out.='<h2 id="cal_title">'.esc_html($heading).'</h2><div id="cal_nav">';
  $up=esc_html__('Upcoming','cr-gig-calendar');
  $out.=($year||$request_id)?'<a href="'.esc_url($base).'">'.$up.'</a>':'<strong>'.$up.'</strong>';
  $out.=' | '.esc_html__('Archive','cr-gig-calendar').': ';
  $first=(int)$wpdb->get_var($wpdb->prepare("SELECT MIN(YEAR(start_date)) FROM %i WHERE start_date >= '1000-01-01'",$t));
  $first=$first?:$current; $limit=(int)($settings['archive_limit']??0); if($limit>0) $first=max($first,$current-$limit+1);
  for($y=$current;$y>=$first;$y--) $out.=((string)$y===$year?'<strong>'.$y.'</strong>':'<a href="'.esc_url(add_query_arg($yearkey,$y,$base)).'">'.$y.'</a>').' ';
  $out.='</div>';
 }
 if (!empty(rss_settings()['rss_link']) && (!$atts || filter_var($a['rss'],FILTER_VALIDATE_BOOLEAN))) $out.=rss_link(true);
 if (!$rows && !$atts && !$request_id && ($settings['no-events']??'archive')!=='text') $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s AND start_date <= %s ORDER BY start_date ASC,id ASC",$t,$current.'-01-01',$current.'-12-31'));
 if (!$rows) return $out.'<p>'.wp_kses_post($settings['message']??'').'</p>'; 
 $out.='<ul id="cal" class="mfgigcal '.($request_id?'mfgigcal_single':'mfgigcal_list').'">';
 foreach($rows as $r) {
  $out.='<li class="event"><div class="date">'.legacy_date_html($r->start_date,$r->end_date).'</div><div class="info_block"><h3>';
  $title=esc_html($r->title);
  $out.=(!$id && filter_var($a['link'],FILTER_VALIDATE_BOOLEAN))?'<a href="'.esc_url(add_query_arg($idkey,$r->id,$linkbase)).'">'.$title.'</a>':$title;
  $out.='</h3>';
  $out.='<span class="time">'.esc_html($r->time??'').'</span>'."\n";
  $out.='<span class="location">'.legacy_venue_html($r->venue??'').'</span>'."\n";
  if ($id||filter_var($a['details'],FILTER_VALIDATE_BOOLEAN)) $out.='<span class="details">'.wp_kses_post(wpautop($r->details??'')).'</span>';
  $out.='</div></li>';
 }
 return $out.'</ul>'; 
}
add_action('init',function(){
 add_shortcode('crgigcal_legacy',__NAMESPACE__.'\\legacy_shortcode');
 if (!shortcode_exists('mfgigcal') && !function_exists('mfgigcal_func')) add_shortcode('mfgigcal',__NAMESPACE__.'\\legacy_shortcode');
},99);
add_action('wp_enqueue_scripts',function(){
 if (function_exists('mfgigcal_load_stylesheet')) return;
 wp_enqueue_style('crgigcal-legacy',plugins_url('css/mf_gig_calendar.css',__FILE__),[],'0.2.4');
});
