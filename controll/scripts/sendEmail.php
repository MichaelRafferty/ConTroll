<?php
require_once "../lib/base.php";
require_once "../../lib/global.php";
require_once '../lib/sessionAuth.php';

// use common global Ajax return functions
global $returnAjaxErrors, $return500errors;
$returnAjaxErrors = true;
$return500errors = true;

if (!array_key_exists('type', $_POST)) {
    $response['error'] = 'missing email type';
    ajaxSuccess($response);
    exit();
}
$email_type = $_POST['type'];

switch ($email_type) {
    case 'invReminder':
    case 'exhAttReminder':
        $perm = 'exhibitor';
        break;
    default:
        $perm = 'reg_admin';
}
$response = array ('post' => $_POST, 'get' => $_GET, 'perm' => $perm);
$authToken = new authToken('script');
$response['tokenStatus'] = $authToken->checkToken();
if (!$authToken->isLoggedIn() || !$authToken->checkAuth($perm)) {
    $response['error'] = 'Authentication Failed';
    ajaxSuccess($response);
    exit();
}
$user_email = $authToken->checkAuth('email');
$user_perid = $authToken->getPerid();
if (!$user_perid) {
    ajaxError('Invalid credentials passed');
    return;
}

$test = true;
$email = null;

if (!array_key_exists('action', $_POST)) {
    $response['error'] = "missing trigger";
    ajaxSuccess($response);
    exit();
}

$con = get_conf("con");
$testsite = getConfValue('reg', 'test') == 1;
$emailconf = get_conf("email");
$conid=$con['id'];
$label=$con['label'];
$conname = $con['conname'];
$code='';

if ($_POST['action'] == 'test' || $testsite) {
    if ($_POST['email']) {
        $email = $_POST['email'];
    }
} else if ($_POST['action'] == 'full') {
    $test = false;
}

if ($email == null || $email == '') {
    $email = $con['regadminemail'];
}

$response['test'] = $test;
$macroSubstitution = false;
if ($perm == 'exhibitor') {
    loadCustomText('exhibitor', 'emails', 'production');
    // figure out portal type from the exhibitsRegionYear
    if (array_key_exists('exhibitsRegionYearId', $_POST)) {
        $exhibitsRegionYearId = $_POST['exhibitsRegionYearId'];
        $fromEmailQ = <<<EOS
SELECT ownerEmail
FROM exhibitsRegionYears
WHERE conid = ? AND id = ?;
EOS;
        $fromEmailR = dbSafeQuery($fromEmailQ, 'ii', array($conid, $exhibitsRegionYearId));
        if ($fromEmailR === false || $fromEmailR->num_rows != 1) {
            $response['error'] = 'Unable to get from email for this region, seek assistance.';
            ajaxSuccess($response);
        }
        $emailFrom = $fromEmailR->fetch_row()[0];
        $fromEmailR->free();
    } else {
        $response['error'] = 'Invalid parameter for which region year is relevant, seek assistance.';
        ajaxSuccess($response);
        exit();
    }
} else {
    loadCustomText('controll', 'emails', 'production');
    $emailFrom = $con['regadminemail'];
}

