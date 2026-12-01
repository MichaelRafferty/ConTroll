<?php
require_once('../lib/base.php');
require_once('../lib/getAccountData.php');
require_once('../lib/portalEmails.php');
require_once('../../lib/paymentPlans.php');
require_once('../../lib/purchase.php');
require_once('../../lib/coupon.php');
require_once('../../lib/log.php');
require_once('../../lib/tax.php');
require_once('../../lib/receipt.php');
require_once('../../lib/cc__load_methods.php');
require_once('../../lib/email__load_methods.php');

// use common global Ajax return functions
global $returnAjaxErrors, $return500errors;
$returnAjaxErrors = true;
$return500errors = true;

$response = array('post' => $_POST, 'get' => $_GET);

$condata = get_con();
$conid=$condata['id'];
load_cc_procs();
load_email_procs();
logInit(getConfValue('log', 'reg'));

$response['conid'] = $conid;

if (!(array_key_exists('action', $_POST) && array_key_exists('plan', $_POST) &&
        array_key_exists('nonce', $_POST) && array_key_exists('amount', $_POST) &&
        array_key_exists('orderId', $_POST))) {
    ajaxSuccess(array('status'=>'error', 'message'=>'Parameter error - get assistance'));
    exit();
}

if (!(isSessionVar('id') && isSessionVar('idType'))) {
    ajaxSuccess(array('status'=>'error', 'message'=>'Not logged in.'));
    exit();
}

$action = $_POST['action'];

validateLoginId();

// check for being resolved/baned
$resolveUpdates = isResolvedBanned();
$response['resolveUpdates'] = $resolveUpdates;
if ($resolveUpdates != null && array_key_exists('logout', $resolveUpdates) && $resolveUpdates['logout'] == 1) {
    ajaxSuccess($response);
    return;
}
// must use cc here, as getConfValue will look in global and that must not happen here
$cc = get_conf('cc');
if (array_key_exists('location_portal', $cc)) {
    $ccLocation = $cc['location_portal'];
} else if (array_key_exists('location', $cc)) {
    $ccLocation = $cc['location'];
} else {
    $ccLocation = 'Unknown';
}

$loginId = getSessionVar('id');
$loginType = getSessionVar('idType');

$plan = $_POST['plan'];
$newplan = $_POST['newplan'];
$nonce = $_POST['nonce'];
$amount = $_POST['amount'];
$planRec = $_POST['planRec'];
$existingPlan = $_POST['existingPlan'];
$finalPayment = $_POST['finalPayment']; //TODO: questioning this one
$planPayment = $_POST['planPayment'];
$orderId = $_POST['orderId'];
$source = 'portal';

if ($newplan) {
    $amount = $planRec['downPayment'] + $planRec['nonPlanAmt'];
}

if (array_key_exists('couponDiscount', $_POST)) {
    $webCouponDiscount = $_POST['couponDiscount'];
} else {
    $webCouponDiscount = 0;
}
if (array_key_exists('preCouponAmountDue', $_POST)) {
    $preCouponAmountDue = $_POST['preCouponAmountDue'];
} else {
    $preCouponAmountDue = $amount;
}

if (array_key_exists('taxAmount', $_POST)) {
    $taxAmount = round($_POST['taxAmount'], 2);
    if ($newplan) {
        $amount += $taxAmount;
        $taxAmount = 0;
    }
} else {
    $taxAmount = 0;
}

if (array_key_exists('preTaxAmount', $_POST)) {
    $preTaxAmount = $_POST['preTaxAmount'];
} else {
    $preTaxAmount = $amount;
}

if (array_key_exists('netAmount', $_POST)) {
    $netAmount = $_POST['netAmount'];
} else {
    $netAmount = $amount;
}

