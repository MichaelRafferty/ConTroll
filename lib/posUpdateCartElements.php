<?php
// library AJAX Processor: posUpdateCartElements.php
// ConTroll Registration System
// Author: Syd Weinstein
// Common code to store the cart into the system using add/update/delete and create appropriate transaction records
// Used both by mail-in registration (controll/registration.php) and atcon (atcon/regpos.php)

function posUpdateCartElements($conid, $user_perid, $source) : void {
    $response = array ('post' => $_POST, 'get' => $_GET);
    try {
        $cart_perinfo = json_decode($_POST['cart_perinfo'], true, 512, JSON_THROW_ON_ERROR);
    }
    catch (Exception $e) {
        $msg = 'Caught exception on json_decode: ' . $e->getMessage() . PHP_EOL . 'JSON error: ' . json_last_error_msg() . PHP_EOL;
        $response['error'] = $msg;
        error_log($msg);
        ajaxSuccess($response);
        exit();
    }

    if (sizeof($cart_perinfo) <= 0) {
        ajaxError('No members are in the cart');
        return;
    }
    $error_message = '';

    $per_ins = 0;
    $per_upd = 0;
    $reg_ins = 0;
    $reg_upd = 0;
    $reg_del = 0;
    $total_price = 0;
    $total_paid = 0;

// loop over the perinfo array and add/update/delete the perinfo entries, and then the memberships under those perinfo entries

    $insPerinfoSQL = <<<EOS
INSERT INTO perinfo(last_name,first_name,middle_name,suffix,legalName,pronouns,email_addr,phone,badge_name,badgeNameL2,
                    address,addr_2,city,state,zip,country,emergencyContact,
                    open_notes,banned,active,contact_ok,creation_date, currentAgeType, currentAgeConId, managedBy, updatedBy)
VALUES (IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),
        IFNULL(?,''), IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),IFNULL(?,''),
        ?,'N','Y','Y',NOW(), ?, ?, ?, ?);
EOS;
    $insPDt = 'sssssssssssssssssssiii';

    $updPerinfoSQL = <<<EOS
UPDATE perinfo SET
    last_name=IFNULL(?,''),first_name=IFNULL(?,''),middle_name=IFNULL(?,''),suffix=IFNULL(?,''),legalName=IFNULL(?,''),pronouns=IFNULL(?,''),
    email_addr=IFNULL(?,''),phone=IFNULL(?,''),badge_name=IFNULL(?,''),badgeNameL2=IFNULL(?,''),
    address=IFNULL(?,''),addr_2=IFNULL(?,''),city=IFNULL(?,''),
    state=IFNULL(?,''), zip=IFNULL(?,''), country=IFNULL(?,''),emergencyContact=IFNULL(?,''),
    open_notes=?,banned='N',update_date=NOW(),active='Y',currentAgeType=?, currentAgeConId=?,updatedBy=?
WHERE id = ?;
EOS;
    $updPDt = 'sssssssssssssssssssiii';

    $insRegSQL = <<<EOS
INSERT INTO reg(conid,perid,price,couponDiscount,paid,create_user,updatedBy,create_trans,memId,mldId,coupon,create_date,status,complete_trans)
VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),?,?);
EOS;
    $insRDt = 'iidddiiiiiisi';

    $updRegSQL = <<<EOS
UPDATE reg SET price=?,couponDiscount=?,paid=?, memId=?,mldId=?,coupon=?,updatedBy=?,change_date=NOW(),status=?,complete_trans=?
WHERE id = ? AND complete_trans IS NULL;
EOS;
    $updRDt = 'dddiiiisii';

    $delRegSQL = <<<EOS
DELETE FROM reg
WHERE id = ?;
EOS;
    $delRDt = 'i';

    $insHistory = <<<EOS
INSERT INTO regActions(userid, source, tid, regid, action, notes)
VALUES (?, ?, ?, ?, ?, ?);
EOS;
    $insHDt = 'isiiss';

    $selReg = <<<EOS
