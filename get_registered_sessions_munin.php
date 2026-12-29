#!/usr/bin/php
<?php
$doc = <<<CUT
=head1 NAME

chamilo_registered_sessions - Munin plugin to monitor the number of sessions created on Chamilo portals.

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

The plugin shows the number of sessions at any given time for any
Chamilo portal, indicating the URL of the corresponding portal.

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
$query = "SELECT count(*) FROM session";
$connections = [];
foreach (get_portals($bd, $sub) as $portal) {
    $connections[$portal['name']] = count_in_portal($portal, $query);
}
$output = '';
if (!empty($argv[1]) && $argv[1] == 'config') {
    // Global Munin attr., see http://munin-monitoring.org/wiki/protocol-config
    $output .= "graph_title Chamilo registered sessions\n";
    //$output .= "graph_args --lower-limit 0\n";
    $output .= "graph_args --lower-limit 0 --base 1000 --logarithmic'\n";
    $output .= "graph_category chamilo\n";
    $output .= "graph_info This graph shows the number of sessions created on Chamilo portals over time.".get_exclusions_info()."\n";
    $output .= "graph_vlabel Registered sessions\n";
    $output .= "graph_scale off\n";
    foreach ($connections as $portal => $num) {
        $warning = 100000;
        $critical = 200000;
        $output .= "portal$portal.label Host $portal\n";
//    $output .= "portal$portal.type DERIVE\n";
        //$output .= "portal$portal.max 500\n";
//    $output .= "portal$portal.min 0\n";
//    $output .= "portal$portal.max 11000\n";
        $output .= "portal$portal.warning $warning\n";
        $output .= "portal$portal.critical $critical\n";
        $output .= "portal$portal.draw LINE2\n";
    }
    file_put_contents('/tmp/get_registered_sessions_config', $output);
    exit;
}
if (is_array($connections) && count($connections) > 0) {
    foreach ($connections as $portal => $num) {
        $output .= "portal$portal.value $num\n";
    }
}
file_put_contents('/tmp/get_registered_sessions', $output);
