<?php
require_once('../lib/base.php');
require_once('../../lib/email__load_methods.php');
require_once('../../lib/log.php');
require_once '../lib/sessionAuth.php';

// use common global Ajax return functions
global $returnAjaxErrors, $return500errors;
$returnAjaxErrors = true;
$return500errors = true;

$perm = 'exhibitor';
$response = array('post' => $_POST, 'get' => $_GET);
$authToken = new authToken('script');
$response['tokenStatus'] = $authToken->checkToken();
if (!$authToken->isLoggedIn() || !$authToken->checkAuth($perm)) {
    $response['error'] = 'Authentication Failed';
    ajaxSuccess($response);
    exit();
}

$conid=getConfValue('con', 'id');
$response['conid'] = $conid;
load_email_procs();

// do we have an email to end to?
if (!array_key_exists('email', $_POST)) {
    ajaxError("invalid calling sequence");
    exit();
}
$email = $_POST['email'];
$receiptTxt = $_POST['text'];
$receiptHTML = $_POST['tables'];
$exhId = $_POST['exhId'];
$ryId = $_POST['ryId'];
// determine the portal type from the $ryId
$ptQ = <<<EOS
SELECT portalType
FROM exhibitsRegionYears ery
JOIN exhibitsRegions er ON ery.exhibitsRegion = er.id
JOIN exhibitsRegionTypes erT ON er.regionType = erT.regionType
WHERE ery.id = ?;
EOS;
$ptR = dbSafeQuery($ptQ, 'i', array($ryId));
if ($ptR === false || $ptR->num_rows != 1) {
    $fromEmail = getConfValue('con', 'regadminemail', '');
} else {
    $portalType = $ptR->fetch_assoc()['portalType'];
    $ptR->free();

    if ($portalType == 'vendor')
        $fromEmail = getConfValue('vendor', 'vendor', '');
    else if ($portalType == 'artist')
        $fromEmail = getConfValue('vendor', 'artist', '');
    else if ($portalType == 'fan')
        $fromEmail = getConfValue('vendor', 'fan', '');
    else if ($portalType == 'exhibit')
        $fromEmail = getConfValue('vendor', 'exhibit', '');
}

if ($fromEmail == '')
    $fromEmail = getConfValue('con', 'regadminemail', '');

$return_arr = send_email($fromEmail, $email, null, 'Receipt for Payment', $receiptTxt, $receiptHTML);

if (array_key_exists('error_code', $return_arr)) {
    $error_code = $return_arr['error_code'];
} else {
    $error_code = null;
}
if (array_key_exists('email_error', $return_arr)) {
    $response['error'] = 'Unable to send receipt email, error: ' . $return_arr['email_error'] . ', Code: $error_code';
} else {
    $response['success'] = "Email sent to $email";
}

ajaxSuccess($response);
