<?php
// profile - anything to do with the PHP side of editing your name/address/... profile

// drawEditPersonBlock - just output the block to edit the person
function drawEditPersonBlock($con, $countryOptions, $useUSPS, $policies, $class, $modal=false, $editEmail=false, $ageByDate = '',
     $membershipTypes = [], $ageList = [], $tabIndexStart = 100, $admin = false, $idPrefix = '', $free=false, $enableManager=false,
     $regAdmin = false, $regStaff = false) {
    if ($class != '')
        $class .= '.';
    $polConf = $editEmail ? 'reg' : 'portal';
    $required = getConfValue('reg', 'required', 'addr');
    $firstStar = '<span class="text-danger">&bigstar;</span>';
    $addrStar = '';
    $allStar = '';
    switch ($required) {
        // cascading list of required fields, each case adds more so the breaks fall into the next section
        case 'all':
            $allStar = '<span class="text-danger">&bigstar;</span>';
        case 'addr':
            $addrStar = '<span class="text-danger">&bigstar;</span>';
    }

    loadCustomText('profile', 'profile', getConfValue('global', 'customText'), 'production', true);
    $emergencyContactDesc = returnCustomText('profile/emergencyContact', 'profile/profile/');
    $tabindex = $tabIndexStart;
    $yearahead = false;
    if ($editEmail == false) {
    ?>
    <h<?php echo $modal ? '1 class="size-h3"' : '3 class="text-primary"'?> id='epHeader'>
        Personal Information for this new person
    </h<?php echo $modal ? '1' : '3'?>>
<?php
    }

    if ($admin == false) {
?>
    <div class='row' style='width:100%;'>
        <div class='col-sm-12'>
            <p class='text-body'>Note: Please provide your legal name that will match a valid form of ID. Your legal name will not
                be publicly visible. If you don't provide one, it will default to your First, Middle, Last Names and Suffix.</p>
            <p class="text-body">Items marked with <span class="text-danger">&bigstar;</span> are required fields.</p>
        </div>
    </div>
<?php
    }

    if ($useUSPS) echo '<div class="row"><div class="col-sm-8 p-0 m-0"><div class="container-fluid">' . PHP_EOL;
?>
    <div class="row">
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . "fname"; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;">Preferred Name: <?php echo $firstStar; ?>First</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="fname" id='<?php echo $idPrefix . 'fname';?>' size="22" maxlength="32"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . 'mname'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;">Middle</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="mname" id='<?php echo $idPrefix . 'mname'; ?>' size="8" maxlength="32"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . 'lname'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;"><?php echo $allStar; ?>Last</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="lname" id='<?php echo $idPrefix . 'lname'; ?>' size="22" maxlength="32"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . 'suffix'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;">Suffix</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="suffix" id='<?php echo $idPrefix . 'suffix'; ?>' size="4" maxlength="4"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
    </div>
    <?php if ($free == false) { ?>
    <div class='row'>
        <div class='col-sm-12'>
            <label for='<?php echo $idPrefix . 'legalName'; ?>' class='form-label-sm'>
                <span class='text-dark' style='font-size: 10pt;'>Legal Name: for checking against your ID. It will only be visible to registration staff.
            </label><br/>
            <input class='form-control-sm' type='text' name='legalName' id='<?php echo $idPrefix . 'legalName'; ?>' size=64 maxlength='64'
                   placeholder='Defaults to First Name Middle Name Last Name, Suffix'
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
    </div>
    <?php } ?>
    <div class='row'>
        <div class='col-sm-auto me-2'>
            <label for='<?php echo $idPrefix . 'badge_name'; ?>' class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'>Badge Name (optional)
                        </span></label><br/>
            <input class='form-control-sm' type='text' name='badge_name' id='<?php echo $idPrefix . 'badge_name'; ?>' size='35' maxlength='32'
                   placeholder='defaults to first and last name' tabindex="<?php echo $tabindex; $tabindex += 10; ?>"/>
        </div>
        <div class='col-sm-auto'>
            <label for='<?php echo $idPrefix . 'badgeNameL2'; ?>' class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'>Badge Line 2 (optional)
                        </span></label><br/>
            <input class='form-control-sm' type='text' name='badgeNameL2' id='<?php echo $idPrefix . 'badgeNameL2'; ?>' size='35' maxlength='32'
                   placeholder='if empty badge name can use both lines' tabindex="<?php echo $tabindex; $tabindex += 10; ?>"/>
        </div>
    </div>
    <div class='row'>
        <div class='col-sm-12'>
            <label for='<?php echo $idPrefix . 'pronouns'; ?>' class='form-label-sm'>
                    <span class='text-dark' style='font-size: 10pt;'>Pronouns
            </label><br/>
            <input class='form-control-sm' type='text' name='pronouns' id='<?php echo $idPrefix . 'pronouns'; ?>' size=64 maxlength='64'
                   placeholder='Optional pronouns' tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12">
            <label for="<?php echo $idPrefix . 'addr'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;"><?php echo $addrStar; ?>Address</span>
            </label><br/>
            <input class="form-control-sm" type="text" name='addr' id='<?php echo $idPrefix . 'addr'; ?>' size=64 maxlength="64"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12">
            <label for="<?php echo $idPrefix . 'addr2'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;">Company/2nd Address line</span>
            </label><br/>
            <input class="form-control-sm" type="text" name='addr2' id='<?php echo $idPrefix . 'addr2'; ?>' size=64 maxlength="64"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
    </div>
    <div class='row'>
        <div class='col-sm-auto'>
            <label for='<?php echo $idPrefix . 'country'; ?>' class='form-label-sm'>
                <span class='text-dark' style='font-size: 10pt;'>Country</span>
            </label><br/>
            <select name='country' id='<?php echo $idPrefix . 'country'; ?>' onchange="<?php echo $class; ?>countryChange();"
                    tabindex="<?php echo $tabindex; $tabindex += 10;?>">
                <?php
                    echo $countryOptions;
                ?>
            </select>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . 'city'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;"><?php echo $addrStar; ?>City</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="city" id='<?php echo $idPrefix . 'city'; ?>' size="22" maxlength="32"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . 'state'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;"><?php echo $addrStar; ?>State/Province</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="state" id='<?php echo $idPrefix . 'state'; ?>' size="18" maxlength="16"
                   placeholder="US/CAN 2-letter abv."
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
        <div class="col-sm-auto">
            <label for="<?php echo $idPrefix . 'zip'; ?>" class="form-label-sm">
                <span class="text-dark" style="font-size: 10pt;"><?php echo $addrStar; ?>Zip/Postal Code</span>
            </label><br/>
            <input class="form-control-sm" type="text" name="zip" id='<?php echo $idPrefix . 'zip'; ?>' size="10" maxlength="10"
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
    </div>
    <div class='row'>
        <div class='col-sm-auto'>
            <label for="<?php echo $idPrefix . 'phone'; ?>" class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'>Phone</span></label><br/>
            <input class='form-control-sm' type='text' name='phone' id='<?php echo $idPrefix . 'phone'; ?>' size='20' maxlength='15'
                   tabindex="<?php echo $tabindex;
                       $tabindex += 10; ?>"/>
        </div>
        <div class='col-sm-auto'>
            <label for="<?php echo $idPrefix . 'age'; ?>" class='form-label-sm' )">
                <span id="ageasofLabel" class='text-dark' style='font-size: 10pt;'><?php echo $firstStar; ?>Age as of <?php echo $ageByDate;
                ?></span></label><br/>
            <div class="mt-1">
                <select name='age' id='<?php echo $idPrefix . 'age'; ?>' onchange="profile.ageChanged('<?php echo $idPrefix . 'age' ?>');"
                    tabindex="<?php echo $tabindex; $tabindex += 10;?>">
                    <option value="">--Select Age Bracket--</option>
                    <?php
                        foreach ($ageList as $age) {
                            echo '<option value="' . escape_quotes($age['ageType']) . '">' . $age['shortname'] . ' ['.$age['label'] . ']</option>';
                        }
                    ?>
                </select>
            </div>
            <div class='mt-1' id='<?php echo $idPrefix . 'agetext'; ?>'><strong>Current age unknown</strong></div>
        </div>
        <div class="row mt-2" id='<?php echo $idPrefix . 'agediv'; ?>'>
            <div class="col-sm-12"><p>
                Your age bracket is locked to the memberships you have in your account for this convention year.
                You will need to delete any unpaid memberships in this age bracket to change your bracket.
                If you have any paid or plan memberships in this age bracket, contact Registration at
                <a href="mailto:<?php echo escape_quotes($con['regemail']); ?>"><?php echo $con['regemail']; ?></a> for assistance.</p>
            </div>
        </div>
    </div>
    <div class='row' id="<?php echo $idPrefix . 'ecRowDiv'; ?>">
        <div class='col-sm-auto'>
            <label for="<?php echo $idPrefix . 'emergencyContact'; ?>" class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'>
                <span id="<?php echo $idPrefix . 'ecStarSpan';?>"><?php echo $firstStar; ?></span>Emergency Contact</label>