WITH notes AS (
SELECT h.regid, GROUP_CONCAT(CONCAT(h.userid, '@', h.logdate, ': ', h.notes) SEPARATOR '\n') AS reg_notes, COUNT(*) AS reg_notes_count
FROM regActions h
WHERE h.action = 'notes'
GROUP BY h.regid
), printcount AS (
SELECT h.regid, COUNT(*) printcount
FROM regActions h
WHERE h.action = 'print'
GROUP BY h.regid
), attachcount AS (
SELECT h.regid, COUNT(*) attachcount
FROM regActions h
WHERE h.action = 'attach'
GROUP BY h.regid
)
SELECT DISTINCT r1.perid, r1.id as regid, r1.conid, r1.price, r1.paid, r1.paid AS priorPaid, r1.couponDiscount, r1.coupon,
    r1.create_date, IFNULL(r1.create_trans, -1) as tid, IFNULL(r1.complete_trans, -1) as tid2,r1.memId, r1.mldId, r1.planId, r1.status, 
    IFNULL(pc.printcount, 0) AS printcount,
    IFNULL(ac.attachcount, 0) AS attachcount, n.reg_notes, n.reg_notes_count, m.memCategory, m.memType, m.memAge, m.shortname, null as rstid,
    CASE WHEN m.conid = ? THEN m.label ELSE concat(m.conid, ' ', m.label) END AS label, m.glNum, m.taxable, m.ageShortName, m.badgeLabel
FROM reg r1
JOIN memLabel m ON (r1.memId = m.id AND r1.mldId = m.mdId)
LEFT OUTER JOIN notes n ON (r1.id = n.regid)
LEFT OUTER JOIN printcount pc ON (r1.id = pc.regid)
LEFT OUTER JOIN attachcount ac ON (r1.id = ac.regid)
WHERE r1.perid = ? AND r1.conid IN (?, ?) AND r1.status IN ('unpaid', 'paid', 'plan')
ORDER BY r1.perid, r1.create_date;
EOS;
    $selRdt = 'iiii';

// create the controlling transaction, in case the master perinfo needed insertion
    $master_perid = $cart_perinfo[0]['perid'];
// if master_perid < 0, then this is an insert and we need to update the perid to continue
    if ($master_perid < 0) {
        $cartrow = $cart_perinfo[0];
        if (array_key_exists('currentAgeType', $cartrow) && $cartrow['currentAgeType'] != '') {
            $currentAgeType = $cartrow['currentAgeType'];
            $currentAgeConId = $conid;
        } else {
            $currentAgeType = null;
            $currentAgeConId = null;
        }
        if (array_key_exists('managedBy', $cartrow)) {
            $managedBy = $cartrow['managedBy'];
            if ($managedBy == '' || !is_numeric($managedBy))
                $managedBy = null;
            if ($managedBy < 0) {
                // find new person managing this in the cart.
                for ($i = 0; $i < sizeof($cart_perinfo); $i++) {
                    $mgrRow = $cart_perinfo[$i];
                    if (array_key_exists('tempperid', $mgrRow) && $managedBy == $mgrRow['tempperid']) {
                        $managedBy = $mgrRow['perid'];
                        break;
                    }
                }
                if ($managedBy < 0) // not found
                    $managedBy = null;
            }
        } else {
            $managedBy = null;
        }

        $paramarray = array (
            $cartrow['last_name'], $cartrow['first_name'], $cartrow['middle_name'], $cartrow['suffix'], $cartrow['legalName'], $cartrow['pronouns'],
            $cartrow['email_addr'], $cartrow['phone'], $cartrow['badge_name'], $cartrow['badgeNameL2'],
            $cartrow['address_1'], $cartrow['address_2'], $cartrow['city'], $cartrow['state'], $cartrow['postal_code'], $cartrow['country'],
            $cartrow['emergencyContact'], $cartrow['open_notes'], $currentAgeType, $currentAgeConId, $managedBy, $user_perid
        );

        $new_perid = dbSafeInsert($insPerinfoSQL, $insPDt, $paramarray);
        if ($new_perid === false) {
            $error_message .= "Insert of master person failed<BR/>";
        } else {
            $cart_perinfo[0]['tempperid'] = $cartrow['perid'];
            $cartrow['tempperid'] = $cartrow['perid'];
            $cart_perinfo[0]['perid'] = $new_perid;
            $cartrow['perid'] = $new_perid;
            $per_ins++;
            $master_perid = $new_perid;
        }
    }
    $tran_type = 'regctl-reg/' . $user_perid;
    $insTransactionSQL = <<<EOS
