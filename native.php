<?php
namespace CRGigCalendar;
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/statistics.php';

// Native presentation, adapted from Addons livemusic.lu by Christian Ries.
function native_venue($value) {
    $html = preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", (string)$value);
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $html)), function($line) { return trim(wp_strip_all_tags($line)) !== ''; }));
    if (!$lines) return ['', ''];
    $name = wp_kses($lines[0], ['a'=>['href'=>true,'title'=>true,'rel'=>true]]);
    $plain = trim(wp_strip_all_tags($name));
    $town = count($lines)>1 ? trim(wp_strip_all_tags(end($lines))) : '';
    $town = preg_replace('/^(?:[A-Z]{1,3}[-–]\s*)?\d{4,6}\s+/u', '', $town);
    if ($plain === 'Private venue') $town = __('Location not specified','cr-gig-calendar');
    if ($plain === 'Worldwide') $town = '';
    return [$name, $town];
}
function native_date($row) {
    return $row->start_date . (!empty($row->end_date) && $row->end_date !== '0000-00-00' && $row->end_date !== $row->start_date ? ' – '.$row->end_date : '');
}
function native_title($row, $base) {
    return '<a href="'.esc_url(add_query_arg('event_id',(int)$row->id,$base)).'">'.wp_kses($row->title,['em'=>[],'strong'=>[],'i'=>[],'b'=>[]]).'</a>';
}
// Render stored editor content using WordPress filters, without recursive calendar output.
function native_rich_content($value) {
    static $rendering = false;
    if ($rendering) return '';
    $rendering = true;
    try {
        return wp_kses_post(apply_filters('the_content', wp_kses_post((string)$value)));
    } finally {
        $rendering = false;
    }
}
function native_detail($id) {
    static $rendering = false;
    if ($rendering) return '';
    global $wpdb;
    $t=table();
    $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE id=%d",$t,$id));
    if (!$row) return '<p>'.esc_html__('Event not found.','cr-gig-calendar').'</p>';
    $rendering = true;
    try {
        $format = static function($date) {
            return date_valid($date) ? strtoupper(wp_date('D d M Y',(new \DateTimeImmutable($date,wp_timezone()))->getTimestamp())) : '';
        };
        $date=$format($row->start_date);
        if (!empty($row->end_date) && $row->end_date !== $row->start_date && date_valid($row->end_date)) $date.=' – '.$format($row->end_date);
        if (trim((string)$row->time)!=='') $date.=' @ '.$row->time;
        $out='<article class="crg-native-detail"><p class="date-details">'.esc_html($date).'</p><h2>'.esc_html($row->title).'</h2>';
        $out.='<div class="crg-event-venue">'.native_rich_content($row->venue).'</div><div class="crg-event-description">'.native_rich_content($row->details).'</div>';
        $url=add_query_arg('event_id',(int)$row->id,get_permalink() ?: home_url('/'));
        // Calendar exports are available for public events only.
        $calendar = admin_filter_event_kind((array) $row) === 'public'
            ? native_calendar_data($row, $url)
            : false;
        $actions = '';
        if ($calendar) {
            $actions.='<span class="crg-calendar-links"><strong>'.esc_html__('ADD TO CALENDAR','cr-gig-calendar').'</strong> → <a href="'.esc_attr('data:text/calendar;base64,'.base64_encode($calendar['ics'])).'" download="event-'.(int)$row->id.'.ics">'.esc_html__('Download iCalendar (.ics)','cr-gig-calendar').'</a> | <a href="'.esc_url($calendar['google']).'" target="_blank" rel="noopener noreferrer">'.esc_html__('Google Calendar','cr-gig-calendar').'</a></span>';
        }
        ob_start();
        try {
            do_action('crgigcal_event_actions', $row);
            $actions .= wp_kses_post(ob_get_contents());
        } finally {
            ob_end_clean();
        }
        if (trim($actions) !== '') $out .= '<div class="crg-event-actions">'.$actions.'</div>';
        $settings=general_settings();
        $footer=[];
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
        if ($settings['show_publication_date'] && $settings['show_event_id']) $footer[]=sprintf(__('Publication date: %1$s. Event ID = %2$d.','cr-gig-calendar'),$row->pub_date,$row->id);
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
        elseif ($settings['show_publication_date']) $footer[]=sprintf(__('Publication date: %s.','cr-gig-calendar'),$row->pub_date);
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
        elseif ($settings['show_event_id']) $footer[]=sprintf(__('Event ID = %d.','cr-gig-calendar'),$row->id);
        if ($settings['copyright_notice'] !== '') $footer[]=$settings['copyright_notice'];
        if ($footer) $out.='<p class="eventfooter">'.esc_html(implode(' ',$footer)).'</p>';
        $out.='</article>';
        return $out;
    } finally { $rendering=false; }
}
/** Escape an RFC 5545 TEXT value. */
function native_calendar_escape( $text ) {
    return str_replace( array( "\\", "\r\n", "\r", "\n", ';', ',' ), array( "\\\\", '\\n', '\\n', '\\n', '\\;', '\\,' ), $text );
}

