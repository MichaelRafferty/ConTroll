<?php
    require_once('../lib/base.php');
    require_once('../lib/getAccountData.php');
    require_once('../lib/portalEmails.php');
    require_once('../../lib/paymentPlans.php');
    require_once('../../lib/purchase.php');
    require_once('../../lib/coupon.php');
    require_once('../../lib/tax.php');
    require_once('../../lib/log.php');
    require_once('../../lib/cc__load_methods.php');

// use common global Ajax return functions
    global $returnAjaxErrors, $return500errors;
    $returnAjaxErrors = true;
    $return500errors = true;

    $response = array ('post' => $_POST, 'get' => $_GET);

    $condata = get_con();
    $conid = $condata['id'];
    load_cc_procs();
    logInit(getConfValue('log', 'reg'));

    $response['conid'] = $conid;

    if (!(array_key_exists('action', $_POST) && array_key_exists('plan', $_POST) &&
        array_key_exists('amount', $_POST))) {
        ajaxSuccess(array ('status' => 'error', 'message' => 'Parameter error - get assistance'));
        exit();
    }

    $action = $_POST['action'];
    if ($action != 'portalOrder') {
        ajaxSuccess(array ('status' => 'error', 'message' => 'Parameter error - get assistance'));
        exit();
    }

    if (!(isSessionVar('id') && isSessionVar('idType'))) {
        ajaxSuccess(array ('status' => 'error', 'message' => 'Not logged in.'));
        exit();
    }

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
    $ccType = $cc['type'];

    $loginId = getSessionVar('id');
    $loginType = getSessionVar('idType');

    $plan = $_POST['plan'];
    $newPlan = $_POST['newplan'];
    $planRec = $_POST['planRec'];
    if ($newPlan == 1) {
        $amount = $planRec['dueToday'];
        $total = $planRec['totalAmountDue'];
    } else
        $amount = $_POST['amount'];
    $existingPlan = $_POST['existingPlan'];
    $planPayment = $_POST['planPayment'];

