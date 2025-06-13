<?php 
namespace OpenEMR\Services;  
require_once(__DIR__ . '/../../globals.php');
use PHPMailer\PHPMailer\PHPMailer;
use OpenEMR\Common\Crypto\CryptoGen;

require_once "./Zoom_Api.php";

$eid            = isset($_POST['eid'])?$_POST['eid']:'';
$action         = isset($_GET['action'])?$_GET['action']:'';
$appointments   = sqlQuery("select oe.pc_aid,oe.pc_duration,oe.pc_facility,oe.pc_catid,oe.mail_status,oe.start_url,oe.meeting_id,oe.pc_apptstatus,oe.pc_eventDate,oe.pc_startTime,oe.pc_eid,pd.email as pat_email,CONCAT(pd.fname, ' ', pd.lname) as patient_name,CONCAT(u.fname, ' ', u.lname) as username from openemr_postcalendar_events as oe join patient_data as pd ON pd.pid=oe.pc_pid join users as u ON u.id=oe.pc_aid  WHERE oe.pc_eid = ".$eid."");
$start_url      = isset($appointments['start_url'])?$appointments['start_url']:'';
$patient_mail   = isset($appointments['pat_email'])?$appointments['pat_email']:'';
$patient_name   = isset($appointments['patient_name'])?$appointments['patient_name']:'';
$meeting_id     = isset($appointments['meeting_id'])?$appointments['meeting_id']:'';
$dtWrk          = strtotime($appointments["pc_eventDate"] ." " . $appointments["pc_startTime"]);
$output         = [];
$data               =[];
$data["topic"]      = "Telehealth Appiontment";
$data["start_date"] = $dtWrk;
$data["start_time"] = $appointments["pc_startTime"];
$data["duration"]   = $appointments["pc_duration"];
$data["type"]       = 2;
$data["password"] = ''.$eid.'_1235';  
$event_date=$appointments["pc_eventDate"] ." " . $appointments["pc_startTime"];
if($action=='create_meeting' && $meeting_id!='')
{
    $action='update_meeting';
}
//echo $action;die();
$zoom_meeting   = new Zoom_Api();

if($action=='delete_meeting')
{
    if($meeting_id!='')
    {
        $response=$zoom_meeting->deleteMeeting($meeting_id);        
    }    
    sqlStatement("update openemr_postcalendar_events set meeting_id='', start_url='',join_url='',pc_apptstatus ='doc_cancelled'  WHERE pc_eid = ".$eid."");
    $EVENTSDATE = date("l F j, Y", $dtWrk);
    $STARTSTIME = date("g:i A", $dtWrk);
    $content='<p><b>Hi,'.$patient_name.',</b><br>
    Your Telehealth appointment is Cancelled on '.$EVENTSDATE.' at '.$STARTSTIME.'<br>    
    <p> Warm Regards,<br> <span> CareAnaltica</span></p>';
    $subject='Telehealth Meeting Cencel';
    if($patient_mail!='')
    {
        $msg=send_email($content,$patient_mail,$eid,$subject);       
        echo $msg;
    }
    exit();
}
if($start_url=='' && $action=='create_meeting')
{
    $data               =[];   
    $meeting_result = $zoom_meeting->createMeeting($data);
    $meeting_id     = isset($meeting_result->id)?$meeting_result->id:'';
    $start_url      = isset($meeting_result->start_url)?$meeting_result->start_url:'';
    $join_url       = isset($meeting_result->join_url)?$meeting_result->join_url:'';
    if($meeting_id!='' && $start_url!='')
    {
        $output['status']='success';
        $output['msg']   = 'Meeting Created successfully'; 
        sqlStatement("update openemr_postcalendar_events set meeting_id='".$meeting_id."', start_url='".$start_url."',join_url='".$join_url."'  WHERE pc_eid = ".$eid."");
        if($patient_mail!='')
        {            
            $dtWrk = strtotime($event_date);
            $EVENTSDATE = date("l F j, Y", $dtWrk);
            $STARTSTIME = date("g:i A", $dtWrk);
            $subject = "Your Telehealth Appointment is Confirmed"; 
            $content="<p style='font-size: 15px'> Dear ".$patient_name.", </p>";   
            $content.=" <p style='font-size: 15px'> Your Telehealth appointment is successfully confirmed on " . $EVENTSDATE ." at " .
            $STARTSTIME . ". </p>";
            $link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']=== 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'].''.$web_root;
            $link.='/interface/customized/zoom-meet/view_meet.php?type=patient&eid='.$eid;
            $content.=" <p style='font-size: 15px'> When it is time for your appointment:<br/>
                <ul style='font-size: 15px'>
                    <li> Use the video link below to join the session.<br/></li>
                    <li> When prompted, please enter your First Name and Last Name, and allow access to your microphone and camera.<br/> </li>
                    <li> You may join the session one hour prior to or after your scheduled appointment time. <br/> </li>
                 </ul>
            <a href='".$link."' style='display: block; text-align: center; font-size: 20px; font-weight: bold; text-decoration: underline; margin: 20px 0'> Click here to join your session.<br/> </p>
            <br><p style='font-size: 15px'>Best Regards,<br>CareAnaltica</p>";
            $msg=send_email($content,$patient_mail,$eid,$subject);
        }  
    }
    else
    {
        $output['status']='error';
        $output['msg']   = 'Someting went wrong.';   
    } 
    echo json_encode($output);
    die();
   
}
if($action =='update_meeting')
{
    
    $msg='';
    $update_feild=isset($_POST['update_feild'])?$_POST['update_feild']:'';
    //$event_date=$appointments["pc_eventDate"] ." " . $appointments["pc_startTime"];
    $dtWrk = strtotime($event_date);
    $EVENTSDATE = date("l F j, Y", $dtWrk);
    $STARTSTIME = date("g:i A", $dtWrk);    
    $output['status']='success';
    $output['msg']   = 'Meeting Updated Successfully';
    $subject = "Your Telehealth Appointment is Confirmed";
    
      
    if($update_feild==1)
    {
       
        if($start_url=='')
        {
            $meeting_result = $zoom_meeting->createMeeting($data);   
        }
        else{
            $meeting_result = $zoom_meeting->updateMeeting($data,$meeting_id); 
            $msg=$meeting_result;   
        }
        $meeting_id     = isset($meeting_result->id)?$meeting_result->id:'';
        $start_url      = isset($meeting_result->start_url)?$meeting_result->start_url:'';
        $join_url       = isset($meeting_result->join_url)?$meeting_result->join_url:'';
        
        if($meeting_id!='' && $start_url!='')
        {
            $output['status']='success';
            $msg.='Meeting Created successfully';
            //$output['msg']   = 'Meeting Created successfully'; 
            sqlStatement("update openemr_postcalendar_events set meeting_id='".$meeting_id."', start_url='".$start_url."',join_url='".$join_url."'  WHERE pc_eid = ".$eid."");
        } 
        if($patient_mail!='')
        {
            $content="<p style='font-size: 15px'> Dear ".$patient_name.", </p>";   
            $content.=" <p style='font-size: 15px'> Your Telehealth appointment is changed on " . $EVENTSDATE ." at " .
            $STARTSTIME . ". </p>";
            $link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']=== 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'].''.$web_root;
            $link.='/interface/zoom-meet/view_meet.php?type=patient&eid='.$eid;
            $content.=" <p style='font-size: 15px'> When it is time for your appointment:<br/>
                    <ul style='font-size: 15px'>
                        <li> Use the video link below to join the session.<br/></li>
                        <li> When prompted, please enter your First Name and Last Name, and allow access to your microphone and camera.<br/> </li>
                        <li> You may join the session one hour prior to or after your scheduled appointment time. <br/> </li>
                     </ul>
                <a href='".$link."' style='display: block; text-align: center; font-size: 20px; font-weight: bold; text-decoration: underline; margin: 20px 0'> Click here to join your session.<br/> </p>
                <br><p style='font-size: 15px'>Best Regards,<br>CareAnaltica</p>";
            send_email($content,$patient_mail,$eid,$subject);
            //$msg.='<br> Mail Send to Patient';
        }   
        $output['msg']=$msg; 
    }

    echo json_encode($output);
    exit();
}

