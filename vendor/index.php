<?php
// Exhibitor (vendor directory) - index.php - Main page for exhibitor registration (artist, vendor, exhibitor, fan)
require_once("lib/base.php");
require_once("../lib/exhibitorInvoice.php");
require_once("lib/changePassword.php");
require_once("lib/auctionItemRegistrationForms.php");
require_once('../lib/exhibitorYears.php');
require_once("../lib/exhibitorRegistrationForms.php");
require_once('../lib/exhibitorRequestForms.php');
require_once('../lib/exhibitorReceiptForms.php');
require_once("../lib/cc__load_methods.php");
require_once('../lib/webauthn.php');
require_once('../lib/policies.php');
require_once('../lib/profile.php');
require_once('../lib/log.php');
require_once('../lib/tax.php');

$cc = get_conf('cc');
$con = get_conf('con');
$conid = $con['id'];
$conname = $con['conname'];
$minConid = getConfValue('controll', 'viewPriorLimit', $conid - 1);
$usps = get_conf('usps');
logInit(getConfValue('log', 'vendors'));

load_cc_procs();

$condata = get_con();

$in_session = false;
$regserver = getConfValue('reg', 'server');
$exhibitor = '';

$reg_link = "<a href='$regserver'>Convention Registration</a>";

[$portalName, $portalType] = getPortalType();

$useUSPS = false;
if (($usps != null) && array_key_exists('secret', $usps) && ($usps['secret'] != ''))
    $useUSPS = true;

$required = getConfValue('reg', 'required', 'addr');
$testsite = getConfValue('vendor', 'test') == 1;
$firstStar = '';
$addrStar = '';
$allStar = '';
switch ($required) {
    // cascading list of required fields, each case adds more so the breaks fall into the next section

    case 'all':
        $allStar = '<span class="text-danger">&bigstar;</span>';
    case 'addr':
        $addrStar = '<span class="text-danger">&bigstar;</span>';
    case 'first':
        $firstStar = '<span class="text-danger">&bigstar;</span>';
}
$currency = getConfValue('con', 'currency', 'USD');
$locale = getLocale();
$config_vars = array();
$config_vars['label'] = $con['label'];
$config_vars['conid'] = $conid;
$config_vars['vemail'] = getConfValue('vendor', $portalType, getConfValue('regadminemail', 'con'));
$config_vars['portalType'] = $portalType;
$config_vars['portalName'] = $portalName;
$config_vars['artistsite'] = getConfValue('vendor', 'artistsite');
$config_vars['vendorsite'] = getConfValue('vendor', 'vendorsite');
$config_vars['debug'] = getConfValue('debug', 'vendors', 0);
$config_vars['required'] = $required;
$config_vars['useUSPS'] = $useUSPS;
$config_vars['allStar'] = $allStar;
$config_vars['addrStar'] = $addrStar;
$config_vars['firstStar'] = $firstStar;
$config_vars['regserver'] = getConfValue('reg','server');
if (array_key_exists('msg', $_REQUEST)) {
    $config_vars['msg'] = $_REQUEST['msg'];
}

exhibitor_page_init($condata['label'] . " $portalName Registration");
$config_vars['termsArtistMailin'] = returnCustomText('invoice/termsArtistMailin');
$config_vars['termsArtistOnsite'] = returnCustomText('invoice/termsArtistOnsite');
$config_vars['termsExhibitor'] = returnCustomText('invoice/termsExhibitor');
$config_vars['termsFan'] = returnCustomText('invoice/termsFan');
$config_vars['termsVendor'] = returnCustomText('invoice/termsVendor');
$config_vars['locale'] = $locale;
$config_vars['currency'] = $currency;
$config_vars['ccCurrency'] = cc_getCurrency();
$config_vars['currencyMultiplier'] = get_currencyMultiplier($currency);
$config_vars['payRedirectURL'] = getConfValue('cc', 'redirectURL', 'https://stripeIssue.php');
$config_vars['allowedCCBrands'] = explode(',', getConfValue('cc', 'allowedCCBrands', ''));

$config_vars['taxRates'] = getTaxRates();
$startdate = new DateTime($condata['startdate']);
$config_vars['ageByDate'] = $startdate->format('F j, Y');

// load country select
$defaultCountry = strtoupper(getConfValue('con', 'defaultCountry', 'USA'));
$countryOptions = loadCountryOptions($defaultCountry);
$config_vars['defaultCountry'] = $defaultCountry;
?>