if (array_key_exists('badges', $_POST)) {
    try {
        $badges = json_decode($_POST['badges'], true, 512, JSON_THROW_ON_ERROR);
    }
    catch (Exception $e) {
        $msg = 'Caught exception on json_decode: ' . $e->getMessage() . PHP_EOL . 'JSON error: ' . json_last_error_msg() . PHP_EOL;
        $response['error'] = $msg;
        error_log($msg);
        ajaxSuccess($response);
        exit();
    }
    // now validate the badges just as in portalOrder.php
    if (count($badges) > 0) {
        $badgeRegIds = '';
        $badgeIndex = [];
        $count = 0;
        foreach ($badges as $key => $badge) {
            $regId = $badge['regId'];
            if (!is_numeric($regId)) {
                $msg = 'Invalid data received for the memberships for this payment. Seek assistance.';
                $response['error'] = $msg;
                error_log($msg);
                ajaxSuccess($response);
                exit();
            }
            $badgeIndex[$regId] = $count++;
            $badgeRegIds .= ($regId + 0) . ','; // make it a number, not a string, to avoid any SQL injection
        }
        $badgeRegIds = substr($badgeRegIds, 0, -1); // strip off the trailing comma
        $dbRegQ = <<<EOS
SELECT *
FROM reg
WHERE id in ($badgeRegIds);
EOS;
        $badgeRegR = dbQuery($dbRegQ);
        if ($badgeRegR === false) {
            ajaxSuccess(array ('status' => 'error', 'message' => 'Database error in validating registrations, get assistance.'));
            exit();
        }
        $valid = true;
        while ($badgeL = $badgeRegR->fetch_assoc()) {
            $reg = $badges[$badgeIndex[$badgeL['id']]]; // get the passed reg record
            if ($reg['paid'] === null)
                $reg['paid'] = 0;
            if ($badgeL['paid'] === null)
                $badgeL['paid'] = 0;
            // compare the fields
            if ($reg['memId'] != $badgeL['memId'] || $reg['conid'] != $badgeL['conid'] ||
                $reg['price'] != $badgeL['price'] || $reg['paid'] != $badgeL['paid'])
                $valid = false;
        }
        $badgeRegR->free();
        if (!$valid) {
            ajaxSuccess(array ('status' => 'error', 'message' => 'Memberships passed are not valid, get assistance.'));
            exit();
        }
    }
} else {
    $badges = [];
}

// and the coupon values
if (array_key_exists('couponCode', $_POST)) {
    $couponCode = $_POST['couponCode'];
} else {
    $couponCode = null;
}

if (array_key_exists('couponSerial', $_POST)) {
    $couponSerial = $_POST['couponSerial'];
} else {
    $couponSerial = null;
}

if (array_key_exists('planRecast', $_POST)) {
    $planRecast = $_POST['planRecast'];
} else {
    $planRecast = 0;
}

// all the records are in the database, so lets charge the credit card...
$transId = getSessionVar('transId');
if ($transId == null) {
    $transId = getNewTransaction($conid, $loginType == 'p' ? $loginId : null, $loginType == 'n' ? $loginId : null);
}

// get this person
$info = getPersonInfo($conid);

// compute the results array here
$coupon = null;
$counts = null;
$rows_upd = 0;
$newPlanId = null;
$buyer['email'] = $info['email_addr'];
$buyer['phone'] = $info['phone'];
$buyer['country'] = $info['country'];
$phone = $info['phone'];

$referenceId = $transId . '-' . 'pay-' . time();

$currency = cc_getCurrency();
$currencyMultiplier = get_currencyMultiplier($currency);
$ccType = getConfValue('cc', 'type', '');

$order = cc_fetchOrder($source, $orderId, true);
$amount = round($amount, 2);
if ($order != null) {
    if ($amount != $order['totalAmountDue']) {
        error_log('bad total: post=' . $amount . ', order=' . $order['totalAmountDue']);
        ajaxSuccess(array ('status' => 'error', 'error' => 'Unable to process, bad total sent to Server'));
        exit();
    }

    // test uses no multiplication, stripe uses multiplication, square??, check for both ways
    if (round($taxAmount * $currencyMultiplier) != $order['taxAmount'] && $taxAmount != $order['taxAmount']) {
        error_log('bad tax: post=' . $taxAmount . ', order=' . $order['taxAmount']);
        ajaxSuccess(array ('status' => 'error', 'error' => 'Unable to process, bad tax sent to Server'));
        exit();
    }

    $customerId = $order['customerId'];
} else
    $customerId = $condata['id'] . "-$loginType-$loginId";