INSERT INTO transaction(conid,perid,userid,price,paid,withtax,tax,type,create_date)
VALUES (?,?,?,0,0,0,0,?,NOW());
EOS;
// now insert the master transaction
    $paramarray = array ($conid, $master_perid, $user_perid, $tran_type);
    $typestr = 'iiis';
    $master_transid = dbSafeInsert($insTransactionSQL, $typestr, $paramarray);
    if ($master_transid === false) {
        ajaxError('Unable to create master transaction');
        return;
    }

    $policy_upd = 0;
    $checkNullFields = array ('first_name', 'middle_name', 'last_name', 'suffix', 'legalName', 'pronouns', 'email_addr', 'phone',
        'badge_name', 'badgeNameL2', 'address_1', 'address_2', 'city', 'state', 'postal_code', 'country', 'emergencyContact');

// loop over all perinfo records
    for ($row = 0; $row < sizeof($cart_perinfo); $row++) {
        $cartrow = $cart_perinfo[$row];
        $cartrow['rowpos'] = $row;
        foreach ($checkNullFields as $field) {
            if (!array_key_exists($field, $cartrow)) {
                $cartrow[$field] = '';
            }
        }
        $cart_perinfo[$row]['rowpos'] = $row;
        if (array_key_exists('open_notes', $cartrow)) {
            $open_notes = $cartrow['open_notes'];
            if ($open_notes == '')
                $open_notes = null;
        } else
            $open_notes = null;

        if ($cartrow['legalName'] == '') {
            $cartrow['legalName'] = trim($cartrow['first_name'] . ($cartrow['middle_name'] == '' ? ' ' : ' ' . $cartrow['middle_name'] . ' ') .
                $cartrow['last_name'] . ' ' . $cartrow['suffix']);
        }

        // remove l-r from phone
        $cartrow['phone'] = trim(removeLROveride($cartrow['phone']));

        if (array_key_exists('currentAgeType', $cartrow) && $cartrow['currentAgeType'] != '') {
            $currentAgeType = $cartrow['currentAgeType'];
            $currentAgeConId = $conid;
        } else {
            $currentAgeType = null;
            $currentAgeConId = null;
        }
        if (array_key_exists('managedBy', $cartrow)) {
            $managedBy = $cartrow['managedBy'];
            if ($managedBy == '' || !is_numeric($managedBy))
                $managedBy = null;
            if ($managedBy < 0) {
                // find new person managing this in the cart.
                for ($i = 0; $i < sizeof($cart_perinfo); $i++) {
                    $mgrRow = $cart_perinfo[$i];
                    if (array_key_exists('tempperid', $mgrRow) && $managedBy == $mgrRow['tempperid']) {
                        $managedBy = $mgrRow['perid'];
                        break;
                    }
                }
                if ($managedBy < 0) // not found
                    $managedBy = null;
            }
        } else {
            $managedBy = null;
        }

        if ($cartrow['perid'] <= 0) {
            // insert this row
            $paramarray = array (
                $cartrow['last_name'], $cartrow['first_name'], $cartrow['middle_name'], $cartrow['suffix'], $cartrow['legalName'], $cartrow['pronouns'],
                $cartrow['email_addr'], $cartrow['phone'], $cartrow['badge_name'], $cartrow['badgeNameL2'],
                $cartrow['address_1'], $cartrow['address_2'], $cartrow['city'], $cartrow['state'], $cartrow['postal_code'], $cartrow['country'],
                $cartrow['emergencyContact'], $open_notes, $currentAgeType, $currentAgeConId, $managedBy, $user_perid
            );

            $new_perid = dbSafeInsert($insPerinfoSQL, $insPDt, $paramarray);
            if ($new_perid === false) {
                $error_message .= "Insert of person $row failed<BR/>";
            } else {
                $cart_perinfo[$row]['tempperid'] = $cartrow['perid'];
                $cartrow['tempperid'] = $cartrow['perid'];
                $cart_perinfo[$row]['perid'] = $new_perid;
                $cartrow['perid'] = $new_perid;
                $per_ins++;
            }
        } else {
            // update the row
            $paramarray = array (
                $cartrow['last_name'], $cartrow['first_name'], $cartrow['middle_name'], $cartrow['suffix'], $cartrow['legalName'], $cartrow['pronouns'],
                $cartrow['email_addr'], $cartrow['phone'], $cartrow['badge_name'], $cartrow['badgeNameL2'],
                $cartrow['address_1'], $cartrow['address_2'], $cartrow['city'], $cartrow['state'], $cartrow['postal_code'], $cartrow['country'],
                $cartrow['emergencyContact'], $open_notes, $currentAgeType, $currentAgeConId, $user_perid, $cartrow['perid']
            );
            $per_upd += dbSafeCmd($updPerinfoSQL, $updPDt, $paramarray);
        }

        // Now process the memberships for this person
        $memberships = $cartrow['memberships'];

        for ($mrow = 0; $mrow < sizeof($memberships); $mrow++) {
            $mbr = $memberships[$mrow];
            if ((!array_key_exists('perid', $mbr)) || $mbr['perid'] <= 0) {
                $mbr['perid'] = $cartrow['perid'];
            }
            if (!array_key_exists('coupon', $mbr) || $mbr['coupon'] == '')
                $mbr['coupon'] = null;
            if (!array_key_exists('couponDiscount', $mbr))
                $mbr['couponDiscount'] = 0;

            // is this row a bundle to de-compose
            if (str_starts_with($mbr['label'], 'Bundle: ')) {
                $newMemberships = $memberships;
                // get the underlying mem record
                $bQ = <<<EOS
SELECT notes
FROM memList
WHERE id = ?;
EOS;
                $bR = dbSafeQuery($bQ, 'i', array ($mbr['memId']));
                if ($bR === false || $bR->num_rows != 1) {
                    $response['message'] .= '<br/>Error adding membership ' . $mbr['id'] . ' unable to find bundle information, seek assistance.';
                    $response['status'] = 'error';
                    ajaxSuccess($response);
                    exit();
                }
                $bundle = $bR->fetch_row()[0];
                $bR->free();
                $bQ = <<<EOS
SELECT id, conid, price, label, memCategory, memType, memAge, mdId
FROM memListFull
WHERE id = ? AND startdate <= NOW() AND enddate > NOW();
EOS;
                $bundle = explode(',', substr($bundle, 0, strpos($bundle, '/')));
                $numSplit = 0;
                $mbrPerid = $mbr['perid'];
                foreach ($bundle as $reg) {
                    $bR = dbSafeQuery($bQ, 'i', array ($reg));
                    if ($bR === false || $bR->num_rows != 1) {
                        $response['message'] .= "<br/>Error adding bundle membership $reg, continuing with the remaining transactions.";
                        continue;
                    }
                    $bL = $bR->fetch_assoc();
                    $bR->free();

                    if ($numSplit == 0) {
                        $mbr['conid'] = $bL['conid'];
                        $mbr['memId'] = $bL['id'];
                        $mbr['mldId'] = $bL['mdId'];
                        $mbr['price'] = $bL['price'];
                        $mbr['label'] = $bL['label'];
                        $mbr['memCategory'] = $bL['memCategory'];
                        $mbr['memType'] = $bL['memType'];
                        $mbr['memAge'] = $bL['memAge'];
                        $mbr['paid'] = 0;
                        $mbr['couponDiscount'] = 0;
                        $mbr['coupon'] = null;
                        $mbr['perid'] = $mbrPerid;
                        $newMemberships[$mrow] = $mbr;
                    } else {
                        $nmbr = $mbr;
                        $nmbr['conid'] = $bL['conid'];
                        $nmbr['memId'] = $bL['id'];
                        $nmbr['mldId'] = $bL['mdId'];
                        $nmbr['price'] = $bL['price'];
                        $nmbr['label'] = $bL['label'];
                        $nmbr['memCategory'] = $bL['memCategory'];
                        $nmbr['memType'] = $bL['memType'];
                        $nmbr['memAge'] = $bL['memAge'];
                        $nmbr['paid'] = 0;
                        $nmbr['couponDiscount'] = 0;
                        $nmbr['coupon'] = null;
                        $nmbr['perid'] = $mbrPerid;
                        $nmbr['regid'] = -1;
                        array_splice($newMemberships, $mrow + $numSplit, 0, array ($nmbr));
                    }
                    $numSplit++;
                }
                // since array numbers are not kept, reorder the array
                $memberships = [];
                foreach ($newMemberships as $nmbr)
                    $memberships[] = $nmbr;
            }
            // if this row persists
            if (!array_key_exists('toDelete', $mbr)) {
                if ($mbr['price'] == '')
                    $mbr['price'] = 0;

                if ($mbr['paid'] == '')
                    $mbr['paid'] = 0;
                if ((!array_key_exists('tid2', $mbr)) || $mbr['tid2'] == null) {
                    $total_price += $mbr['price'];
                    $total_paid += $mbr['paid'];
                }
            }

            if (!array_key_exists('regid', $mbr) || $mbr['regid'] <= 0) {
                // insert the membership, as it's new
                if ((!array_key_exists('perid', $mbr)) || $mbr['perid'] <= 0) {
                    $mbr['perid'] = $cartrow['perid'];
                }
                $paramarray = array ($mbr['conid'], $mbr['perid'], $mbr['price'], $mbr['couponDiscount'],
                    $mbr['paid'], $user_perid, $user_perid, $master_transid, $mbr['memId'], $mbr['mdId'], $mbr['coupon'],
                    $mbr['price'] > $mbr['paid'] ? 'unpaid' : 'paid',
                    $mbr['price'] > $mbr['paid'] ? null : $master_transid);
                $new_regid = dbSafeInsert($insRegSQL, $insRDt, $paramarray);
                if ($new_regid === false) {
                    $error_message .= "Insert of membership $row failed<BR/>";
                }
                $mbr['regid'] = $new_regid;
                $cart_perinfo[$row]['memberships'][$mrow]['regid'] = $new_regid;
                $reg_ins++;
            } else {
                if (array_key_exists('toDelete', $mbr)) {
                    // delete membership
                    $paramarray = array ($mbr['regid']);
                    $reg_del += dbSafeCmd($delRegSQL, $delRDt, $paramarray);
                } else {
                    // update membership
                    $paramarray = array ($mbr['price'], $mbr['couponDiscount'], $mbr['paid'], $mbr['memId'], $mbr['mldId'], $mbr['coupon'],
                        $user_perid, $mbr['price'] > $mbr['paid'] ? 'unpaid' : 'paid',
                        $mbr['price'] > $mbr['paid'] ? null : $master_transid, $mbr['regid']);
                    $reg_upd += dbSafeCmd($updRegSQL, $updRDt, $paramarray);
                }
            }
            if (!array_key_exists('toDelete', $mbr)) {
                // now if there is a new note for this row, add it now
                if (array_key_exists('new_reg_note', $mbr)) {
                    $paramarray = array ($user_perid, $source, $master_transid, $mbr['regid'], 'notes', $mbr['new_reg_note']);
                    $new_history = dbSafeInsert($insHistory, $insHDt, $paramarray);
                    if ($new_history === false) {
                        $error_message .= 'Unable to add note to membership ' . $mbr['regid'] . '<BR/>';
                    }
                }
                // and create an attach record for this membership
                $paramarray = array ($user_perid, $source, $master_transid, $mbr['regid'], 'attach', null);
                $new_history = dbSafeInsert($insHistory, $insHDt, $paramarray);
                if ($new_history === false) {
                    $error_message .= 'Unable to add attach to membership ' . $mbr['regid'] . '<BR/>';
                }
            }
        }
        // Now process the policies for this person
        // check to see it they exist
        if (array_key_exists('policies', $cartrow)) {
            $policy_upd += updateExisingMemberPolicies($cartrow['policies'], $conid, $cartrow['perid'], $user_perid);
        } else {
            $policy_upd += updateMemberPolicies($conid, $cartrow['perid'], 'p', $user_perid, 'p');
        }

        // update the age for this person
        updateAgeFromMembership($cartrow['perid'], 'p', $conid);

        // since we can add/delete memberships, re-select the memberships for this perid to get the current list
        $selR = dbSafeQuery($selReg, $selRdt, array ($conid, $cartrow['perid'], $conid, $conid + 1));
        if ($selR === false) {
            $error_message .= "Select of memberships for person at $row (" . $cartrow['perid'] . ") failed<BR/>";
            continue;
        }
        $newMem = [];
        while ($selL = $selR->fetch_assoc()) {
            $newMem[] = $selL;
        }
        $cart_perinfo[$row]['memberships'] = $newMem;
    }
// update the transaction associated with this reg
    $updTransactionSQL = <<<EOS
UPDATE transaction
SET price = ?, paid = ?
WHERE id = ?
EOS;
    $paramarray = array ($total_price, $total_paid, $master_transid);
    $typestr = 'ddi';
    if (dbSafeCmd($updTransactionSQL, $typestr, $paramarray) === false) {
        $error_message .= "Update of master transaction failed";
    }

    if ($error_message != '') {
        $response['error'] = $error_message;
        ajaxSuccess($response);
        exit();
    }

    $response['message'] = "$per_ins members inserted, $per_upd members updated, $reg_ins memberships inserted, $reg_upd memberships updated, $reg_del memberships deleted";
    $response['updated_perinfo'] = $cart_perinfo;
    $response['master_tid'] = $master_transid;
    ajaxSuccess($response);
    exit();
}
