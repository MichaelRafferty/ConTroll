<?php
require_once "../lib/base.php";
require_once "../../lib/paymentPlans.php";
require_once '../lib/sessionAuth.php';

// use common global Ajax return functions
global $returnAjaxErrors, $return500errors;
$returnAjaxErrors = true;
$return500errors = true;

$perm = 'reg_staff';
$response = array ('post' => $_POST, 'get' => $_GET, 'perm' => $perm);
$authToken = new authToken('script');
$response['tokenStatus'] = $authToken->checkToken();
if (!$authToken->isLoggedIn() || !$authToken->checkAuth($perm)) {
    $response['error'] = 'Authentication Failed';
    ajaxSuccess($response);
    exit();
}

$user_perid = $authToken->getPerid();
if (!$user_perid) {
    ajaxError('Invalid credentials passed');
    return;
}

if (!isset($_POST) || !isset($_POST['old']) || !isset($_POST['id'])|| !isset($_POST['new']) || !isset($_POST['action'])
    || $_POST['action'] != 'edit') {
    $response['error'] = "Invalid Parameters";
    ajaxSuccess($response);
    exit();
}

$finance = $authToken->checkAuth('finance');

$con = get_conf('con');
$conid = $con['id'];

$old = $_POST['old'];
$new = $_POST['new'];
$badgeId = $_POST['id'];
$note = $_POST['note'];
if ($note == null)
    $note = '';
else
    $note = trim($note);
$source = $_POST['source'];

$num_upd = 0;
$recast = false;
$changedMemId = $old['memId'] != $new['memId'];
$changedPrice = ((float) $old['price']) != ((float) $new['price']);
$changedDiscount =  ((float) $old['couponDiscount']) != ((float) $new['couponDiscount']);
$changedCoupon = ((int) $old['coupon']) != ((int) $new['coupon']);
if ($finance) {
    $changedStatus = $old['status'] != $new['status'];
    $changedPaid = ((float)$old['paid']) != ((float)$new['paid']);
    $changedNetPrice = ((float)$old['netPrice']) != ((float)$new['netPrice']);
    $changedTotalTax = ((float)$old['totalTax']) != ((float)$new['totalTax']);
} else {
    $new['paid'] = $old['paid'];
    $new['netPrice'] = $old['netPrice'];
    $new['totalTax'] = $old['totalTax'];
    $new['status'] = $old['status'];
    $changedPaid = false;
    $changedNetPrice = false;
    $changedTotalTax = false;
    $changedStatus = false;
}

$changes = $changedMemId || $changedPrice || $changedPaid || $changedDiscount || $changedCoupon ||
    $changedStatus || $changedNetPrice || $changedTotalTax;
if ((!$changes) && $note == '') {
    $response['warn'] = 'Nothing to change';
    ajaxSuccess($response);
    exit();

}

if ($changes) {
    $upQ = "UPDATE reg SET ";
    $typeStr = '';
    $valuearr = [];
    if ($changedMemId) {
        $upQ .= 'memId = ?, mldId = ?, ';
        $typeStr .= 'ii';
        $valuearr[] = (int)$new['memId'];
        $valuearr[] = (int)$new['mdId'];
        $recast = true;
    }

    if ($changedPrice) {
        $upQ .= 'price = ?, ';
        $typeStr .= 'd';
        $valuearr[] = (float)$new['price'];
        $recast = true;
    }

    if ($changedPaid) {
        $upQ .= 'paid = ?, ';
        $typeStr .= 'd';
        $valuearr[] = (float)$new['paid'];
        $recast = true;
    }

    if ($changedNetPrice) {
        $upQ .= 'netPrice = ?, ';
        $typeStr .= 'd';
        $valuearr[] = (float)$new['netPrice'];
        $recast = true;
    }

    if ($changedTotalTax) {
        $upQ .= 'totalTax = ?, ';
        $typeStr .= 'd';
        $valuearr[] = (float)$new['totalTax'];
        $recast = true;
    }

    if ($changedDiscount) {
        $upQ .= 'couponDiscount = ?, ';
        $typeStr .= 'd';
        $valuearr[] = (float)$new['couponDiscount'];
        $recast = true;
    }

    if ($changedCoupon) {
        $upQ .= 'coupon = ?, ';
        $typeStr .= 'i';
        $valuearr[] = (int)$new['coupon'];
    }

    $newSt = $new['status'];
    if ($newSt == 'paid' || $newSt == 'plan' || $newSt == 'unpaid') {
        if ($new['price'] <= ($new['paid'] + $new['couponDiscount']))
            $newStatus = 'paid';
        else if ($newSt != 'plan')
            $newStatus = 'unpaid';
        else
            $newStatus = 'plan';
    } else if ($changedStatus) {
        $newStatus = $new['status'];
    } else {
        $newStatus = $old['status'];
    }

    $upQ .= "status = ?, updatedBy = ? WHERE id = ?;";
    $typeStr .= 'sii';
    $valuearr[] = $newStatus;
    $valuearr[] = $user_perid;
    $valuearr[] = $old['badgeId'];

    $num_upd = dbSafeCmd($upQ, $typeStr, $valuearr);
}

// add the reg note
if ($note != '') {
    $insNoteSQL = <<<EOS
INSERT INTO regActions(logdate, source, userid, regid, action,notes)
values(now(),?,?,?,'notes', ?);
EOS;
    $note .= " by $user_perid";
    $noteid = dbSafeInsert($insNoteSQL, 'siis', array($source, $user_perid, $old['badgeId'], $note));
}

if ($recast && $old['status'] == 'plan') {
    $getPlanQ = <<<EOS
SELECT planId
FROM reg
WHERE id = ?;
EOS;
    $getPlanR = dbSafeQuery($getPlanQ, 'i', array($old['badgeId']));
    if ($getPlanR !== false) {
        if ($getPlanR->num_rows == 1) {
            $planId = $getPlanR->fetch_row()[0];
            recomputePaymentPlan($planId);
        }
        $getPlanR->free();
    }
}

if ($num_upd < 0) {
    $response['error'] = 'Error updating reg';
} else {
    $response['message'] = 'Reg successfully updated';
}
ajaxSuccess($response);
