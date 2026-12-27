<?php
namespace CRGigCalendar;

if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', function() {
    if (legacy_request('eview') === 'statistics') {
        wp_enqueue_style(
            'crgigcal-statistics',
            plugins_url('css/statistics.css', __FILE__),
            [],
            '0.4.1'
        );
    }
});

function native_statistics() {
    global $wpdb;

    $settings = general_settings();
    $start = (int) $settings['statistics_start_year'];

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT start_date, venue FROM %i
         WHERE start_date >= %s
         ORDER BY start_date",
        table(),
        sprintf('%04d-01-01', $start ?: 1000)
    ));

    if ($wpdb->last_error || !is_array($rows)) {
        return '<p>' . esc_html__(
            'Statistics are currently unavailable.',
            'cr-gig-calendar'
        ) . '</p>';
    }

    $years = [];
    $venues = [];

    foreach ($rows as $row) {
        $year = (int) substr($row->start_date, 0, 4);
        $years[$year] = ($years[$year] ?? 0) + 1;

        [$name, $town] = venue_parts($row->venue);

        if ($name === '') {
            $name = __('Venue not specified','cr-gig-calendar');
        } elseif (strcasecmp($name, 'Private venue') === 0) {
            $name = __('Private venue','cr-gig-calendar');
        }

        $label = $name . ($town !== '' ? ', ' . $town : '');
        $venues[$label] = ($venues[$label] ?? 0) + 1;
    }

    ksort($years);

    uksort($venues, function($a, $b) use ($venues) {
        return ($venues[$b] <=> $venues[$a]) ?: strcasecmp($a,$b);
    });

    $total = array_sum($years);
    $first = $start ?: (int) array_key_first($years);
    $organisation = trim($settings['statistics_organiser']);

    if ($first && $organisation !== '') {
        /* translators: 1: organiser name, 2: year, 3: event count. */
        $intro = sprintf(
            __('Total number of events organized by %1$s since %2$d: %3$s',
                'cr-gig-calendar'),
            $organisation, $first, number_format_i18n($total)
        );
    } elseif ($first) {
        /* translators: 1: year, 2: event count. */
        $intro = sprintf(
            __('Total number of events since %1$d: %2$s',
                'cr-gig-calendar'),
            $first, number_format_i18n($total)
        );
    } else {
        /* translators: %s: event count. */
        $intro = sprintf(__('Total number of events: %s',
            'cr-gig-calendar'), number_format_i18n($total));
    }

    $html = '<div class="crg-statistics"><p>'
        . esc_html($intro) . '</p>';

    /* translators: %s: event count. */
    $html .= '<h2>' . esc_html(sprintf(
        __('Events per year (n=%s)','cr-gig-calendar'),
        number_format_i18n($total)
    )) . '</h2>';

    if (!$years) {
        return $html . '<p>'
            . esc_html__('No events found.','cr-gig-calendar')
            . '</p></div>';
    }

    $maximum = max($years);
    $scale = min(5, 300 / max(1,$maximum));

    $html .= '<div class="crg-year-chart">';

    foreach ($years as $year => $count) {
        $height = max(1, round($count * $scale));

        $html .= '<div class="crg-year-column" data-count="'
            . esc_attr($count) . '"><span>'
            . esc_html($count) . '</span>'
            . '<div class="crg-year-bar" style="height:'
            . esc_attr($height) . 'px"></div>'
            . '<span>' . esc_html($year) . '</span></div>';
    }

    $html .= '</div>';

    $range = array_key_first($years) . '–' . array_key_last($years);

    if (count($years) === 1) {
        $range = (string) array_key_first($years);
    }

    /* translators: 1: year range, 2: number of venue categories. */
    $html .= '<h2 class="crg-venue-heading">' . esc_html(sprintf(
        __('Venue statistics %1$s (n=%2$s)','cr-gig-calendar'),
        $range, number_format_i18n(count($venues))
    )) . '</h2>';

    $maximum = max($venues);

    $html .= '<div class="crg-venue-chart">';

    foreach ($venues as $label => $count) {
        $width = round(48 * $count / $maximum, 2);

        $html .= '<div class="crg-venue-row" data-count="'
            . esc_attr($count) . '">'
            . '<span class="crg-venue-count">'
            . esc_html($count) . '</span>'
            . '<div class="crg-venue-track" style="width:'
            . esc_attr($width) . '%">'
            . '<div class="crg-venue-bar"></div></div>'
            . '<span>' . esc_html($label) . '</span></div>';
    }

    return $html . '</div></div>';
}
