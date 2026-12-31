<?php
/**
 * Functions shared by the *_munin.php scripts: find the Chamilo portals of this
 * server, whatever their version, and count things in their databases.
 *
 * This file is not a Munin plugin, but it must be in the same directory as the
 * *_munin.php and *_munin_proxy.php scripts.
 */

// Where the *_munin.php scripts leave their results for the *_munin_proxy.php
// ones. Not /tmp: systemd often gives munin-node a private one, where it does not
// see the files written by cron. munin-node creates this directory, for plugins
// running as the munin user.
const OUTPUT_DIR = '/var/lib/munin-node/plugin-state/munin';

/**
 * Find the Chamilo portals in $bd/[something]$sub and connect to their databases.
 * Portals that are excluded, not installed or not reachable are skipped.
 *
 * @param string $bd  Default base directory, e.g. /var/www
 * @param string $sub Default path of Chamilo inside each subdirectory, e.g. /www
 *
 * @return Generator Arrays with keys 'name' (as used in Munin fields),
 *                   'version' (null if unknown, for Chamilo 2 and later) and 'dbh' (PDO)
 */
function get_portals($bd, $sub)
{
    $baseDir = getenv('chamilo_base_dir');
    if ($baseDir !== false && $baseDir !== '') {
        $bd = $baseDir;
    }
    // An empty value means Chamilo is directly in the portal's directory.
    $subDir = getenv('chamilo_sub_dir');
    if ($subDir !== false) {
        $subDir = trim($subDir, '/');
        $sub = $subDir === '' ? '' : '/'.$subDir;
    }

    $exclusions = get_exclusions();
    foreach (scandir($bd) as $dir) {
        //skip system directories
        if (substr($dir, 0, 1) == '.' or $dir == 'lost+found') {
            continue;
        }
        //skip directories that are in the exclusions file
        if (in_array(trim($dir), $exclusions)) {
            continue;
        }
        $root = $bd.'/'.$dir.$sub;
        // Look for .env first: a portal upgraded in place from 1.11 may still
        // have its old configuration.php
        $config = get_env_config($root);
        if ($config === null) {
            $config = get_legacy_config($root);
        }
        if ($config === null || empty($config['user']) || empty($config['name'])) {
            continue;
        }
        $dsn = 'mysql:dbname='.$config['name'].';host='.$config['host'];
        if (!empty($config['port'])) {
            $dsn .= ';port='.$config['port'];
        }
        try {
            $dbh = new PDO($dsn, $config['user'], $config['password']);
            // PHP 8 throws exceptions by default. Do so on all versions
            $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $url = $config['url'];
            if ($url === null) {
                $url = get_main_url($dbh);
            }
        } catch (PDOException $e) {
            error_log('Failed to connect to database '.$config['name'].': '.$e->getMessage().' in '.$root);
            continue;
        }
        yield [
            'name' => get_portal_name($url, $dir),
            'version' => $config['version'],
            'dbh' => $dbh,
        ];
    }
}

/**
 * Run a "SELECT count(...)" query on a portal.
 *
 * With the "config" argument, the scripts only write titles and labels, which do
 * not need the counts: return 0 without running the query.
 *
 * @param array  $portal  One of the items given by get_portals()
 * @param string $query   Can use :since, for the (UTC) date $minutes minutes ago
 * @param int    $minutes Only for queries using :since
 *
 * @return int The count, or 0 if the query failed or was not needed
 */
function count_in_portal($portal, $query, $minutes = null)
{
    if (isset($_SERVER['argv'][1]) && $_SERVER['argv'][1] == 'config') {
        return 0;
    }
    try {
        $params = [];
        if ($minutes !== null) {
            // Compute the date first, so MariaDB compares columns with a constant
            // and can use an index. Chamilo stores dates in UTC.
            $res = $portal['dbh']->query('SELECT UTC_TIMESTAMP() - INTERVAL '.intval($minutes).' MINUTE');
            $params['since'] = $res->fetchColumn();
        }
        $res = $portal['dbh']->prepare($query);
        $res->execute($params);

        return (int) $res->fetchColumn();
    } catch (PDOException $e) {
        error_log('Query failed on '.$portal['name'].': '.$e->getMessage());

        return 0;
    }
}

