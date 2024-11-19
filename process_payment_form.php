<!-- // Please update line 12 to 14, and line 42 with your credentials -->
<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tel = $_POST['tel'];
    $ttl = $_POST['ttl'];
    $eml = $_POST['eml'];
    $curr = $_POST['curr'];

    $oid = substr(md5(uniqid(rand(), true)), 0, 7);
    $inv = "iPay" . substr(md5(uniqid(rand(), true)), 0, 7);

    $live = "0"; // Set to "1" on prod
    $vid = "demo"; // Your vendor ID
    $cbk = "your_server_url/testScript2/payment_callback.php"; // Your callback URL
    $p1 = "";
    $p2 = "";
    $p3 = "";
    $p4 = "";
    $crl = "2";
    $cst = "1";
    $autopay = "1";

    $fields = array(
        'live' => $live,
        'oid' => $oid,
        'inv' => $inv,
        'amount' => $ttl,
        'tel' => $tel,
        'eml' => $eml,
        'vid' => $vid,
        'curr' => $curr,
        'p1' => $p1,
        'p2' => $p2,
        'p3' => $p3,
        'p4' => $p4,
        'cst' => $cst,
        'cbk' => $cbk,
    );

    $datastring = implode('', $fields);
    // echo 'datastring: ' . $datastring;

    $hashkey = 'demoCHANGED'; // Change to your API KEY on prod
    $generated_hash = hash_hmac('sha256', $datastring, $hashkey);
    $fields['hash'] = $generated_hash;

    $postData = http_build_query($fields);

    $actionUrl = "https://apis.ipayafrica.com/payments/v2/transact?autopay=" . $autopay;
    $ch = curl_init($actionUrl);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/x-www-form-urlencoded'
    ));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

    $response = curl_exec($ch);
    // echo 'Response: ' . htmlspecialchars($response);

    $decodedResponse = json_decode($response, true);

    if (isset($decodedResponse['data']['sid'])) {
        $sid = $decodedResponse['data']['sid'];
        echo "Extracted SID: " . $sid . "<br>";

    
        // Prepare data for the STK push request
        $stkFields = array(
            'phone' => $tel,
            'vid' => $vid,
            'sid' => $sid,
        );

        $dataToHash = implode('', $stkFields);
        $apikey = 'demoCHANGED'; // Change to your API KEY on prod
        $newHash = hash_hmac('sha256', $dataToHash, $hashkey);
        $stkFields['hash'] = $newHash;
        echo "Generated Hash: " . $newHash . "<br>";
 
        $postData = http_build_query($stkFields);

        $stkPushUrl = "https://apis.ipayafrica.com/payments/v2/transact/push/mpesa";
        $ch = curl_init($stkPushUrl);
    
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/x-www-form-urlencoded'
        ));
    
        $stkResponse = curl_exec($ch);
    
        if ($stkResponse === false) {
            echo 'cURL error: ' . curl_error($ch);
        } else {
            echo 'STK Push Response: ' . htmlspecialchars($stkResponse);
        }
    
        curl_close($ch);
    
    } else {
        echo "SID not found in the response.";
    }

    curl_close($ch);
} else {
    echo 'Invalid request method. Please use POST.';
}