if ($amount > 0) {
    $results = array (
        'source' => $source,
        'nonce' => $nonce,
        'totalAmt' => $amount,
        'orderId' => $orderId,
        'customerId' => $customerId,
        'locationId' => $ccLocation,
        'referenceId' => $referenceId,
        'transid' => $transId,
        'preTaxAmt' => $preTaxAmount,
        'netAmount' => $netAmount,
        'taxAmt' => $taxAmount,
        'total' => $amount,
        'newPlan' => $newplan,
        'planPayment' => $planPayment,
        'finalPayment' => $finalPayment,
        'price' => null,
        'badges' => null,
        'change' => 0,
        'externalType' => '',
        'desc' => 'Online CC Pmt',
    );

// call the credit card processor to make the payment

    if ($action == 'portalPayment')
        $rtn = cc_payOrder($results, $buyer, true);
    else
        $rtn = cc_payComplete($results, $_POST['paymentIntent'], true);

//log payment
    labeled_logWrite("portalPayment-return from cc_payOrder", array ('con' => $condata['name'], 'trans' => $transId, 'ccrtn' => $rtn));

    $approved_amt = $rtn['amount'];
    $type = $rtn['paymentType'];
    $preTaxAmt = $rtn['preTaxAmt'];
    $taxAmt = $rtn['taxAmt'];
    $paymentId = $rtn['paymentId'];
    $receiptUrl = $rtn['url'];
    $receiptNumber = $rtn['rid'];
    $paymentType = $rtn['paymentType'];
    $auth = $rtn['auth'];
    $payment = $rtn['payment'];
    $last4 = $rtn['last4'];
    $txTime = $rtn['txTime'];
    $status = $rtn['status'];
    $transId = $rtn['transId'];
    $category = $rtn['category'];
    $description = substr($rtn['description'], 0, 64);
    $source = $rtn['source'];
    $nonce = $rtn['nonce'];
    if ($nonce == 'EXTERNAL')
        $nonceCode = $results['externalType'];
    else
        $nonceCode = $nonce;


    // need to build the regular tax structure of a non plan payment if its a square new plan
    if ($ccType == 'square' && $newplan == 1) {
        // first look over the order items and rebuild the tax items from it
        $phpOrder = json_decode(json_encode($order['order']), true);
        $taxes = [];
        $taxAmt = 0;
        foreach ($phpOrder['line_items'] as $item) {
            if (str_contains($item['uid'], '-tax')) {
                $taxid = substr(strrchr($item['uid'], '-'), 1);
                $itemTaxAmt = round($item['base_price_money']['amount'] / 100, 2);
                if (array_key_exists($taxid, $taxes))
                    $taxes[$taxid] = round($taxes[$taxid] + $itemTaxAmt, 2);
                else
                    $taxes[$taxid] = $itemTaxAmt;

                $taxAmt += $itemTaxAmt;
            }
        }
        $order['taxes'] = $taxes;
        $taxAmt = round($taxAmt, 2);
    }

// now the main payment
    if ($taxAmt > 0)
        $taxes = $order['taxes'];
    else
        $taxes = [];

    [$taxFields, $taxSql, $taxStr, $taxValues] = buildTaxInsert($taxes);
    if ($taxFields != '')
        $taxFields = ", $taxFields";
    if ($taxSql != '')
        $taxSql = ", $taxSql";

    $txnQ = <<<EOS
INSERT INTO payments(transid, type,category, description, source, pretax, tax, amount, netAmount, time, cc_approval_code, cashier, 
    cc, nonce, cc_txn_id, txn_time, receipt_url, receipt_id, userPerid, status, ccPaymentId $taxFields)
VALUES (?,?,'reg',?,'portal',?,?,?,?,now(),?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ? $taxSql);
EOS;
    $typestr = 'issddddsissssssiss' . $taxStr;
    $cashier = $loginType == 'p' ? $loginId : null;
    $paramarray = array ($transId, $paymentType, $description, $preTaxAmt, $taxAmt, $approved_amt, $netAmount, $auth, $cashier,
        $last4, $nonceCode, $paymentId, $txTime, $receiptUrl, $receiptNumber, $loginId, $status, $paymentId);
    $txnid = dbSafeInsert($txnQ, $typestr, array_merge($paramarray, $taxValues));
    $approved_amt = $rtn['amount'];
} else {
    $approved_amt = 0;
    $taxes = [];
}

