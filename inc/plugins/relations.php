<?php

// Disallow direct access to this file for security reasons
if (!defined("IN_MYBB")) {
    die("Direct initialization of this file is not allowed.");
}

// Profil
$plugins->add_hook("member_profile_end", "relations_profile");

// globale Alert anzeige
$plugins->add_hook('global_intermediate', 'relations_global_alert');

// Alerts
if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
    $plugins->add_hook("global_start", "relations_alerts");
}

// user cp
$plugins->add_hook('usercp_menu', 'relations_usercp_nav', 30);
$plugins->add_hook('usercp_start', 'relations_usercp');

//wer ist wo
$plugins->add_hook('fetch_wol_activity_end', 'relations_user_activity');
$plugins->add_hook('build_friendly_wol_location_end', 'relations_location_activity');


function relations_info()
{
    return array(
        "name" => "Relationsverwaltungssytem",
        "description" => "Hier können Charaktere ihre relations in ihren Profilen verwalten",
        "website" => "",
        "author" => "Ales",
        "authorsite" => "https://github.com/Ales12",
        "version" => "2.0",
        "guid" => "",
        "codename" => "",
        "compatibility" => "18*"
    );
}

function relations_install()
{
    global $db, $mybb, $templates;

    global $db;
    if ($db->engine == 'mysql' || $db->engine == 'mysqli') {
        $db->query("CREATE TABLE `" . TABLE_PREFIX . "relations` (
          `rid` int(10) NOT NULL auto_increment,
          `r_uid` int(10) NOT NULL,
          `r_reuid` int(10) NOT NULL,
          `r_npcname` varchar(500) NOT NULL,
            `r_cat` varchar(500) NOT NULL,
            `r_kind` varchar(500) NOT NULL,
            `r_age` int(10) NOT NULL,
            `r_job` varchar(500) NOT NULL,
            `r_text` varchar(500) NOT NULL,
      `r_ok` int(10) NOT NULL DEFAULT 0,
          PRIMARY KEY (`rid`)
        ) ENGINE=MyISAM" . $db->build_create_table_collation());
    }
    // Einstellungen
    global $db, $mybb;

    $setting_group = array(
        'name' => 'relations',
        'title' => 'Einstellungen für das Relationssystem',
        'description' => 'Hier kannst du alle wichtigen Einstellungen für die relations einfügen.',
        'disporder' => 5, // The order your setting group will display
        'isdefault' => 0
    );

    $gid = $db->insert_query("settinggroups", $setting_group);

    $setting_array = array(
        // A text setting
        'relations_cat' => array(
            'title' => 'Relationskategorien',
            'description' => 'Welche Kategorien sollen auswählbar sein?:',
            'optionscode' => 'text',
            'value' => 'Familie, Freunde, Bekannte, Feinde, Liebe, Vergangenheit', // Default
            'disporder' => 1
        ),
        // A select box
        'relations_default' => array(
            'title' => 'Defaultbild',
            'description' => 'Gebe hier den Namen des Defaultbildes an, bei NPC oder fehlenden Avatar genutzt werden soll. Es wird auch Gästen angezeigt:',
            'optionscode' => 'text',
            'value' => 'default.png',
            'disporder' => 2
        ),
        // A yes/no boolean box
        'relations_avatar' => array(
            'title' => 'Profilfeld anstatt Avatar?',
            'description' => 'Soll anstatt dem Avatar ein Profilfeld ausgelesen werden?',
            'optionscode' => 'yesno',
            'value' => 0,
            'disporder' => 3
        ),
        // A select box
        'relations_avatar_fid' => array(
            'title' => 'Profilfeld für Avataralternative',
            'description' => 'Gebe hier die fid-ID an, welches anstatt das Avatar ausgelesen werden soll:',
            'optionscode' => 'text',
            'value' => 'fid2',
            'disporder' => 4
        ),
        // A yes/no boolean box
        'relations_age' => array(
            'title' => 'Steht das Alter in einem Profilfeld?',
            'description' => 'Wird das Alter in einem eigenen Profilfeld angegeben? Wenn nein, wird auf das mybb-Standardgeburtstagsfeld zurückgegriffen und der Geburtstag berechnet.',
            'optionscode' => 'yesno',
            'value' => 0,
            'disporder' => 5
        ),
        // A select box
        'relations_age_fid' => array(
            'title' => 'Profilfeld für Alter',
            'description' => 'Gebe hier die fid-ID an, in welchem das Alter eingetragen wird:',
            'optionscode' => 'text',
            'value' => 'fid2',
            'disporder' => 6
        ),
        // A select box
        'relations_choose_birthday' => array(
            'title' => 'Wird in einem Profilfeld das Gebursdatum eingefügt?',
            'description' => 'Gebe hier die fid-ID an, in welchem der Geburtstag eingetragen wird. Sonst nutzt er das Mybb System:',
            'optionscode' => 'yesno',
            'value' => 0,
            'disporder' => 7
        ),
        'relations_birthday_fid' => array(
            'title' => 'Profilfeld für Geburtstag',
            'description' => 'Gebe hier die fid-ID an, in welchem das Geburtsdatum eingetragen wird:',
            'optionscode' => 'text',
            'value' => 'fid2',
            'disporder' => 8
        ),
        'relations_date' => array(
            'title' => 'Inplayzeitraum',
            'description' => 'Gebe hier das Datum des <b>letzten</b> Inplaytags ein. <b>Actung!</b> Muss bei jedem Zeitsprung angepasst werden.',
            'optionscode' => 'text',
            'value' => '00.00.0000',
            'disporder' => 9
        ),

        'relations_job' => array(
            'title' => 'Wird der Joblistplugin genutzt?',
            'description' => 'Wenn du den Plugin installiert hast und daraus den Job ausgelesen haben möchtest.',
            'optionscode' => 'yesno',
            'value' => 0,
            'disporder' => 10
        ),

    );

    foreach ($setting_array as $name => $setting) {
        $setting['name'] = $name;
        $setting['gid'] = $gid;

        $db->insert_query('settings', $setting);
    }

    // Don't forget this!
    rebuild_settings();


    $insert_array = array(
        'title' => 'relations_addtoo',
        'template' => $db->escape_string('<a onclick="$(\'#rela_add\').modal({ fadeDuration: 250, keepelement: true, zIndex: (typeof modal_zindex !== \'undefined\' ? modal_zindex : 9999) }); return false;" style="cursor: pointer;">{$lang->relations_popup_add}</a>	<div class="modal" id="rela_add" style="display: none;"><form action="usercp.php?action=relations" method="post" id="submitrelation">			
	<input type="hidden" class="textbox" name="r_uid" id="r_uid" size="10" maxlength="1155" value="{$row[\'r_reuid\']}"> 			<input type="hidden" class="textbox" name="r_reuid" id="r_reuid" size="10" maxlength="1155" value="{$row[\'r_uid\']}"> 
<div class="relations" style="width: 100%;">
  <div class="relationscat">		<div class="tcat"><strong>{$lang->relations_cat}</strong></div>
			<select name="r_cat">
			<option>{$lang->relations_kind}</option>
			{$cat_options}
		</select>
	</div>
  <div class="relationskind">	<div class="tcat"><strong>{$lang->relations_kind}</strong></div>
				<input type="text" class="textbox" name="r_kind" id="r_kind" size="40" maxlength="1155" placeholder="Beziehungsstatus">

	</div>
  <div class="relationstext"><textarea class="textarea relations-textarea" name="r_text" id="r_text" rows="3" cols="15" style="width: 95%" placeholder="Beschreibe hier kurz die Beziehung deines Charakters zu {$memprofile[\'username\']}."  maxlength="500"></textarea>
	  <div class="relations-counter">
    <span class="relations-count">0</span> / 500 Zeichen
</div>
	</div>
  <div class="relationssubmit">		<input type="submit" name="submitrelation" id="submitrelation" value="{$lang->relations_submit}" class="buttom">
		</div>
</div></div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_alert',
        'template' => $db->escape_string('<div class="red_alert">
	<a href="usercp.php?action=relations">{$lang->relations_alert}</a>
</div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_alert_other',
        'template' => $db->escape_string('<div class="red_alert">
<a id="switch_{$alert2[\'uid\']}" href="#switch" class="switchlink">Aktuell hat {$user} {$count} offene {$request}</a>
</div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_edit',
        'template' => $db->escape_string('<a onclick="$(\'#rela_edit{$row[\'rid\']}\').modal({ fadeDuration: 250, keepelement: true, zIndex: (typeof modal_zindex !== \'undefined\' ? modal_zindex : 9999) }); return false;" style="cursor: pointer;">{$lang->relations_popup_edit}</a>	<div class="modal" id="rela_edit{$row[\'rid\']}" style="display: none;"><form action="usercp.php?action=relations" method="post" id="editrelation">			
	<input type="hidden" class="textbox" name="r_uid" id="r_uid" size="10" maxlength="1155" value="{$row[\'r_uid\']}"> 			<input type="hidden" class="textbox" name="r_reuid" id="r_reuid" size="10" maxlength="1155" value="{$row[\'r_reuid\']}"> <input type="hidden" class="textbox" name="rid" id="rid" size="10" maxlength="1155" value="{$row[\'rid\']}"> 
<div class="relations" style="width: 100%;">
  <div class="relationscat">		<div class="tcat"><strong>{$lang->relations_cat}</strong></div>
			<select name="r_cat">
			<option>{$lang->relations_kind}</option>
			{$cat_options}
		</select>
	</div>
  <div class="relationskind">	<div class="tcat"><strong>{$lang->relations_kind}</strong></div>
				<input type="text" class="textbox" name="r_kind" id="r_kind" size="40" maxlength="1155" value="{$row[\'r_kind\']}">

	</div>
  <div class="relationstext">		<textarea class="textarea" name="r_text" id="r_text" rows="3" cols="15" style="width: 95%" >{$row[\'r_text\']}</textarea>
	</div>
  <div class="relationssubmit">		<input type="submit" name="editrelation" id="editrelation" value="{$lang->relations_submit}" class="buttom">
		</div>
</div>
	</form></div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_form',
        'template' => $db->escape_string('<form action="member.php?action=profile&uid={$memprofile[\'uid\']}" method="post" id="submitrelation">			<input type="hidden" class="textbox" name="r_uid" id="r_uid" size="10" maxlength="1155" value="{$mybb->user[\'uid\']}"> 			<input type="hidden" class="textbox" name="r_reuid" id="r_reuid" size="10" maxlength="1155" value="{$memprofile[\'uid\']}"> 
<div class="relations">
  <div class="relationscat">		<div class="tcat"><strong>{$lang->relations_cat}</strong></div>
			<select name="r_cat">
			<option>{$lang->relations_kind}</option>
			{$cat_options}
		</select>
	</div>
  <div class="relationskind">	<div class="tcat"><strong>{$lang->relations_kind}</strong></div>
				<input type="text" class="textbox" name="r_kind" id="r_kind" size="40" maxlength="1155" placeholder="Beziehungsstatus">

	</div>
  <div class="relationstext">		<textarea class="textarea relations-textarea" name="r_text" id="r_text" rows="3" cols="15"  maxlength="500" style="width: 95%" placeholder="Beschreibe hier kurz die Beziehung deines Charakters zu {$memprofile[\'username\']}."  maxlength="500"></textarea>
	  <div class="relations-counter">
    <span class="relations-count">0</span> / 500 Zeichen
</div>
	</div>
  <div class="relationssubmit">		<input type="submit" name="submitrelation" id="submitrelation" value="{$lang->relations_submit}" class="buttom">
		</div>
</div>
</form>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_npc_form',
        'template' => $db->escape_string('<form action="member.php?action=profile&uid={$memprofile[\'uid\']}" method="post" id="submitrelation">
			<input type="hidden" class="textbox" name="r_uid" id="r_uid" size="10" maxlength="1155" value="{$mybb->user[\'uid\']}"> 			<input type="hidden" class="textbox" name="r_reuid" id="r_reuid" size="10" maxlength="1155" value="0"> 
<div class="npc_relations">
  <div class="charaname">
<div class="tcat"><strong>{$lang->relations_name}</strong></div>
	  <input type="text" class="textbox" name="r_npcname" id="r_npcname" size="40" maxlength="1155" placeholder="Vorname Nachname"></div>
  <div class="relationstype">
			<div class="tcat"><strong>{$lang->relations_cat}</strong></div>
	  	<select name="r_cat">
			<option>{$lang->relations_kind}</option>
			{$cat_options}
		</select>			
		<div class="tcat"><strong>{$lang->relations_kind}</strong></div>
			<input type="text" class="textbox" name="r_kind" id="r_kind" size="40" maxlength="1155" placeholder="Vater, Mutter, Freunde?">
	
	</div>
  <div class="shortfacts">
				<div class="tcat"><strong>{$lang->relations_age}</strong></div>
			<input type="number" class="textbox" name="r_age" id="r_age" size="40" maxlength="1155" placeholder="00">			<br />
		<div class="tcat"><strong>{$lang->relations_job}</strong></div>
			<input type="text" class="textbox" name="r_job" id="r_job" size="40" maxlength="1155" placeholder="Beruf">
	</div>
  <div class="relationstext"><textarea class="textarea relations-textarea" name="r_text" id="r_text" rows="3" cols="15" style="width: 95%" placeholder="Beschreibe hier kurz die Beziehung zwischen {$memprofile[\'username\']} und den NPC." maxlength="500"></textarea>

<div class="relations-counter">
    <span class="relations-count">0</span> / 500 Zeichen
</div>
	</div>
  <div class="relationsubmit">	<input type="submit" name="submitrelation" id="submitrelation" value="{$lang->relations_submit}" class="buttom">
		</div>
</div>

</form>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_profile',
        'template' => $db->escape_string('<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder tfixed">
<colgroup>
<col style="width: 30%;" />
</colgroup>
<tr>
<td class="thead"><strong>Relationen</strong></td>
</tr>
	<tr><td>
{$relations_form}
		<div class="relation_flex">
			{$relations_cat}
		</div>
		</td>
	</tr>
</table>
<br />'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_profile_bit',
        'template' => $db->escape_string('<div class="profile_box">
	<div class="profile_charaname">{$charaname}</div>
	<div class="profile_short">{$age} // {$job}</div>
	<div class="profile_avatar"><img src="{$avatar}"></div>
	<div class="profile_relatext">
		<b>{$kind}</b> {$relatext}
		</div>
	<div class="profile_options">
		{$options}
	</div>
</div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_profile_cat',
        'template' => $db->escape_string('<div class="relation_box">
	<div class="tcat"><strong>{$rela_cat}</strong></div>
	{$relations_bit}
</div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_profile_edit',
        'template' => $db->escape_string('<a onclick="$(\'#rela_edit_{$rela[\'rid\']}\').modal({ fadeDuration: 250, keepelement: true, zIndex: (typeof modal_zindex !== \'undefined\' ? modal_zindex : 9999) }); return false;" style="cursor: pointer;">{$lang->relations_popup_edit}</a>	<div class="modal" id="rela_edit_{$rela[\'rid\']}" style="display: none;"><form action="member.php?action=profile&uid={$memprofile[\'uid\']}" method="post" id="editrelation">			
	<input type="hidden" class="textbox" name="r_uid" id="r_uid" size="10" maxlength="1155" value="{$rela[\'r_uid\']}"> 			<input type="hidden" class="textbox" name="r_reuid" id="r_reuid" size="10" maxlength="1155" value="{$rela[\'r_reuid\']}"> <input type="hidden" class="textbox" name="rid" id="rid" size="10" maxlength="1155" value="{$rela[\'rid\']}"> 
<div class="relations" style="width: 100%;">
  <div class="relationscat">		<div class="tcat"><strong>{$lang->relations_cat}</strong></div>
			<select name="r_cat">
			<option>{$lang->relations_kind}</option>
			{$cat_options}
		</select>
	</div>
  <div class="relationskind">	<div class="tcat"><strong>{$lang->relations_kind}</strong></div>
				<input type="text" class="textbox" name="r_kind" id="r_kind" size="40" maxlength="1155" value="{$rela[\'r_kind\']}">

	</div>
  <div class="relationstext"><textarea class="textarea relations-textarea" name="r_text" id="r_text" rows="3" cols="15" style="width: 95%"  maxlength="500">{$rela[\'r_text\']}</textarea>

<div class="relations-counter">
    <span class="relations-count">0</span> / 500 Zeichen
</div>
	</div>
  <div class="relationssubmit">		<input type="submit" name="editrelation" id="editrelation" value="{$lang->relations_profil_editsubmit}" class="buttom">
		</div>
</div>
	</form></div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_profile_edit_npc',
        'template' => $db->escape_string('<a onclick="$(\'#rela_edit_{$rela[\'rid\']}\').modal({ fadeDuration: 250, keepelement: true, zIndex: (typeof modal_zindex !== \'undefined\' ? modal_zindex : 9999) }); return false;" style="cursor: pointer;">{$lang->relations_popup_edit}</a>	<div class="modal" id="rela_edit_{$rela[\'rid\']}" style="display: none;"><form action="member.php?action=profile&uid={$memprofile[\'uid\']}" method="post" id="editrelation">			
	<input type="hidden" class="textbox" name="r_uid" id="r_uid" size="10" maxlength="1155" value="{$rela[\'r_uid\']}"> 			<input type="hidden" class="textbox" name="r_reuid" id="r_reuid" size="10" maxlength="1155" value="{$rela[\'r_reuid\']}"> <input type="hidden" class="textbox" name="rid" id="rid" size="10" maxlength="1155" value="{$rela[\'rid\']}"> 
<div class="npc_relations" style="width: 100%;">
  <div class="charaname">
<div class="tcat"><strong>{$lang->relations_name}</strong></div>
	  <input type="text" class="textbox" name="r_npcname" id="r_npcname" size="40" maxlength="1155" value="{$rela[\'r_npcname\']}"></div>
  <div class="relationstype">
			<div class="tcat"><strong>{$lang->relations_cat}</strong></div>
	  	<select name="r_cat">
			<option>{$lang->relations_kind}</option>
			{$cat_options}
		</select>			
		<div class="tcat"><strong>{$lang->relations_kind}</strong></div>
			<input type="text" class="textbox" name="r_kind" id="r_kind" size="40" maxlength="1155" value="{$rela[\'r_kind\']}">
	
	</div>
  <div class="shortfacts">
				<div class="tcat"><strong>{$lang->relations_age}</strong></div>
			<input type="number" class="textbox" name="r_age" id="r_age" size="40" maxlength="1155" value="{$rela[\'r_age\']}">			<br />
		<div class="tcat"><strong>{$lang->relations_job}</strong></div>
			<input type="text" class="textbox" name="r_job" id="r_job" size="40" maxlength="1155" value="{$rela[\'r_job\']}">
	</div>
  <div class="relationstext"><textarea class="textarea relations-textarea" name="r_text" id="r_text" rows="3" cols="15" style="width: 95%" maxlength="500">{$rela[\'r_text\']}</textarea>

<div class="relations-counter">
    <span class="relations-count">0</span> / 500 Zeichen
</div>
	</div>
  <div class="relationsubmit">		<input type="submit" name="editrelation" id="editrelation" value="{$lang->relations_profil_editsubmit}" class="buttom">
		</div>
</div>
	</form></div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_usercp',
        'template' => $db->escape_string('<html>
<head>
<title>{$lang->user_cp} - {$lang->relations_usercp}</title>
{$headerinclude}
</head>
<body>
{$header}
<table width="100%" border="0" align="center">
<tr>
{$usercpnav}
<td valign="top">
<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">
<tr>
<td class="thead" colspan="{$colspan}"><strong>{$lang->relations_usercp}</strong></td>
</tr>
<tr>
<td class="trow2" valign="top">
	 <!-- Tab links -->
<div class="tab">
  <button class="tablinks" onclick="openRela(event, \'request\')" id="defaultOpen">{$lang->relations_request}</button>
  <button class="tablinks" onclick="openRela(event, \'own\')">{$lang->relations_own}</button>
  <button class="tablinks" onclick="openRela(event, \'other\')">{$lang->relations_other}</button>
</div>

<!-- Tab content -->
<div id="request" class="tabcontent">
	<div class="relations_flex">
{$relations_request}

	</div></div>

<div id="own" class="tabcontent">
	<div class="relations_flex">
{$relations_own}
	</div></div>

<div id="other" class="tabcontent">
	<div class="relations_flex">
{$relations_other}
	</div></div>
</td>
</tr>
</table>
</td>
</tr>
</table>
{$footer}
</body>
'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_usercp_bit',
        'template' => $db->escape_string('<div class="relations_box">
	<div class="relations_username">{$charaname}</div>
	<div class="relations_short">{$cat} || {$kind}</div>
	<div class="relations_text">{$relatext}</div>
	<div class="relations_options">{$options}</div>
</div>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'relations_usercp_nav',
        'template' => $db->escape_string('<tr><td class="trow1 smalltext"><a href="usercp.php?action=relations" class="usercp_nav_item usercp_nav_editlists">{$lang->relations_ucp_nav}</a></td></tr>'),
        'sid' => '-1',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    // CSS 
    //CSS einfügen
    $css = array(
        'name' => 'relations.css',
        'tid' => 1,
        'attachedto' => '',
        "stylesheet" => '.relation_flex{
	display: flex;
	flex-wrap: wrap;
	justify-content: center;
}

.relation_box{
	width: 45%;
	box-sizing: border-box;
	margin: 10px 2px;
}

.npc_relations {  display: grid;
  grid-template-columns: 1fr 1fr;
  grid-template-rows: min-content min-content min-content min-content; 
  gap: 5px 5px;
  grid-auto-flow: row;
  grid-template-areas:
    "charaname charaname"
    "relationstype shortfacts"
    "relationstext relationstext"
    "relationsubmit relationsubmit";
	width: 50%;
	text-align: center;
	margin: auto;
}


.charaname { grid-area: charaname; }

.relationstype { grid-area: relationstype; }

.shortfacts { grid-area: shortfacts; }

.relationstext { grid-area: relationstext; }

.relationsubmit { grid-area: relationsubmit; }


.relations  {  display: grid;
  grid-template-columns: 1fr 1fr;
  grid-template-rows: min-content min-content min-content;
  gap: 5px 5px;
  grid-auto-flow: row;
  grid-template-areas:
    "relationscat relationskind"
    "relationstext relationstext"
    "relationssubmit relationssubmit";
		width: 50%;
	text-align: center;
	margin: auto;
}

.relationscat { grid-area: relationscat; }

.relationskind { grid-area: relationskind; }

.relationstext { grid-area: relationstext; }

.relationssubmit { grid-area: relationssubmit; }

.npc_relations > div, .relations > div {
	padding: 5px 10px;	
}
.npc_relations .tcat, .relations .tcat{
	margin: 5px 0;	
}

.relations-counter {
    text-align: center;
    font-size: 10px;
    margin-top: 5px;
    opacity: 0.7;
}

/*profile*/
.profile_box{
	width: 100%;
	margin: 10px;
	padding: 10px;
	box-sizing: border-box;
}

.profile_charaname{
	font-size 15px;
	text-align: center;
	border-bottom: 1px solid;
}

.profile_short{
	font-size: 10px;
	text-align: center;
}

.profile_relatext{
	height:100px;
	width: justify;
	overflow: auto;
	line-height: 1.2em;
}

.profile_avatar{
	height:100px;
	width: auto;
	float: left;
	margin: 2px 5px 0 1px;
}

.profile_avatar img{
	height: 100px;
	width: auto;
	float: left;
	margin: 2px 5px 0 1px;
}

.profile_options{
	width: 100%;
	text-align: center;
}

/*usercp*/

/* Style the tab */
.tab {
  overflow: hidden;
  border: 1px solid #ccc;
  background-color: #f1f1f1;
}

/* Style the buttons inside the tab */
.tab button {
  background-color: inherit;
  float: left;
  border: none;
  outline: none;
  cursor: pointer;
  padding: 14px 16px;
  transition: 0.3s;
  font-size: 17px;
}

/* Change background color of buttons on hover */
.tab button:hover {
  background-color: #ddd;
}

/* Create an active/current tablink class */
.tab button.active {
  background-color: #ccc;
}

/* Style the tab content */
.tabcontent {
  display: none;
  padding: 6px 12px;
  -webkit-animation: fadeEffect 1s;
  animation: fadeEffect 1s;
}

/* Fade in tabs */
@-webkit-keyframes fadeEffect {
  from {opacity: 0;}
  to {opacity: 1;}
}

@keyframes fadeEffect {
  from {opacity: 0;}
  to {opacity: 1;}
}

.relations_flex{
	display: flex;
	flex-wrap: wrap;
}

.relations_flex .relations_box{
	width: 33%;
	margin: 10px 5px;
	background: #efefef;
	box-sizing: border-box;
	padding: 2px;
}

.relations_username{
	font-size: 15px;
	text-align: center;
	font-weight: bold;
}

.relations_short{
		font-size: 11px;
	text-align: center;
border-bottom: 1px solid #0f0f0f;
	padding: 3px 10px;
	margin-bottom: 2px;
}

.relations_text{
			font-size: 11px;
	text-align: justify;
}

.relations_options{
		font-size: 13px;
	text-align: center;
	padding: 5px;
}',
        'cachefile' => $db->escape_string(str_replace('/', '', 'relations.css')),
        'lastmodified' => time()
    );

    require_once MYBB_ADMIN_DIR . "inc/functions_themes.php";

    $sid = $db->insert_query("themestylesheets", $css);
    $db->update_query("themestylesheets", array("cachefile" => "css.php?stylesheet=" . $sid), "sid = '" . $sid . "'", 1);

    $tids = $db->simple_select("themes", "tid");
    while ($theme = $db->fetch_array($tids)) {
        update_theme_stylesheet_list($theme['tid']);
    }
    rebuild_settings();
}

function relations_is_installed()
{
    global $db;
    if ($db->table_exists("relations")) {
        return true;
    }
    return false;
}

function relations_uninstall()
{
    global $db, $cache;
    if ($db->table_exists("relations")) {
        $db->drop_table("relations");
    }

    // Einstellungen löschen
    $db->query("DELETE FROM " . TABLE_PREFIX . "settinggroups WHERE name='relations'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_cat'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_default'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_avatar'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_avatar_fid'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_age'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_age_fid'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_job'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_date'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_choose_birthday'");
    $db->query("DELETE FROM " . TABLE_PREFIX . "settings WHERE name='relations_birthday_fid'");
    $db->delete_query("templates", "title LIKE '%relations%'");

    require_once MYBB_ADMIN_DIR . "inc/functions_themes.php";
    $db->delete_query("themestylesheets", "name = 'relations.css'");
    $query = $db->simple_select("themes", "tid");
    while ($theme = $db->fetch_array($query)) {
        update_theme_stylesheet_list($theme['tid']);
    }

    rebuild_settings();
}

function relations_activate()
{
    global $db, $cache;

    if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
        $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::getInstance();

        if (!$alertTypeManager) {
            $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::createInstance($db, $cache);
        }

        $alertType = new MybbStuff_MyAlerts_Entity_AlertType();
        $alertType->setCode('relations_accept'); // The codename for your alert type. Can be any unique string.
        $alertType->setEnabled(true);
        $alertType->setCanBeUserDisabled(true);

        $alertTypeManager->add($alertType);

        $alertType = new MybbStuff_MyAlerts_Entity_AlertType();
        $alertType->setCode('relations_refuse'); // The codename for your alert type. Can be any unique string.
        $alertType->setEnabled(true);
        $alertType->setCanBeUserDisabled(true);

        $alertTypeManager->add($alertType);


        $alertType = new MybbStuff_MyAlerts_Entity_AlertType();
        $alertType->setCode('relations_edit'); // The codename for your alert type. Can be any unique string.
        $alertType->setEnabled(true);
        $alertType->setCanBeUserDisabled(true);

        $alertTypeManager->add($alertType);
    }

    require MYBB_ROOT . "/inc/adminfunctions_templates.php";
    find_replace_templatesets("member_profile", "#" . preg_quote('{$bannedbit}') . "#i", '{$bannedbit}{$relations_profile}');
    find_replace_templatesets("member_profile", "#" . preg_quote('{$headerinclude}') . "#i", '{$headerinclude}	<script src="{$mybb->settings[\'bburl\']}/jscripts/relations.js"></script>');
    find_replace_templatesets("header", "#" . preg_quote('{$pm_notice}') . "#i", '{$relations_alerts} {$pm_notice}');
}

function relations_deactivate()
{
    global $db, $cache;

    if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
        $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::getInstance();

        if (!$alertTypeManager) {
            $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::createInstance($db, $cache);
        }

        $alertTypeManager->deleteByCode('relations_accept');
        $alertTypeManager->deleteByCode('relations_refuse');
        $alertTypeManager->deleteByCode('relations_edit');
    }


    require MYBB_ROOT . "/inc/adminfunctions_templates.php";
    find_replace_templatesets("member_profile", "#" . preg_quote('{$relations_profile}') . "#i", '', 0);
    find_replace_templatesets("member_profile", "#" . preg_quote('<script src="{$mybb->settings[\'bburl\']}/jscripts/relations.js"></script>') . "#i", '', 0);
    find_replace_templatesets("header", "#" . preg_quote('{$relations_alerts}') . "#i", '', 0);
}
// ADMIN-CP PEEKER
$plugins->add_hook('admin_config_settings_change', 'relations_settings_change');
$plugins->add_hook('admin_settings_print_peekers', 'relations_settings_peek');
function relations_settings_change()
{
    global $db, $mybb, $relations_settings_peeker;

    $result = $db->simple_select('settinggroups', 'gid', "name='relations'", array("limit" => 1));
    $group = $db->fetch_array($result);
    $relations_settings_peeker = ($mybb->get_input('gid', MyBB::INPUT_INT) == ($group['gid'] ?? 0)) && ($mybb->request_method != 'post');
}
function relations_settings_peek(&$peekers)
{
    global $mybb, $relations_settings_peeker;

    if (!empty($relations_settings_peeker)) {
        $peekers[] = 'new Peeker($(".setting_relations_avatar"), $("#row_setting_relations_avatar_fid"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_relations_age"), $("#row_setting_relations_age_fid"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_relations_choose_birthday"), $("#row_setting_relations_birthday_fid"),/1/,true)';
    }
}

function relations_form_token($html)
{
    global $mybb;
    return preg_replace('/(<form\b[^>]*>)/i', '$1<input type="hidden" name="my_post_key" value="' . htmlspecialchars_uni($mybb->post_code) . '" />', $html, 1);
}

function relations_get_row($rid)
{
    global $db;
    return $db->fetch_array($db->simple_select('relations', '*', 'rid = ' . (int)$rid));
}

function relations_can_delete($row)
{
    global $mybb;
    $uid = (int)$mybb->user['uid'];
    return $uid && $row && ($uid === (int)$row['r_uid'] || $uid === (int)$row['r_reuid']);
}

function relations_age_value($value, $separator, $inplay)
{
    $parts = explode($separator, (string)$value);
    if (count($parts) !== 3 || !$inplay) { return '0 Jahre'; }
    list($day, $month, $year) = array_map('intval', $parts);
    if (!checkdate($month, $day, $year)) { return '0 Jahre'; }
    $birthday = DateTime::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d', $year, $month, $day));
    return !$birthday || $birthday > $inplay ? '0 Jahre' : $inplay->diff($birthday)->format('%Y Jahre');
}

function relations_profile()
{
    global $db, $mybb, $templates, $lang, $memprofile, $relations_form, $relations_profile, $cat_options, $theme, $parser, $relations_bit, $relations_edit, $cat_options, $options;
    $lang->load('relations');
    require_once MYBB_ROOT . "inc/class_parser.php";
    $parser = new postParser;

    $parser_options = array(
        "allow_html" => 0,
        "allow_mycode" => 1,
        "allow_smilies" => 1,
        "allow_imgcode" => 1,
        "filter_badwords" => 0,
        "nl2br" => 1,
        "allow_videocode" => 0
    );

    $ownuid = (int)$mybb->user['uid'];
    $relations_form = $cat_options = $relations_profile = "";
    $memuid = (int)$memprofile['uid'];

    // Einstellungen
    $cat_setting = array_map('trim', explode(',', $mybb->settings['relations_cat']));
    $use_profile_avatar = !empty($mybb->settings['relations_avatar']);
    $avatar_fid = $mybb->settings['relations_avatar_fid'];
    $showjob = $mybb->settings['relations_job'];
    $showage = $mybb->settings['relations_age'];
    $age_fid = $mybb->settings['relations_age_fid'];
    $birthdayfield = $mybb->settings['relations_choose_birthday'];
    $birthday_fid = $mybb->settings['relations_birthday_fid'];
    $default_avatar = $mybb->settings['relations_default'];
    $inplaydate = $mybb->settings['relations_date'];


    foreach ($cat_setting as $cat) {

        $safe = htmlspecialchars_uni($cat);
        $cat_options .= "<option value='{$safe}'>{$safe}</option>";
    }

    if ($ownuid != 0) {
        if ($ownuid == $memuid) {
            // man ist auf seinem eigenen Profil        
            eval("\$relations_form = \"" . $templates->get("relations_npc_form") . "\";");
        } elseif ($ownuid != $memuid) {
            // man ist auf einem fremden Profil
            eval("\$relations_form = \"" . $templates->get("relations_form") . "\";");
        }
    }

    // Relation einfügen
    if ($mybb->request_method === 'post' && isset($mybb->input['submitrelation'])) {
        verify_post_check($mybb->get_input('my_post_key'));
        if (!$ownuid) { error_no_permission(); }
        $r_uid = $ownuid;
        $r_reuid = $ownuid === $memuid ? 0 : $memuid;
        $r_npcname = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_npcname')));
        if (!in_array($mybb->get_input('r_cat'), array_map('trim', explode(',', (string)$mybb->settings['relations_cat'])), true)) { error('Ungültige Relationskategorie.'); }
        $r_cat = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_cat')));
        $r_kind = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_kind')));
        $r_age = $mybb->get_input('r_age', MyBB::INPUT_INT);
        $r_job = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_job')));
        $r_text = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_text')));
        $r_ok = $r_reuid === 0 ? 1 : 0;


        $new_relation = array(
            "r_uid" => $r_uid,
            "r_reuid" => $r_reuid,
            "r_npcname" => $r_npcname,
            "r_cat" => $r_cat,
            "r_kind" => $r_kind,
            "r_age" => $r_age,
            "r_job" => $r_job,
            "r_text" => $r_text,
            "r_ok" => $r_ok
        );

        $db->insert_query("relations", $new_relation);
        redirect("member.php?action=profile&uid={$memprofile['uid']}");
    }

    // relations auslesen

    // brauchen wir einmal, um den Geburtstag zu berechnen, wenn über mybb-Geburtstagfeld :D
    // einmal bitte Inplaydatum auseinandernehmen
    $inplay = DateTime::createFromFormat('!d.m.Y', (string)$inplaydate) ?: null;
    $relations_form = relations_form_token($relations_form);

    $relations_cat = "";
    $by_category = array();
    $get_relas = $db->query("SELECT r.*, u.*,uf.*
        FROM " . TABLE_PREFIX . "relations r
        LEFT JOIN " . TABLE_PREFIX . "users u ON r.r_reuid = u.uid
        LEFT JOIN " . TABLE_PREFIX . "userfields uf ON u.uid = uf.ufid
        WHERE r.r_uid = {$memuid} AND r.r_ok = 1
        ORDER BY r.r_kind ASC, u.username ASC, r.r_npcname ASC");
    while ($rela = $db->fetch_array($get_relas)) { $by_category[htmlspecialchars_decode($rela['r_cat'], ENT_QUOTES)][] = $rela; }
    foreach ($cat_setting as $rela_cat) {
        $relations_bit = "";
        foreach ($by_category[$rela_cat] ?? array() as $rela) {
            $avatar = "";
            $kind = "";
            $age = 0;
            $job = "";
            $relatext = "";
            $charaname = "";
            $options = "";
            $cat_options = "";
            $relations_edit = "";

            foreach ($cat_setting as $r_cat) {
                $checked = "";
                if ($r_cat === htmlspecialchars_decode($rela['r_cat'], ENT_QUOTES)) {
                    $checked = "selected";
                }
                $safe = htmlspecialchars_uni($r_cat);
                $cat_options .= "<option value='{$safe}' {$checked}>{$safe}</option>";
            }
            if ($rela['r_reuid'] == 0) {

                $charaname = $rela['r_npcname'];
                $avatar = htmlspecialchars_uni("{$theme['imgdir']}/{$default_avatar}");
                $kind = $rela['r_kind'];
                $age = $rela['r_age'] . " Jahre";
                $job = $rela['r_job'];
                $relatext = $parser->parse_message(htmlspecialchars_decode($rela['r_text'], ENT_QUOTES), $parser_options);
                eval("\$relations_edit = \"" . $templates->get("relations_profile_edit_npc") . "\";");
            } else {

                $username = format_name(htmlspecialchars_uni((string)($rela['username'] ?? 'Gelöschter Charakter')), (int)($rela['usergroup'] ?? 0), (int)($rela['displaygroup'] ?? 0));
                $charaname = !empty($rela['uid']) ? build_profile_link($username, $rela['uid']) : $username;
                if ($use_profile_avatar) {
                    $avatar = $rela[$avatar_fid] ?? '';
                } else {
                    $avatar = $rela['avatar'];
                }
                $kind = $rela['r_kind'];

                if ($showage == 0) {
                    $age = $birthdayfield == 0 ? relations_age_value($rela['birthday'] ?? '', '-', $inplay) : relations_age_value($rela[$birthday_fid] ?? '', '.', $inplay);
                } else {
                    $age = htmlspecialchars_uni((string)($rela[$age_fid] ?? '')) . " Jahre";
                }
                if (empty($avatar)) { $avatar = "{$theme['imgdir']}/{$default_avatar}"; }
                $avatar = htmlspecialchars_uni($avatar);

                if ($showjob == 1) {
                    if (!empty($rela['jtitle'])) {
                        $job = htmlspecialchars_uni($rela['jtitle']);
                    } else {
                        $job = $lang->relations_profile_job;
                    }
                }

                $relatext = $parser->parse_message(htmlspecialchars_decode($rela['r_text'], ENT_QUOTES), $parser_options);

                eval("\$relations_edit = \"" . $templates->get("relations_profile_edit") . "\";");
            }

            if ($ownuid && $memuid == $ownuid) {
                $relations_edit = relations_form_token($relations_edit);
                $options = "{$relations_edit} {$lang->relations_profile_inbetween} <a href='member.php?action=profile&uid={$memuid}&delete_rela={$rela['rid']}&amp;my_post_key={$mybb->post_code}'>{$lang->relations_profile_delete}</a>";
            }

            eval("\$relations_bit .= \"" . $templates->get("relations_profile_bit") . "\";");
        }
        $rela_cat = htmlspecialchars_uni($rela_cat);
        eval("\$relations_cat .= \"" . $templates->get("relations_profile_cat") . "\";");
    }

    eval("\$relations_profile = \"" . $templates->get("relations_profile") . "\";");

    // Relation ändern
    if ($mybb->request_method === 'post' && isset($mybb->input['editrelation'])) {
        verify_post_check($mybb->get_input('my_post_key'));
        $rid = $mybb->get_input('rid', MyBB::INPUT_INT);
        $old = relations_get_row($rid);
        if (!$old || !$ownuid || (int)$old['r_uid'] !== $ownuid || $memuid !== $ownuid) { error_no_permission(); }
        $r_uid = $ownuid;
        $r_reuid = (int)$old['r_reuid'];
        $r_npcname = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_npcname')));
        if (!in_array($mybb->get_input('r_cat'), array_map('trim', explode(',', (string)$mybb->settings['relations_cat'])), true)) { error('Ungültige Relationskategorie.'); }
        $r_cat = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_cat')));
        $r_kind = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_kind')));
        $r_age = $mybb->get_input('r_age', MyBB::INPUT_INT);
        $r_job = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_job')));
        $r_text = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_text')));
        $r_ok = 0;
        if ($r_reuid == 0) {
            $r_ok = 1;
        }


        $edit_request = array(
            "r_uid" => $r_uid,
            "r_reuid" => $r_reuid,
            "r_npcname" => $r_npcname,
            "r_cat" => $r_cat,
            "r_kind" => $r_kind,
            "r_age" => $r_age,
            "r_job" => $r_job,
            "r_text" => $r_text,
            "r_ok" => $r_ok
        );


        // Alert auslösen, weil wir wollen ja bescheid wissen, ne?!
        if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
            $alertType = MybbStuff_MyAlerts_AlertTypeManager::getInstance()->getByCode('relations_edit');
            if ($alertType != NULL && $alertType->getEnabled() && $r_reuid != 0) {
                $alert = new MybbStuff_MyAlerts_Entity_Alert((int) $r_reuid, $alertType);
                $alert->setExtraDetails([
                    'kind' => $r_kind,
                    'cat' => $r_cat
                ]);
                MybbStuff_MyAlerts_AlertManager::getInstance()->addAlert($alert);
            }
        }


        $db->update_query("relations", $edit_request, "rid = {$rid}");
        redirect("member.php?action=profile&uid={$memprofile['uid']}");
    }


    if (isset($mybb->input['delete_rela'])) {
        $delete = "";
        $delete = $mybb->get_input('delete_rela', MyBB::INPUT_INT);
        verify_post_check($mybb->get_input('my_post_key'));
        $old = relations_get_row($delete);
        if (!$old || !$ownuid || (int)$old['r_uid'] !== $ownuid) { error_no_permission(); }
        $db->delete_query("relations", "rid = {$delete}");
        redirect("member.php?action=profile&uid={$memprofile['uid']}");
    }
}

function relations_global_alert()
{
    global $db, $mybb, $templates, $lang, $relations_alerts;
    $relations_alerts = '';
    $uid = (int)$mybb->user['uid'];
    if (!$uid) { return; }
    $lang->load('relations');
    $root = (int)($mybb->user['as_uid'] ?? 0) ?: $uid;
    $ids = array($uid);
    if ($db->field_exists('as_uid', 'users')) {
        $query = $db->simple_select('users', 'uid', "uid = {$root} OR as_uid = {$root}");
        while ($row = $db->fetch_array($query)) { $ids[] = (int)$row['uid']; }
    }
    $ids = implode(',', array_unique($ids));
    $query = $db->query("SELECT u.uid,u.username,COUNT(r.rid) AS total FROM " . TABLE_PREFIX . "relations r INNER JOIN " . TABLE_PREFIX . "users u ON u.uid = r.r_reuid WHERE r.r_ok = 0 AND r.r_reuid IN ({$ids}) GROUP BY u.uid,u.username ORDER BY u.username");
    while ($row = $db->fetch_array($query)) {
        $count = (int)$row['total'];
        $request = $count === 1 ? 'Relationsanfrage' : 'Relationsanfragen';
        $user = htmlspecialchars_uni($row['username']);
        $alert = $row;
        $alert2 = $row;
        if ((int)$row['uid'] === $uid) {
            $count_own = $count;
            $original = $lang->relations_alert;
            $lang->relations_alert = $lang->sprintf($original, $count_own, $request);
            eval("\$relations_alerts .= \"" . $templates->get("relations_alert") . "\";");
            $lang->relations_alert = $original;
        } else {
            eval("\$relations_alerts .= \"" . $templates->get("relations_alert_other") . "\";");
        }
    }
}

function relations_usercp_nav()
{
    global $db, $mybb, $templates, $usercpmenu, $lang;
    $lang->load('relations');
    eval("\$usercpmenu .= \"" . $templates->get("relations_usercp_nav") . "\";");
}


function relations_usercp()
{
    global $mybb, $lang, $templates, $lang, $header, $headerinclude, $footer, $page, $usercpnav, $db, $relations_request, $options, $relations_edit, $theme, $colspan;
    if ($mybb->get_input('action') !== 'relations') { return; }
    if (empty($mybb->user['uid'])) { error_no_permission(); }
    $relations_request = $relations_own = $relations_other = '';
    $lang->load('relations');
    require_once MYBB_ROOT . "inc/class_parser.php";
    $parser = new postParser;
    // Do something, for example I'll create a page using the hello_world_template
    $parser_options = array(
        "allow_html" => 0,
        "allow_mycode" => 1,
        "allow_smilies" => 1,
        "allow_imgcode" => 1,
        "filter_badwords" => 0,
        "nl2br" => 1,
        "allow_videocode" => 0
    );
    // Einstellungen
    $cat_setting = array_map('trim', explode(',', $mybb->settings['relations_cat']));
    if ($mybb->get_input('action') == 'relations') {
        //Erstmal die Anzeige generieren
        add_breadcrumb($lang->relations_usercp, "usercp.php?action=relations");
        $uid = $mybb->user['uid'];

        $count_request = 0;
        $count_own = 0;
        $count_other = 0;
        // Deine Anfragen

        $request_query = $db->query("SELECT *
        FROM " . TABLE_PREFIX . "relations r
        WHERE r.r_reuid = '" . $uid . "'
        and r.r_ok = 0
        ORDER BY  r.r_cat ASC
        ");

        while ($row = $db->fetch_array($request_query)) {
            //variabel definieren
            $charaname = "";
            $kind = "";
            $cat = "";
            $relatext = "";
            $options = "";

            $count_request++;

            $get_user = get_user($row['r_uid']);
            $charaname = $get_user ? build_profile_link(htmlspecialchars_uni($get_user['username']), $get_user['uid']) : 'Gelöschter Charakter';
            $kind = $row['r_kind'];
            $cat = $row['r_cat'];
            $relatext =  $parser->parse_message(htmlspecialchars_decode($row['r_text'], ENT_QUOTES), $parser_options);

            $options = "<a href='usercp.php?action=relations&accepted={$row['rid']}&uid={$row['r_uid']}&amp;my_post_key={$mybb->post_code}' title='{$lang->relations_ucp_accept}'>{$lang->relations_ucp_accept_check}</a> {$lang->relations_inbetween}  <a href='usercp.php?action=relations&refuse={$row['rid']}&uid={$row['r_uid']}&amp;my_post_key={$mybb->post_code}' title='{$lang->relations_ucp_refuse}'>{$lang->relations_ucp_refuse_x}</a>";

            eval("\$relations_request .= \"" . $templates->get("relations_usercp_bit") . "\";");
        }

        if ($count_request == 0) {
            $relations_request = $lang->relations_norelations_request;
        }




        // Relation in der Übersicht

        $rela_own_query = $db->query("SELECT *
            FROM " . TABLE_PREFIX . "relations r
        WHERE r.r_uid = '" . $uid . "'
        and r.r_ok = 1
        ORDER BY r.r_cat ASC
    ");

        while ($row = $db->fetch_array($rela_own_query)) {
            //variabel definieren
            $charaname = "";
            $kind = "";
            $cat = "";
            $relatext = "";
            $options = "";
            $cat_options = "";
            $count_own++;

            if ($row['r_reuid'] != 0) {
                $get_user = get_user($row['r_reuid']);
                $charaname = $get_user ? build_profile_link(htmlspecialchars_uni($get_user['username']), $get_user['uid']) : 'Gelöschter Charakter';
            } else {
                $charaname = $row['r_npcname'];
            }
            $kind = $row['r_kind'];
            $cat = $row['r_cat'];
            $relatext = $parser->parse_message(htmlspecialchars_decode($row['r_text'], ENT_QUOTES), $parser_options);


            foreach ($cat_setting as $r_cat) {
                $checked = "";
                if ($r_cat === htmlspecialchars_decode($row['r_cat'], ENT_QUOTES)) {
                    $checked = "selected";
                }
                $safe = htmlspecialchars_uni($r_cat);
                $cat_options .= "<option value='{$safe}' {$checked}>{$safe}</option>";
            }

            eval("\$relations_edit = \"" . $templates->get("relations_edit") . "\";");


            $relations_edit = relations_form_token($relations_edit);
            $options = "{$relations_edit} {$lang->relations_inbetween} <a href='usercp.php?action=relations&delete={$row['rid']}&amp;my_post_key={$mybb->post_code}' title='{$lang->relations_ucp_delete}'>{$lang->relations_ucp_delete_x}</a>";

            eval("\$relations_own .= \"" . $templates->get("relations_usercp_bit") . "\";");
        }

        if ($count_own == 0) {
            $relations_own = $lang->relations_norelations_own;
        }



        // Fremd Relationen in der Übersicht

        $rela_own_query = $db->query("SELECT *
            FROM " . TABLE_PREFIX . "relations r
        WHERE r.r_reuid = '" . $uid . "'
        and r.r_ok = 1
        ORDER BY r.r_cat ASC
    ");

        while ($row = $db->fetch_array($rela_own_query)) {
            //variabel definieren
            $charaname = "";
            $kind = "";
            $cat = "";
            $relatext = "";
            $options = "";
            $cat_options = "";
            $count_other++;

            $get_user = get_user($row['r_uid']);
            $charaname = $get_user ? build_profile_link(htmlspecialchars_uni($get_user['username']), $get_user['uid']) : 'Gelöschter Charakter';
            $kind = $row['r_kind'];
            $cat = $row['r_cat'];
            $relatext = $parser->parse_message(htmlspecialchars_decode($row['r_text'], ENT_QUOTES), $parser_options);
            foreach ($cat_setting as $r_cat) {
                $checked = "";
                if ($r_cat === htmlspecialchars_decode($row['r_cat'], ENT_QUOTES)) {
                    $checked = "selected";
                }
                $safe = htmlspecialchars_uni($r_cat);
                $cat_options .= "<option value='{$safe}' {$checked}>{$safe}</option>";
            }
            $relations_addtoo = "";
            eval("\$relations_addtoo = \"" . $templates->get("relations_addtoo") . "\";");


            $relations_addtoo = relations_form_token($relations_addtoo);
            $options = "{$relations_addtoo} {$lang->relations_inbetween} <a href='usercp.php?action=relations&delete={$row['rid']}&amp;my_post_key={$mybb->post_code}' title='{$lang->relations_ucp_delete}'>{$lang->relations_ucp_delete_x}</a>";

            eval("\$relations_other .= \"" . $templates->get("relations_usercp_bit") . "\";");
        }

        if ($count_other == 0) {
            $relations_other = $lang->relations_norelations_other;
        }

        // Relationsanfrage bestätigen

        if ($mybb->get_input('accepted', MyBB::INPUT_INT)) {
            verify_post_check($mybb->get_input('my_post_key'));
            $accept = $mybb->get_input('accepted', MyBB::INPUT_INT);
            $uid = 0;

            $accept_request = array(
                "r_ok" => 1
            );

            $rela_infos = $db->fetch_array($db->simple_select("relations", "*", "rid = {$accept}"));
            if (!$rela_infos || (int)$rela_infos['r_reuid'] !== (int)$mybb->user['uid'] || (int)$rela_infos['r_ok'] !== 0) { error_no_permission(); }
            $uid = (int)$rela_infos['r_uid'];
            $r_uid = $uid;
            $kind = $rela_infos['r_kind'];
            $cat = $rela_infos['r_cat'];

            // Alert auslösen, weil wir wollen ja bescheid wissen, ne?!
            if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
                $alertType = MybbStuff_MyAlerts_AlertTypeManager::getInstance()->getByCode('relations_accept');
                if ($alertType != NULL && $alertType->getEnabled()) {
                    $alert = new MybbStuff_MyAlerts_Entity_Alert((int) $uid, $alertType);
                    $alert->setExtraDetails([
                        'uid' => $uid,
                        'kind' => $kind,
                        'cat' => $cat
                    ]);
                    MybbStuff_MyAlerts_AlertManager::getInstance()->addAlert($alert);
                }
            }


            $db->update_query("relations", $accept_request, "rid = {$accept}");
            redirect("usercp.php?action=relations");
        }

        // Relationsanfrage ablehnen

        if ($mybb->get_input('refuse', MyBB::INPUT_INT)) {
            verify_post_check($mybb->get_input('my_post_key'));
            $refuse = $mybb->get_input('refuse', MyBB::INPUT_INT);
            $rela_infos = $db->fetch_array($db->simple_select("relations", "*", "rid = {$refuse}"));
            if (!$rela_infos || (int)$rela_infos['r_reuid'] !== (int)$mybb->user['uid'] || (int)$rela_infos['r_ok'] !== 0) { error_no_permission(); }
            $uid = (int)$rela_infos['r_uid'];
            $r_uid = $uid;
            $kind = $rela_infos['r_kind'];
            $cat = $rela_infos['r_cat'];
            $r_reuid = $rela_infos['r_reuid'];
            // Alert auslösen, weil wir wollen ja bescheid wissen, ne?!
            if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
                $alertType = MybbStuff_MyAlerts_AlertTypeManager::getInstance()->getByCode('relations_refuse');
                if ($alertType != NULL && $alertType->getEnabled()  && $r_reuid != 0) {
                    $alert = new MybbStuff_MyAlerts_Entity_Alert((int) $r_uid, $alertType);
                    $alert->setExtraDetails([
                        'uid' => $r_reuid,
                        'kind' => $kind,
                        'cat' => $cat
                    ]);
                    MybbStuff_MyAlerts_AlertManager::getInstance()->addAlert($alert);
                }
            }


            $db->delete_query("relations", "rid = {$refuse}");
            redirect("usercp.php?action=relations");
        }

        if ($mybb->get_input('delete', MyBB::INPUT_INT)) {
            verify_post_check($mybb->get_input('my_post_key'));
            $delete = $mybb->get_input('delete', MyBB::INPUT_INT);
            if (!relations_can_delete(relations_get_row($delete))) { error_no_permission(); }

            $db->delete_query("relations", "rid = {$delete}");
            redirect("usercp.php?action=relations");
        }

        // Relation ändern
        if ($mybb->request_method === 'post' && isset($mybb->input['editrelation'])) {
            verify_post_check($mybb->get_input('my_post_key'));
            $r_reuid = $mybb->get_input('r_reuid', MyBB::INPUT_INT);
            $r_uid = $mybb->get_input('r_uid', MyBB::INPUT_INT);
            $rid = $mybb->get_input('rid', MyBB::INPUT_INT);
            $old = relations_get_row($rid);
            if (!$old || (int)$old['r_uid'] !== (int)$mybb->user['uid']) { error_no_permission(); }
            $r_reuid = (int)$old['r_reuid'];
            if (!in_array($mybb->get_input('r_cat'), array_map('trim', explode(',', (string)$mybb->settings['relations_cat'])), true)) { error('Ungültige Relationskategorie.'); }
        $r_cat = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_cat')));
            $r_kind = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_kind')));
            $r_text = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_text')));
            $r_ok = 0;
            if ($r_reuid == 0) {
                $r_ok = 1;
            }


            $edit_request = array(
                "r_cat" => $r_cat,
                "r_kind" => $r_kind,
                "r_text" => $r_text,
                "r_ok" => $r_ok
            );

            // Alert auslösen, weil wir wollen ja bescheid wissen, ne?!
            if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
                $alertType = MybbStuff_MyAlerts_AlertTypeManager::getInstance()->getByCode('relations_edit');
                if ($alertType != NULL && $alertType->getEnabled()  && $r_reuid != 0) {
                    $alert = new MybbStuff_MyAlerts_Entity_Alert((int) $r_reuid, $alertType);
                    $alert->setExtraDetails([
                        'kind' => $r_kind,
                        'cat' => $r_cat
                    ]);
                    MybbStuff_MyAlerts_AlertManager::getInstance()->addAlert($alert);
                }
            }


            $db->update_query("relations", $edit_request, "rid = {$rid}");
            redirect("usercp.php?action=relations");
        }

        // Relation auch eintragen
        // Relation einfügen
        if ($mybb->request_method === 'post' && isset($mybb->input['submitrelation'])) {
            verify_post_check($mybb->get_input('my_post_key'));
            $r_npcname = $r_job = '';
            $r_age = 0;
            $r_uid = (int)$mybb->user['uid'];
            $r_reuid = $mybb->get_input('r_reuid', MyBB::INPUT_INT);
            if (!$r_reuid || !$db->fetch_field($db->simple_select('relations', 'rid', "r_uid = {$r_reuid} AND r_reuid = {$r_uid} AND r_ok = 1"), 'rid')) { error_no_permission(); }
            if (!in_array($mybb->get_input('r_cat'), array_map('trim', explode(',', (string)$mybb->settings['relations_cat'])), true)) { error('Ungültige Relationskategorie.'); }
        $r_cat = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_cat')));
            $r_kind = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_kind')));
            $r_text = $db->escape_string(htmlspecialchars_uni($mybb->get_input('r_text')));

            $new_relation = array(
                "r_uid" => $r_uid,
                "r_reuid" => $r_reuid,
                "r_npcname" => $r_npcname,
                "r_cat" => $r_cat,
                "r_kind" => $r_kind,
                "r_age" => $r_age,
                "r_job" => $r_job,
                "r_text" => $r_text,
                "r_ok" => 0
            );

            $db->insert_query("relations", $new_relation);
            redirect("usercp.php?action=relations");
        }


        eval("\$page = \"" . $templates->get("relations_usercp") . "\";");
        output_page($page);
    }
}

// Benachrichtungen generieren
function relations_alerts()
{
    global $mybb, $lang;
    $lang->load('relations');


    /**
     * Alert, wenn die Relations angenommen wurde
     */
    class MybbStuff_MyAlerts_Formatter_AcceptRelationsFormatter extends MybbStuff_MyAlerts_Formatter_AbstractFormatter
    {
        /**
         * Format an alert into it's output string to be used in both the main alerts listing page and the popup.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to format.
         *
         * @return string The formatted alert string.
         */
        public function formatAlert(MybbStuff_MyAlerts_Entity_Alert $alert, array $outputAlert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->lang->sprintf(
                $this->lang->relations_accept,
                $outputAlert['from_user'],
                htmlspecialchars_uni(htmlspecialchars_decode((string)($alertContent['kind'] ?? ''), ENT_QUOTES)),
                htmlspecialchars_uni(htmlspecialchars_decode((string)($alertContent['cat'] ?? ''), ENT_QUOTES)),
                $outputAlert['dateline']
            );
        }


        /**
         * Init function called before running formatAlert(). Used to load language files and initialize other required
         * resources.
         *
         * @return void
         */
        public function init() {}

        /**
         * Build a link to an alert's content so that the system can redirect to it.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to build the link for.
         *
         * @return string The built alert, preferably an absolute link.
         */
        public function buildShowLink(MybbStuff_MyAlerts_Entity_Alert $alert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->mybb->settings['bburl'] . '/member.php?action=profile&uid=' . (int)($alertContent['uid'] ?? 0);
        }
    }

    if (class_exists('MybbStuff_MyAlerts_AlertFormatterManager')) {
        $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::getInstance();

        if (!$formatterManager) {
            $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::createInstance($mybb, $lang);
        }

        $formatterManager->registerFormatter(
            new MybbStuff_MyAlerts_Formatter_AcceptRelationsFormatter($mybb, $lang, 'relations_accept')
        );
    }

    /**
     * Alert, wenn die Relations abgelehnt wurde
     */
    class MybbStuff_MyAlerts_Formatter_RefuseRelationsFormatter extends MybbStuff_MyAlerts_Formatter_AbstractFormatter
    {
        /**
         * Format an alert into it's output string to be used in both the main alerts listing page and the popup.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to format.
         *
         * @return string The formatted alert string.
         */
        public function formatAlert(MybbStuff_MyAlerts_Entity_Alert $alert, array $outputAlert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->lang->sprintf(
                $this->lang->relations_refuse,
                $outputAlert['from_user'],
                htmlspecialchars_uni(htmlspecialchars_decode((string)($alertContent['kind'] ?? ''), ENT_QUOTES)),
                htmlspecialchars_uni(htmlspecialchars_decode((string)($alertContent['cat'] ?? ''), ENT_QUOTES)),
                $outputAlert['dateline']
            );
        }


        /**
         * Init function called before running formatAlert(). Used to load language files and initialize other required
         * resources.
         *
         * @return void
         */
        public function init() {}

        /**
         * Build a link to an alert's content so that the system can redirect to it.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to build the link for.
         *
         * @return string The built alert, preferably an absolute link.
         */
        public function buildShowLink(MybbStuff_MyAlerts_Entity_Alert $alert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->mybb->settings['bburl'] . '/member.php?action=profile&uid=' . (int)($alertContent['uid'] ?? 0);
        }
    }

    if (class_exists('MybbStuff_MyAlerts_AlertFormatterManager')) {
        $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::getInstance();

        if (!$formatterManager) {
            $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::createInstance($mybb, $lang);
        }

        $formatterManager->registerFormatter(
            new MybbStuff_MyAlerts_Formatter_RefuseRelationsFormatter($mybb, $lang, 'relations_refuse')
        );
    }

    /**
     * Alert, wenn die Relations editiert wurde
     */
    class MybbStuff_MyAlerts_Formatter_EditRelationsFormatter extends MybbStuff_MyAlerts_Formatter_AbstractFormatter
    {
        /**
         * Format an alert into it's output string to be used in both the main alerts listing page and the popup.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to format.
         *
         * @return string The formatted alert string.
         */
        public function formatAlert(MybbStuff_MyAlerts_Entity_Alert $alert, array $outputAlert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->lang->sprintf(
                $this->lang->relations_edit,
                $outputAlert['from_user'],
                htmlspecialchars_uni(htmlspecialchars_decode((string)($alertContent['kind'] ?? ''), ENT_QUOTES)),
                htmlspecialchars_uni(htmlspecialchars_decode((string)($alertContent['cat'] ?? ''), ENT_QUOTES)),
                $outputAlert['dateline']
            );
        }


        /**
         * Init function called before running formatAlert(). Used to load language files and initialize other required
         * resources.
         *
         * @return void
         */
        public function init() {}

        /**
         * Build a link to an alert's content so that the system can redirect to it.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to build the link for.
         *
         * @return string The built alert, preferably an absolute link.
         */
        public function buildShowLink(MybbStuff_MyAlerts_Entity_Alert $alert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->mybb->settings['bburl'] . '/usercp.php?action=relations';
        }
    }

    if (class_exists('MybbStuff_MyAlerts_AlertFormatterManager')) {
        $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::getInstance();

        if (!$formatterManager) {
            $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::createInstance($mybb, $lang);
        }

        $formatterManager->registerFormatter(
            new MybbStuff_MyAlerts_Formatter_EditRelationsFormatter($mybb, $lang, 'relations_edit')
        );
    }
}

function relations_user_activity($user_activity)
{
    global $user;
    if (isset($user['location'])) {
        if (my_strpos($user['location'], "usercp.php?action=relations") !== false) {
            $user_activity['activity'] = "relations";
        }
    }

    return $user_activity;
}

function relations_location_activity($plugin_array)
{
    global $db, $mybb, $lang;
    $lang->load('relations');
    if ($plugin_array['user_activity']['activity'] == "relations") {
        $plugin_array['location_name'] = $lang->relations_wiw;
    }
    return $plugin_array;
}