/**
 * Get how many of the last rows to read in tables without an index on their
 * dates, instead of reading them whole. It must be more than a portal adds in 5
 * minutes. Can be set with the environment variable chamilo_last_rows.
 *
 * @return int
 */
function get_last_rows()
{
    $rows = (int) getenv('chamilo_last_rows');

    return $rows > 0 ? $rows : 10000;
}

/**
 * Get the subdirectories to skip, according to exclusions.conf: those alone on
 * their line, and those followed by the name of this chart.
 *
 * @param bool $chart_only Only get those followed by the name of this chart
 *
 * @return array
 */
function get_exclusions($chart_only = false)
{
    $file = __DIR__.'/exclusions.conf';
    if (!is_file($file) || !is_readable($file)) {
        return [];
    }

    // e.g. live_document_downloads for get_live_document_downloads_munin.php
    $chart = preg_replace('/^get_(.+)_munin\.php$/', '$1', basename($_SERVER['SCRIPT_FILENAME']));
    $exclusions = [];
    foreach (file($file) as $line) {
        $charts = preg_split('/\s+/', trim($line));
        $dir = array_shift($charts);
        //skip comments, which may contain an example
        if (substr($dir, 0, 1) == '#') {
            continue;
        }
        if (in_array($chart, $charts) || (empty($charts) && !$chart_only)) {
            $exclusions[] = $dir;
        }
    }

    return $exclusions;
}

/**
 * Get a sentence for graph_info about the portals that are excluded from this
 * chart only, as nothing else on the chart shows that they are missing.
 *
 * @return string Empty if there are none
 */
function get_exclusions_info()
{
    $exclusions = get_exclusions(true);
    if (empty($exclusions)) {
        return '';
    }

    return ' Not included: '.implode(', ', $exclusions).'.';
}

/**
 * Get the database settings of a Chamilo 2.x or 3.x portal.
 *
 * @param string $root Root directory of Chamilo
 *
 * @return array|null Null if there is no such (installed) portal
 */
function get_env_config($root)
{
    if (!is_file($root.'/.env')) {
        return null;
    }
    if (!is_readable($root.'/.env')) {
        error_log('Cannot read '.$root.'/.env');

        return null;
    }
    // Same files and same order as Symfony: the last ones win
    $env = parse_env_file($root.'/.env');
    $env = array_merge($env, parse_env_file($root.'/.env.local'));
    if (!empty($env['APP_ENV'])) {
        $name = $env['APP_ENV'];
        $env = array_merge($env, parse_env_file($root.'/.env.'.$name));
        $env = array_merge($env, parse_env_file($root.'/.env.'.$name.'.local'));
    }
    if (!isset($env['APP_INSTALLED']) || $env['APP_INSTALLED'] !== '1') {
        return null;
    }
    $env += [
        'DATABASE_HOST' => 'localhost',
        'DATABASE_PORT' => '',
        'DATABASE_NAME' => '',
        'DATABASE_USER' => '',
        'DATABASE_PASSWORD' => '',
    ];

    return [
        'host' => $env['DATABASE_HOST'],
        'port' => $env['DATABASE_PORT'],
        'name' => $env['DATABASE_NAME'],
        'user' => $env['DATABASE_USER'],
        'password' => $env['DATABASE_PASSWORD'],
        'url' => null, // only in database
        'version' => null,
    ];
}

/**
 * Get the database settings of a Chamilo 1.x portal.
 *
 * @param string $root Root directory of Chamilo
 *
 * @return array|null Null if there is no such portal, or if it is not supported
 */