switch ($email_type) {
case 'expire':
    $emailQ = <<<EOQ
    SELECT p.first_name, p.email_addr AS email, p.id, GROUP_CONCAT(m.label SEPARATOR ', ') AS label, 
           DATE_FORMAT(min(r.create_date), '%Y-%m-%d') AS createdate,
           DATE_FORMAT(min(m.enddate), '%Y-%m-%d') AS enddate 
    FROM reg r
    JOIN perinfo p ON p.id = r.perid
    JOIN memLabel m ON m.id = r.memId AND r.mldId = m.mdId
    WHERE r.status = 'unpaid' AND r.conid >= ? AND DATEDIFF(m.enddate, now()) < 35 AND p.deceased != 'Y' AND p.banned != 'Y'
    GROUP BY p.first_name, p.email_addr, p.id;
EOQ;
    $typestr = 'i';
    $paramarray = array($conid);
    $macroSubstitution = true;
    $email_text = returnCustomText('expire/text', null, false);
    $email_html = returnCustomText('expire/html');
    $email_subject = "Reminder: You have unpaid memberships that will expire soon";
    break;

case 'new':
    $emailQ = <<<EOQ
    SELECT p.first_name, p.email_addr AS email, p.id
    FROM perinfo p
    LEFT OUTER JOIN reg r ON p.id = r.perid
    WHERE r.status IS NULL AND DATEDIFF(now(), p.creation_date) <= ? AND p.deceased != 'Y' AND p.banned != 'Y'
    GROUP BY p.first_name, p.email_addr, p.id;
EOQ;
    $typestr = 'i';
    $paramarray = array (getConfValue('reg', 'noNewDays', 60));
    $macroSubstitution = true;
    $email_text = returnCustomText('noMembership/text', null, false);
    $email_html = returnCustomText('noMembership/html');
    $email_subject = 'Reminder: You created an account but have not purchased any memberships.';
    break;

case 'reminder':
    $emailQ = <<<EOQ
SELECT DISTINCT P.email_addr AS email
FROM reg R
JOIN perinfo P ON (P.id=R.perid)
JOIN memList M ON (R.memId = M.id)
WHERE R.conid=? AND R.status='paid' AND P.email_addr LIKE '%@%' AND P.deceased != 'Y' AND P.banned != 'Y'
ORDER BY email;
EOQ;
    $typestr = 'i';
    $paramarray = array($conid);
    $macroSubstitution = true;
    $email_text = returnCustomText('reminder/text', null, false);
    $email_html = returnCustomText('reminder/html');
    $email_subject = "Reminder: $label Starts Soon";
    break;

case 'marketing':
    updateContactOK();

    $priorcon = $conid - 1;
    $emailQ = <<<EOQ
SELECT DISTINCT p.email_addr AS email
FROM perinfo p
JOIN reg r ON (r.perid = p.id AND r.conid = ?)
LEFT OUTER JOIN reg r2 ON (r2.perid = p.id and r2.conid = ?)
WHERE p.email_addr LIKE '%@%' AND r.price > 0 AND r.status = 'paid' AND r2.perid IS NULL AND p.contact_ok='Y' AND p.deceased != 'Y' AND p.banned != 'Y'
ORDER BY email;
EOQ;
    $typestr = 'ii';
    $paramarray = array($priorcon, $conid);
    $macroSubstitution = true;
    $email_text = returnCustomText('marketing/text', null, false);
    $email_html = returnCustomText('marketing/html');
    $email_subject = "We miss you! Please come back to $conname";
    break;
//TODO get a way for one use coupons to work in reg portal so I can reenable the coupon stuff
case 'comeback':
    updateContactOK();

    $lastyear = $conid - 1;
    $priorcon = $conid - 2;
    $priorcon2 = $conid - 3;
    $expires = date_add(date_create(), DateInterval::createFromDateString('30 day'));
    /* no coupon for now
$code='ComeBack' . date_format(date_create(), 'Md');

// create the coupon now
// get the user id for createdby
$usergetQ = <<<EOS
SELECT id
FROM user
WHERE email = ?;
EOS;
// create the coupon for this comeback email
$couponCreate = <<<EOS
INSERT INTO coupon(conid, oneuse, code, name, startdate, enddate, coupontype, discount, createby)
VALUES (?, 1, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), '%mem', 10.00, ?);
EOS;

$name='Come Back 10% Off Exp ' . date_format($expires, 'M d');
$couponTypestr = 'issi';
$couponParamArray = array($conid, $code, $name, $user_perid);
$couponid = dbSafeInsert($couponCreate, $couponTypestr, $couponParamArray);
if ($couponid === false) {
    $response['error'] = 'Count not create coupon';
    ajaxSuccess($response);
    exit();
}

// now create the coupon keys for this email
$couponKeysCreate = <<<EOS
INSERT INTO couponKeys(couponId, guid, perid, notes, createBy)
WITH people AS (
SELECT  p.email_addr as email, MIN(p.id) AS perid
FROM perinfo p
LEFT OUTER JOIN reg r1 ON (r1.perid = p.id and r1.conid = ?)
LEFT OUTER JOIN reg r2 ON (r2.perid = p.id and r2.conid = ?)
LEFT OUTER JOIN reg r3 ON (r3.perid = p.id and r3.conid = ?)
WHERE p.email_addr LIKE '%@%' AND p.contact_ok='Y' AND r1.id IS NULL AND (r2.id IS NOT NULL OR r3.id IS NOT NULL)
    AND p.deceased != 'Y' AND p.banned != 'Y'
GROUP BY p.email_addr
)
SELECT ?, uuid_v4s(), people.perid, ?, ?
FROM people;
EOS;
$couponTypestr = 'iiiiis';
$note = 'Autogen: ' . $code;
$couponParamArray = array($conid, $priorcon, $priorcon2, $couponid, $note, $user_perid);
$num_keys = dbSafeCmd($couponKeysCreate, $couponTypestr, $couponParamArray);
if ($num_keys === false) {
    $response['error'] = 'Count not create couponKeys';
    ajaxSuccess($response);
    exit();
}
*/
    $emailQ = <<<EOQ
WITH people AS (
    SELECT p.email_addr as email, MIN(p.id) AS perid
    FROM perinfo p
    LEFT OUTER JOIN reg py ON (py.perid = p.id and py.conid = ?)
    LEFT OUTER JOIN reg r1 ON (r1.perid = p.id and r1.conid = ?)
    LEFT OUTER JOIN reg r2 ON (r2.perid = p.id and r2.conid = ?)
    LEFT OUTER JOIN reg r3 ON (r3.perid = p.id and r3.conid = ?)
    WHERE p.email_addr LIKE '%@%' AND p.contact_ok='Y' AND r1.id IS NULL AND py.id IS NULL
    AND (r2.id IS NOT NULL OR r3.id IS NOT NULL) AND p.deceased != 'Y' AND p.banned != 'Y'
    GROUP BY p.email_addr
)
SELECT e.email, e.perid, p.first_name, p.last_name/*, k.guid */
FROM people e
JOIN perinfo p ON (e.perid = p.id)
/*JOIN couponKeys k ON (e.perid = k.perid AND k.couponId = ?)*/
ORDER BY e.email;
EOQ;
    //$typestr = 'iiiii';
    $typestr = 'iiii';
    //$paramarray = array($conid, $lastyear, $priorcon, $priorcon2, $couponid);
    $paramarray = array($conid, $lastyear, $priorcon, $priorcon2);
    $email_text = returnCustomText('comeback/text', null, false);
    $email_html = returnCustomText('comeback/html');
    $email_subject = "We miss you! Please come back to $conname";
    $macroSubstitution = true;
    break;

case 'survey':
    updateContactOK();

    $emailQ = <<<EOQ
SELECT Distinct P.email_addr AS email, P.first_name
FROM reg R 
JOIN regActions H ON (R.id=H.regid)
JOIN transaction T ON (T.id=H.tid)
JOIN memLabel M ON (M.id=R.memId AND M.mdId = R.mldId)
JOIN perinfo P ON (R.perid = P.id)
WHERE R.conid=? AND (H.action = 'print') AND P.contact_ok='Y'
AND M.shortname not like '%cancel%' AND M.shortname not like '%Child%' AND M.shortname not like '% In Tow%'
AND P.email_addr LIKE '%@%' AND p.deceased != 'Y' AND p.banned != 'Y'
ORDER BY P.email_addr;
EOQ;
    $typestr = 'i';
    $paramarray = array($conid);
    $macroSubstitution = true;
    $email_text = returnCustomText('survey/text', null, false);
    $email_html = returnCustomText('survey/html');
    $email_subject = "Thanks for attending, can you help us improve by answering this simple survey";
    break;

case 'invReminder':
    if (array_key_exists('regionName', $_POST)) {
        $regionName = $_POST['regionName'];
    } else {
        $regionName = 'Art Show';
    }
    $emailQ = <<<EOQ
WITH soldCount AS (
    SELECT ry.id, COUNT(s.item_purchased) AS numPurchased
    FROM exhibitorSpaces s
    JOIN exhibitorRegionYears ry ON ry.exhibitsRegionYearId = ? AND s.exhibitorRegionYear = ry.id
    GROUP BY ry.id
)
SELECT 
      CASE WHEN IFNULL(e.artistName, '') = '' THEN e.exhibitorName
      ELSE e.artistName END AS first_name, e.exhibitorEmail AS email, COUNT(a.id) AS numItems, r.ownerName, r.ownerEmail, er.name AS regionName,
      e.exhibitorName AS EXHIBITOR_NAME, e.artistName AS ARTIST_NAME, y.contactName AS CONTACT_NAME,
      y.contactEmail AS CONTACT_EMAIL, er.name AS REGION_NAME, r.ownerName AS OWNER_NAME, r.ownerEmail AS OWNER_EMAIL,
      ry.exhibitorNumber AS ARTIST_NUMBER, c.label AS CON_NAME
FROM exhibitors e
JOIN exhibitorYears y ON e.id = y.exhibitorId
JOIN exhibitorRegionYears ry ON y.id = ry.exhibitorYearId AND ry.exhibitsRegionYearId = ?
JOIN soldCount sc ON ry.id = sc.id AND sc.numPurchased > 0
JOIN exhibitsRegionYears r ON ry.exhibitsRegionYearId = r.id
JOIN exhibitsRegions er ON er.id = r.exhibitsRegion
JOIN conlist c ON r.conid = c.id
LEFT OUTER JOIN artItems a ON a.exhibitorRegionYearId = ry.id
WHERE r.conid = ?
GROUP BY first_name, email, ownerName, ownerEmail, er.name, exhibitorName, artistName, y.contactName, y.contactEmail, ry.exhibitorNumber, c.label
HAVING numItems = 0;
EOQ;
    $typestr = 'iii';
    $paramarray = array ($exhibitsRegionYearId, $exhibitsRegionYearId, $conid);
    $email_text = returnCustomText('invReminder/text', null, false);
    $email_html = returnCustomText('invReminder/html');
    $macroSubstitution = true;
    $email_subject = "Thank you for being in the $regionName. Don't forget to fill out your item registration data";
    break;

case 'exhAttReminder':
    if (array_key_exists('regionName', $_POST)) {
        $regionName = $_POST['regionName'];
    } else {
        $regionName = 'Art Show';
    }
    if (array_key_exists('portalType', $_POST)) {
        $portalType = $_POST['portalType'];
    } else {
        $portalType = 'artist';
    }
    $emailQ = <<<EOQ
WITH soldCount AS (
    SELECT ry.id, COUNT(s.item_purchased) AS numPurchased
    FROM exhibitorSpaces s
    JOIN exhibitorRegionYears ry ON ry.exhibitsRegionYearId = ? AND s.exhibitorRegionYear = ry.id
    GROUP BY ry.id
)
SELECT 
      CASE WHEN IFNULL(e.artistName, '') = '' THEN e.exhibitorName
      ELSE e.artistName END AS first_name, e.exhibitorEmail AS email,
      r.ownerName AS ownerName, r.ownerEmail AS ownerEmail, er.name AS regionName,
      e.exhibitorName AS EXHIBITOR_NAME, e.artistName AS ARTIST_NAME, y.contactName AS CONTACT_NAME,
      y.contactEmail AS CONTACT_EMAIL, er.name AS REGION_NAME, r.ownerName AS OWNER_NAME, r.ownerEmail AS OWNER_EMAIL,
      ry.exhibitorNumber AS ARTIST_NUMBER, c.label AS CON_NAME
FROM exhibitors e
JOIN exhibitorYears y ON e.id = y.exhibitorId
JOIN exhibitorRegionYears ry ON y.id = ry.exhibitorYearId AND ry.exhibitsRegionYearId = ?
JOIN soldCount sc ON ry.id = sc.id AND sc.numPurchased > 0
JOIN exhibitsRegionYears r ON ry.exhibitsRegionYearId = r.id
JOIN exhibitsRegions er ON er.id = r.exhibitsRegion
JOIN conlist c ON r.conid = c.id
WHERE r.conid = ?;
EOQ;
    $typestr = 'iii';
    $paramarray = array ($exhibitsRegionYearId, $exhibitsRegionYearId, $conid);
    $email_text = returnCustomText($portalType . 'AttReminder/text', null, false);
    $email_html = returnCustomText($portalType . 'AttReminder/html');
    $macroSubstitution = true;
    $email_subject = "Thank you for being in the $regionName. $label starts soon!";
    break;

default:
    $response['error'] = "invalid email type";
    ajaxSuccess($response);
    exit();
}