function send_email($content,$patient_mail,$eid,$subject)
{
    $cryptoGen = new CryptoGen();
    $auth_email=isset($GLOBALS['SMTP_USER'])?$GLOBALS['SMTP_USER']:'';
    $auth_pass=isset($GLOBALS['SMTP_PASS'])?$GLOBALS['SMTP_PASS']:'';
    $site=isset($_SESSION['site_id'])?$_SESSION['site_id']:'';  
    $host=isset($GLOBALS['SMTP_HOST'])?$GLOBALS['SMTP_HOST']:'smtp.gmail.com';
    $port=isset($GLOBALS['SMTP_PORT'])?$GLOBALS['SMTP_PORT']:'587';
    $secure=isset($GLOBALS['SMTP_SECURE'])?$GLOBALS['SMTP_SECURE']:'tls';  
    $sendername= isset($GLOBALS['patient_reminder_sender_name'])?$GLOBALS['patient_reminder_sender_name']:'Master Injectors';       
    // define('EMAIL',$auth_email);
    // define('PASS',$cryptoGen->decryptStandard($auth_pass));  
    define('EMAIL', 'mohan0606rajan2004@gmail.com');
    define('PASS', 'iisq xczj nwgt katg');
    $mail = new PHPMailer;
    $mail->isSMTP();                                    // Set mailer to use SMTP
    $mail->Host = $host;                                  // Specify main and backup SMTP servers
    $mail->SMTPAuth = true;                               // Enable SMTP authentication
    $mail->Username = EMAIL;                 // SMTP username
    $mail->Password = PASS;                           // SMTP password
    $mail->SMTPSecure = $secure;                            // Enable TLS encryption, `ssl` also accepted
    $mail->Port = $port;
    // $mail->SMTPDebug = 3;
    $mail->isHTML(true);
    $mail->setFrom($auth_email, $sendername);
    $mail->addAddress($patient_mail);             // Name is optional
    $mail->addReplyTo($auth_email);    
    $mail->Subject = $subject;
    $mail->Body =$content;                       
    if (!$mail->send()) {
        $msg= "mail could not be sent.";
        $msg.= "Mailer Error: " . $mail->ErrorInfo;
    } 
    else 
    {
        
        $msg= "Mail sent successfully to patient!";
        $msg.= "\n";
    }
    return $msg;
}






