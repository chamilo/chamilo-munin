#!/usr/bin/php
<?php
$doc = <<<CUT
=head1 NAME

chamilo_live_exams - Munin plugin to monitor the number of live users taking an exam on Chamilo portals.

=head1 APPLICABLE SYSTEMS

Chamilo 1.*, 2.* and 3.* web applications.

=head1 CONFIGURATION

The plugin needs access to the root web directory /var/www (or any other given
path) in order to scan for Chamilo installations. It also offers a way to 
define subdirs if your Chamilo portals are generally stored under two folder
levels inside /var/www/. The plugin also needs the possibility to execute PHP
on the command line (php-cli package) and to connect to a MySQL database
(php5-mysql package).

=head1 INTERPRETATION

The plugin shows the number of users giving a live exam at any given time 
for any Chamilo portal, indicating the URL of the corresponding portal.

=head1 MAGIC MARKERS

  #%# family=auto
  #%# capabilities=autoconf

=head1 BUGS

None known of

=head1 VERSION

  0.2

=head1 AUTHOR

Yannick Warnier <yannick.warnier@beeznest.com>

=head1 LICENSE

AGPLv3

=cut
CUT;

ini_set('error_reporting', 'E_ALL & ~E_WARNING & ~E_NOTICE');
require_once __DIR__.'/chamilo_portals.lib.php';
$bd = '/var/www';
$sub = '/www';
$last_connect_minutes = 5;
$connections = [];
foreach (get_portals($bd, $sub) as $portal) {
    // The table is called exercices in 1.9.* and exercises after
    $table = 'track_e_exercises';
    if ($portal['version'] !== null && version_compare($portal['version'], '1.10.0', '<')) {
        $table = 'track_e_exercices';
    }
    $query = "SELECT count(distinct(exe_user_id)) FROM (SELECT exe_user_id, exe_date FROM $table ORDER BY exe_id DESC LIMIT ".get_last_rows().") last_rows WHERE exe_date >= :since";
    $connections[$portal['name']] = count_in_portal($portal, $query, $last_connect_minutes);
}
$output = '';
if (!empty($argv[1]) && $argv[1] == 'config') {
    // Global Munin attr., see http://munin-monitoring.org/wiki/protocol-config
    $output .= "graph_title Chamilo live exam users v2\n";
    $output .= "graph_args --lower-limit 0\n";
    $output .= "graph_category chamilo\n";
    $output .= "graph_info This graph shows the number of users taking a live exam on Chamilo portals over time.".get_exclusions_info()."\n";
    $output .= "graph_vlabel Users in last $last_connect_minutes min\n";
    $output .= "graph_scale off\n";
    $total = 0;
    foreach ($connections as $portal => $num) {
        $total += $num;
    }
    $connections['Total'] = $total;
    foreach ($connections as $portal => $num) {
        $output .= "portal$portal.label Host $portal\n";
//    echo "portal$portal.type DERIVE\n";
        //echo "portal$portal.max 500\n";
//    echo "portal$portal.min 0\n";
//    echo "portal$portal.max 500\n";
        $output .= "portal$portal.warning 8000\n";
        $output .= "portal$portal.critical 12500\n";
        $output .= "portal$portal.draw LINE2\n";
    }
    save_output('get_live_exam_users_config', $output);
    exit;
}
if (is_array($connections) && count($connections) > 0) {
    $total = 0;
    foreach ($connections as $portal => $num) {
        $total += $num;
    }
    $connections['Total'] = $total;
    foreach ($connections as $portal => $num) {
        $output .= "portal$portal.value $num\n";
    }
}
save_output('get_live_exam_users', $output);