<body id="vendorPortalBody">
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12 p-0">
<?php
$logoImage = getConfValue('vendor', $portalType . 'LogoImage', '');
if ($logoImage != '') {
    $altString = getConfValue('vendor', $portalType . 'LogoAlt', ≤'Logo');
}
$logoText = getConfValue('vendor', $portalType . 'LogoText', null);
if ($logoImage == '') {
    // get the default for the system if not overridden

    $logoImage = getConfValue('reg', 'logoimage');
    if ($logoImage != '') {
        $altString = getConfValue('reg', 'logoalt', 'Logo');
    }
}
if ($logoText == null)
    $logoText = getConfValue('reg', 'logotext', null);
if ($logoImage != '') {
?>
            <img class="img-fluid" src="images/<?php echo $logoImage; ?>" alt="<?php echo $altString; ?>"/>
<?php
}
if ($logoText !== null)
    echo $logoText;
?>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12 mt-2">
            <h1><?php echo $portalName;?> Portal</h1>
        </div>
    </div>
    <?php
$globalOpen = getConfValue('vendor', 'open', '0'); // this allows a global override to [global];
$portalOpen = getConfValue('vendor', $portalType . 'Open', '0'); // also allows a global overide
$otherPortalOpen = getConfValue('vendor', ($portalType == 'artist' ? 'vendor' : 'artist') . 'Open', '0'); // also allows a global overide
if ($globalOpen != 1 || $portalOpen != 1) {
    echo <<<EOS
    <p class='text-primary'>The $portalName portal is currently closed. Please check the website to determine when it will open or try again tomorrow.</p>
EOS;
    exit;
}
?>
    <div class="row p-1">
        <div class="col-sm-auto">
            Welcome to the <?php echo $con['label'] . ' ' . $portalName; ?>  Portal.
        </div>
    </div>
    <div class="row p-1">
        <div class="col-sm-12">
            From here you can create and manage your account.
        </div>
    </div>
<?php
if (getConfValue('vendor', 'test') == 1) {
?>
    <div class="row">
        <div class="col-sm-12">
            <h2 class='warn'>This Page is for test purposes only</h2>
        </div>
    </div>
<?php
}