if ($webCouponDiscount > 0) {
    // Insert the payment record for the coupon
    $ipQ = <<<EOS
INSERT INTO payments(transid, type, category, description, source, pretax, tax, amount, netAmount, time, status) 
VALUES (?, 'coupon', 'reg', ?, 'online', ?, 0, ?, ?, now(), 'APPLIED');
EOS;
    $couponDesc = $coupon['id'] . ':' . $coupon['code'] . ' - ' . $coupon['name'];
        $cpmtID = dbSafeInsert($ipQ, 'isdDd', array($transId, $couponDesc, $webCouponDiscount, $webCouponDiscount, $webCouponDiscount));
    $coupon['totalDiscount'] = $webCouponDiscount;
}

if ($loginType == 'p') {
    $pfield = 'perid';
} else {
    $pfield = 'newperid';
}

if ($newplan == 1) {
    // record the new plan
    $iQ = <<<EOS
    INSERT INTO payorPlans (planId, conid, $pfield, initialAmt, nonPlanAmt, downPayment, minPayment, finalPayment,
                            openingBalance, numPayments, daysBetween, payByDate, payType, reminders, 
                            createTransaction, balanceDue, orderid, updateBy)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);
    
    EOS;
    $typestr = 'iiiddddddiisssidsi';
    $planData = $planRec['plan'];
    $valArray = array($planData['id'], $conid, $loginId, $planRec['totalAmountDue'], $planRec['nonPlanAmt'], $planRec['downPayment'], $planRec['paymentAmt'],
        $planRec['finalPaymentAmt'],
        $planRec['planAmt'], $planRec['numPayments'], $planRec['daysBetween'], $planData['payByDate'], $planData['payType'], $planData['reminders'],
        $transId, $planRec['balanceDue'], $orderId, $loginId);
    $newPlanId = dbSafeInsert($iQ, $typestr, $valArray);
    if ($newPlanId == false || $newPlanId < 0) {
        labeled_logWrite('p/portalPayment-plan create error', array("plan msg"=>"create of plan failed", "plan data" => $valArray ));
    } else {
        labeled_logWrite('p/portalPayment-plan build', array("plan id" => $newPlanId, 'plan data' => $valArray));
    }
    $planRec['payorPlanId'] = $newPlanId;
} else if ($planPayment == 1) {
    // update the existing plan for the payment
    $allocateAmt = $amount;
    $uQ = <<<EOS
UPDATE payorPlans SET balanceDue = balanceDue - ?, updateBy = ?
WHERE id = ? AND $pfield = ?;
EOS;
    $typestr = 'diii';
    $valArray = array($amount, $loginId, $existingPlan['id'], $loginId);
    $planUpd = dbSafeCmd($uQ, $typestr, $valArray);
    if ($planUpd > 0) {
        $existingPlan['balanceDue'] = $existingPlan['balanceDue'] - $amount;
    }
    dbSafeCmd("UPDATE payorPlans SET status = 'paid' WHERE $pfield = ? AND balanceDue = 0 AND status = 'active';", 'i', array($loginId));

    // insert payment record
    $nR = dbSafeQuery("SELECT MAX(paymentNbr) FROM payorPlanPayments WHERE payorPlanId = ?;", 'i', array($existingPlan['id']));
    if ($nR == false || $nR->num_rows != 1) {
        $paymentNbr = 1;
    } else {
        $paymentNbr = $nR->fetch_row()[0] + 1;
    }
    $dueDate =  date_format(date_add(date_create($existingPlan['createDate']), date_interval_create_from_date_string(($paymentNbr * $existingPlan['daysBetween']) - 1 . ' days')),
        'Y-m-d');

    $iQ = <<<EOS
INSERT INTO payorPlanPayments(payorPlanId, paymentNbr, dueDate, payDate, planPaymentAmount, amount, paymentId, transactionId)
VALUES (?, ?, ?, NOW(), ?, ?, ?, ?);
EOS;
    $typestr = 'iisddii';
    $valArray = array($existingPlan['id'], $paymentNbr, $dueDate, $existingPlan['minPayment'], $amount, $txnid, $transId);
    $paymntkey = dbSafeInsert($iQ, $typestr, $valArray);

    // now allocate the payment on an existing plan to the items in the plan
    // $amount needs to be allocated across each item based on it's unpaid balances

    $bQ = <<<EOS
SELECT r.*, r.id as regid, m.conid AS mConid, m.memCategory, m.memType, m.memAge, m.label, m.price AS mPrice, m.startdate, m.enddate
FROM reg r
JOIN memListFull m ON (m.id = r.memId AND m.mdId = r.mldId)
WHERE planId = ? AND status = 'plan';
EOS;
    $bR = dbSafeQuery($bQ, 'i', array($existingPlan['id']));
    if ($bR === false || $bR->num_rows == 0) {
        error_log("Error: unable to find the plan reg records for existing plan " . $existingPlan['id']);
    } else {
        $regs = [];
        $balance = 0;
        while ($row = $bR->fetch_assoc()) {
            $row['inPlan'] = true;
            $balance += $row['price'] - ($row['paid'] + $row['couponDiscount']);
            $regs[] = $row;
        }
        $bR->free();

        if ($balance > 0) {
            $rows_upd += allocateBalance($allocateAmt, $regs, $conid, $existingPlan['id'], $transId, true, false);
        }
    }
}

