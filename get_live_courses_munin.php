#!/usr/bin/php
<?php
/**
 * Collect the number of distinct courses entered on each Chamilo portal.
 * Run from cron, with and without "config", for get_live_courses_munin_proxy.php.
 *
 * AGPLv3
 */
require_once __DIR__.'/chamilo_portals.lib.php';
$bd = '/var/www';
$sub = '/www';
$last_connect_minutes = 5;
$connections = [];
foreach (get_portals($bd, $sub) as $portal) {
    // In 1.9 the course is identified by its code and login_course_date has no index.
    if (!empty($portal['version']) && version_compare($portal['version'], '1.10', '<')) {
        $query = "SELECT count(DISTINCT course_code) FROM ("
            ."SELECT course_code, login_course_date FROM track_e_course_access "
            ."ORDER BY course_access_id DESC LIMIT ".get_last_rows()
            .") last_rows WHERE login_course_date >= :since";
    } else {
        $query = "SELECT count(DISTINCT c_id) FROM track_e_course_access WHERE login_course_date >= :since";
    }
    $connections[$portal['name']] = count_in_portal($portal, $query, $last_connect_minutes);
}
$output = '';
if (!empty($argv[1]) && $argv[1] == 'config') {
    $output .= "graph_title Chamilo live courses\n";
    $output .= "graph_args --lower-limit 0\n";
    $output .= "graph_category chamilo\n";
    $output .= "graph_info Number of distinct courses entered in the last $last_connect_minutes minutes on each Chamilo portal.".get_exclusions_info()."\n";
    $output .= "graph_vlabel Courses in last $last_connect_minutes min\n";
    $output .= "graph_scale off\n";
    $connections['Total'] = 0;
    foreach ($connections as $portal => $num) {
        $output .= "portal$portal.label Host $portal\n";
        $output .= "portal$portal.draw LINE2\n";
    }
    save_output('get_live_courses_config', $output);
    exit;
}
if (!empty($connections)) {
    $connections['Total'] = in_array('U', $connections, true) ? 'U' : array_sum($connections);
    foreach ($connections as $portal => $num) {
        $output .= "portal$portal.value $num\n";
    }
}
save_output('get_live_courses', $output);