if (isSessionVar('id') && !isset($_GET['vid'])) {
// in session, is it a logout?
    if (isset($_REQUEST['logout'])) {
        clearSession();
        session_regenerate_id(true);
        $cookieName = 'ControllPassKeyCredentialId_' . str_replace('.', '_', $_SERVER['SERVER_NAME']);
        if (array_key_exists($cookieName, $_COOKIE)) {
            $arr_cookie_options = array (
                    'expires' => time() - (60*60*24*365),
                    'path' => '/',
                    'domain' => $_SERVER['SERVER_NAME'],
                    'secure' => true,
                    'httponly' => false,
                    'samesite' => 'Lax'
            );
            $ret = setcookie($cookieName, '', $arr_cookie_options);
        }
        header('location:' . $_SERVER['PHP_SELF']);
        exit();
    } else {
        // nope, just set the exhibitor id
        $exhibitor = getSessionVar('id');
        $in_session = true;
    }
} else if (isset($_GET['vid'])) {
    $match = decryptCipher($_GET['vid'], true);
    $timediff = time() - $match['ts'];
    web_error_log("login @ " . time() . " with ts " . $match['ts'], '', false);
    if ($timediff > 120) {
        draw_signupModal($portalType, $portalName, $con, $countryOptions);
        draw_login($config_vars, "<div class='bg-danger text-white'>The link has expired, please log in again</div>");
        exit();
    }
    $exhibitor = $match['id'];
    setSessionVar('id', $exhibitor);
    setSessionVar('eyID', $match['eyID']);
    setSessionVar('login_type', $match['loginType']);
    $in_session = true;
    session_regenerate_id(true);

    // if archived, unarchive them, they just logged in again
    if ($match['archived'] == 'Y') {
        // they were marked archived, and they logged in again, unarchive them.
        $numupd = dbSafeCmd("UPDATE exhibitors SET archived = 'N' WHERE id = ?", 'i', array($exhibitor));
        if ($numupd != 1)
            error_log("Unable to unarchive exhibitor $exhibitor");
    }

    // Build exhbititorYear on first login if it doesn't exist at the time of this login
    $notExists = !(array_key_exists('eyID', $match) && array_key_exists('regions', $match) && array_key_exists('myRegions', $match));
    if ($notExists || $match['eyID'] == NULL || $match['regions'] != $match['myRegions'] || $match['myRegions'] == 0 ) {
        // create the year related functions
        $newid = exhibitorBuildYears($exhibitor);
        if (is_numeric($newid))
            setSessionVar('eyID', $newid);
    } else {
        setSessionVar('eyID', $match['eyID']);
    }
    exhibitorCheckMissingSpaces($exhibitor, getSessionVar('eyID'));
    // reload page to get rid of vid in url
    header('location:' . $_SERVER['PHP_SELF']);
} else if ((isset($_POST['si_email']) && isset($_POST['si_password'])) || isSessionVar('passkeyUserId')) {
    // handle login submit
    if (isset($_POST['si_email'])) {
        $noCheckPassword = false;
        $login = trim(strtolower($_POST['si_email']));
    } else {
        $noCheckPassword = true;
        $login = trim(getSessionVar('passkeyUserId'));
        unsetSessionVar('passkeyUserId');
    }

    $loginQ = <<<EOS
SELECT e.id, e.artistName, e.artistPayee, e.exhibitorName, LOWER(e.exhibitorEmail) as eEmail, e.password AS ePassword, e.need_new as eNeedNew, ey.id AS eyID, 
       LOWER(ey.contactEmail) AS cEmail, ey.contactPassword AS cPassword, ey.need_new AS cNeedNew, archived,
       DATEDIFF(now(), ey.lastVerified) AS DaysSinceLastVerified, COUNT(eRY.id) AS regions, COUNT(exRY.id) AS myRegions
FROM exhibitors e
LEFT OUTER JOIN exhibitorYears ey ON e.id = ey.exhibitorId AND conid = ?
JOIN exhibitsRegionYears eRY ON eRY.conid = ?
LEFT JOIN exhibitorRegionYears exRY ON ey.id = exRY.exhibitorYearId AND exRY.exhibitsRegionYearId = eRY.id
WHERE e.exhibitorEmail = ? OR ey.contactEmail = ?
GROUP BY e.id, e.artistName, e.artistPayee, e.exhibitorName, LOWER(e.exhibitorEmail), e.password, e.need_new, ey.id, LOWER(ey.contactEmail), 
         ey.contactPassword, ey.need_new, archived, DaysSinceLastVerified
EOS;
    $loginR = dbSafeQuery($loginQ, 'iiss', array($conid, $conid, $login, $login));
    // find out how many match
    $matches = array();
    while ($result = $loginR->fetch_assoc()) { // check exhibitor email/password first
        $found = false;
        if ($login == $result['eEmail']) {
            if ($noCheckPassword || password_verify($_POST['si_password'], $result['ePassword'])) {
                $result['loginType'] = 'e';
                $matches[] = $result;
                $found = true;
            }
        }
        if (!$found && $login == $result['cEmail']) { // try contact login second
            if ($noCheckPassword || password_verify($_POST['si_password'], $result['cPassword'])) {
                $result['loginType'] = 'c';
                $matches[] = $result;
                $found = true;
            }
        }
    }
    $loginR->free();
    if (count($matches) == 0) {
        ?>
    <h2 class='warn'>Unable to Verify Password</h2>
    <?php
// not logged in, draw signup stuff
        draw_signUpModal($portalType, $portalName, $con, $countryOptions);
        draw_login($config_vars);
        exit();
    }

    if (count($matches) > 1) {
        echo "<h4>This email address has access to multiple portal accounts</h4>\n" .
            "Please select one of the accounts below:<br/><ul>\n";

        foreach ($matches as $match) {
            $match['ts'] = time();
            $string = json_encode($match);
            $string = encryptCipher($string, true);
            $name = $match['exhibitorName'];
            if ($match['artistName'] != null && $match['artistName'] != '' && $match['artistName'] != $match['exhibitorName']) {
                $name .= "(" . $match['artistName'] . ")";
            }
            echo "<li><a href='?vid=$string'>" .  $name . "</a></li>\n";
        }
?>
    </ul>
    <button class='btn btn-secondary m-1' onclick="window.location='?logout';">Logout</button>
    <script type='text/javascript'>
        var config = <?php echo json_encode($config_vars); ?>;
    </script>
    <?php
        exit();
    }

    // a single  match....
    $match = $matches[0];
    $exhibitor = $match['id'];
    setSessionVar('id', $exhibitor);
    setSessionVar('login_type', $match['loginType']);
    setSessionVar('loginEmail', $login);
    $in_session = true;
    session_regenerate_id(true);

    // if archived, unarchive them, they just logged in again
    if ($match['archived'] == 'Y') {
        // they were marked archived, and they logged in again, unarchive them.
        $numupd = dbSafeCmd("UPDATE exhibitors SET archived = 'N' WHERE id = ?", 'i', array($exhibitor));
        if ($numupd != 1)
            error_log("Unable to unarchive exhibitor $exhibitor");
    }

    // Build exhbititorYear on first login if it doesn't exist at the time of this login
    if ($match['eyID'] == NULL || $match['regions'] != $match['myRegions'] || $match['myRegions'] == 0 ) {
        // create the year related functions
        $newid = exhibitorBuildYears($exhibitor);
        if (is_numeric($newid))
            setSessionVar('eyID', $newid);
    } else {
        setSessionVar('eyID', $match['eyID']);
    }
    exhibitorCheckMissingSpaces($exhibitor, getSessionVar('eyID'));
} else {
    draw_signupModal($portalType, $portalName, $con, $countryOptions);
    draw_login($config_vars);
    exit();
}