if ($email_text == '' || $email_html == '') {
    $response['error'] = "The custom text of the text or html version of the $email_type has not been entered yet.<br/>" .
        'It needs to be edited before sending emails of this type.';
    ajaxSuccess($response);
    exit();
}

if (str_contains($email_text, 'Controll-Default: This is ') ||
    str_contains($email_html, 'Controll-Default: This is ')) {
    $response['error'] = "The custom text of the text or html version of the $email_type is still the default message.<br/>" .
        "It needs to be edited before sending emails of this type.";
    ajaxSuccess($response);
    exit();
}


$emailR = dbSafeQuery($emailQ, $typestr, $paramarray);
if ($emailR === false) {
    $response['error'] = 'Retrieval of email addresses failed';
    ajaxSuccess($response);
    exit();
}
$response['numEmails'] = $emailR->num_rows;
if ($response['numEmails'] == 0) {
    $response['error'] = 'No emails match query';
    ajaxSuccess($response);
    exit();
}


$email_array=array();
$data_array=array();

while ($addr =  $emailR->fetch_assoc()) {
   $email_array[] = $addr;
}

if ($test) {
    if (count($email_array) > 0) {
        $email_test = [$email_array[0]];
        $email_test[0]['email'] = $email;
    } else {
        $email_test = [];
        $email_test[] = ['first_name' => 'Test Email', 'email' => $email, 'numItems' => 0];
        // add macrosubstitution items to email_test
        if (count($email_array) > 0) {
            foreach ($email_array[0] as $field => $value) {
                $email_test[0][$field] = "test value for $field";
            }
        }
    }
    $response['emailTest'] = $email_test;
}

$response['emailText'] = $email_text;
$response['emailHTML'] = $email_html;
$response['emailFrom'] = $emailFrom;
$response['emailTo'] =  $email_array;
$response['emailCC'] = null;
$response['emailSubject'] = $con['label'] . ": $email_subject";
$response['emailType'] = $email_type;
$response['macroSubstitution'] = $macroSubstitution;

ajaxSuccess($response);

function updateContactOK() : void {

    $sql = <<<EOS
UPDATE perinfo p
JOIN (
SELECT perid, max(conid) AS conid
FROM memberPolicies where policy = 'marketing'
GROUP by perid
) n ON p.id = n.perid
JOIN memberPolicies m ON m.perid = p.id AND m.conid = n.conid AND m.policy = 'marketing'
SET p.contact_ok = m.response
WHERE p.contact_ok != m.response AND p.active = 'Y' AND p.first_name != 'merged' AND p.last_name != 'into';
EOS;
    $rows = dbCmd($sql);
}
