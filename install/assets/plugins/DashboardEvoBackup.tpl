/**
 * DashboardEvoBackup
 *
 * EvoBackup dashboard widget: last database and files backup
 *
 * @author    Nicola Lambathakis
 * @category    plugin
 * @version    2.0.0
 * @license	   http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @events OnManagerWelcomeHome
 * @internal    @installset base
 * @internal    @modx_category Dashboard
 * @author      Nicola Lambathakis http://www.tattoocms.it/
 * @documentation Requirements: EvoBackup 2.0 module, Evolution CMS 1.4.x or 3.x
 * @lastupdate  14/12/2026
 * @internal    @properties {"wdgVisibility":[{"label":"Show widget for","type":"menu","value":"All","default":"All","desc":"users also need the bk_manager permission","options":"All,AdminOnly,AdminExcluded,ThisRoleOnly,ThisUserOnly"}],"ThisRole":[{"label":"Show only for this role","type":"string","value":"","default":"","desc":"role id (ThisRoleOnly)"}],"ThisUser":[{"label":"Show only for this user","type":"string","value":"","default":"","desc":"username (ThisUserOnly)"}],"wdgTitle":[{"label":"Widget title","type":"string","value":"EvoBackup","default":"EvoBackup","desc":""}],"wdgicon":[{"label":"Widget icon","type":"string","value":"fa-download","default":"fa-download","desc":""}],"wdgposition":[{"label":"Widget position","type":"list","value":"1","default":"1","desc":"","options":"1,2,3,4,5,6,7,8,9,10"}],"wdgsizex":[{"label":"Widget width","type":"list","value":"12","default":"12","desc":"","options":"12,6,4,3"}],"showArchiveBkp":[{"label":"Show last files backup","type":"menu","value":"yes","default":"yes","desc":"","options":"yes,no"}],"DaysAlert":[{"label":"Alert when backups are older than (days)","type":"string","value":"7","default":"7","desc":"0 = no alert"}]}
 */

/**
 * DashboardEvoBackup 2.0.0 - Evolution CMS 1.4.x and 3.x
 * Requires the EvoBackup 2.0 module
 */
return include (defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH) . 'assets/plugins/dashboardbackup/dashboardevobackup.plugin.php';