// this section is for 'in-session' management
// build region array
$regionQ = <<<EOS
SELECT ert.portalType, ert.requestApprovalRequired, ert.purchaseApprovalRequired,ert.purchaseAreaTotals,ert.mailInAllowed, ert.mailinMaxUnits, ert.inPersonMaxUnits,
           er.name, er.shortname, er.description, er.sortorder,
           ery.ownerName, ery.ownerEmail, ery.id, ery.includedMemId, ery.additionalMemId, ery.totalUnitsAvailable, ery.conid, ery.mailinFee,
           mi.price AS includedMemPrice, ma.price AS additionalMemPrice
FROM exhibitsRegionTypes ert
JOIN exhibitsRegions er ON er.regionType = ert.regionType
JOIN exhibitsRegionYears ery ON er.id = ery.exhibitsRegion
LEFT OUTER JOIN memListFull mi ON (ery.includedMemId = mi.id)
LEFT OUTER JOIN memListFull ma ON (ery.additionalMemId = ma.id)
WHERE ery.conid = ? AND ert.portalType = ? AND ert.active = 'Y'
ORDER BY er.sortorder;
EOS;

$regionR = dbSafeQuery($regionQ,'is',array($conid, $portalType));
$region_list = array(); // forward array, id -> data
$regions = array(); // reverse array, shortname -> id

while ($region = $regionR->fetch_assoc()) {
    $region_list[$region['id']] = $region;
    $regions[$region['shortname']] = $region['id'];
}
$regionR->free();

// build spaces array
$spaceQ = <<<EOS
SELECT es.id, er.shortname as regionShortname, er.name as regionName, es.shortname as spaceShortname, es.name AS spaceName, es.description, es.unitsAvailable, es.unitsAvailableMailin, es.exhibitsRegionYear
FROM exhibitsSpaces es
JOIN exhibitsRegionYears ery ON (es.exhibitsRegionYear = ery.id)
JOIN exhibitsRegions er ON (ery.exhibitsRegion = er.id)
JOIN exhibitsRegionTypes ert ON (er.regionType = ert.regionType)
WHERE ery.conid=? AND ert.portalType = ? AND ert.active = 'Y'
ORDER BY es.exhibitsRegionYear, es.sortorder;
EOS;

$spaceR =  dbSafeQuery($spaceQ, 'is', array($condata['id'], $portalType));
$space_list = array();
$spaces = array();
// output the data for the scripts to use

while ($space = $spaceR->fetch_assoc()) {
    $space_list[$space['exhibitsRegionYear']][$space['id']] = $space;
    $spaces[$space['spaceShortname']] = array( 'region' => $space['exhibitsRegionYear'], 'space' => $space['id'] );
}
$spaceR->free();

