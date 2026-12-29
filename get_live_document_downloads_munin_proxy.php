#!/usr/bin/php
<?php
$doc = <<<CUT
=head1 NAME

chamilo_live_document_downloads - Munin plugin to monitor the number of documents downloaded/seen on Chamilo portals.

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

The plugin shows the number of documents downloaded/seen at any given time 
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

require_once __DIR__.'/chamilo_portals.lib.php';
if (!empty($argv[1]) && $argv[1] == 'config') {
    // Global Munin attr., see http://munin-monitoring.org/wiki/protocol-config
    print_output('get_live_document_downloads_config');
    exit;
}
print_output('get_live_document_downloads');

