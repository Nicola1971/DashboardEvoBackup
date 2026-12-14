<?php
/**
 * DashboardEvoBackup 2.0.0 - EvoBackup dashboard widget
 * Evolution CMS 1.4.x and 3.x, PHP 7.4 - 8.4
 *
 * Requires the EvoBackup 2.0 module: same folders and settings, downloads
 * through the module (manager login and bk_manager permission).
 *
 * Included by the plugin code (install/assets/plugins/DashboardEvoBackup.tpl)
 * inside evalPlugin(): plugin properties and $widgets are local variables.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('MODX_BASE_PATH') && !defined('EVO_BASE_PATH')) {
    die('What are you doing? Get out of here!');
}
if (!isset($modx) || !is_object($modx)) {
    $modx = function_exists('evo') ? evo() : evolutionCMS();
}
if (!isset($modx->event->name) || $modx->event->name !== 'OnManagerWelcomeHome') {
    return;
}

// system widgets (and widgets of other plugins) are kept
$widgets = (isset($widgets) && is_array($widgets)) ? $widgets : array();

// ------------------------------------------------------------------ properties
$dwP = array(
    'wdgVisibility'  => isset($wdgVisibility) ? (string)$wdgVisibility : 'All',
    'ThisRole'       => isset($ThisRole) ? trim((string)$ThisRole) : '',
    'ThisUser'       => isset($ThisUser) ? trim((string)$ThisUser) : '',
    'wdgTitle'       => isset($wdgTitle) && (string)$wdgTitle !== '' ? (string)$wdgTitle : 'EvoBackup',
    'wdgicon'        => isset($wdgicon) && (string)$wdgicon !== '' ? (string)$wdgicon : 'fa-download',
    'wdgposition'    => isset($wdgposition) ? (int)$wdgposition : 1,
    'wdgsizex'       => isset($wdgsizex) ? (string)$wdgsizex : '12',
    'showArchiveBkp' => !isset($showArchiveBkp) || (string)$showArchiveBkp !== 'no',
    'DaysAlert'      => isset($DaysAlert) ? (int)$DaysAlert : 7,
);
if (!in_array($dwP['wdgsizex'], array('12', '6', '4', '3'), true)) {
    $dwP['wdgsizex'] = '12';
}

// ------------------------------------------------------------------ who
$dwRole = isset($_SESSION['mgrRole']) ? (int)$_SESSION['mgrRole'] : 0;
$dwUser = isset($_SESSION['mgrShortname']) ? (string)$_SESSION['mgrShortname'] : '';
switch ($dwP['wdgVisibility']) {
    case 'AdminOnly':
        $dwShow = ($dwRole === 1);
        break;
    case 'AdminExcluded':
        $dwShow = ($dwRole !== 1);
        break;
    case 'ThisRoleOnly':
        $dwShow = ($dwP['ThisRole'] !== '' && $dwRole === (int)$dwP['ThisRole']);
        break;
    case 'ThisUserOnly':
        $dwShow = ($dwP['ThisUser'] !== '' && $dwUser === $dwP['ThisUser']);
        break;
    default:
        $dwShow = true;
}
// downloads need the permission of the Backup Manager
if (!$dwShow || !$modx->hasPermission('bk_manager')) {
    $modx->event->output(serialize($widgets));
    return;
}

$dwBase = rtrim(str_replace('\\', '/', defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH), '/') . '/';
$dwPath = $dwBase . 'assets/plugins/dashboardbackup/';
$dwEvb = $dwBase . 'assets/modules/evobackup/';
$dwH = function ($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
};

// language (english first, then the manager language: 1.4 "italian", 3.x "it")
$dwLang = function ($language) use ($dwPath) {
    $_lang = array();
    include $dwPath . 'lang/english.php';
    $map = array('en' => 'english', 'english-british' => 'english', 'it' => 'italian', 'de' => 'german',
        'es' => 'spanish', 'fr' => 'francais', 'nl' => 'nederlands', 'ru' => 'russian', 'uk' => 'ukrainian');
    $language = preg_replace('/-utf-?8$/', '', strtolower((string)$language));
    $language = isset($map[$language]) ? $map[$language] : preg_replace('/[^a-z0-9_-]/', '', $language);
    if ($language !== 'english' && is_file($dwPath . 'lang/' . $language . '.php')) {
        include $dwPath . 'lang/' . $language . '.php';
    }
    return $_lang;
};
$dwManagerLang = method_exists($modx, 'getConfig') ? $modx->getConfig('manager_language') : (isset($modx->config['manager_language']) ? $modx->config['manager_language'] : 'english');
$l = $dwLang($dwManagerLang ?: 'english');

// configuration button
$dwPluginId = 0;
$dwConfig = '';
$dwTitle = $dwH($dwP['wdgTitle']);

// ------------------------------------------------------------------ EvoBackup 2.0
if (!is_file($dwEvb . 'includes/functions.php') || !is_file($dwEvb . 'classes/EvoBackupDumper.php')) {
    $dwBody = '<div class="alert alert-danger" style="margin:0">' . $dwH($l['requires_evobackup']) . '</div>';
} else {
    if (!defined('IN_MANAGER_MODE')) {
        define('IN_MANAGER_MODE', true);
    }
    require_once $dwEvb . 'classes/EvoBackupDumper.php';
    require_once $dwEvb . 'includes/functions.php';

    // module id, module and plugin settings
    $dwModuleId = 0;
    $dwModule = array();
    $dbCfg = evb_db_config($modx);
    if (in_array($dbCfg['driver'], array('mysql', 'mariadb'), true)) {
        try {
            $conn = EvoBackupDumper::open($dbCfg);
            $t = function ($name) use ($dbCfg) {
                return '`' . str_replace('`', '``', $dbCfg['prefix'] . $name) . '`';
            };
            $rs = $conn->query("SELECT id, properties FROM " . $t('site_modules') . " WHERE name = 'EvoBackup' ORDER BY id LIMIT 1");
            if ($rs instanceof mysqli_result) {
                $row = $rs->fetch_assoc();
                $rs->free();
                if ($row) {
                    $dwModuleId = (int)$row['id'];
                    $parsed = $modx->parseProperties((string)$row['properties'], 'EvoBackup', 'module');
                    $dwModule = is_array($parsed) ? $parsed : array();
                }
            }
            $active = isset($modx->event->activePlugin) ? (string)$modx->event->activePlugin : '';
            if ($active !== '') {
                $rs = $conn->query("SELECT id FROM " . $t('site_plugins') . " WHERE name = '" . $conn->real_escape_string($active) . "' AND disabled = 0 LIMIT 1");
                if ($rs instanceof mysqli_result) {
                    $row = $rs->fetch_row();
                    $rs->free();
                    $dwPluginId = $row ? (int)$row[0] : 0;
                }
            }
            $conn->close();
        } catch (Throwable $e) {
            $modx->logEvent(0, 2, 'DashboardEvoBackup: ' . $dwH($e->getMessage()), 'DashboardEvoBackup');
        }
    }

    $dwBackupDir = evb_resolve_dir((isset($dwModule['backup_dir']) && (string)$dwModule['backup_dir'] !== '') ? (string)$dwModule['backup_dir'] : '_evobackup_archives/', $dwBase);
    if (evb_cfg($modx, 'snapshot_path') !== '') {
        $dwSqlDir = rtrim(str_replace('\\', '/', (string)evb_cfg($modx, 'snapshot_path')), '/') . '/';
    } elseif (is_dir($dwBase . 'temp/backup/')) {
        $dwSqlDir = $dwBase . 'temp/backup/';
    } else {
        $dwSqlDir = $dwBase . 'assets/backup/';
    }

    // module links (Evo 3.5.8+: CSRF token)
    $dwCsrf = (defined('EVO_CORE_PATH') && function_exists('csrf_token')) ? (string)csrf_token() : '';
    $dwModuleUrl = 'index.php?a=112&id=' . $dwModuleId . ($dwCsrf !== '' ? '&_token=' . rawurlencode($dwCsrf) : '');

    $dwRow = function ($icon, $label, $dir, $ext, $type) use ($l, $dwH, $dwP, $dwModuleId, $dwModuleUrl) {
        $files = evb_list_files($dir, $ext); // newest first
        if (!count($files)) {
            return '<tr><td><i class="fa ' . $icon . ' text-muted"></i> <b>' . $dwH($label) . '</b></td><td colspan="3" class="text-danger"><i class="fa fa-exclamation-triangle"></i> ' . $dwH($l['no_backup']) . '</td></tr>';
        }
        $f = $files[0];
        $old = ($dwP['DaysAlert'] > 0 && $f['time'] < time() - $dwP['DaysAlert'] * 86400);
        $alert = $old ? ' <span class="text-danger"><i class="fa fa-exclamation-triangle"></i> ' . $dwH(str_replace('[+days+]', (string)$dwP['DaysAlert'], $l['backup_outdated_msg'])) . '</span>' : '';
        $dl = $dwModuleId
            ? '<a title="' . $dwH($l['download']) . '" href="' . $dwH(evb_download_url($dwModuleUrl, $f['name'], $type)) . '"><i class="fa fa-download"></i></a>'
            : '';
        return '<tr><td><i class="fa ' . $icon . ' text-muted"></i> <b>' . $dwH($label) . '</b>: ' . $dwH($f['name']) . '</td>'
            . '<td>' . date('Y-m-d H:i', $f['time']) . $alert . '</td>'
            . '<td>' . $dwH(evb_size($f['size'])) . '</td>'
            . '<td style="text-align:right;" class="actions">' . $dl . '</td></tr>';
    };

    $rows = $dwRow('fa-database', $l['last_db_backup'], $dwSqlDir, 'sql', 'sql');
    if ($dwP['showArchiveBkp']) {
        $rows .= $dwRow('fa-file-archive-o', $l['last_zip_backup'], $dwBackupDir, 'zip', 'zip');
    }
    $dwBody = '<div class="table-responsive"><table class="table data"><thead><tr>'
        . '<th><b>' . $dwH($l['backup_filename']) . '</b></th>'
        . '<th><b>' . $dwH($l['backup_filedate']) . '</b></th>'
        . '<th><b>' . $dwH($l['backup_filesize']) . '</b></th>'
        . '<th style="text-align:right;"><b>' . $dwH($l['download']) . '</b></th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
    if ($dwModuleId) {
        $dwBody .= '<p style="margin:.5rem .75rem .25rem"><a href="' . $dwH($dwModuleUrl) . '" target="main" class="btn btn-secondary btn-sm"><i class="fa fa-download"></i> ' . $dwH($l['open_module']) . '</a></p>';
    }
}

if ($dwPluginId && $modx->hasPermission('edit_plugin')) {
    // same popup of DashboardStats
    $cfgLabel = isset($GLOBALS['_lang']['settings_config']) ? (string)$GLOBALS['_lang']['settings_config'] : 'Configuration';
    $cfgJs = $dwH(addslashes($cfgLabel));
    $mgrUrl = defined('EVO_MANAGER_URL') ? EVO_MANAGER_URL : MODX_MANAGER_URL;
    $dwConfig = ' <a data-toggle="tooltip" href="javascript:;" title="' . $dwH($cfgLabel) . '" class="text-muted pull-right float-right" onclick="parent.modx.popup({url:\'' . $mgrUrl . '?a=102&id=' . $dwPluginId . '&tab=1\',title1:\'' . $cfgJs . '\',icon:\'fa-cog\',iframe:\'iframe\',selector2:\'#tabConfig\',position:\'center center\',width:\'80%\',height:\'80%\',hide:0,hover:0,overlay:1,overlayclose:1})" ><i class="fa fa-cog"></i> </a>';
}

$widgets['DashboardEvoBackup'] = array(
    'menuindex' => $dwP['wdgposition'],
    'id'        => 'DashboardEvoBackup' . $dwPluginId,
    'cols'      => 'col-md-' . $dwP['wdgsizex'],
    'icon'      => $dwH($dwP['wdgicon']),
    'title'     => $dwTitle . $dwConfig,
    'body'      => '<div class="widget-stage">' . $dwBody . '</div>',
    'hide'      => '0',
);
$modx->event->output(serialize($widgets));
return;