// built price lists
foreach ($space_list AS $yearId => $regionYear) {
    foreach ($regionYear as $id => $space) {
        $priceQ = <<<EOS
SELECT p.id, p.spaceId, p.code, p.description, p.units, p.price, p.includedMemberships, p.additionalMemberships, p.requestable, p.sortOrder, 
       es.id AS spaceId, es.exhibitsRegionYear, COUNT(mi.id) AS foundIncluded, COUNT(ma.id) AS foundAdditional
FROM exhibitsSpacePrices p
JOIN exhibitsSpaces es ON p.spaceId = es.id
JOIN exhibitsRegionYears ery ON ery.id = es.exhibitsRegionYear
LEFT OUTER JOIN memLabel mi ON mi.id = ery.includedMemId AND mi.startdate <= NOW() AND mi.enddate >= NOW()
LEFT OUTER JOIN memLabel ma ON ma.id = ery.additionalMemId AND ma.startdate <= NOW() AND ma.enddate >= NOW()
WHERE spaceId=?
GROUP BY p.id, p.spaceId, p.sortOrder
ORDER BY p.spaceId, p.sortOrder;
EOS;
        $price_list = array();
        $priceR = dbSafeQuery($priceQ, 'i', array($id));
        if ($priceR !== false) {
            while ($price = $priceR->fetch_assoc()) {
                if ($price['foundIncluded'] == 0)
                    $price['includedMemberships'] = 0;
                if ($price['foundAdditional'] == 0)
                    $price['additionalMemberships'] = 0;
                $price_list[] = $price;
            }
            $priceR->free();
        }
        $space_list[$yearId][$id]['prices'] = $price_list;
    }
}

// get this exhibitor
$exhibitorQ = <<<EOS
SELECT artistName, artistPayee, exhibitorName, exhibitorEmail, exhibitorPhone, salesTaxId, website, description, e.need_new AS eNeedNew,
       ey.contactName, ey.contactEmail, ey.contactPhone, ey.need_new AS cNeedNew, DATEDIFF(now(), ey.lastVerified) AS DaysSinceLastVerified,
       ey.mailin, e.addr, e.addr2, e.city, e.state, e.zip, e.country, e.shipCompany, e.shipAddr, e.shipAddr2, e.shipCity, e.shipState,
       e.shipZip, e.shipCountry, e.publicity, p.id AS perid, p.first_name AS p_first_name, p.last_name AS p_last_name, n.id AS newperid, 
       n.first_name AS n_first_name, n.last_name AS n_last_name
FROM exhibitors e
LEFT OUTER JOIN exhibitorYears ey ON e.id = ey.exhibitorId
LEFT OUTER JOIN perinfo p ON p.id = e.perid
LEFT OUTER JOIN newperson n ON n.id = e.newperid
WHERE e.id=? AND ey.conid = ?;
EOS;

$infoR = dbSafeQuery($exhibitorQ, 'ii', array($exhibitor, $conid));
$info = $infoR->fetch_assoc();
if ($info['eNeedNew']) {
    drawChangePassword('You need to change your exhibitor password.', 3, true, $info, 'e');
    return;
}
if ($info['cNeedNew']) {
    drawChangePassword('You need to change your contact password.', 3, true, $info, 'c');
    return;
}

$infoR->free();

$config_vars['exhibitorName'] = $info['exhibitorName'];
$config_vars['artistName'] = $info['artistName'];
$config_vars['email'] = getSessionVar('loginEmail');

// load the passkey count for this exhibitor to see if we need to display create passkey
$tokenType = getSessionVar('tokenType');
$hasPasskey = $tokenType == 'passkey';
if ($hasPasskey == false) {
    $hasPasskey = hasPasskey($info['exhibitorEmail'], 'vendor') || hasPasskey($info['contactEmail'], 'vendor');
}

$allowPasskey = getConfValue('vendor', 'passkeyRpLevel', 'd') != 'd' &&
        array_key_exists('HTTPS', $_SERVER) && (isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] == 'on');

$config_vars['loginType'] = getSessionVar('login_type');

$exhibitorPQ = <<<EOS
SELECT exRY.*, ey.exhibitorId,
    p.id AS perid, p.first_name AS p_first_name, p.last_name AS p_last_name, n.id AS newperid, n.first_name AS n_first_name, n.last_name AS n_last_name
FROM exhibitorRegionYears exRY
JOIN exhibitorYears ey ON exRY.exhibitorYearId = ey.id
JOIN exhibitsRegionYears ery ON exRY.exhibitsRegionYearId = ery.id
JOIN exhibitsRegions er ON ery.exhibitsRegion = er.id 
JOIN exhibitsRegionTypes ert ON er.regionType = ert.regionType
LEFT OUTER JOIN perinfo p ON p.id = exRY.agentPerid
LEFT OUTER JOIN newperson n ON n.id = exRY.agentNewperson
WHERE ey.exhibitorId = ? AND ert.portalType = ?;
EOS;