<?php if ($emergencyContactDesc != '' && $emergencyContactDesc != null) { ?>
            <span class="small"><a href='#' onclick='$("#<?php echo $idPrefix . 'ecTip';?>Tip").toggle();return false;'>
                    <img src="/lib/infoicon.png"  alt="click this info icon for more information" style="max-height: 25px;"
                         tabindex="<?php echo $tabindex; $tabindex += 1;?>"/>
            </a></span>
            <div id='<?php echo $idPrefix . 'ecTip';?>Tip' class='padded highlight' style='display:none'>
                <p class='text-body'><?php echo $emergencyContactDesc; ?>
                    <span class='small'><a href='#' onclick='$("#<?php echo $idPrefix . 'ecTip';?>Tip").toggle();return false;'>
                          <img src='/lib/closeicon.png' alt='click this close icon to close the more information window' style='max-height: 25px;'
                               tabindex="<?php echo $tabindex; $tabindex += 2;?>"/>
                        </a></span>
                </p>
            </div>
<?php } ?>
            <br/>
            <textArea class='form-control-sm'  name='emergencyContact' id='<?php echo $idPrefix . 'emergencyContact'; ?>'
                rows='5'  cols='80', maxlength='2047' tabindex="<?php echo $tabindex;
                       $tabindex += 10; ?>"></textArea>
        </div>
    </div>
