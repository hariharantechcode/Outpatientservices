<?php
//ini_set('display_errors',true);
$ignoreAuth = true;
$sessionAllowWrite=false;
require_once('../globals.php');
//ini_set('display_errors',true);
use OpenEMR\Common\Crypto\CryptoGen;
use Mpdf\Mpdf;
use PHPMailer\PHPMailer\PHPMailer;
use OpenEMR\Services\LogoService;
$cryptoGen = new CryptoGen();
$api_key=''.$cryptoGen->decryptStandard($GLOBALS['gateway_public_key']).''; 
$secret_id=''.$cryptoGen->decryptStandard($GLOBALS['gateway_api_key']).'';

$auth_pass=isset($GLOBALS['SMTP_PASS'])?$GLOBALS['SMTP_PASS']:'';
$auth_pass1=''.$cryptoGen->decryptStandard($auth_pass).'';

$pid=isset($_POST['pid'])?$_POST['pid']:'';
$pat_data=sqlQuery("SELECT concat(fname,' ',mname,' ',lname) as patient_name, email,stripe_customer_id,stripe_payment_id,DOB,city,state,street,postal_code,country_code FROM patient_data WHERE pid=".$pid."");
$email_id=isset($pat_data['email'])&&$pat_data['email']!=''?$pat_data['email']:'';
$patname=$pat_data['patient_name']; 
function send_mail($email,$patient_name,$auth_pass1,$content) {    
    $subject="Your Payment Receipt";    
    $config_mpdf = array(
        'tempDir' => $GLOBALS['MPDF_WRITE_DIR'],
        'mode' => $GLOBALS['pdf_language'],
        'format' => $GLOBALS['pdf_size'],
        'margin_left' => $GLOBALS['pdf_left_margin'],
        'margin_right' => $GLOBALS['pdf_right_margin'],
        'margin_top' => $GLOBALS['pdf_top_margin'] * 2,
        'margin_bottom' => $GLOBALS['pdf_bottom_margin'] * 2,
        'margin_header' => $GLOBALS['pdf_top_margin'],
        'margin_footer' => $GLOBALS['pdf_bottom_margin'],
        'orientation' => $GLOBALS['pdf_layout'],
        'shrink_tables_to_fit' => 1,
        'use_kwt' => true,
        'autoScriptToLang' => true,
        'keep_table_proportions' => true
    );
    $pdf = new Mpdf($config_mpdf);
    $pdf->WriteHTML($content);
    $pdf_content = $pdf->Output('', 'S');
    $mail_content='<b>Dear '.$patient_name.'</b>,
        <p>Your payment for the recent encounter at OutPatient Service has been successfully processed. Thank you for your prompt payment.</p>
        <p>If you have any questions, feel free to contact us at jkirchner@outpatientservicesllc.com</p>
        <br>

        <p>Best regards,<br>
        OutPatient Service<p>';
    $auth_email=isset($GLOBALS['SMTP_USER'])?$GLOBALS['SMTP_USER']:'';
    $host=isset($GLOBALS['SMTP_HOST'])?$GLOBALS['SMTP_HOST']:'';
    $port=isset($GLOBALS['SMTP_PORT'])?$GLOBALS['SMTP_PORT']:'';
    $secure=isset($GLOBALS['SMTP_SECURE'])?$GLOBALS['SMTP_SECURE']:'';  
    $sendername= isset($GLOBALS['patient_reminder_sender_name'])?$GLOBALS['patient_reminder_sender_name']:'OutPatient Service';       
    define('EMAIL',$auth_email);
    define('PASS',$auth_pass1); 
    //echo  $host.'<br>'.$port.'<br>'.$secure;die();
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
    $mail->addAddress($email);             // Name is optional
    $mail->addReplyTo($auth_email);    
    $mail->addStringAttachment($pdf_content, 'Payment Receipt.pdf'); 
    $mail->Subject = "".$subject."";
    $mail->Body =$mail_content;
    if($email!='')
    {        
        $mail->send(); 
    }  
    
}
if(isset($_GET['autopayment_enable']))
{
    $value=isset($_POST['value'])?$_POST['value']:0;
    sqlStatement("UPDATE patient_data SET enable_auto_payment=".$value." WHERE pid=".$pid."");
    echo $value.'<br>'.$pid;
    exit();
}
if(isset($_GET['token_save']))
{
   $token=isset($_POST['token'])?$_POST['token']:'';   
   //echo $email_id.'<br>';die();
   if($token!='' && $email_id!='')
   {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => 'https://api.stripe.com/v1/customers',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,    
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => http_build_query(array(
                'name' => $patname,
                'email' => $email_id,
                'source' => $token
            )),
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/x-www-form-urlencoded',
                'Authorization: Bearer ' . $secret_id
            ),
        ));
        
        $response = curl_exec($curl);
        $result=json_decode($response,TRUE);
        $customer_id=isset($result['id'])?$result['id']:'';
        $source_id=isset($result['default_source'])?$result['default_source']:'';
        curl_close($curl);
        if($customer_id!='' && $source_id!='')
        {
            sqlStatement("UPDATE patient_data SET stripe_customer_id='".$customer_id."',stripe_payment_id='".$source_id."' WHERE pid=".$pid."");   
        }
    }
    die();
}
if(isset($_GET['make_payment']))
{
    
    //$secret_id='sk_test_51O3CpYSACOB5Y1cJ5vP8LlPHftgSWoBQSzieJV2vOEZ4mdLZjQaKhTXz3TJSZa2Sk7xr2VBVWDlbGjpjSBUoAkTj00oFGcEd6p';
    $fees = !empty($_POST['amount']) ? $_POST['amount'] : 0;
    $amount = $fees;
    $customer_id=$pat_data['stripe_customer_id'];
    $paymentMethodId=$pat_data['stripe_payment_id'];
    $output=[];
    // echo 'pid:'.$pid.'<br>'.'email:'.$email_id;
    // echo '<br>'.'amount:'.$amount.'<br>fees:'.$fees.'<br>customer_id'.$customer_id.'<br> paymentmethod:'.$paymentMethodId;

    // Setup the cURL request
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/payment_intents');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);	
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    // Prepare the data for the request
    $postFields = http_build_query([
        'amount' => $amount, // Amount in cents (e.g., $50.00)
        'currency' => 'usd',
        'customer' => $customer_id,
        'payment_method' => $paymentMethodId,
        'description' => 'Charge for customer',
        'confirm' => 'true',
        'receipt_email' => $email_id,
        'automatic_payment_methods' => [
                'enabled' => 'true',
                'allow_redirects' => 'never'
        ]
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $secret_id
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $output['status']='error';
        $output['message']=curl_error($ch);
    } else {
        // Decode and display the response
        $result = json_decode($response, true);
        curl_close($ch);
        //echo '<pre>';print_r($result);
        if (isset($result['error'])) {
            $output['status']='error';
            $output['message']=$result['error']['message'];
        } else {
            $payment_status=isset($result['status'])?$result['status']:'';
            $charge_id=isset($result['id'])?$result['id']:'';
            $latest_charge=isset($result['latest_charge'])?$result['latest_charge']:'';
            $created_date=date('Y-m-d H:i:s');
            $check_date=date('Y-m-d');
            if($payment_status=='succeeded' && $latest_charge!='' && $charge_id!='')
            {
                $cc=[];
                $cc['cardHolderName']=$patname;           
                $cc['status']='Payment Successful';
                $cc['transId']=$charge_id; 
                $cc['pid']=$pid; 
                //echo '<pre>';print_r($cc);die();
                $amts=json_encode($cc);
           
                $audit=[];
                $audit['patient_id'] = $pid;
                $audit['activity'] = "payment";
                $audit['require_audit'] = "1";
                $audit['pending_action'] = "completed";
                $audit['action_taken'] = "";
                $audit['status'] = "closed";
                $audit['narrative'] = "Authorize online payment.";
                $audit['table_action'] = '';
                $audit['table_args'] = ''.$amts.'';
                $audit['action_user'] = "0";
                $audit['action_taken_time'] = "";
                $audit['checksum'] = $cryptoGen->encryptStandard($amts);
                $sql1=sqlStatement("SELECT b.*,e.date as encounter_date FROM billing as b left join form_encounter as e on e.encounter=b.encounter WHERE b.billed=0 AND b.activity=1 AND b.pid=".$pid."");
                $table='';
                //$code_type_array=["Cancellation Fee","Late Fee","Deductible","Coinsurance","Copay"];
                while($row=sqlFetchArray($sql1))
                {
                    $date=date('Y-m-d',strtotime($row['encounter_date']));
                    $code_type=$row['code_type'];
                    $code=$row['code'];
                    $fee=$row['fee'];
                    $charge_type=$row['code_type'];
                    $encounter=$row['encounter'];                   
                    if($fee>0)
                    {
                        $table.='<tr>';
                        $table.='<td>'.$date.'</td>';
                        $table.='<td>'.$code.'</td>';
                        $table.='<td>'.$charge_type.'</td>';        
                        $table.='<td>'.$fee.'</td>';
                        $table.='</tr>';
                        //insert ar_session,ar_activity,table
                        $payment_type='patient';
                        $description='Patient Payment through portal card';
                        $adjustment_code='patient_payment';
                        $payment_method='credit_card';
                        $payer_type=0;
                        $account_code='PP';

                        $session_id=sqlInsert("INSERT INTO ar_session (check_date, deposit_date, pay_total, created_time, payment_type, description, adjustment_code, post_to_date, patient_id, payment_method) VALUES 
                            ('".$check_date."','".$check_date."','".$fee."','".$created_date."','".$payment_type."','".$description."','".$adjustment_code."','".$check_date."','".$pid."','".$payment_method."')");
                            
                        $sequence_no = sqlQuery("SELECT IFNULL(MAX(sequence_no),0) + 1 AS increment FROM  ar_activity WHERE pid = ? AND encounter = ?", array($pid, $encounter));

                        $sql2=sqlInsert("INSERT INTO ar_activity (pid, encounter, sequence_no, code_type, code, payer_type, post_time, session_id, pay_amount,account_code,post_date) VALUES
                            ('".$pid."', '".$encounter."', '".$sequence_no['increment']."', '".$code_type."', '".$code."', '".$payer_type."', '".$created_date."', '".$session_id."','".$fee."','".$account_code."','".$check_date."')");
                    }    
                }
                $logsql = "INSERT INTO onsite_portal_activity" .
                "( date, patient_id, activity, require_audit, pending_action, action_taken, status, narrative," .
                    "table_action, table_args, action_user, action_taken_time, checksum) " .
                        "VALUES (NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $return = sqlStatement($logsql, $audit);
                sqlInsert("INSERT INTO payments (pid, dtime, user,source,method,amount1) VALUES ('".$pid."', '".$created_date."','portal-user','".$latest_charge."', 'credit_card', '".$fees."')");
                $receipe_args=''.$table.'';
                    $logsql = "INSERT INTO onsite_portal_activity ( date, patient_id, activity, require_audit, pending_action, status, narrative,action_taken_time,receipe_args)".
                    " VALUES (NOW(), '".$pid."', 'payment_receipt', 1, 'review', 'waiting', 'Online payment Receipe',NOW(),'".$receipe_args."')";
                sqlInsert($logsql);
                   
                $amsg = xl('Payment was successfully authorized and your card is charged.') . "\n" .
                xl("You will be notified when your payment is applied for this invoice.") . "\n" .
                xl('Until then you will continue to see payment details here.') . "\n" . xl('Thank You.');
                sqlStatement("UPDATE billing SET billed=1 WHERE pid=".$pid."");
                $content="
                    
                 <div id='pop_receipt_portal' class='container' style='display: block;margin:25px;'>        
                                   
                     <div style='display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;'>
                         <div style='flex-shrink: 0;'>";
                             
                             $logoService = new LogoService();
                             $primaryLogo = $logoService->getLogo("core/login/primary");
                             $content.= '<img src="'.$primaryLogo.'" style="width: 100px;">';
                            
                         $content.="</div>
                         <div style='text-align: right;'>
                         <b><p>OutPatientService,
                         
                             </p></b>
                         </div>
                     </div>
                     <br>
                     <b><p>";
                         
                         $insurnce_data=sqlQuery("SELECT ic.name as company_name,id.policy_number as policy_number FROM insurance_data as id left join insurance_companies as ic on ic.id=id.provider WHERE id.pid='".$pid."' AND id.type='primary'");
                         $policy_number=$insurnce_data['policy_number'];
                         $insurence_name=$insurnce_data['company_name'];
                         $client_detail='Client Name:'.$patname.'<br>';
                         $address = $pat_data['street'];
                         if($pat_data['city']){
                             $address .= ','.$pat_data['city'];
                         }
                         if($pat_data['state']){
                             $address .= ','.$pat_data['state'];
                         }
                         if($pat_data['country_code']){
                             $address .= ','.$pat_data['country_code'];
                         }
                         if($pat_data['postal_code']){
                             $address .= ','.$pat_data['postal_code'];
                         }
                         $pat_data['address']=$address;
                         if($pat_data['address']!='')
                         {
                             $client_detail.='Clients Address:'.$pat_data['address'].'<br>';
                         }
                         $client_detail.='Date of Birth:'.$pat_data['DOB'].'<br>';
                         $client_detail.='Insurance Name:'.$insurence_name.'<br>';
                         $client_detail.='Policy Number:'.$policy_number.'';
                         $content.=$client_detail;
                         
                     $content.="</p></b>
                     <br>
                     <h2 style='text-align: center;'>Receipt for Payment</h2> 
                     <table style='width:100%' cellspacing='0px' cellpadding='10px' border='1'> 
                         <tr>
                             <th>Date</th>
                             <th>Code</th>
                             <th>Code Type</th>
                             <th>Amount</th>
                         </tr>";
                         $content.=$table;
                         
             
                     $content.="</table>  
                 </div> ";  
                 $mail_content=$content; 
             
                 $content.="<div style='text-align: center;margin-top:10px;'>
                         <button style='background: #007bff;color: white;border-color: #007bff;padding: 10px;' type='button' onclick='goHomeportal()' id='returnhome'>Return Home</button>
                         &nbsp;&nbsp;<button type='button' style='background: #007bff;color: white;border-color: #007bff;padding: 10px;' id='genpdfrep'>Download PDF</button>
                         <form action='./generate_pdf.php' method='post' id='pdfForm'>
                             <input type='hidden' id='content' name='content'>       
                             
                         </form>
                 </div>";
                send_mail($email_id,$patname,$auth_pass1,$mail_content);
                $output['status']='success';
                $output['message']=$amsg;
                $output['table_args_success']=json_encode($table);
            }
            else{
                $output['status']='error';
                $output['message']='payment Not credticted something went wrong';
            }    
        }
    }
    echo json_encode($output);
    die();
}
?>