function get_legacy_config($root)
{
    // Chamilo 1.10+
    $file = $root.'/app/config/configuration.php';
    if (!is_file($file)) {
        // Chamilo 1.9
        $file = $root.'/main/inc/conf/configuration.php';
    }
    if (!is_file($file) || !is_readable($file)) {
        return null;
    }
    // Virtual Chamilo plugin not supported yet, skip such portals
    if (preg_match('/Virtual::/', file_get_contents($file))) {
        return null;
    }
    $_configuration = [];
    if ((include $file) === false) {
        return null;
    }
    $_configuration += [
        'db_host' => 'localhost',
        'db_port' => '',
        'main_database' => '',
        'db_user' => '',
        'db_password' => '',
        'root_web' => '',
        'system_version' => '',
    ];

    return [
        'host' => $_configuration['db_host'],
        'port' => $_configuration['db_port'],
        'name' => $_configuration['main_database'],
        'user' => $_configuration['db_user'],
        'password' => $_configuration['db_password'],
        'url' => $_configuration['root_web'],
        'version' => $_configuration['system_version'],
    ];
}

/**
 * Read the variables of a .env file, without executing anything. References to
 * other variables (${OTHER}) and commands ($(command)) are left as they are.
 *
 * @param string $file
 *
 * @return array Empty if the file does not exist or is not readable
 */
function parse_env_file($file)
{
    $env = [];
    if (!is_file($file) || !is_readable($file)) {
        return $env;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        if (!preg_match('/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', $line, $matches)) {
            continue;
        }
        // A value is a sequence of 'quoted', "quoted" and unquoted parts, up to
        // the first space. The Chamilo installer writes it's as 'it'\''s'
        preg_match_all('/\G(?:\'([^\']*)\'|"((?:[^"\\\\]|\\\\.)*)"|((?:[^\s\'"\\\\]|\\\\.)+))/', $matches[2], $parts, PREG_SET_ORDER);
        $value = '';
        foreach ($parts as $part) {
            if (isset($part[3])) {
                $value .= preg_replace('/\\\\(["\'\\\\])/', '$1', $part[3]);
            } elseif (isset($part[2])) {
                $value .= preg_replace('/\\\\(["\\\\$])/', '$1', $part[2]);
            } else {
                $value .= $part[1];
            }
        }
        $env[$matches[1]] = $value;
    }

    return $env;
}

/**
 * Get the main URL of a Chamilo 2.x or 3.x portal.
 *
 * @param PDO $dbh
 *
 * @return string
 */
function get_main_url($dbh)
{
    return (string) $dbh->query('SELECT url FROM access_url ORDER BY id LIMIT 1')->fetchColumn();
}

/**
 * Get the name of a portal, for use in Munin fields.
 *
 * @param string $url URL of the portal
 * @param string $dir Subdirectory of the portal, used if the URL was never configured
 *
 * @return string
 */
function get_portal_name($url, $dir)
{
    $name = rtrim(preg_replace('#^https?://#', '', $url), '/');
    // Chamilo 2 keeps http://localhost/ until an administrator changes it.
    // Several portals can be in this case, so it does not identify them.
    if ($name === '' || $name === 'localhost') {
        $name = $dir;
    }

    return str_replace('.', '_', $name);
}

/**
 * Save the results of a *_munin.php script.
 *
 * @param string $name   Name of the file
 * @param string $output
 */
function save_output($name, $output)
{
    if (@file_put_contents(OUTPUT_DIR.'/'.$name, $output) === false) {
        error_log('Cannot write '.OUTPUT_DIR.'/'.$name);
    }
}

/**
 * Print the results saved by a *_munin.php script.
 *
 * @param string $name Name of the file
 */
function print_output($name)
{
    if (@readfile(OUTPUT_DIR.'/'.$name) === false) {
        error_log('Cannot read '.OUTPUT_DIR.'/'.$name.': check the cron job of the *_munin.php scripts');
    }
}