$exhibitorPR = dbSafeQuery($exhibitorPQ, 'is', array($exhibitor, $portalType));
$exhibitor_permlist = array();
while ($perm = $exhibitorPR->fetch_assoc()) {
    $exhibitor_permlist[$perm['exhibitsRegionYearId']] = $perm;
}
$exhibitorPR->free();

$exhibitorSQ = <<<EOS
SELECT *
FROM vw_ExhibitorSpace
WHERE exhibitorId = ? and conid = ? and portalType = ?;
EOS;

$exhibitorSR = dbSafeQuery($exhibitorSQ, 'iis', array($exhibitor, $condata['id'], $portalType));
$exhibitorSpaceList = array();
while ($space = $exhibitorSR->fetch_assoc()) {
    $exhibitorSpaceList[$space['spaceId']] = $space;
}
$exhibitorSR->free();

[$ageList, $ageListIdx] = getAgeList($config_vars['conid']);
$ageOptions = '<option value="">--Select Age Bracket--</option>' . PHP_EOL;
foreach ($ageList as $age) {
    $ageOptions .= '<option value="' . escape_quotes($age['ageType']) . '">' . $age['shortname'] . ' ['.$age['label'] . ']</option>' . PHP_EOL;
}

loadCustomText('profile', 'profile', getConfValue('global', 'customText'), 'production', true);
$emergencyContactDesc = returnCustomText('profile/emergencyContact', 'profile/profile/');
$config_vars['emergencyContactDesc'] = $emergencyContactDesc;

$policies = getPolicies();
if ($policies != null && count($policies) > 0) {
    loadCustomText('exhibitor', 'profile', getConfValue('vendor', 'customtext', 'production'), true);
    $header = returnCustomText('policies/header', 'exhibitor/profile/');
    $footer = returnCustomText('policies/footer', 'exhibitor/profile/');
    foreach ($policies as $index => $policy) {
        $policies[$index]['prompt'] = replaceVariables($policy['prompt']);
        $policies[$index]['description'] = replaceVariables($policy['description']);
    }
}
?>
<script type='text/javascript'>
    var config = <?php echo json_encode($config_vars); ?>;
    var region_list = <?php echo json_encode($region_list); ?>;
    var exhibits_spaces = <?php echo json_encode($space_list); ?>;
    var exhibitor_info = <?php echo json_encode($info); ?>;
    var exhibitor_spacelist = <?php echo json_encode($exhibitorSpaceList); ?>;
    var exhibitor_regionyears = <?php echo json_encode($exhibitor_permlist); ?>;
    var regions = <?php echo json_encode($regions); ?>;
    var spaces = <?php echo json_encode($spaces); ?>;
    var country_options = <?php echo json_encode($countryOptions); ?>;
    var ageList = <?php echo json_encode($ageList); ?>;
    var ageListIdx = <?php echo json_encode($ageListIdx); ?>;
    var ageOptions = <?php echo json_encode($ageOptions); ?>;
    var policies = <?php echo json_encode($policies); ?>;
    var policyHeader = <?php echo json_encode($header); ?>;
    var policyFooter = <?php echo json_encode($footer); ?>;
</script>
<?php
draw_registrationModal($portalType, $portalName, $con, $countryOptions);
draw_itemImportModal($portalType);
draw_passwordModal();
draw_exhibitorRequestModal($portalType);
draw_exhibitorInvoiceModal($exhibitor, $info, $countryOptions, $testsite, $cc, $portalName, $portalType);
draw_exhibitorReceiptModal($portalType);
$value = getConfValue('vendor', 'artsheets', 1);
$showSheets = $value == '1' || $value == 'yes' || $value == 'true';
$value = getConfValue('vendor', 'artcontrol', 1);
$artControl = $value == '1' || $value == 'yes' || $value == 'true';
draw_itemRegistrationModal($portalType, $showSheets, $artControl);
?>
    <!-- now for the top of the form -->
     <div class='container-fluid'>
        <div class='row p-1'>
            <div class='col-sm-12 p-0'>
                <h3>Welcome to the <?php echo $portalName; ?> Portal Page for <?php echo $info['exhibitorName']; ?></h3>
            </div>
        </div>
         <?php outputCustomText('main/top' . $portalName); ?>
        <div class="row p-1">
            <div class="col-sm-auto p-0">
                <button class="btn btn-secondary m-1 h-100" onclick="exhibitorProfile.profileModalOpen('update');">View/Change your profile</button>
                <?php if ($allowPasskey && !$hasPasskey) { ?>
                    <button class='btn btn-primary mx-2 p-1 h-100' id='newPasskeyBtn' type='button' onclick='newPasskey();'>
                        <img src='lib/passkey.png'>Create Passkey
                    </button>
                <?php } ?>
                <button class='btn btn-secondary m-1 h-100' onclick='changePasswordOpen();'>Change your password</button>
                <?php
