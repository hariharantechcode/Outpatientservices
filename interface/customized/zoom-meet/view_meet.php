<?php


$ignoreAuth_onsite_portal = true;
$isPortal = true;
require_once "../../globals.php";
//date_default_timezone_set("Asia/Calcutta");
$appointment_id   = isset($_GET['eid'])?$_GET['eid']:''; 
$type             = isset($_GET['type'])?$_GET['type']:'';
$colname          = 'start_url';
if($type=='patient')
{
    $colname      = 'join_url';
}  
$events           = sqlQuery("select * from openemr_postcalendar_events  WHERE pc_eid = ?  ORDER BY pc_eid desc LIMIT 1",array($appointment_id));
$today_time       = strtotime(date('Y-m-d H:i:s'));
$event_start_date = strtotime($events["pc_eventDate"] ." " .$events["pc_startTime"]);
$event_end_date   = strtotime($events["pc_eventDate"] ." " .$events["pc_endTime"]);
    $meeting_url    = $events[$colname];
    header('Location: ' . $meeting_url .'');