$txnUpdate = 'UPDATE transaction SET ';
if (round($approved_amt,2) == round($amount,2)) {
    $txnUpdate .= 'complete_date=current_timestamp(), ';
}

$txnUpdate .= 'paid=?, couponDiscountCart = ?, coupon = ?, ccPaymentId = ?, paymentStatus = ?
WHERE id=?;';
if ($webCouponDiscount > 0)
    $couponId = $coupon['id'];
else
    $couponId = null;
$txnU = dbSafeCmd($txnUpdate, 'ddissi',
    array($approved_amt, $webCouponDiscount, $couponId, $rtn['paymentId'], $rtn['status'], $transId));

$upgradedCnt = 0;
if ($amount > 0 && $planPayment != 1) {
    $balance = $approved_amt + $webCouponDiscount;
    // first all the out of plan ones (note, still need both parts to get the inclusive and the exclusive taxes separated out
    $rows_upd += allocateBalance($balance, $badges, $conid, $newPlanId, $transId, false, true);
    $rows_upd += allocateBalance($balance, $badges, $conid, $newPlanId, $transId, false, false);

    // now all the in plan ones
    // figure out the percentage to apply to each
    $rows_upd += allocateBalance($balance, $badges, $conid, $newPlanId, $transId, true, true);
    $rows_upd += allocateBalance($balance, $badges, $conid, $newPlanId, $transId, true, false);
}
if ($amount > 0) {
    [$body, $bodyHtml] = getEmailBody($transId, $info, $coupon, $planPayment == 1 ? $existingPlan : $planRec, $rtn['amount'], $planPayment);

} else {
    [$body, $bodyHtml] = getNoChargeEmailBody($transId, $info);
}

if ($planRecast == 1) {
    // need to reset all plans, loop over badges and recast plans in badges and also the plan payment id for plan payments
    if ($planPayment == 1) {
        recomputePaymentPlan($existingPlan['id']);
    } else {
        $recomputedPlans = [];
        for ($i = 0; $i < count($badges); $i++) {
            $badge = $badges[$i];
            if (array_key_exists('planId', $badge) && $badge['planId'] > 0) {
                if ((!array_key_exists('b-' . $badge['planId'], $recomputedPlans)) || $recomputedPlans['b-' . $badge['planId']] != 1) {
                    $recomputedPlans['b-' . $badge['planId']] = 1;
                    recomputePaymentPlan($badge['planId']);
                }
            }
        }
    }
}