<?php
    if ($useUSPS) echo '</div></div><div class="col-sm-4" id="' . $idPrefix . 'uspsblock"></div></div>' . PHP_EOL;
    if ($admin == false) {
?>
    <div class='row'>
        <div class='col-sm-12'>
            <hr/>
        </div>
    </div>
    <div class='row'>
        <div class='col-sm-12'>
            <p class='text-body'>Contact Information
                (<a href="<?php echo escape_quotes($con['privacypolicy']); ?>" target='_blank'
                    tabindex="<?php echo $tabindex; $tabindex += 10;?>"><?php echo $con['privacytext']; ?></a>).
            </p>
        </div>
    </div>
<?php
    }
    if ($editEmail) {
?>
    <div class='row'>
        <div class='col-sm-auto me-2'>
            <label for='<?php echo $idPrefix . 'email1'; ?>' class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'><span
                            class='text-danger'>&bigstar;</span>Email</span></label><br/>
            <input class='form-control-sm' type='email' name='email1' id='<?php echo $idPrefix . 'email1'; ?>' size='35' maxlength='254'
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
<?php   if (!$admin) { ?>
        <div class='col-sm-auto'>
            <label for='<?php echo $idPrefix . 'email2'; ?>' class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'><span
                            class='text-danger'>&bigstar;</span>Confirm Email</span></label><br/>
            <input class='form-control-sm' type='email' name='email2' id='<?php echo $idPrefix . 'email2'; ?>' size='35' maxlength='254'
                   tabindex="<?php echo $tabindex; $tabindex += 10;?>"/>
        </div>
<?php
        } // end not admin
        if ($enableManager) {
?>
        <div class='col-sm-auto' id="<?php echo $idPrefix . 'managerDiv'; ?>">
            <label for='<?php echo $idPrefix . 'cartManager'; ?>' class='form-label-sm'><span class='text-dark' style='font-size: 10pt;'>
                    Manager
            </label><br/>
            <div class='mt-1'>
                <select name='manager' id='<?php echo $idPrefix . 'cartManager'; ?>' tabindex="<?php echo $tabindex;
                    $tabindex += 10; ?>">
                    <option value=''>Unmanaged</option>
                </select>
            </div>
        </div>
<?php
        } // end manager
?>
    </div>
<?php
    if ($membershipTypes != null) {
        $yearahead = false;
        foreach ($membershipTypes as $type) {
            if ($type['memCategory'] == 'yearahead') {
                $yearahead = true;
                $nyConData = get_con($con['id']  + 1);
                $startdateYA = new DateTime($nyConData['startdate']);
                $agebydateYA = $startdateYA->format('F j, Y');
                break;
                }
            }
?>
    <div class='row'>
        <div class='col-sm-12'>
            <hr/>
        </div>
    </div>
    <div class='row'>
        <div class='col-sm-12'>
            <p class='text-body'>
                Select membership type from the drop-down menu below.<br/>
                Eligibility for Child and Young Adult rates are based on age on <?php echo $ageByDate; ?>
                (the first day of the convention).<br/>
        <?php if ($yearahead) { ?>
                For Year Ahead memberships, the rates are based on age or <?php echo $agebydateYA; ?>
               (the first day of the convention for next year).<br/>
        <?php } ?>
            </p>
        </div>
    </div>
    <div class="row">
        <div class="col-sm-12">
            <label for="<?php echo $idPrefix . 'memId'; ?>" class="form-label-sm"><span class="text-dark" style="font-size: 10pt;"><span
                            class='text-danger'>&bigstar;</span>Membership Type</span></label><br/>
            <select id='<?php echo $idPrefix . 'memId'; ?>' name='memId' style="max-width:90%;" tabindex="<?php echo $tabindex; $tabindex += 10;?>">
                <?php foreach ($membershipTypes as $memType) { ?>
                    <option value='<?php echo $memType['id'] . ':' . $memType['mdId']; ?>'><?php echo $memType['label']; ?> ($<?php echo $memType['price']; ?>)
                    </option>
                <?php } ?>
            </select>
        </div>
    </div>
        <?php
        }
    } else {
?>
    <div class="row">
        <div class="col-sm-auto">
            <span style="font-weight: bold; font-size: 125%;">Email Address: <span id='email1'></span></span>
        </div>
        <div class="col-sm-auto h-100 mt-1">
            <p><strong>Note:</strong> Email Address is entered at the start of creating the account or edited using the Change Email
                Address button on the home page.</p>
        </div>
    </div>
<?php
    } // end else of edit email
    if ($admin && $regAdmin !== null && $regStaff !== null) {
?>
    <div class='row mt-2'>
        <div class='col-sm-auto'><label for='<?php echo $idPrefix . 'deceased'; ?>'>Deceased:</label></div>
        <div class='col-sm-auto'>
<?php if ($regAdmin) { ?>
            <select id='<?php echo $idPrefix . 'deceased'; ?>' name='deceased' tabindex="<?php echo $tabindex; $tabindex += 10;?>">
                <option value="N">No</option>
                <option value="Y">Yes</option>
            </select>
<?php } else { ?>
            <span id="<?php echo $idPrefix . 'deceasedTxt'; ?>">?</span>
<?php } ?>
        </div>
<?php if (getConfValue('con', 'formerGoH', 0) == 1) { ?>
        <div class='col-sm-auto'> <label for='<?php echo $idPrefix . 'formerGoH'; ?>'>Former GOH:</label></div>
        <div class='col-sm-auto'>
<?php if ($regAdmin || $regStaff) { ?>
            <select id='<?php echo $idPrefix . 'formerGoH'; ?>' name='formerGoH' tabindex="<?php echo $tabindex; $tabindex += 10;?>">
                <option value='N'>No</option>
                <option value='Y'>Yes</option>
            </select>
<?php } else { ?>
            <span id="<?php echo $idPrefix . 'formerGoHTxt'; ?>">?</span>
<?php } ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
    <div class='row'>
        <div class='col-sm-12'>
            <hr/>
        </div>
    </div>
    <?php
    if ($admin == false && getConfValue($polConf, 'showConPolicy', 1) == 1) {
        ?>
        <div class='row'>
            <div class='col-sm-12'>
                <p class='text-body'>
                    <a href="<?php echo escape_quotes($con['policy']); ?>" target='_blank'
                       tabindex="<?php echo $tabindex; $tabindex += 10;?>">Click here for
                        the <?php echo $con['policytext']; ?></a>.
                </p>
            </div>
        </div>
        <?php
    }
    if ($admin == false && getConfValue($polConf,'showVolunteerPolicy', 1) == 1) {
        ?>
        <div class="row">
            <div class="col-sm-12">
                <p class="text-body"><?php echo $con['conname']; ?> is entirely run by volunteers.
                    If you're interested in helping us run the convention please email
                    <a href="mailto:<?php echo escape_quotes($con['volunteers']); ?>"
                       tabindex="<?php echo $tabindex; $tabindex += 10;?>"><?php echo $con['volunteers']; ?></a>.
                </p>
            </div>
        </div>
        <?php
    }
    if ($policies != null && count($policies) > 0) {
    ?>
    </form>
    <form id='<?php echo $idPrefix;?>editPolicies' class='form-floating' onsubmit='return false;'>
    <?php
        drawPoliciesBlock($policies, $tabIndexStart + 500, $idPrefix);
    }
}

function getAgeList($conid) {
    $ageList = [];
    $ageListIdx = [];
    $ageQ = <<<EOS
SELECT *
FROM ageList
WHERE conid = ?
ORDER By sortorder;
EOS;
    $ageR = dbSafeQuery($ageQ, 'i', array($conid));
    if ($ageR === false)
        return $ageList;

    while ($age = $ageR->fetch_assoc()) {
        if ($age['ageType'] == 'all')
            continue;
        $ageList[] = $age;
        $ageListIdx[$age['ageType']] = $age;
    }

    $ageR->free();
    return (array($ageList, $ageListIdx));
}

// drawGetNewMemberships - membership selection
function drawGetNewMemberships($fullName) : void {
    if ($fullName) {
?>
    <div class='row mt-2'>
        <div class='col-sm-12'>
            <h3 class='text-primary'>Add/Edit Memberships and other Purchases for <?php echo $fullName; ?></h3>
        </div>
    </div>
<?php } ?>
    <div class='container-fluid' id='membershipButtons'></div>
    <div class="row mt-2">
        <div class="col-sm-12">
            Select from the buttons above to add memberships and other items.
        </div>
    </div>
    <?php
}

// draw variable price membership set modal
function drawVariablePriceModal($class) : void {
?>
    <div id='variablePriceModal' class='modal modal-lg fade' tabindex='-1' aria-labelledby='Variable Price' aria-hidden='true'>
        <div class='modal-dialog'>
            <div class='modal-content'>
                <div class='modal-header bg-primary text-bg-primary'>
                    <div class='modal-title' id='variablePriceTitle'>
                        <strong>How Much?</strong>
                    </div>
                    <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                </div>
                <div class='modal-body' style='padding: 4px; background-color: lightcyan;'>
                    <div class='container-fluid' id="variablePriceBody">
                    </div>
                    <div class='row'>
                        <div class='col-sm-12' id='vpMessageDiv'></div>
                    </div>
                </div>
                <div class='modal-footer'>
                    <button class='btn btn-sm btn-secondary' data-bs-dismiss='modal' tabindex='10101'>Cancel</button>
                    <button class='btn btn-sm btn-primary' id='vpSubmitButton' onclick='<?php echo $class;?>.vpSubmit()' tabindex='10102'>Set Amount</button>
                </div>
            </div>
        </div>
    </div>
<?php
}