if ($otherPortalOpen == 1) {
    echo <<<EOS
                <button class='btn btn-secondary m-1 h-100' id='switchPortalbtn' onclick='switchPortal();'>Switch to XXX Portal</button>
EOS;
}
                ?>
                <button class="btn btn-secondary m-1 h-100" onclick="window.location='?logout';">Logout</button>
            </div>
        </div>
         <?php outputCustomText('main/beforeSpaces'); outputCustomText('main/spaces' . $portalName); ?>
        <div class="row p-1 pt-4">
            <div class="col-sm-12 p-0">
                <h3><?php echo $portalName; ?> Spaces</h3>
            </div>
        </div>
<?php   if (count($regions) > 1)  { ?>
        <div class="row p-1">
            <div class="col-sm-12 p-0"><?php
                echo $con['label']; ?> has multiple types of spaces for <?php echo $portalName; ?>s. If you select a type for which you aren't qualified we will alert groups
                managing other spaces.
            </div>
        </div>
<?php   }

    $pastItemsQ = <<<EOS
SELECT a.conid, count(*) AS itemCount
FROM artItems a
JOIN exhibitorRegionYears ery ON ery.id = a.exhibitorRegionYearId
JOIN exhibitorYears ey ON ey.id = ery.exhibitorYearId
WHERE a.conid >= ? AND a.conid <= ? AND ey.exhibitorId = ?
GROUP BY conid
HAVING count(*) > 0
ORDER BY conid DESC;
EOS;