// now if worldcon, clear the wsfsNOM's for WSFS paid
$worldcon = getConfValue('portal', 'worldcon', 0) == 1;
if ($worldcon) {
    $wsfs = getConfValue('portal', 'wsfsCategory', 'wsfs');
    $wsfsNom = getConfValue('portal', 'wsfsnomCategory', 'wsfsNom');

    // faster to clear everything as would have to walk every perid/newperid in the transaction
    $wfQ = <<<EOS
UPDATE reg rn
JOIN memList mn ON rn.memId = mn.id
JOIN reg rw ON (rn.perid IS NOT NULL AND rn.perid = rw.perid) OR (rn.perid IS NULL AND rn.newperid = rw.newperid)
JOIN memList mw ON rw.memId = mw.id
SET rn.status = 'cancelled'
WHERE rn.status = 'paid' AND rw.status = 'paid' AND mn.memCategory = ? AND mw.memCategory = ?;
EOS;

    $canUpd = dbSafeCmd($wfQ, 'ss', array($wsfsNom, $wsfs));
}

$return_arr = send_email(getConfValue('con', 'regadminemail'),
    trim($info['email_addr']), /* cc */ getConfValue('con', 'regconfirmcc', null),
    /* subject */ $condata['label'] . ' Registration Portal Payment Receipt', $body, /* htmlbody */ $bodyHtml);

if (array_key_exists('error_code', $return_arr)) {
    $error_code = $return_arr['error_code'];
} else {
    $error_code = null;
}

if (array_key_exists('email_error', $return_arr)) {
    $error_msg = $return_arr['email_error'];
} else {
    $error_msg = null;
}

if (is_array($planRec) && array_key_exists('payorPlanId', $planRec))
    $payorPlan = $planRec['payorPlanId'];
else
    $payorPlan = null;

$response = array(
    'post' => $_POST,
    'get' => $_GET,
    'status' => $return_arr['status'],
    'url' => $rtn['url'],
    'data' => $error_msg,
    'email' => $return_arr,
    'trans' => $transId,
    'payorPlanId' => $payorPlan,
    'email_error' => $error_code,
    'rows_upd' => $rows_upd,
);

unsetSessionVar('transId');
unsetSessionVar('totalDue');
//labeled_error_log("portalPayment-response", $response);
ajaxSuccess($response);
return;

