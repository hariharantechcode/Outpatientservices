<?php
/* 
| Developed by: Tauseef Ahmad
| Last Upate: 01-19-2021 08:45 PM
| Facebook: www.facebook.com/ahmadlogs
| Twitter: www.twitter.com/ahmadlogs
| YouTube: https://www.youtube.com/channel/UCOXYfOHgu-C-UfGyDcu5sYw/
| Blog: https://ahmadlogs.wordpress.com/
 */


namespace OpenEMR\Services;

require_once(__DIR__ . '/../../globals.php');
class Zoom_Api
{
    private $account_id;
    private $client_id; 
    private $client_secret;

    // private $client_id = 'Shz3jP3TSlxjkiuGvfLVg';
	// private $client_secret = 'oLkEhjGUeD66qra5S8pzUonNVkONv9DC';

    //function to generate JWT
    public function __construct()
    {
        // Use $GLOBALS['zoom_account_id'] if it exists; otherwise, use the default value
        $this->account_id       = isset($GLOBALS['zoom_account_id']) ? $GLOBALS['zoom_account_id'] : 'pFMREXiiQaumKi11MdqSRw';
        $this->client_id        = isset($GLOBALS['zoom_clientid']) ? $GLOBALS['zoom_clientid'] : 'EDH49K_8S0mSw19gvxLZA';
        $this->client_secret    = isset($GLOBALS['zoom_secretid']) ? $GLOBALS['zoom_secretid'] : 'hNETPanO7ZQ9MSslFVNi0NwOEY1exwte';   
    }
    public function generateJWTKey()
    {
        $request_url = "https://zoom.us/oauth/token?grant_type=account_credentials&account_id=" . $this->account_id;

        // Concatenate client ID and client secret with a colon and base64 encode the result
        $auth_string = base64_encode($this->client_id . ":" . $this->client_secret);

        $headers = array(
            "Authorization: Basic " . $auth_string,
        );

        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $request_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            // CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => false
        ));

        $response = curl_exec($ch);
        // Check for errors
        if (curl_errno($ch)) {
            echo 'Curl error: ' . curl_error($ch);
        }

        // Close the cURL session
        curl_close($ch);
        
        // Process the response
        if ($response) {
            $responseArray = json_decode($response, true);
            return $responseArray['access_token'];
        } else {
            return 'No response received.';
        }
    }


    // //function to create meeting
    public function createMeeting($data = array())
    {
        $post_time  = $data['start_date'];
        $start_time = date("Y-m-d\Th:i:s A", strtotime($post_time));

        $createMeetingArray = array();
        if (!empty($data['alternative_host_ids'])) {
            if (count($data['alternative_host_ids']) > 1) {
                $alternative_host_ids = implode(",", $data['alternative_host_ids']);
            } else {
                $alternative_host_ids = $data['alternative_host_ids'][0];
            }
        }


        $createMeetingArray['topic']      = !empty($data['topic']) ? $data['topic'] : "";
        $createMeetingArray['agenda']     = !empty($data['agenda']) ? $data['agenda'] : "";
        $createMeetingArray['type']       = !empty($data['type']) ? $data['type'] : 2; //Scheduled
        $createMeetingArray['start_time'] = $start_time;
        $createMeetingArray['timezone']   = 'Asia/Kolkata';
        //$createMeetingArray['password']   = !empty($data['password']) ? $data['password'] : "";
        $createMeetingArray['duration']   = !empty($data['duration']) ? $data['duration'] / 60 : 60;

        $createMeetingArray['settings']   = array(
            "waiting_room" => true,
            'join_before_host'  => !empty($data['join_before_host']) ? true : false,
            'host_video'        => !empty($data['option_host_video']) ? true : false,
            'participant_video' => true,
            // 'mute_upon_entry'   => !empty($data['option_mute_participants']) ? true : false,
            // 'enforce_login'     => !empty($data['option_enforce_login']) ? true : false,
            // 'auto_recording'    => !empty($data['option_auto_recording']) ? $data['option_auto_recording'] : "none",
            // 'alternative_hosts' => isset($alternative_host_ids) ? $alternative_host_ids : ""
        );

        return $this->sendRequest($createMeetingArray);
    }
    // // //function to send request
    protected function sendRequest($data)
    {
        //$dbcontroller = new DBController();
        // $Notifi_EMAIL = sqlQuery("SELECT gl_value FROM globals WHERE gl_name IN ('provider_personal_email');", array());
        // $Notifi_PASS = sqlQuery("SELECT gl_value FROM globals WHERE gl_name IN ('provider_personal_password');", array());
        //$Zoom_EMAIL =  $dbcontroller->sqlQuery('SELECT gl_value FROM globals WHERE gl_name=?', array('provider_zoom_mail'));
        //Enter_Your_Email


       // $request_url = "https://api.zoom.us/v2/users/me/meetings";
        $zoom_user=isset($GLOBALS['zoom_email'])?$GLOBALS['zoom_email']:'abisha@capminds.com';
        //$request_url = "https://api.zoom.us/v2/users/".$zoom_user."/meetings";
        $request_url="https://api.zoom.us/v2/users/me/meetings";
        $token =   $this->generateJWTKey();
        if (!empty($token) && $token != "No response received.") {

            $headers = array(
                "authorization: Bearer " . $token,
                "content-type: application/json",
                "Accept: application/json",
            );

            $postFields = json_encode($data);

            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => $request_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if (empty($response)) {
                return $err;
            }

            return json_decode($response);
        }
    }
    public function updateMeeting($data = array(), $meeting_id)
    {
        $post_time  = $data['start_date'];
        $start_time = date("Y-m-d\Th:i:s A", strtotime($post_time));

        $createMeetingArray = array();
        if (!empty($data['alternative_host_ids'])) {
            if (count($data['alternative_host_ids']) > 1) {
                $alternative_host_ids = implode(",", $data['alternative_host_ids']);
            } else {
                $alternative_host_ids = $data['alternative_host_ids'][0];
            }
        }


        $createMeetingArray['agenda']     = !empty($data['agenda']) ? $data['agenda'] : "";
        $createMeetingArray['type']       = !empty($data['type']) ? $data['type'] : 2; //Scheduled
        $createMeetingArray['start_time'] = $start_time;
        $createMeetingArray['timezone']   = 'Asia/Kolkata';
        //$createMeetingArray['password']   = !empty($data['password']) ? $data['password'] : "";
        $createMeetingArray['duration']   = !empty($data['duration']) ? $data['duration'] / 60 : 60;

        $createMeetingArray['settings']   = array(
            'waiting_room'=>true,
            'join_before_host'  => !empty($data['join_before_host']) ? true : false,
            'host_video'        => !empty($data['option_host_video']) ? true : false,
            'participant_video' => true,
            //'mute_upon_entry'   => !empty($data['option_mute_participants']) ? true : false,
            // 'enforce_login'     => !empty($data['option_enforce_login']) ? true : false,
            // 'auto_recording'    => !empty($data['option_auto_recording']) ? $data['option_auto_recording'] : "none",
            // 'alternative_hosts' => isset($alternative_host_ids) ? $alternative_host_ids : ""
        );

        return $this->sendRequest1($createMeetingArray, $meeting_id);
    }

    protected function sendRequest1($data, $meeting_id)
    {
       
        //Enter_Your_Email
       // $request_url = "https://api.zoom.us/v2/meetings/" . $meeting_id;
        $request_url="https://api.zoom.us/v2/meetings/$meeting_id";
        $token =   $this->generateJWTKey();
         
        if (!empty($token) && $token != "No response received.") {
            $headers = array(
                "authorization: Bearer " . $token,
                "content-type: application/json",
                "Accept: application/json",
            );

            $postFields = json_encode($data);
            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => $request_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "PATCH",
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            $response = curl_exec($ch);
            $err = curl_error($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE); // Get HTTP status
            curl_close($ch);

            if ($err) {
                
                return "cURL Error: " . $err;
            }

            if ($http_code != 204 && empty($response)) {
                return "HTTP Code: $http_code, Empty Response";
            }
            if ($http_code == 204) {
                return "Meeting updated successfully (204 No Content)";
            }
            return json_decode($response);

        }
    }



    public function GetMeetingList($data = array())
    {
        $dbcontroller = new DBController();
        $Zoom_EMAIL =  $dbcontroller->sqlQuery('SELECT gl_value FROM globals WHERE gl_name=?', array('provider_zoom_mail'));
        //Enter_Your_Email
        $request_url = "https://api.zoom.us/v2/users/" . $Zoom_EMAIL['gl_value'] . "/meetings";
        $token =   $this->generateJWTKey();
        if (!empty($token) && $token != "No response received.") {
            $headers = array(
                "authorization: Bearer " . $token,
                "content-type: application/json",
                "Accept: application/json",
            );

            $postFields = json_encode($data);

            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => $request_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "GET",
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if (!$response) {
                return $err;
            }
            return json_decode($response);
        }
    }
    public function deleteMeeting($data)
    {
        //Enter_Your_Email
        $request_url = "https://api.zoom.us/v2/meetings/" . $data;
        $token =   $this->generateJWTKey();


        if (!empty($token) && $token != "No response received.") {
            $headers = array(
                "authorization: Bearer " . $token,
                "content-type: application/json",
                "Accept: application/json",
            );

            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => $request_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "DELETE",
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => false
            ));

            $response = curl_exec($ch);

            //   $status = curl_getinfo($ch);
            // echo json_encode($status, JSON_PRETTY_PRINT);
            // curl_close($ch);

            if (!empty($response)) {
                $response = json_decode($response);
                return $response->message;
            } {
                return "meeting cancelled successfully";
            }
        }
    }
}
