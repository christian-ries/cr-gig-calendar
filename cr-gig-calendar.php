<?php
/**
 * Plugin Name: CR Gig Calendar
 * Description: A lightweight independent calendar for musicians, bands, venues and concert organisers, with migration from MF Gig Calendar.
 * Version: 0.4.3
 * Author: Christian Ries
 * Author URI: https://sounds.lu/cries/
 * License: GPL-2.0-or-later
 * Requires at least: 6.2
 * Requires PHP: 8.3
 * Domain Path: /languages
 * Text Domain: cr-gig-calendar
 */
namespace CRGigCalendar;
if (!defined('ABSPATH')) exit;
add_action('init', function() { load_plugin_textdomain('cr-gig-calendar', false, dirname(plugin_basename(__FILE__)).'/languages'); });
function table() { global $wpdb; return $wpdb->prefix.'crgigcal'; }
function exists($name) { global $wpdb; return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($name))) === $name; }
function activate() {
 // Setup is deliberately deferred until an administrator confirms it.
}
register_activation_hook(__FILE__,__NAMESPACE__.'\\activate');
function setup_page() {
 global $wpdb; $old=$wpdb->prefix.'mfgigcal';
 if (!current_user_can('manage_options')) { echo '<p>'.esc_html__('An administrator must initialise the calendar.','cr-gig-calendar').'</p>'; return; }
 $has=exists($old);
 echo '<h2>'.esc_html__('Calendar setup','cr-gig-calendar').'</h2><p>'.esc_html__('The original MF Gig Calendar table will remain untouched.','cr-gig-calendar').'</p>';
 echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="crgigcal_setup">';
 wp_nonce_field('crgigcal_setup');
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
 if ($has) { $count=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i",$old)); echo '<p><button class="button button-primary" name="mode" value="import">'.esc_html(sprintf(__('Import existing MF Gig Calendar events (%d)','cr-gig-calendar'),$count)).'</button></p>'; }
 echo '<p><button class="button" name="mode" value="empty">'.esc_html__('Start with an empty calendar','cr-gig-calendar').'</button></p></form>';
}
add_action('admin_notices',function(){ if(current_user_can('manage_options')&&!exists(table())&&sanitize_key(wp_unslash($_GET['page']??''))!=='crgigcal') echo '<div class="notice notice-info"><p><a href="'.esc_url(url()).'">'.esc_html__('CR Gig Calendar: complete calendar setup','cr-gig-calendar').'</a></p></div>'; });
add_action('admin_post_crgigcal_setup',function(){
 if (!current_user_can('manage_options')||sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']??''))!=='POST') wp_die(esc_html__('Access denied.','cr-gig-calendar'), '', array('response'=>403));
 check_admin_referer('crgigcal_setup'); global $wpdb; $t=table(); $old=$wpdb->prefix.'mfgigcal'; $mode=sanitize_key(wp_unslash($_POST['mode']??''));
 if (!in_array($mode,array('import','empty'),true)) wp_die(esc_html__('Invalid setup choice.','cr-gig-calendar'));
 if (exists($t)) wp_die(esc_html__('Calendar already exists. No data changed.','cr-gig-calendar'));
 if ($mode==='import'&&!exists($old)) wp_die(esc_html__('Original table missing.','cr-gig-calendar'));
 $charset=$wpdb->get_charset_collate();
 $tmp=$t.'_setup_'.substr(wp_generate_password(12,false,false),0,12);
 // Charset and collation are supplied by WordPress, not request data.
 // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
 $sql=$wpdb->prepare("CREATE TABLE %i (id int NOT NULL AUTO_INCREMENT, pub_date datetime NOT NULL, start_date date NOT NULL, end_date date DEFAULT NULL, time text, title text NOT NULL, venue text, details text, PRIMARY KEY (id)) ENGINE=InnoDB $charset",$tmp);
 // The statement above is prepared; schema creation cannot use a cached result.
 // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
 if ($wpdb->query($sql)===false) wp_die(esc_html__('Calendar table creation failed.','cr-gig-calendar'));
 $count=0;
 if ($mode==='import') {
  $result=$wpdb->query($wpdb->prepare("INSERT INTO %i (id,pub_date,start_date,end_date,time,title,venue,details) SELECT id,pub_date,start_date,end_date,time,title,location,details FROM %i",$tmp,$old));
  $count=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i",$old));
  $actual=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i",$tmp));
  $diff=$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i o LEFT JOIN %i n ON o.id=n.id WHERE n.id IS NULL OR NOT(o.pub_date <=> n.pub_date) OR NOT(o.start_date <=> n.start_date) OR NOT(o.end_date <=> n.end_date) OR NOT(BINARY o.time <=> BINARY n.time) OR NOT(BINARY o.title <=> BINARY n.title) OR NOT(BINARY o.location <=> BINARY n.venue) OR NOT(BINARY o.details <=> BINARY n.details)",$old,$tmp));
  if ($result===false || $count===null || $actual===null || $diff===null || (int)$count!==(int)$actual || (int)$diff!==0) { $wpdb->query($wpdb->prepare("DROP TABLE %i",$tmp)); wp_die(esc_html__('Migration verification failed. Original table remains untouched.','cr-gig-calendar')); }
 }
 // Atomic publication: RENAME fails if another setup has already created the destination.
 if ($wpdb->query($wpdb->prepare("RENAME TABLE %i TO %i",$tmp,$t))===false) { $wpdb->query($wpdb->prepare("DROP TABLE %i",$tmp)); wp_die(esc_html__('Setup failed. Existing calendar data remains untouched.','cr-gig-calendar')); }
 update_option('crgigcal_migration_count',(int)$count,false);
 wp_safe_redirect(url(array('setup_done'=>1))); exit;
});
function allowed() { if (!current_user_can('edit_others_posts')) wp_die(esc_html__('Access denied.','cr-gig-calendar'),'',array('response'=>403)); }
function url($args=array()) { return add_query_arg(array_merge(array('page'=>'crgigcal'),$args),admin_url('admin.php')); }
function venue_parts($html) {
 $html=preg_replace('~<br\s*/?>|</(?:p|div)>~i',"\n",(string)$html);
 $lines=preg_split('/\R/u',html_entity_decode(wp_strip_all_tags($html),ENT_QUOTES|ENT_HTML5,'UTF-8'));
 $lines=array_values(array_filter(array_map('trim',$lines),function($v){return $v!=='';}));
 $last=end($lines); $town=''; if (preg_match('/^(?:[A-Z]{1,3}[- ]\s*)?\d{3,6}\s+(.+)$/u',(string)$last,$m)) $town=$m[1];
 return array($lines[0]??'', $town);
}
add_action('admin_menu',function(){add_menu_page(__('CR Gig Calendar','cr-gig-calendar'),__('CR Gig Calendar','cr-gig-calendar'),'edit_others_posts','crgigcal',__NAMESPACE__.'\\page','dashicons-calendar-alt');});
// Only load administration assets on calendar and widget screens.
add_action('admin_enqueue_scripts', function($hook) {
 if (in_array($hook, array('toplevel_page_crgigcal', get_plugin_page_hookname('crgigcal-settings', 'crgigcal'), 'widgets.php'), true)) {
  wp_enqueue_style('crgigcal-admin', plugins_url('css/admin.css', __FILE__), array(), '0.3.2');
 }
 if ($hook === 'toplevel_page_crgigcal') {
  wp_enqueue_script('crgigcal-admin', plugins_url('js/admin.js', __FILE__), array(), '0.3.2', true);
 }
});
add_action('customize_controls_enqueue_scripts', function() {
 wp_enqueue_style('crgigcal-admin', plugins_url('css/admin.css', __FILE__), array(), '0.3.2');
});
function date_valid($v) { $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$v); return $d && $d->format('Y-m-d')===$v; }
add_action('admin_post_crgigcal_save',function(){
 allowed(); if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']??''))!=='POST'||!exists(table())) wp_die(esc_html__('Invalid request.','cr-gig-calendar')); check_admin_referer('crgigcal_save'); global $wpdb; $t=table();
 $id=absint($_POST['id']??0); $p=wp_unslash($_POST); $start=sanitize_text_field($p['start_date']??''); $end=sanitize_text_field($p['end_date']??''); $title=sanitize_text_field($p['title']??'');
 if (!date_valid($start)||($end!==''&&(!date_valid($end)||$end<$start))||$title==='') wp_die(esc_html__('Invalid title or dates. Return to the editor and correct them.','cr-gig-calendar'));
 $data=array('start_date'=>$start,'end_date'=>$end?:null,'title'=>$title,'time'=>sanitize_text_field($p['time']??''),'venue'=>wp_kses_post($p['venue']??''),'details'=>wp_kses_post($p['details']??''));
 if ($id) { if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM %i WHERE id=%d",$t,$id))) wp_die(esc_html__('Event not found.','cr-gig-calendar')); $r=$wpdb->update($t,$data,array('id'=>$id)); }
 else { $data['pub_date']=current_time('mysql'); $r=$wpdb->insert($t,$data); $id=$wpdb->insert_id; }
 if ($r===false) wp_die(esc_html__('Save failed.','cr-gig-calendar'));
 wp_safe_redirect(url(isset($_POST['stay'])?array('edit'=>$id,'saved'=>1):array('saved'=>1))); exit;
});
add_action('admin_post_crgigcal_delete',function(){allowed(); if (sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']??''))!=='POST'||!exists(table())) wp_die(esc_html__('Invalid request.','cr-gig-calendar')); $id=absint($_POST['id']??0); check_admin_referer('crgigcal_delete_'.$id); global $wpdb; if ($wpdb->delete(table(),array('id'=>$id))===false) wp_die(esc_html__('Delete failed.','cr-gig-calendar')); wp_safe_redirect(url(array('deleted'=>1))); exit;});
function delete_form($id, $editor=false) { ?> <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="crg-delete-form" data-crg-confirm="<?php echo esc_attr__('Delete this event permanently?','cr-gig-calendar'); ?>"><input type="hidden" name="action" value="crgigcal_delete"><input type="hidden" name="id" value="<?php echo (int)$id; ?>"><?php wp_nonce_field('crgigcal_delete_'.$id); ?><button class="<?php echo $editor ? 'button crg-delete' : 'button button-small crg-table-delete'; ?>" type="submit"><?php esc_html_e('Delete','cr-gig-calendar'); ?></button></form><?php }
// Match the automatic classification used by the Association activity report.
// Both private and corporate events may have the same venue, so read their markers.
function admin_filter_event_kind(array $row): string {
 $s=(string)($row['title']??'').' '.(string)($row['venue']??'').' '.(string)($row['details']??'');
 if (preg_match('/corporate[\s_-]+event|événement\s+d.entreprise|fête\s+d.entreprise/iu',$s)) return 'corporate';
 if (preg_match('/private[\s_-]+event|événement\s+privé|fête\s+privée|fête\s+privative|fête\s+familiale/iu',$s)) return 'private';
 return 'public';
}
function page(){ allowed(); global $wpdb; $t=table(); echo '<div class="wrap"><h1>CR Gig Calendar'; if (exists($t)) {
    echo ' <a class="page-title-action" href="'.esc_url(url(array('new'=>1))).'">'.esc_html__('Add new event','cr-gig-calendar').'</a>';
    echo ' <a class="page-title-action" href="'.esc_url(url(array('new'=>1,'preset'=>'private'))).'">'.esc_html__('Add new private event','cr-gig-calendar').'</a>';
    echo ' <a class="page-title-action" href="'.esc_url(url(array('new'=>1,'preset'=>'corporate'))).'">'.esc_html__('Add new corporate event','cr-gig-calendar').'</a>';
} echo '</h1>';
 if (!exists($t)) { setup_page(); echo '</div>'; return; }
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
 if(isset($_GET['setup_done'])) echo '<div class="notice notice-success"><p>'.esc_html(sprintf(__('Calendar initialised. Imported events: %d','cr-gig-calendar'),get_option('crgigcal_migration_count',0))).'</p></div>';
 if(isset($_GET['saved'])) echo '<div class="notice notice-success"><p>'.esc_html__('Event saved.','cr-gig-calendar').'</p></div>';
 if(isset($_GET['deleted'])) echo '<div class="notice notice-success"><p>'.esc_html__('Event deleted.','cr-gig-calendar').'</p></div>';
 if(isset($_GET['new'])||isset($_GET['edit'])||isset($_GET['duplicate'])) { editor($t); echo '</div>'; return; }
 $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM %i ORDER BY start_date ASC,id ASC",$t),ARRAY_A); if (!is_array($rows)) {echo '<p>Read failed.</p></div>';return;}
 $view=sanitize_key(wp_unslash($_GET['view']??'upcoming')); $search=sanitize_text_field(wp_unslash($_GET['s']??'')); $year=sanitize_text_field(wp_unslash($_GET['year']??'')); $venue=sanitize_text_field(wp_unslash($_GET['venue']??'')); $town=sanitize_text_field(wp_unslash($_GET['town']??'')); $crg_event_type=sanitize_key(wp_unslash($_GET['crg_event_type']??'')); if (!in_array($crg_event_type,array('','public','private','corporate'),true)) $crg_event_type=''; $years=$venues=$towns=array();
 foreach($rows as $r){list($v,$c)=venue_parts($r['venue']); $years[]=substr($r['start_date'],0,4); if($v!=='')$venues[]=$v;if($c!=='')$towns[]=$c;}
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
 echo '<p>'.esc_html(sprintf(__('Total events: %d','cr-gig-calendar'),count($rows))).'</p><form method="get"><input type="hidden" name="page" value="crgigcal"><input name="s" type="search" value="'.esc_attr($search).'" placeholder="'.esc_attr__('Search events','cr-gig-calendar').'"> ';
 foreach(array('view'=>array('upcoming'=>__('Upcoming','cr-gig-calendar'),'past'=>__('Past','cr-gig-calendar'),'all'=>__('All events','cr-gig-calendar')),'year'=>array(''=>__('All years','cr-gig-calendar'))+array_combine(array_unique($years),array_unique($years)),'venue'=>array(''=>__('All venues','cr-gig-calendar'))+array_combine(array_unique($venues),array_unique($venues)),'crg_event_type'=>array(''=>__('All event types','cr-gig-calendar'),'public'=>__('Public events','cr-gig-calendar'),'private'=>__('Private events','cr-gig-calendar'),'corporate'=>__('Corporate events','cr-gig-calendar')),'town'=>array(''=>__('All towns','cr-gig-calendar'))+array_combine(array_unique($towns),array_unique($towns))) as $key=>$opts){echo '<select name="'.esc_attr($key).'"'.($key==='crg_event_type'?' aria-label="'.esc_attr__('All event types','cr-gig-calendar').'"':'').'>';foreach($opts as $k=>$label)echo '<option value="'.esc_attr($k).'" '.selected((string)$k,$$key,false).'>'.esc_html($label).'</option>';echo '</select> ';} submit_button(__('Filter','cr-gig-calendar'),'secondary','submit',false);echo '</form><br><table class="widefat striped"><thead><tr>';foreach(array(__('Date','cr-gig-calendar'),__('Time','cr-gig-calendar'),__('Event','cr-gig-calendar'),__('Venue','cr-gig-calendar'),__('Town','cr-gig-calendar'),__('Actions','cr-gig-calendar')) as $h)echo '<th>'.esc_html($h).'</th>';echo '</tr></thead><tbody>';
 $today=current_time('Y-m-d'); if($view==='past')$rows=array_reverse($rows); $shown=0;
 foreach($rows as $r){list($v,$c)=venue_parts($r['venue']);$last=max($r['start_date'],$r['end_date']??'');if(($view==='upcoming'&&$last<$today)||($view==='past'&&$last>=$today)||($year!==''&&substr($r['start_date'],0,4)!==$year)||($venue!==''&&$v!==$venue)||($crg_event_type!==''&&admin_filter_event_kind($r)!==$crg_event_type)||($town!==''&&$c!==$town)||($search!==''&&mb_stripos(wp_strip_all_tags(implode(' ',$r)),$search)===false))continue; $shown++; $id=(int)$r['id'];echo '<tr><td>'.esc_html($r['start_date'].(!empty($r['end_date'])&&$r['end_date']!=='0000-00-00'&&$r['end_date']!==$r['start_date']?' – '.$r['end_date']:'')).'</td><td>'.esc_html($r['time']).'</td><td><a href="'.esc_url(url(array('edit'=>$id))).'">'.esc_html($r['title']).'</a></td><td>'.esc_html($v).'</td><td>'.esc_html($c).'</td><td><a href="'.esc_url(url(array('edit'=>$id))).'">'.esc_html__('Edit','cr-gig-calendar').'</a> · <a href="'.esc_url(url(array('duplicate'=>$id))).'">'.esc_html__('Duplicate','cr-gig-calendar').'</a> ';delete_form($id);echo '</td></tr>';}
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
 echo '</tbody></table><p>'.esc_html(sprintf(__('Matching events: %d','cr-gig-calendar'),$shown)).'</p></div>';
}
function editor($t){global $wpdb;$id=absint($_GET['edit']??$_GET['duplicate']??0);$r=array_fill_keys(array('title','start_date','end_date','time','venue','details'),'');if($id){$r=$wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE id=%d",$t,$id),ARRAY_A);if(!$r){echo '<p>'.esc_html__('Event not found.','cr-gig-calendar').'</p>';return;}}if(isset($_GET['duplicate'])){$id=0;$r['start_date']=$r['end_date']=$r['time']='';}

if (isset($_GET['new']) && !isset($_GET['edit']) && !isset($_GET['duplicate'])) {
    $preset = sanitize_key(wp_unslash($_GET['preset'] ?? ''));
    if (in_array($preset, array('private','corporate'), true)) {
        $r['venue'] = 'Private Venue';
        $r['details'] = $preset === 'private' ? '[private-event]' : '[corporate-event]';
    }
}
?>
<h2><?php echo esc_html($id?__('Edit event','cr-gig-calendar'):__('New event','cr-gig-calendar')); ?></h2><form id="crg-save-form" class="crg-event-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="crgigcal_save"><input type="hidden" name="id" value="<?php echo (int)$id; ?>"><?php wp_nonce_field('crgigcal_save'); ?>
<label class="crg-title"><?php esc_html_e('Event title','cr-gig-calendar'); ?><input required name="title" value="<?php echo esc_attr($r['title']); ?>"></label><div class="crg-grid"><div><?php foreach(array('start_date'=>__('Start date','cr-gig-calendar'),'end_date'=>__('End date (optional)','cr-gig-calendar'),'time'=>__('Time','cr-gig-calendar')) as $k=>$label){?><label for="crg_<?php echo esc_attr($k); ?>"><?php echo esc_html($label); ?></label><input id="crg_<?php echo esc_attr($k); ?>" name="<?php echo esc_attr($k); ?>" type="<?php echo $k==='time'?'text':'date'; ?>" <?php echo $k==='start_date'?'required':''; ?> value="<?php echo esc_attr($r[$k]); ?>"><?php } ?></div><div><label for="crgvenue"><?php esc_html_e('Venue','cr-gig-calendar'); ?></label><?php wp_editor(wp_kses_post($r['venue']??''),'crgvenue',array('textarea_name'=>'venue','textarea_rows'=>5,'media_buttons'=>false)); ?><p class="description"><?php esc_html_e('First line: venue name. Last line: postal code and town, where applicable.','cr-gig-calendar'); ?></p></div></div><h3><?php esc_html_e('Event details','cr-gig-calendar'); ?></h3><?php wp_editor(wp_kses_post($r['details']??''),'crgdetails',array('textarea_name'=>'details','textarea_rows'=>12,'media_buttons'=>current_user_can('upload_files'))); ?></form><div class="crg-actions"><button form="crg-save-form" type="submit" class="button button-primary" name="stay" value="1"><?php esc_html_e('Save','cr-gig-calendar'); ?></button> <button form="crg-save-form" class="button" type="submit"><?php esc_html_e('Save & return','cr-gig-calendar'); ?></button> <?php if($id){echo '<a class="button crg-secondary-start" href="'.esc_url(url(array('duplicate'=>$id))).'">'.esc_html__('Duplicate','cr-gig-calendar').'</a>';} ?><a class="button<?php echo $id ? '' : ' crg-secondary-start'; ?>" href="<?php echo esc_url(url()); ?>"><?php esc_html_e('Cancel','cr-gig-calendar'); ?></a><?php if($id) delete_form($id,true); echo '</div>'; }

require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/legacy.php';
require_once __DIR__ . '/legacy-widget.php';

require_once __DIR__ . '/native.php';

require_once __DIR__ . '/rss.php';
