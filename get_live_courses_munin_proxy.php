#!/usr/bin/php
<?php
$doc = <<<CUT
=head1 NAME

chamilo-live-courses - Munin plugin to monitor the number of courses entered on Chamilo portals.

=head1 CONFIGURATION

Run get_live_courses_munin.php from cron every five minutes, with and without
the config argument. This plugin reads the results saved by that script.

=head1 INTERPRETATION

Each course is counted once per portal if it has at least one new course
access in the last five minutes, regardless of the number of users or sessions.

=head1 LICENSE

AGPLv3

=cut
CUT;

require_once __DIR__.'/chamilo_portals.lib.php';
if (!empty($argv[1]) && $argv[1] == 'config') {
    print_output('get_live_courses_config');
    exit;
}
print_output('get_live_courses');