//  what sections do we show for each space that exists, only show the ones they have access to.
    foreach ($region_list as $id => $region) {
        $paid = 0;
        $requested = 0;
        $approved = 0;
        $timeRequested = null;
        $regionSpaces = [];
        $exhibitorSpaces = [];
        $regionYearId = $region['id'];
        $regionName = $region['name'];
        $foundSpace = false;

        if (array_key_exists($regionYearId, $space_list)) {
            foreach ($space_list[$regionYearId] as $spaceId => $space) {
                if ($space['exhibitsRegionYear'] != $region['id'])
                    continue;

                $regionSpaces[$space['id']] = $space;
                $foundSpace = true;
                if (array_key_exists($space['id'], $exhibitorSpaceList)) {
                    $exhibitorSpace = $exhibitorSpaceList[$space['id']];

                    if ($exhibitorSpace !== null) {
                        $exhibitorSpaces[$space['id']] = $exhibitorSpace;
                        if ($exhibitorSpace['item_requested'] != null) {
                            $requested++;
                            $timeRequested = $exhibitorSpace['time_requested'];
                        }
                        if ($exhibitorSpace['item_approved'] != null)
                            $approved++;
                        if ($exhibitorSpace['item_purchased'] != null)
                            $paid++;
                    }
                }
            }
        }

        // let's see if where are authorized for this space
        if ($requested > 0 || $approved > 0 || $paid >0)
            $permission = 'approved';
        else  if ($region['mailInAllowed'] == 'N' && $info['mailin'] == 'Y')
            $permission='noMailIn';
        else if ($region['requestApprovalRequired'] != 'none') {
            if (array_key_exists($region['id'], $exhibitor_permlist)) {
                $permission = $exhibitor_permlist[$region['id']]['approval'];
            } else {
                $permission = 'approved';
            }
        } else {
            $permission = 'approved';
        }

        if ($permission != 'hide') {
        // now the fixed text
        ?>
        <div class="row pt-4 p-1">
            <div class="col-sm-auto p-0">
                <h3><?php echo $region['name'];?></h3>
            </div>
        </div>
        <div class="row p-1">
            <div class="col-sm-12 p-0">
                <?php echo $region['description'];?>
            </div>
        </div>
        <div class="row p-1 mt-2" id="<?php echo $region['shortname']; ?>_div">
            <div class="col-sm-auto p-0"><?php

                switch ($permission) {
                    case 'noMailIn':
                        echo "<p>This space does not allow mail-in. Please update your portal and select in person/agent if you wish to request this space</p>\n";
                        break;
                    case 'none': // they do not have a permission record brcause the have not requested permission yet.
                        echo "<p>Permission of " . $region['ownerName'] . " is required to apply for space in " . $region['name'] . "</p>" . PHP_EOL; ?>
                    <button class='btn btn-primary m-1' onclick="requestPermission(<?php echo $region['id'] . ",'" . $region['shortname'] . "_div'"; ?>);">Request Permission to apply for space in the <?php echo $region['name'];?> </button>
                    <?php
                        break;

                    case 'requested':
                        $date = $exhibitor_permlist[$region['id']]['updateDate'];
                        $date = date_create($date);
                        $date = date_format($date, "F j, Y") . ' at ' . date_format($date, "g:i A");
                        echo "<p>You requested permission for this space on $date and " . $region['ownerName'] . " has not yet processed that request.</p>" . PHP_EOL .
                            '<p>Please email ' . $region['ownerName'] . " at <a href='mailto:" . $region['ownerEmail'] . "'>" . $region['ownerEmail'] . '</a>' . ' if you need to follow-up on this request.</p>' . PHP_EOL;
                        break;

                    case 'denied': // they were answered no
                        echo "<p>You already requested permission for this space and " . $region['ownerName'] . " has denied that request.</p>" . PHP_EOL .
                            "<p>Please email " . $region['ownerName'] . " at <a href='mailto:" . $region['ownerEmail'] . "'>" . $region['ownerEmail'] . "</a>" . " if you wish to appeal this decision.</p>" . PHP_EOL;
                        break;

                    case 'hide': // no longer show this exhibitor this space
                        break;

                    case 'approved': // permission isn't needed or you have been granted permission
                        if ($paid > 0) {
                            vendor_receipt($regionYearId, $regionName, $regionSpaces, $exhibitorSpaceList);
                            if ($portalType == 'artist') {
                                // change - always allow import button, if there are items importable
                                itemRegistrationImportBtn($regionYearId);
                                itemRegistrationOpenBtn($conid, $regionYearId);
                            }
                        }
                        else if ($approved > 0)
                            exhibitor_showInvoice($regionYearId, $regionName, $regionSpaces, $exhibitorSpaceList, $region_list[$regionYearId], $info);
                        else if ($requested > 0)
                            exhibitor_showRequest($regionYearId, $regionName, $regionSpaces, $exhibitorSpaceList);
                        else if ($foundSpace)
                            echo "<button class='btn btn-primary m-1' onclick = 'exhibitorRequest.openReq($regionYearId, 0);' > Request $regionName Space</button>" . PHP_EOL;
                        else
                            echo "There are no requestable items currently configured for this space, please email " .
                                $region['ownerName'] . " at <a href='mailto:" . $region['ownerEmail'] . "'>" . $region['ownerEmail'] . "</a> for further assistance." . PHP_EOL;
                }
        }
        ?>
            </div>
        </div>
<?php
        if ($portalType == 'artist') {
            // see if they have past conid's with artItems, compute the regionyearid for that past year
            $pastItemR = dbSafeQuery($pastItemsQ, 'iii', array($minConid, $conid, $exhibitor));
            $pastYears = [];
            if ($pastItemR !== false) {
                while ($pastItem = $pastItemR->fetch_row()) {
                    $pastYears[] = $pastItem[0];
                }
                $pastItemR->free();
            }

            if (count($pastYears) > 0) {
                echo <<<EOS
        <div class="row mt-1">
EOS;
                foreach ($pastYears as $year) {
                    if ($year == $conid)
                        $name = "Current Year";
                    else
                        $name = "$conname $year";
                    echo <<<EOS
            <div class="col-sm-auto p-1">
                <button class='btn btn-primary m-1' onclick="auctionItemRegistration.printSheets('control', $regionYearId, $year); return false;">Print Control Sheet 
                for $name</button>
            </div>
EOS;
                }
                echo <<<EOS
        </div>
EOS;
            }
        }
    }
?>
         <?php outputCustomText('main/bottom'); outputCustomText('main/bottom' . $portalName); ?>
    </div>
     <div class='container-fluid'>
        <div class='row'>
            <div class='col-sm-12 m-0 p-0'>
                <div id='result_message' class='mt-4 p-2'></div>
            </div>
        </div>
         <div class='row'>
             <?php drawBug(12); ?>
         </div>
    </div>
</body>
</html>
