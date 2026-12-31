# Munin scripts for Chamilo 1.9 to 3.x #

This repository contains a few interesting scripts for Chamilo administrators
who use [Munin](https://github.com/munin-monitoring/munin "Munin on Github") 
and want to be informed about what's going on in their Chamilo portals.
Feel free to download, extend, and contribute back by forking this repository
and sending pull requests!

Ideally, once working, the Munin chart will look something like this (here 
with more than 20 portals on the same server).

![Munin chart for active users by portal](chamilo_active_users-day.png "Munin chart for active users by portal")

# Licensing #

These scripts are available under the GNU/AGPL license. Check the LICENSE file
for details.
Between other things, it is expected for you to contribute any modification 
or derived work from these scripts you made for yourself, to anyone able to 
access the resulting charts and kindly asking you to provide the code for 
the modifications. This is to ensure a snowball effect whereby you save some 
time downloading these scripts, and in return make others save time by sharing
your own work.

# Installation #

To install, please follow the few steps below...

## Prerequisites ##

To run the following scripts, you will need:
* a working munin-node installation
* the PHP CLI (Command Line Interface) interpreter installed (check that just by launching "php -m" from the command line - if it gives you a list of modules, you're good to go)
* support for PHP's PDO extension
* Chamilo 1.9.x, 1.10.x, 1.11.x, 2.x or 3.x folders, using a MySQL or MariaDB database, located in /var/www/[something]/www/. If this isn't the structure of your directories, you'll have to change the first variables in all &#95;munin.php files) 
* to be logged in as administrator (root) or issue all commands with the "sudo" prefix. This is because most of the commands below are actually administration commands, so most of them require administrator privileges

If your configuration does not put the Chamilo folders in
 /var/www/[something]/www/, at this stage, you will have to hack the 
 "&#95;munin.php" scripts below to make sure the $bd and $sub variables 
 (around line 50) are configured correctly.

For Chamilo 2.x and 3.x, the scripts read the database settings from the .env
file at the root of Chamilo (and .env.local, if any), so the user who runs them
("munin" in the cron example below) must be able to read it. If they cannot,
they report "Cannot read [...]/.env". The name of the portal on the charts comes
from its main URL in the database, or from its directory name if that URL is still
http://localhost/.

## Store this folder somewhere ##

You can store this folder on your server, pretty much anywhere you like as long
as this doesn't prevent Munin from reaching them.
We find that storing them in your home directory or in /usr/local/share is
usually a good place.
Keep chamilo_portals.lib.php in the same folder as the "&#95;munin.php" scripts:
they all need it.
Let's say, for the sake of this example, that you store them in the 
/usr/local/share folder, under /usr/local/share/chamilo-munin/.

## Cron ##

Because sometimes your servers might be overloaded, and because some of the
queries in the munin plugins might take more than a second to generate an
answer, we found that using a cron task to generate the results, then checking 
them out with the munin plugin is usually the best strategy. This is why we
created the "&#95;proxy.php" scripts.

The scripts that end with "&#95;munin.php" are the scripts that do the real 
work, and store the results in /var/lib/munin-node/plugin-state/munin/, while
the "&#95;munin&#95;proxy.php" scripts just fetch the files written there and give
them to the Munin server. This directory comes with munin-node, and only the
"munin" user can write to it. The results are not in /tmp/ because systemd often
gives munin-node a private /tmp/, where it cannot see the files written by cron.
This results, for us, in much better (more reliable) charting of graphs. Feel
free to update the scripts if that doesn't suit you. They're usually quite easy
to setup, so that shouldn't be a problem.

To set your cron up, create (as root) the /etc/cron.d/chamilo-munin file and add
the following inside it (we need to execute each script every 5 minutes to give
valuable data to Munin, and we want to do that a little bit before the rounded
5 minutes to ensure the data is ready when Munin fetches it):

    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_connected_users_5_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_connected_users_5_munin.php
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_registered_courses_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_registered_courses_munin.php
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_registered_users_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_registered_users_munin.php
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_registered_sessions_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_registered_sessions_munin.php
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_live_answers_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_live_answers_munin.php
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_live_exam_users_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_live_exam_users_munin.php
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_live_courses_munin.php config
    3,8,13,18,23,28,33,38,43,48,53,58 * * * *	munin /usr/local/share/chamilo-munin/get_live_courses_munin.php

Each time, we also call the "config" part of the plugin. Although this is not 
something that changes very often, it just writes an "almost-static" 1-10KB file
to this directory, and it shouldn't take too long to process. Feel free to change the
periodicity of these files to 1 day, if you like. This being said, Munin needs
this file to be there, so make sure you don't clean this directory and
then regenerate those files only the next day or so, as your charts would be 
empty during that time.

While you are configuring the rest, below, these scripts are likely to already 
be run once, but if you want to make sure they can, just execute the scripts
in PHP from the command line, as the "munin" user:

    $ cd /usr/local/share/chamilo-munin/
    $ sudo -u munin php get_registered_users_munin.php config
    $ sudo -u munin php get_registered_users_munin.php

This should create the corresponding files in this directory, so issuing the
following:

    $ cat /var/lib/munin-node/plugin-state/munin/get_registered_users_config
    $ cat /var/lib/munin-node/plugin-state/munin/get_registered_users

...should give you some data already (greater than 0 if your Chamilo portals
are already running).

Also, make sure the "munin" user can actually execute those scripts. If you don't see any result coming into this directory, change the "munin" user in the cron file to root.

## Symlinks ##

Munin (at least in well-organized distributions) works by symlinking (symbolic 
linking) Munin scripts into a specific folder. This allows you to have a lot of
Munin scripts on your system but only enable those which are the most important.
For example, on Debian, active scripts will be linked from /etc/munin/plugins.

You only need to link the &#95;munin&#95;proxy.php scripts, as these are the 
ones that recover the information for you (the non-proxy ones will generate 
that info based on the cron process).

    $ cd /etc/munin/plugins/
    $ ln -s /usr/local/share/chamilo-munin/get_connected_users_5_munin_proxy.php chamilo-connected-users-5
    $ ln -s /usr/local/share/chamilo-munin/get_live_answers_munin_proxy.php chamilo-live-answers
    $ ln -s /usr/local/share/chamilo-munin/get_live_exam_users_munin_proxy.php chamilo-live-exam-users
    $ ln -s /usr/local/share/chamilo-munin/get_live_courses_munin_proxy.php chamilo-live-courses
    $ ln -s /usr/local/share/chamilo-munin/get_registered_courses_munin_proxy.php chamilo-registered-courses
    $ ln -s /usr/local/share/chamilo-munin/get_registered_users_munin_proxy.php chamilo-registered-users
    $ ln -s /usr/local/share/chamilo-munin/get_registered_sessions_munin_proxy.php chamilo-registered-sessions

Or, to make it *really* easy for you to configure, you can launch the setup.php
script (as root). It will detect where you put the scripts and add the links in
/etc/munin/plugins/ (make sure the links have to go there on your distribution
before you execute it).

As you can see, we gave slightly different names to the links than the scripts
themselves, just to ensure the scripts are called with a "chamilo" prefix and
are more easily identified in the logs.

The get_connected_users script is built so as to allow to multiply the charts, 
for example checking for connected users in the last 5, 30 and 120 minutes.
To do this, just make a copy of the script with "5" in the name to other
scripts with the same name except for the 5 (both "munin" and "munin_proxy"
scripts). The scripts will change depending on their name.

For example:
    $ cd /usr/local/share/chamilo-munin
    $ cp get_connected_users_5_munin.php get_connected_users_30_munin.php
    $ cp get_connected_users_5_munin_proxy.php get_connected_users_30_munin_proxy.php
    $ cd /etc/munin/plugins/
    $ ln -s /usr/local/share/chamilo-munin/get_connected_users_30_munin_proxy.php chamilo-connected-users-30

## Checking your setup ##

If you have configured everything correctly, you should now be able to issue 
a munin-run command and get results:

    $ munin-run chamilo-connected-users
    portal/portal1.chamilo.org.value 15
    portal/portal2.chamilo.org.value 214
    portal/portal3.chamilo.org.value 28

If you got this, then it is likely all your scripts will start drawing charts 
in the next 5-10 minutes. Well done!

## Exclusions ##

By default, this plugin assumes all Chamilo portals are in 
/var/www/[domain]/www, and it gets and tracks all of them. To exclude some of
those directories from tracking, use the exclusions.conf file 
(exclusions.dist.conf provided as a template) and define each subdirectory you
want to exclude on its own line.

To exclude a directory from some charts only, add the names of these charts after
it, separated by spaces. The name of a chart is the name of its script without
"get&#95;" and "&#95;munin.php". For example, this keeps a big portal out of the
chart of document downloads, but not out of the others:

    test.domain.com live_document_downloads

The scripts do not connect to the database of a portal for the charts it is
excluded from. Its name appears after "Not included" in the description of these
charts, and their total does not count it.

## Notes ##

The Virtual Chamilo plugin is not supported by this module. As such, if a portal using Virtual Chamilo is detected
(by scanning ) for the corresponding lines in configuration.php, it will simply be ignored.

Only MySQL and MariaDB databases are supported: portals using PostgreSQL or SQLite do not appear on the charts (see
[issue #11](https://github.com/chamilo/chamilo-munin/issues/11)).

## Live courses ##

The chamilo-live-courses chart counts the distinct courses entered on each
portal in the last 5 minutes, using login_course_date in track_e_course_access.
If several users enter the same course, even in different sessions, it counts
once on that portal. The total is the sum of the portal counts.

## Big portals ##

Some of Chamilo's biggest tables have no index on their dates, such as
track_e_downloads. The charts of document downloads and of exam users only read
the last 10,000 rows of their table, so they are fast on portals of any size, but
they cannot count more than that in 5 minutes. If your portal is that busy, set
another number at the top of /etc/cron.d/chamilo-munin:

    chamilo_last_rows=50000

On Chamilo 1.9 the live courses chart uses the same limit because the date
has no index. On Chamilo 1.10 and later it checks all entries in the 5-minute
window using the indexed date.

If a chart is still too slow for a portal, you can exclude the portal from this
chart only: see "Exclusions" above.

## AI-assisted contributions ##

As in Chamilo LMS, contributions assisted by AI are welcome. AGENTS.md has instructions for coding agents.
However, commit messages, pull requests, issues and comments must not promote or refer to a specific AI model or
company: the person who submits them is responsible for them.

## Contact info ##

If you have any question, please use the "Issues" section.
If you are looking for professional services to extend those scripts or set them up for you, please contact the authors at info@beeznest.com (or @beeznest on Twitter) including "Munin" in the topic.
