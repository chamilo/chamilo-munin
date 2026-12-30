Chamilo Munin 3.0 (unreleased)
============================
* Add support for Chamilo 2.x and 3.x, which are configured in a .env file
* Move the search for portals and the database connection to chamilo_portals.lib.php
* Compare dates in a way that lets MariaDB and MySQL use indexes
* Make the charts of document downloads and exam users much faster on big portals, by reading only the last 10,000 rows (chamilo_last_rows)
* Do not run the queries for the titles and labels of the charts, only for their values
* Add a way to exclude a portal from some charts only, in exclusions.conf
* Use the database port of configuration.php, if any
* Fix one portal with a failing query stopping the whole script on PHP 8
* Fix portals with a failing query showing 0: they, and the totals that include them, are now unknown (a gap in the chart)
* Fix charts showing the same values until munin-node restarts, when systemd gives it a private /tmp

Backwards incompatible changes
------------------------------
* The *_munin.php and *_munin_proxy.php scripts now need chamilo_portals.lib.php in the same directory
* The results are now in /var/lib/munin-node/plugin-state/munin/ instead of /tmp/: run the cron jobs as the munin user (or root). You can delete the old /tmp/get_* files
* The *_munin_proxy.php scripts no longer run the *_munin.php ones when their results are missing: the cron jobs are required
* If you made copies of get_connected_users_5_munin.php and get_connected_users_5_munin_proxy.php for other numbers of minutes, make them again to get Chamilo 2.x and 3.x support and the new location of the results

Chamilo Munin 2.4 (20190920)
============================
* Add check for subdirectories exclusions from tracking

Chamilo Munin 2.3 (20180713)
============================
* Fix damaging typo in previous release

Chamilo Munin 2.2 (20180713)
============================
* Increased error management

Chamilo Munin 2.1 (20170619)
============================
* Use PDO for database connections to avoid issues with PHP 7.1

Chamilo Munin 2.0 (20160714)
============================
* Update for Chamilo 1.10 and PHP 7

Chamilo Munin 0.6 (20141009)
============================
* Fix issue with script name in new feature of get_connected_users_x

Chamilo Munin 0.5 (20141009)
============================
* Add mechanism to guess number of minutes from the script name in get_connected_users

Chamilo Munin 0.4 (20141009)
============================
* Fix proxy scripts to load relative path if file not found
* Add flexibility to copy connected_users script for different time versions
* Changed default connected_users time window to 5 minutes (instead of 1)

Backwards incompatible changes
------------------------------
* Change in connected_users script requires a change in symbolic link in /etc/munin/plugins to add number of minutes (5 by default)

Chamilo Munin 0.3
=================
* Upload to Github
* Add more charts
* Document suggested install procedure

Chamilo Munin 0.2
=================
* Add proxy scripts to avoid computing results on the fly

Chamilo Munin 0.1
=================
* Initial scripts creation