/** Fold content lines at 75 octets without splitting UTF-8 characters. */
function native_calendar_fold( $line ) {
    $out = '';
    while ( strlen( $line ) > 75 ) {
        $n = 75;
        while ( ( ord( $line[$n] ) & 0xC0 ) === 0x80 ) { --$n; }
        $out .= substr( $line, 0, $n ) . "\r\n";
        $line = ' ' . substr( $line, $n );
    }
    return $out . $line;
}

function native_calendar_data( $event, $detail_url ) {
    $tz = wp_timezone();
    $utc = new \DateTimeZone( 'UTC' );
    $parse = static function ( $date, $time = '00:00' ) use ( $tz ) {
        $value = $date . ' ' . $time;
        $dt = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $value, $tz );
        return $dt && $dt->format( 'Y-m-d H:i' ) === $value ? $dt : null;
    };
    $time = trim( (string) $event->time );
    $all_day = $time === '';
    $parts = preg_split( '/\s*[-–—]\s*/u', $time );
    $start = $parse( $event->start_date, $all_day ? '00:00' : $parts[0] );
    if ( ! $start ) { return null; }
    $end_date = $parse( $event->end_date ) ? $event->end_date : $event->start_date;
    $end = null;
    if ( $all_day ) {
        $end = $parse( max( $event->start_date, $end_date ) )->modify( '+1 day' );
    } elseif ( isset( $parts[1] ) ) {
        $end = $parse( $end_date, $parts[1] );
        if ( $end && $end < $start && $end_date === $event->start_date ) { $end = $end->modify( '+1 day' ); }
        if ( $end && $end <= $start ) { $end = null; }
    }
    $venue = preg_replace( '/<br\s*\/?\s*>|<\/p>|<\/div>/i', ', ', (string) $event->venue );
    $venue = html_entity_decode( wp_strip_all_tags( $venue ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    $venue = trim( preg_replace( '/\s+/u', ' ', $venue ), " ,\t\r\n" );
    $format = static function ( $dt ) use ( $all_day, $utc ) {
        return $all_day ? $dt->format( 'Ymd' ) : $dt->setTimezone( $utc )->format( 'Ymd\\THis\\Z' );
    };
    $start_value = $format( $start );
    $end_value = $end ? $format( $end ) : null;
    $suffix = $all_day ? ';VALUE=DATE' : '';
    $lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//CR Gig Calendar//Event calendar//EN', 'BEGIN:VEVENT', 'UID:event-' . intval( $event->id ) . '@' . wp_parse_url(home_url('/'), PHP_URL_HOST), 'DTSTAMP:' . gmdate( 'Ymd\\THis\\Z' ), 'DTSTART' . $suffix . ':' . $start_value );
    if ( $end_value ) { $lines[] = 'DTEND' . $suffix . ':' . $end_value; }
    $lines[] = 'SUMMARY:' . native_calendar_escape( $event->title );
    $lines[] = 'LOCATION:' . native_calendar_escape( $venue );
    $lines[] = 'DESCRIPTION:' . native_calendar_escape( $detail_url );
    $lines[] = 'END:VEVENT';
    $lines[] = 'END:VCALENDAR';
    $params = array( 'action' => 'TEMPLATE', 'text' => $event->title, 'details' => $detail_url, 'dates' => $start_value . '/' . ( $end_value ?? $start_value ), 'location' => $venue );
    return array( 'ics' => implode( "\r\n", array_map( native_calendar_fold(...), $lines ) ) . "\r\n", 'google' => 'https://www.google.com/calendar/render?' . http_build_query( $params ) );
}

function native_menu($base,$view='text',$archive=false,$detail=false) {
    $today=current_time('Y-m-d');
    $links=[];
    $settings=general_settings();
    $menu_items=[
        'text'=>[__('Text view','cr-gig-calendar'),$settings['default_view']==='table'?['eview'=>'text']:[],!$detail && !$archive && $view==='text'],
        'table'=>[__('Table view','cr-gig-calendar').' ⌸',['eview'=>'table'],!$detail && !$archive && $view==='table'],
        'archive'=>[__('Archives','cr-gig-calendar'),['eyear'=>substr($today,0,4)],!$detail && $archive],
        'statistics'=>[__('Event statistics','cr-gig-calendar'),['eview'=>'statistics'],!$detail && !$archive && $view==='statistics'],
        'search'=>[__('Search events','cr-gig-calendar'),['eview'=>'search'],!$detail && $view==='search']
    ];
    foreach ($menu_items as $key=>[$label,$args,$active]) {
        if (empty($settings['enable_'.$key])) continue;
        $links[]='<a'.($active?' aria-current="page"':'').' href="'.esc_url(add_query_arg($args,$base)).'">'.esc_html($label).'</a>';
    }
    // Extensions may append structured navigation links; escape at output.
    $extra = apply_filters('crgigcal_navigation_links', [], $base, $view, $archive, $detail);
    foreach ((array) $extra as $item) {
        if (!is_array($item) || empty($item['url']) || empty($item['label'])) continue;
        $url = esc_url($item['url']);
        if ($url !== '') $links[] = '<a href="'.$url.'">'.esc_html($item['label']).'</a>';
    }
    if (!empty(rss_settings()['rss_link'])) $links[]=rss_link();
    if (!$detail && count($links)<=1 && empty(rss_settings()['rss_link'])) return '';
    $menu='<nav class="crg-calendar-menu" aria-label="'.esc_attr__('Calendar views','cr-gig-calendar').'">'.($detail ? esc_html__('Events','cr-gig-calendar').' → ' : '').'<strong>'.implode(' | ',$links).'</strong></nav>';
    return $menu;
}

// Change only the queried calendar page heading, not navigation menu labels.
add_filter('the_title',function($title,$post_id=0){
    if (is_admin() || !is_page() || !in_the_loop() || !is_main_query() || (int)$post_id !== (int)get_queried_object_id() || !absint(legacy_request('event_id'))) return $title;
    $post=get_post($post_id);
    if (!$post || !has_shortcode($post->post_content,'crgigcal_list')) return $title;
    return esc_html__('Event details','cr-gig-calendar');
},10,2);

function native_list($atts=[], $content=null, $tag='crgigcal_list') {
    global $wpdb;
    if (!exists(table())) return '';
    $a=shortcode_atts(['view'=>$tag==='crgigcal_archive'?'text':general_settings()['default_view'],'mode'=>$tag==='crgigcal_archive'?'archive':'upcoming','year'=>'','details_url'=>''],(array)$atts,$tag);
    $base=get_permalink() ?: home_url('/');
    $id=absint(legacy_request('event_id'));
    if ($id && !$a['details_url']) return native_menu($base,'text',false,true).native_detail($id);
    $view=legacy_request('eview') ?: (legacy_request('eyear') ? 'text' : $a['view']);
    if (!in_array($view,['text','table','report','search','statistics'],true)) $view='text';
    $today=current_time('Y-m-d');
    $requested_year=legacy_request('eyear');
    $archive=$view!=='search' && ($a['mode']==='archive' || !empty($requested_year));
    $settings=general_settings();
    if ($view==='statistics') {
        if (!empty($settings['enable_statistics'])) {
            return native_menu($base,'statistics',false)
                . native_statistics();
        }
        $view=$settings['default_view'];
        $archive=false;
    }
    if ($view==='search' && empty($settings['enable_search'])) { $view=$settings['default_view']; $archive=false; }
    if ($archive && empty($settings['enable_archive'])) { $archive=false; $view=$settings['default_view']; }
    if (in_array($view,['text','table'],true) && empty($settings['enable_'.$view])) $view=$settings['default_view'];
    $year=$requested_year ?: $a['year'];
    if (!preg_match('/^[1-9]\d{3}$/D',(string)$year)) $year=substr($today,0,4);
    $t=table(); $end="COALESCE(NULLIF(end_date,'0000-00-00'),start_date)";
    $term=isset($_POST['search_title']) && is_string($_POST['search_title']) ? sanitize_text_field(wp_unslash($_POST['search_title'])) : '';
    if ($view==='search') {
        $regex='\\b'.preg_quote($term,'/').'\\b';
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE title REGEXP %s OR details REGEXP %s ORDER BY start_date,time,id",$t,$regex,$regex));
    } elseif ($archive) {
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) < %s AND start_date <= %s AND COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s ORDER BY start_date,time,id",$t,$today,$year.'-12-31',$year.'-01-01'));
    } else {
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s ORDER BY start_date,time,id",$t,$today));
    }
    if ($view==='search' && $term==='') $rows=[];
    $menu=native_menu($base,$view,$archive);
    if ($archive) {
        $years=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT YEAR(start_date) FROM %i WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) < %s ORDER BY YEAR(start_date)",$t,$today));
        $years=array_unique(array_merge(array_map('intval',$years),[(int)substr($today,0,4)])); sort($years);
        $links=[];
        foreach ($years as $y) {
            $url=add_query_arg('eyear',$y,$base);
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
            $links[]=( !empty($settings['enable_text']) ? '<a'.((int)$year===$y && $view==='text'?' aria-current="page"':'').' href="'.esc_url($url).'">'.esc_html($y).'</a>' : '' ).( !empty($settings['enable_table']) ? ' <a'.((int)$year===$y && $view==='table'?' aria-current="page"':'').' aria-label="'.esc_attr(sprintf(__('Table view for %s','cr-gig-calendar'),$y)).'" href="'.esc_url(add_query_arg('eview','table',$url)).'">'.(empty($settings['enable_text']) ? esc_html($y).' ' : '').'⌸</a>' : '' );
        }
        $menu.='<nav class="crg-calendar-menu" aria-label="'.esc_attr__('Archive years','cr-gig-calendar').'"><strong>'.implode(' | ',$links).'</strong></nav>';
    }
    if ($view==='search') {
        $menu.='<form method="post" action="'.esc_url(add_query_arg('eview','search',$base)).'"><input type="text" name="search_title" aria-label="'.esc_attr__('Search events','cr-gig-calendar').'" value="'.esc_attr($term).'" placeholder="'.esc_attr__('Enter search item ...','cr-gig-calendar').'" required> <input type="submit" value="'.esc_attr__('Search','cr-gig-calendar').'"></form>';
        if ($term==='') return $menu;
    /* translators: Placeholder(s) contain the event date, identifier, year or count as indicated by the message. */
        $menu.='<p>'.esc_html(sprintf(__('Total matches found: %d','cr-gig-calendar'),count((array)$rows))).'</p>';
    }
    if (!$rows) return $menu.'<p>'.esc_html__('No events found.','cr-gig-calendar').'</p>';
    $detailbase=$a['details_url'] ?: $base;
    $out=$menu.'<div class="crg-native crg-view-'.esc_attr($view).'">';
    $table='<div class="crg-native-table"><table><thead><tr>';
    foreach ([__('Day','cr-gig-calendar'),__('Date','cr-gig-calendar'),__('Event','cr-gig-calendar'),__('Venue','cr-gig-calendar'),__('Town','cr-gig-calendar'),__('Time','cr-gig-calendar')] as $label) $table.='<th scope="col">'.esc_html($label).'</th>';
    $table.='</tr></thead><tbody>'; $text='<div class="crg-native-text">'; $month='';
    foreach ($rows as $row) {
        if (!date_valid($row->start_date)) continue;
        $stamp=(new \DateTimeImmutable($row->start_date,wp_timezone()))->getTimestamp();
        $key=substr($row->start_date,0,7); $day=strtoupper(wp_date('D',$stamp));
        if ($key!==$month) {
            $heading=esc_html(wp_date('F Y',$stamp));
            $table.='<tr class="crg-month"><th colspan="6" scope="rowgroup">'.$heading.'</th></tr>';
            $text.='<h2>'.$heading.'</h2>'; $month=$key;
        }
        [$venue,$town]=native_venue($row->venue);
        $title=native_title($row,$detailbase); $date=esc_html(native_date($row)); $time=esc_html(substr((string)$row->time,0,5));
        $table.='<tr><td>'.esc_html($day).'</td><td>'.$date.'</td><td><strong>'.$title.'</strong></td><td>'.$venue.'</td><td>'.esc_html($town).'</td><td>'.$time.'</td></tr>';
        $place=implode(', ',array_filter([$venue,esc_html($town)],function($v){return $v!=='';}));
        if ($view==='report') { $title=esc_html(wp_strip_all_tags($row->title)); $place=esc_html(html_entity_decode(wp_strip_all_tags($place), ENT_QUOTES, "UTF-8")); }
        $text.='<p>'.$date.' ('.esc_html($day).($time!==''?' '.$time:'').'): '.$title.($place!==''?'. '.$place:'').'.</p>';
    }
    if (in_array($view,['table'],true)) $out.=$table.'</tbody></table></div>';
    if (in_array($view,['text','report','search'],true)) $out.=$text.'</div>';
    return $out.'</div>';
}
add_action('wp_enqueue_scripts',function(){ wp_enqueue_style('crgigcal-native',plugins_url('css/native.css',__FILE__),[],'0.3.0-alpha.8'); });
add_action('init',function(){
    foreach (['crgigcal_list','crgigcal_archive'] as $tag) if (!shortcode_exists($tag)) add_shortcode($tag,__NAMESPACE__.'\\native_list');
    if (!shortcode_exists('crgigcal_event')) add_shortcode('crgigcal_event',function($atts=[]){
        if (!exists(table())) return '';
        $a=shortcode_atts(['id'=>''],(array)$atts,'crgigcal_event');
        $id=absint($a['id'] ?: legacy_request('event_id'));
        return $id ? native_detail($id) : '<p>'.esc_html__('No event selected.','cr-gig-calendar').'</p>';
    });
},99);
