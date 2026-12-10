<?php
/*
Adapted 2025-01-28 by Christian Ries (added 'details/' to URL of events)
Adapted 2026-10-30 by Christian Ries (corrections of URLs)
Copyright (C) 2012 Matthew Fries

MF Gig Calendar is free software; you can redistribute it and/or
modify it under the terms of the GNU General Public License
as published by the Free Software Foundation; either version 2
of the License, or (at your option) any later version.
*/

namespace CRGigCalendar;
if (!defined('ABSPATH')) exit;

class LegacyWidget extends \WP_Widget {

    public function __construct() {
        parent::__construct(
            'mfgigcal_ID',
            __('MF Gig Calendar', 'cr-gig-calendar'),
            array(
                'description' => __('MF Gig Calendar Widget displays a list of upcoming events.', 'cr-gig-calendar'),
            )
        );
    }

    public function widget( $args, $instance ) {
        $title              = apply_filters( 'widget_title', $instance['title'] ?? '' );
        $events_to_display  = absint( $instance['events_to_display'] ?? 5 );
        $display_when_empty = ! empty( $instance['display_when_empty'] );
        $widget_date_format = $instance['widget_date_format'] ?? '';
        $calendar_link      = ! empty( $instance['calendar_link'] );
        $link_text          = $instance['link_text'] ?? '';

        if ( $widget_date_format === '' ) {
            $widget_date_format = 'D j M';
        }

        if ( $link_text === '' ) {
            $link_text = __('View My Event Calendar', 'cr-gig-calendar');
        }

        global $wpdb;
        $mfgigcal_table = table();
        if (!exists($mfgigcal_table)) return;
        $today = current_time( 'Y-m-d' );

        $mfgigcal_events = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM %i
            WHERE COALESCE(NULLIF(end_date,'0000-00-00'),start_date) >= %s
            ORDER BY start_date ASC
            LIMIT %d",
            $mfgigcal_table,
            $today,
            $events_to_display
        ) );

        if ( ! empty( $mfgigcal_events ) || $display_when_empty ) {
            $mfgigcal_settings = (array) get_option( 'mfgigcal_settings', array() );
            $calendar_url = preg_replace('/\s+/', '', (string) ($mfgigcal_settings['calendar_url'] ?? ''));
            if (!$calendar_url) $calendar_url = calendar_page_url();
            $event_base = apply_filters('crgigcal_legacy_widget_event_url', $calendar_url);

            echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted theme widget wrapper markup.

            if ( $title ) {
                echo $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted theme widget wrapper markup.
            }

            if ( ! empty( $mfgigcal_events ) ) {
                echo "\n<ul id=\"mfgigcal-widget\">";

                foreach ( $mfgigcal_events as $mfgigcal_event ) {
                    echo "\n<li>";

                    $start_date = (new \DateTimeImmutable($mfgigcal_event->start_date, wp_timezone()))->getTimestamp();
                    $end_date   = date_valid($mfgigcal_event->end_date ?? '') ? (new \DateTimeImmutable($mfgigcal_event->end_date, wp_timezone()))->getTimestamp() : $start_date;

                    if ( $start_date === $end_date ) {
                        echo '<div class="date">' .
                            esc_html( wp_date( $widget_date_format, $start_date ) ) .
                            ' <span class="time">' . esc_html( $mfgigcal_event->time ) .
                            '</span></div>';
                    } else {
                        echo '<div class="date">' .
                            esc_html( wp_date( $widget_date_format, $start_date ) ) .
                            '&ndash;' .
                            esc_html( wp_date( $widget_date_format, $end_date ) ) .
                            ' <span class="time">' . esc_html( $mfgigcal_event->time ) .
                            '</span></div>';
                    }

                    $event_url = add_query_arg(
                        'event_id',
                        absint( $mfgigcal_event->id ),
                        $event_base
                    );

                    echo '<h4>' . ($event_base ? '<a href="' . esc_url($event_url) . '">' . esc_html($mfgigcal_event->title) . '</a>' : esc_html($mfgigcal_event->title)) . '</h4>';

					echo wp_kses_post( legacy_venue_html( $mfgigcal_event->venue ?? '' ) );

                    echo '</li>';
                }

                echo "\n</ul>\n";
            } elseif ( $display_when_empty ) {
                echo '<p>' . esc_html( $mfgigcal_settings['message'] ?? '' ) . '</p>';
            }

            if ( $calendar_link && $calendar_url ) {
                echo '<p><a href="' . esc_url( $calendar_url ) .
                    '" class="calendar_url">' . esc_html( $link_text ) . '</a></p>';
            }

            echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted theme widget wrapper markup.
        }
    }

    public function update( $new_instance, $old_instance ) {
        $instance = array();
        $instance['title']              = sanitize_text_field( $new_instance['title'] ?? '' );
        $instance['events_to_display']  = absint( $new_instance['events_to_display'] ?? 5 );
        $instance['display_when_empty'] = ! empty( $new_instance['display_when_empty'] ) ? 1 : 0;
        $instance['widget_date_format'] = sanitize_text_field( $new_instance['widget_date_format'] ?? '' );
        $instance['calendar_link']      = ! empty( $new_instance['calendar_link'] ) ? 1 : 0;
        $instance['link_text']          = sanitize_text_field( $new_instance['link_text'] ?? '' );

        return $instance;
    }

    public function form( $instance ) {
        $title              = esc_attr( $instance['title'] ?? '' );
        $events_to_display  = esc_attr( $instance['events_to_display'] ?? 5 );
        $display_when_empty = ! empty( $instance['display_when_empty'] );
        $widget_date_format = esc_attr( $instance['widget_date_format'] ?? 'D j M' );
        $calendar_link      = ! empty( $instance['calendar_link'] );
        $link_text          = esc_attr( $instance['link_text'] ?? '' );

        if ( $link_text === '' ) {
            $link_text = esc_attr( __('View My Event Calendar', 'cr-gig-calendar') );
        }
        ?>

        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
                <?php esc_html_e( 'Widget Title', 'cr-gig-calendar' ); ?>:
                <input class="widefat"
                    id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
                    type="text" value="<?php echo esc_attr( $title ); ?>" />
            </label>
        </p>

        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'events_to_display' ) ); ?>">
                <?php esc_html_e( 'How many events to display?', 'cr-gig-calendar' ); ?>
                <input style="width:30px;"
                    id="<?php echo esc_attr( $this->get_field_id( 'events_to_display' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'events_to_display' ) ); ?>"
                    type="number" min="1" value="<?php echo esc_attr( $events_to_display ); ?>" />
            </label>
        </p>

        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'display_when_empty' ) ); ?>">
                <input id="<?php echo esc_attr( $this->get_field_id( 'display_when_empty' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'display_when_empty' ) ); ?>"
                    type="checkbox" value="1" <?php checked( $display_when_empty ); ?> />
                <?php esc_html_e( 'Display the widget even when there are no upcoming events.', 'cr-gig-calendar' ); ?>
            </label>
        </p>

        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'widget_date_format' ) ); ?>">
                <?php esc_html_e( 'Date Format:', 'cr-gig-calendar' ); ?>
                <input style="width:70px;"
                    id="<?php echo esc_attr( $this->get_field_id( 'widget_date_format' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'widget_date_format' ) ); ?>"
                    type="text" value="<?php echo esc_attr( $widget_date_format ); ?>" />
            </label>
        </p>

        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'calendar_link' ) ); ?>">
                <input id="<?php echo esc_attr( $this->get_field_id( 'calendar_link' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'calendar_link' ) ); ?>"
                    type="checkbox" value="1" <?php checked( $calendar_link ); ?> />
                <?php esc_html_e( 'Add a link to the event calendar.', 'cr-gig-calendar' ); ?>
            </label>
        </p>

        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'link_text' ) ); ?>">
                <?php esc_html_e( 'Link Text', 'cr-gig-calendar' ); ?>:
                <input class="widefat"
                    id="<?php echo esc_attr( $this->get_field_id( 'link_text' ) ); ?>"
                    name="<?php echo esc_attr( $this->get_field_name( 'link_text' ) ); ?>"
                    type="text" value="<?php echo esc_attr( $link_text ); ?>" />
            </label>
        </p>

        <?php
    }
}


add_action('widgets_init', function(){ if (!class_exists('GigCalendarWidget') && exists(table())) register_widget(LegacyWidget::class); }, 99);