// now all the regs that are included in a transaction involving payment plan (new or existing)
// figure out the percentage to apply to each
function allocateBalance(&$balance, &$badges, $conid, $newPlanId, $transId, $planOnly, $taxOnly = false) {
    // now all the in plan ones
    // figure out the percentage to apply to each
    $totalOwed = 0;
    $count = 0;
    $rows_upd = 0;
    $upgradedCnt = 0;

    $mrQ = <<<EOS
SELECT mRI.*
FROM memRules mR
JOIN memRuleSteps mRI ON mR.name = mRI.name
WHERE mR.conid = ? AND mRI.conid = ? AND CONCAT(',', mR.memList, ',') like ?;
EOS;

    $upgradedUP = <<<EOS
UPDATE reg
SET status = 'upgraded'
WHERE conid = ? AND perid = ? AND memId = ? AND status = 'paid';
EOS;

    $upgradedUN = <<<EOS
UPDATE reg
SET status = 'upgraded'
WHERE conid = ? AND newperid = ? AND memId = ? AND status = 'paid';
EOS;

    $regU = <<<EOS
UPDATE reg 
SET paid=IFNULL(paid, 0) + ?, couponDiscount = ?, complete_trans = ?, status = ?, planId = ? 
WHERE id=?;
EOS;

    $regPerid = <<<EOS
UPDATE reg r
JOIN newperson n ON n.id = r.newperid
SET r.perid = n.perid
WHERE n.perid = ? AND r.perid IS NULL;
EOS;

    // compute total owed and if needed update perid in reg
    foreach ($badges as $badge) {
        // only count those in or out of the plan based on $planOnly
        if (array_key_exists('inPlan', $badge) && $badge['inPlan'] == ($planOnly ? true : false)) {
            $count++;
            // for taxonly: count only the tax portion, else everything
            if ($taxOnly) {
                $totalOwed += $badge['totalTax'];
            } else {
                // tax was already paid in total tax part, and paid was set to the remainder of the tax after inclusive tax
                $totalOwed += round($badge['price'] - ($badge['paid'] + $badge['couponDiscount']), 2);
            }
        }
        if (array_key_exists('newperid', $badge) && $badge['newperid'] != null) {
            if (!array_key_exists('perid', $badge) || $badge['perid'] == null) {
                dbSafeCmd($regPerid, 'i', array($badge['newperid']));
            }
        }
    }
    $totalOwed = round($totalOwed, 2);
    if ($totalOwed > 0) {
        if ($taxOnly) {
            $ratio = 1;
        } else {
            $ratio = $balance / $totalOwed;
        }
    }
    else {
        $ratio = 1;
    }
    if ($ratio > 0.990)
        $ratio = 1; // deal with rounding errors
    $applied = 0;
    $planId = null;
    if ($planOnly == true) {
        if ($newPlanId != null) {
            $planId = $newPlanId;
        } else if (count($badges) > 0 && array_key_exists('planId', $badges[0])) {
            $planId = $badges[0]['planId'];
        }
    }
    for ($idx = 0; $idx < count($badges); $idx++) {
        $badge = $badges[$idx];
        if (array_key_exists('inPlan', $badge) && $badge['inPlan'] == ($planOnly ? true : false)) {
            $applied++;
            if ($taxOnly) {
                $due = $badge['totalTax'];
                // for tax only, paid decrement = only the inclusice tax portion (price - net price)
                $paidDecr = round($badge['price'] - $badge['netPrice'], 2);
            } else {
                // tax was already paid in total tax part, and paid was set to the remainder of the tax after inclusive tax
                $due = round($badge['price'] - ($badge['paid'] + $badge['couponDiscount']), 2);
            }

            if ($applied == $count) // last row, give it all of the balance
                $paid_amt = ($due < ($balance + 0.01)) ? $due : $balance; //deal with rounding error
            else
                $paid_amt = ($ratio == 1) ? $due : round($ratio * $due, 2);
            if ($paid_amt > ($due - 0.01)) // deal with rounding error
                $paid_amt = $due; // just in case

            // only update those that were actually modified
            if ($badge['memCategory'] == 'upgrade' && $paid_amt <= $balance) {
                // ok this upgrade is now paid for, mark the old one upgraded
                // upgrades require a role to allow them to be bought based on the prior membership being in the cart, get the rule for this membership

                $mrR = dbSafeQuery($mrQ, 'iis', array ($conid, $conid, '%,' . $badge['memId'] . ',%'));
                if ($mrR !== false) {
                    if ($mrR->num_rows > 0) {
                        while ($rule = $mrR->fetch_assoc()) {
                            if ($rule['memList'] != null && $rule['memList'] != '') {
                                $memIds = explode(',', $rule['memList']);
                                foreach ($memIds as $memId) {
                                    $argPerid = null;
                                    $argNewPerid = null;
                                    if (array_key_exists('perid', $badge)) {
                                        $argPerid = $badge['perid'];
                                    }
                                    if (array_key_exists('newperid', $badge)) {
                                        $argNewPerid = $badge['newperid'];
                                    }
                                    if ($argPerid != null) {
                                        $upgradedCnt += dbSafeCmd($upgradedUP, 'iii', array ($conid, $argPerid, $memId));
                                    } else if ($argNewPerid != null) {
                                        $upgradedCnt += dbSafeCmd($upgradedUN, 'iii', array ($conid, $argNewPerid, $memId));
                                    }
                                }
                            }
                        }
                    }
                    $mrR->free();
                }
            }
            $balance -= $paid_amt;

            $left = round($due - $paid_amt, 2);
            $regStatus = ($left < 0.01) ? 'paid' : ($planOnly ? 'plan' : 'unpaid');

            if (array_key_exists('regid', $badge)) {
                $regid = $badge['regid'];
            } else if (array_key_exists('regId', $badge)) {
                $regid = $badge['regId'];
            } else {
                $regid = 'tbd';
            }
            $rows_upd += dbSafeCmd($regU, 'ddisii', array (
                $taxOnly ? $paidDecr : $paid_amt,
                $badge['couponDiscount'],
                ($left < 0.01) ? $transId : null,
                $regStatus,
                $planId,
                $regid
            ));
            $badges[$idx]['paid'] += $taxOnly ? $paidDecr : $paid_amt;
            $badges[$idx]['status'] = $regStatus;
            $badges[$idx]['balance_due'] = $left < 0.01 ? 0 : $left;
            $badges[$idx]['modified'] = true;
        }
    }
    return $rows_upd;
}