// load the amount values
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

    if (array_key_exists('cancelOrder', $_POST)) {
        $cancelOrderId = $_POST['cancelOrder'];
    } else {
        $cancelOrderId = null;
    }

    if (array_key_exists('orderMemberships', $_POST)) {
        try {
            $orderMemberships = json_decode($_POST['orderMemberships'], true, 512, JSON_THROW_ON_ERROR);
        }
        catch (Exception $e) {
            $msg = 'Caught exception on json_decode: ' . $e->getMessage() . PHP_EOL . 'JSON error: ' . json_last_error_msg() . PHP_EOL;
            $response['error'] = $msg;
            error_log($msg);
            ajaxSuccess($response);
            exit();
        }
    } else {
        $orderMemberships = [];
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

    $deferredAmount = 0;

// is this just a plan payment? (no memberships?)
    if ($planPayment == 1) {
        $totalAmountDue = min($existingPlan['currentPayment'], $existingPlan['balanceDue']);
        $amount = $totalAmountDue;
        $totalDiscount = 0;
        $badges = [];
    } else {
// this is a payment on badges and it might have a plan creation in it as well
        // load the badge array to mark what is being paid for
        $totalDiscount = 0;
        $badges = [];
        foreach ($orderMemberships as $key => $mem) {
            if (!array_key_exists('payThis', $mem))
                continue;
            //if ($mem['payThis'] != 1)
            //    continue;
            $bn = $mem['badgename'];
            $bn = str_replace('<i>', '', $bn);
            $bn = str_replace('</i>', '', $bn);
            $bn = str_replace('<br/>', '', $bn);
            if (array_key_exists('first_name', $mem))
                $fname = $mem['first_name'];
            else
                $fname = $mem['fname'];

            if (array_key_exists('ageShortName', $mem))
                $ageshortname = $mem['ageShortName'];
            else
                $ageshortname = $mem['ageshortname'];


            $badges[] = array ('id' => $mem['create_trans'],
                'create_date' => $mem['create_date'],
                'regId' => $mem['regid'],
                'memId' => $mem['memId'],
                'conid' => $mem['conid'],
                'status' => $mem['status'],
                'price' => $mem['actPrice'],
                'paid' => $mem['actPaid'],
                'complete_trans' => $mem['complete_trans'],
                'couponDiscount' => $mem['actCouponDiscount'],
                'balDue' => $mem['actPrice'] - ($mem['actPaid'] + $mem['actCouponDiscount']),
                'perid' => $mem['regPerid'],
                'newperid' => $mem['regNewperid'],
                'sortTrans' => $mem['sortTrans'],
                'transDate' => $mem['transDate'],
                'label' => $mem['shortname'],
                'memAge' => $mem['memAge'],
                'age' => $mem['memAge'],
                'memType' => $mem['memType'],
                'memCategory' => $mem['memCategory'],
                'startdate' => $mem['startdate'],
                'enddate' => $mem['enddate'],
                'online' => $mem['online'],
                'managedBy' => $mem['managedBy'],
                'managedByNew' => $mem['managedByNew'],
                'badge_name' => $bn,
                'fullName' => $mem['fullName'],
                'memberId' => $mem['memberId'],
                'planId' => $mem['planId'],
                'email_addr' => $mem['email_addr'],
                'phone' => $mem['phone'],
                'inPlan' => false,
                'fname' => $fname,
                'shortname' => $mem['shortname'],
                'ageshortname' => $ageshortname,
                'taxable' => $mem['taxable'],
            );
        }

        if (count($badges) > 0) {
            $badgeRegIds = '';
            $badgeIndex = [];
            $count = 0;
            foreach ($badges as $key => $badge) {
                $regId = $badge['regId'];
                if (!is_numeric($regId)) {
                    $msg = "Invalid data received for the memberships for this order. Seek assistance.";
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
                if ($reg['memId'] != $badgeL['memId'] || $reg['conid'] != $badgeL['conid'] || $reg['status'] != $badgeL['status'] ||
                    $reg['price'] != $badgeL['price'] || $reg['paid'] != $badgeL['paid'])
                    $valid = false;
            }
            $badgeRegR->free();
            if (!$valid) {
                ajaxSuccess(array ('status' => 'error', 'message' => 'Memberships passed are not valid, get assistance.'));
                exit();
            }
        }

        if ($newPlan == 1) {
            $hasTax =   $hasTax = hasTaxRates();
            $badges = whatMembershipsInPlan($badges, $planRec);
            $deferredAmount = $planRec['balanceDue'];
        } else foreach ($badges as $keyPlanBadge => $badge) {
            $badges[$keyPlanBadge]['inPlan'] = false;
            $hasTax = false;
        }

        // ok, the Portal data is now loaded, now deal with re-pricing things, based on the real tables
        $data = loadPurchaseData($conid, $couponCode, $couponSerial, $planPayment);
        $prices = $data['prices'];
        $memId = $data['memId'];
        $counts = $data['counts'];
        $discounts = $data['discounts'];
        $primary = $data['primary'];
        $map = $data['map'];
        $coupon = $data['coupon'];
        $memCategories = $data['memCategories'];
        $mtypes = $data['mtypes'];


        //// $rules = $data['rules'];
        //// TODO: load and apply rules checks here to $badges
        $data = computePurchaseTotals($coupon, $badges, $primary, $counts, $prices, $map, $discounts, $mtypes, $memCategories, $hasTax);

        $maxMbrDiscounts = $data['origMaxMbrDiscounts'];
        $apply_discount = $data['applyDiscount'];
        $preDiscount = $data['preDiscount'];
        $total = $data['total'];
        $paid = $data['paid'];
        $preTax = $data['pretax'];
        $totalDiscount = $data['totalDiscount'];
        if ($newPlan == 1) {
            $checkAmount = round($preTax + $planRec['taxAmt'] - ($paid + $deferredAmount), 2);
        } else {
            $checkAmount = round($total - ($paid + $deferredAmount), 2);
        }

        if ($amount != $checkAmount) {
            error_log('bad total: post=' . $amount . ', calc=' . $checkAmount);
            ajaxSuccess(array ('status' => 'error', 'message' => 'Unable to process, bad total sent to Server'));
            exit();
        }

        if ($coupon != null) {
            if ($webCouponDiscount != $totalDiscount) {
                error_log('bad coupon discount: post=' . $webCouponDiscount . ', calc=' . $totalDiscount);
                ajaxSuccess(array ('status' => 'error', 'message' => 'Unable to process, bad coupon data sent to Server'));
                exit();
            }
        }
    }


// now recompute the records in the badgeResults array

    $results = array (
        'custid' => "$loginType-$loginId",
        'source' => 'portal',
        'transid' => $transId,
        'counts' => $counts,
        'price' => $amount,
        'badges' => $badges,
        'total' => $amount,
        'coupon' => $coupon,
        'discount' => $totalDiscount,
        'newplan' => $newPlan,
        'planRec' => $planRec,
        'planPayment' => $planPayment,
        'existingPlan' => $existingPlan,
    );
    $response['amount'] = $amount;

//log requested badges
    labeled_logWrite('p/portalOrder-update transaction',
        array ('con' => $condata['name'], 'trans' => $transId, 'results' => $results, 'request' => $badges));
    $upT = <<<EOS
UPDATE transaction
SET price = ?, withTax = ?, couponDiscountCart = ?, tax = ?
WHERE id = ?;
EOS;
    $rows_upd += dbSafeCmd($upT, 'ddddi', array ($amount, $amount, $totalDiscount, 0, $transId));

// end compute, create the order if there is something to pay
    if ($amount > 0) {
        if ($cancelOrderId) // cancel the old order if it exists
            cc_cancelOrder($results['source'], $cancelOrderId, true, $ccLocation);

        $rtn = cc_buildOrder($results, true, $ccLocation);
        if ($rtn == null) {
            // note there is no reason cc_buildOrder will return null, it calls ajax returns directly and doesn't come back here on issues, but this is just in case
            labeled_logWrite('p/portalOrder-cc_bulldOrder returned null',
                array ('con' => $condata['name'], 'trans' => $transId, 'error' => 'Order unable to be created'));
            ajaxSuccess(array ('status' => 'error', 'message' => 'Order not built'));
            exit();
        }

        // update the transaction with the order id
        $taxes = $rtn['taxes'];
        [$taxSql, $taxStr, $taxValues] = buildTaxUpdate($taxes);
        $upT = <<<EOS
UPDATE transaction
SET price = ?, tax = ?, withTax = ?, couponDiscountCart = ?, orderId = ?, paymentStatus = 'ORDER', orderDate = now(), $taxSql
WHERE id = ?;
EOS;
        $preTax = $rtn['preTaxAmt'];
        $taxAmt = $rtn['taxAmt'];
        $withTax = $rtn['totalAmt'];
        $valArray = array ($preTax, $taxAmt, $withTax, 0, $rtn['orderId']);
        $typeStr = 'dddds' . $taxStr . 'i';
        $valArray = array_merge($valArray, $taxValues);
        $valArray[] = $transId;

        $numUpd = dbSafeCmd($upT, $typeStr, $valArray);

        // need to update all the regs with their total taxes
        $currency = cc_getCurrency();
        $currencyMultiplier = get_currencyMultiplier($currency);
        $uR = <<<EOS
UPDATE reg
SET totalTax = ?, netPrice = ?
WHERE id = ?;
EOS;
        for ($index = 0; $index < count($results['badges']); $index++) {
            $badge = $results['badges'][$index];
            $item = $rtn['items'][$index];
            // stripe vs square stuff
            $netPrice = $badge['price'];
            $totalTax = 0;
            if ($ccType == 'square') {
                if ($newPlan == 1) {
                    // due to the square issues with creating a tax defered item, need to find all the matching items and fix up total tax in the badge.
                    // need to loop over all rtn items and find the matching index of the taxes for the regid
                    $regId = $badge['regId'];
                    for ($i = 0; $i < count($rtn['items']); $i++) {
                        $item = $rtn['items'][$i];
                        if ($item['metadata']['regId'] == $regId) {
                            if (str_contains($item['uid'], '-tax')) {
                                $totalTax += round($item['base_price_money']['amount']/ $currencyMultiplier, 2);
                            } else {
                                $netPrice = round($item['base_price_money']['amount'] / $currencyMultiplier, 2);
                            }
                        }
                    }
                    $totalTax = round($totalTax, 2);
                } else {
                    if (array_key_exists('tax', $item))
                        $totalTax = round($item['tax']['total_tax_amount'] / $currencyMultiplier, 2);
                    else
                        $totalTax = 0;
                    $netPrice = round($item['base_price_money']['amount'] / $currencyMultiplier, 2);
                }
            } else if ($ccType == 'stripe') {
                if (array_key_exists('tax', $item))
                    $totalTax  = round($item['tax']['total_tax_amount']/ $currencyMultiplier, 2);
                else
                    $totalTax = 0;
                $netPrice = round($item['unit_cost'] / $currencyMultiplier, 2);
            } else {
               // ccType = test
                if (array_key_exists('taxAmounts', $item))
                    $totalTax = round($item['taxAmounts']['totalTax'] / $currencyMultiplier, 2);
                else
                    $totalTax = 0;
                $netPrice = round($item['basePriceMoney'] / $currencyMultiplier, 2);

            }
            $regId = $badge['regId'];
            $numUpd = dbSafeCmd($uR, 'ddi', array ($totalTax, $netPrice, $regId));
            // now add those fields to the returning array of badges
            $rtn['results']['badges'][$index]['totalTax'] = $totalTax;
            $rtn['results']['badges'][$index]['netPrice'] = $netPrice;
        }
    } else {
        $rtn = array ();
    }
    $response['rtn'] = $rtn;
//$tnx_record = $rtn['tnx'];
    $response['status'] = 'success';
    labeled_logWrite('c/portalOrder-return', array ('con' => $condata['name'], 'trans' => $transId, 'ccrtn' => $rtn));
    ajaxSuccess($response);
    return;
