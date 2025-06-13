<?php
require_once(__DIR__ . "/../globals.php");
require_once("$srcdir/patient.inc.php");
require_once("$srcdir/options.inc.php");
use OpenEMR\Services\LogoService;
if(isset($_GET['update']))
{
    $id=$_GET['id'];
    sqlStatement("UPDATE onsite_portal_activity SET status='closed',table_action='update' WHERE id=".$id."");
    exit();
}
$doc_id=isset($_GET['recid'])?$_GET['recid']:'';
$portal_activity=sqlQuery("SELECT table_args,receipe_args,patient_id FROM onsite_portal_activity WHERE id=".$doc_id."");

$data=json_decode($portal_activity['table_args'],TRUE);
$receipe_args=$portal_activity['receipe_args'];
$form_pid=$portal_activity['patient_id'];
$patdata = getPatientData($form_pid, 'fname,mname,lname,pubpid,stripe_customer_id,stripe_payment_id,DOB,city,state,street,email,postal_code');
?>
        <div id='pop_receipt' style='display: block;margin:20px;'>        
            <div style="margin: auto;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                    <div style="flex-shrink: 0;">
                        <?php
                        $logoService = new LogoService();
                        $primaryLogo = $logoService->getLogo("core/login/primary");
                        echo '<img src="'.$primaryLogo.'" style="width: 100px;">';
                        ?>
                    </div>
                    <div style="text-align: right;">
                        <b><p>Texas Health,
                        <br>Daniel Obi-Ofodile,
                            <br />Shadow Creek Pkwy,
                            <br />Unit 111,
                            <br />Pearland TX 77584,
                            <br />United States
                        </p></b>
                    </div>
                </div>
                <br>
                <b><p>
                    <?php
                    $insurnce_data=sqlQuery("SELECT * FROM insurance_data WHERE pid=".$form_pid." AND type='primary'");
                    $policy_number=$insurnce_data['policy_number'];
                    $insurence_name=$insurnce_data['plan_name'];
                    $client_detail='Client Name:'.$patdata['fname'].' '.$patdata['lname'].'<br>';
                    $patdata['address']=$patdata['city'].' '.$patdata['state'].' '.$patdata['postal_code'];;
                    if($patdata['address']!='')
                    {
                        $client_detail.='Clients address:'.$patdata['address'].'<br>';
                    }
                    $client_detail.='Date of birth:'.$patdata['DOB'].'<br>';
                    $client_detail.='Insurance Name:'.$insurence_name.'<br>';
                    $client_detail.='Policy Number:'.$policy_number.'';
                    echo $client_detail;
                    ?>
                </p></b>
                <br>
                <h2 style="text-align: center;"><?php echo xlt('Receipt for Payment'); ?></h2>
                <table style="width:100%" cellspacing="0px" cellpadding="10px" border="1"> 
                    <tr>
                        <th>Date</th>
                        <th>Code</th>
                        <th>Code Type</th>
                        <th>Amount</th>
                    </tr>
                    <?php
                    echo $receipe_args;
                    ?>

                </table>   
                
            </div>
            <div style="text-align: center;margin-top:3px">
                <button class='btn btn-sm btn-primary' type='button' onclick='updateaudit(<?php echo $doc_id; ?>)' id='returnhome'><?php echo xla('Done'); ?></button>
            </div>
            
         </div>
<script>
    function updateaudit(id)
    {
       $.ajax({
            url: '../../interface/customized/portal_payment_receipt.php?update&id=' + id,
            method: 'post',
            success: function () {
                dlgclose();
                $("#btn-danger").click();
            }
        });
    }
</script>