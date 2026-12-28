<?php
// items related to configuring and computing sales tax

global $taxRates;
$taxRates = null;
function getTaxRates() : array {
    global $taxRates;

    if ($taxRates !== null)
        return $taxRates;

    $conid = getConfValue('con', 'id');
// get tax rates
    $taxRates = array();
    $QQ = <<<EOS
SELECT taxField, rate, taxType, label, glNum
FROM taxList
WHERE active = 'Y' AND conid = ?
ORDER BY taxField;
EOS;
    $QR = dbSafeQuery($QQ, 'i', array($conid));
    while ($row = $QR->fetch_assoc()) {
        $row['taxItems'] = array();
        $taxRates[$row['taxField']] = $row;
    }
    $QR->free();

    // NOTE: the code to use the config variables is obsolete, the editing of the sales tax configuration will import it if the tax table is empty.
    if (count($taxRates) > 0) {
        // get the tax items for each tax rate
        $QQ = <<<EOS
SELECT l.taxField, t.item, IFNULL(i.taxable, t.defaultValue) AS taxable
FROM taxList l
JOIN taxable t
LEFT OUTER JOIN taxItems i ON i.taxfield = l.taxfield AND i.conid = l.conid AND i.item = t.item AND i.conid = ?
WHERE l.active = 'Y' AND l.conid = ?
ORDER BY l.taxField, i.sortOrder;
EOS;
        $QR = dbSafeQuery($QQ, 'ii', array($conid, $conid));
        while ($row = $QR->fetch_assoc()) {
            $taxField = $row['taxField'];
            $taxRates[$taxField]['taxItems'][$row['item']] = $row;
        }
        $QR->free();
    }

    return $taxRates;
}

// are there non zero rates in taxList?
function hasTaxRates() : bool {
    global $taxRates;

    getTaxRates();

    foreach ($taxRates as $tax) {
        if ($tax['rate'] > 0) {
            foreach ($tax['taxItems'] as $taxItem) {
                // check if anything is taxable using this rate
                if ($taxItem['taxable'] == 'Y') {
                    return true;
                }
            }
        }
    }
    return false;
}

// build payment and transaction update tax sections, unused fields default to null
function buildTaxUpdate($taxes) : array {
    global $taxRates;

    getTaxRates();

    $taxFields = array('tax1','tax2','tax3','tax4','tax5');
    $valStr = 'ddddd';
    $sqlStr = [];
    $values = [];
    foreach ($taxFields as $taxField) {
        $sqlStr[] = "$taxField = ?";
        if (array_key_exists($taxField, $taxRates) && array_key_exists($taxField, $taxes)) {
            if (is_array($taxes[$taxField]))
                $values[] = $taxes[$taxField]['tax'];
            else
                $values[] = $taxes[$taxField];
        } else {
            $values[] = null;
        }
    }
    return array(implode(',', $sqlStr), $valStr, $values);
}

// build square tax arrays
// item applied tax
function buildSquareAppliedTaxArray($taxitem = '', $lineid = 0) : array {
    global $taxRates;

    getTaxRates();

    $taxArray = array();
    $prefix = $taxitem;
    if ($prefix != '')
        $prefix .= '-';

    foreach ($taxRates as $tax) {
        if ($tax['rate'] > 0 && array_key_exists($taxitem, $tax['taxItems']) && $tax['taxItems'][$taxitem]['taxable'] == 'Y') {
            $taxArray[] = new Square\Types\OrderLineItemAppliedTax([
                'uid' => $prefix . $tax['taxField'] . '-' . ($lineid + 1),
                'taxUid' => $tax['taxField'],
            ]);
        }
    }

    return $taxArray;
}

// produce the tax array for stripe and test
function buildCCAppliedTaxArray($taxitem = '') : array {
    global $taxRates;

    getTaxRates();

    $taxArray = array();
    foreach ($taxRates as $tax) {
        if ($tax['rate'] > 0 && array_key_exists($taxitem, $tax['taxItems']) && $tax['taxItems'][$taxitem]['taxable'] == 'Y') {
            $taxArray[] = [
                'percentage' => $tax['rate'],
                'taxUid' => $tax['taxField'],
                'taxName' => $tax['label'],
                'taxGL' => $tax['glNum'],
            ];
        }
    }

    return $taxArray;
}

function buildSquareOrderTaxArray() : array {
    global $taxRates;

    getTaxRates();

    $taxArray = array();

    foreach ($taxRates as $tax) {
        if ($tax['rate'] > 0) {
            $taxArray[] = new Square\Types\OrderLineItemTax([
                'uid' => $tax['taxField'],
                'name' => $tax['label'],
                'type' => Square\Types\OrderLineItemTaxType::Additive->value,
                'percentage' => $tax['rate'],
                'scope' => Square\Types\OrderLineItemTaxScope::LineItem->value,
            ]);
        }
    }

    return $taxArray;
}

function buildCCOrderTaxArray() : array {
    global $taxRates;

    getTaxRates();

    $taxArray = array();

    foreach ($taxRates as $tax) {
        if ($tax['rate'] > 0) {

            $taxArray[] = [
                'uid' => $tax['taxField'],
                'name' => $tax['label'],
                'percentage' => $tax['rate'],
                'glNum' => $tax['glNum'],
            ];
        }
    }

    return $taxArray;
}

// build payment and transaction insert sections
function buildTaxInsert($taxes) : array {
    global $taxRates;

    getTaxRates();

    $taxFields = array('tax1','tax2','tax3','tax4','tax5');
    $valStr = 'ddddd';
    $sqlStr = [];
    $values = [];
    foreach ($taxFields as $taxField) {
        $sqlStr[] = "?";
        if (array_key_exists($taxField, $taxRates) && array_key_exists($taxField, $taxes)) {
            $taxItem = $taxes[$taxField];
            if (is_array($taxItem)) {
                $values[] = $taxItem['tax'];
            } else {
                $values[] = $taxItem;
            }
        } else {
            $values[] = null;
        }
    }
    return array(implode(',', $taxFields), implode(',', $sqlStr), $valStr, $values);
}

function getTaxConfig() : array {
    $conid = getConfValue('con', 'id');
    // get tax rate configuration info

    $taxConfig = array();
    $QQ = <<<EOS
SELECT *
FROM taxList
WHERE conid = ?
ORDER BY taxField;
EOS;
    $QR = dbSafeQuery($QQ, 'i', array($conid));
    while ($row = $QR->fetch_assoc()) {
        $row['taxItems'] = [];
        $row['taxItemsDisplay'] = '';
        $taxField = $row['taxField'];
        $taxConfig[$taxField] = $row;
    }
    $QR->free();

    // now add tax items to taxConfig
    $QQ = <<<EOS
SELECT *
FROM taxItems
WHERE conid = ?
ORDER BY sortOrder;
EOS;
    $QR = dbSafeQuery($QQ, 'i', array($conid));
    while ($row = $QR->fetch_assoc()) {
        $taxField = $row['taxField'];
        $taxConfig[$taxField]['taxItems'][] = $row;
        if (array_key_exists('taxItemsDisplay', $taxConfig[$taxField])) {
            $taxConfig[$taxField]['taxItemsDisplay'] .= ",\n" . $row['item'] . '=' . $row['taxable'];
        } else {
            $taxConfig[$taxField]['taxItemsDisplay'] = '  ' . $row['item'] . '=' . $row['taxable'];
        }
    }
    $QR->free();

    // strip the leading comma from each taxItemsDisplay while copying over the array
    $taxConfigArray = array();
    foreach ($taxConfig as $tax) {
        if ($tax['taxItemsDisplay'] != '')
            $tax['taxItemsDisplay'] = substr($tax['taxItemsDisplay'], 2);
        $taxConfigArray[] = $tax;
    }

    $QQ = <<<EOS
SELECT item, label, hint, defaultValue
FROM taxable
ORDER BY sortOrder;
EOS;
    $QR = dbQuery($QQ);
    $taxable = array();
    while ($row = $QR->fetch_assoc()) {
        $taxable[] = $row;
    }
    $QR->free();

    return array($taxConfigArray, $taxable);
}

function computeTax($item) : array {
    // item has taxable Y/N and taxes for each tax rage
    // note: used by cc_test and cc_stripe, cc_square has the build order api call compute the taxes
    $taxes = array();
    $taxes['totalTax'] = 0;
    $taxes['totalTax_base'] = $item['basePriceMoney'];
    foreach ($item['taxes'] as $tax) {
        $taxField  = $tax['taxUid'];
        $amt = round($item['basePriceMoney'] * $tax['percentage'] / 100.0);
        $taxes[$taxField] = $amt;
        $taxes[$taxField . '_base'] = $item['basePriceMoney'];
        $taxes['totalTax'] += $amt;
    }

    return $taxes;
}

// compute the net amount of the line item, based on removing inclusive taxes
function taxInclusiveAdjust($type, $amount) : float {
    global $taxRates;

    getTaxRates();
    $inclusiveRates = 0;

    // first get the overall inclusive item, based on the sum of all the inclusive tax rates
    foreach ($taxRates as $tax) {
        if ($tax['taxType'] == 'E' || $tax['rate'] == 0)
            continue;   // no net amount to reduce
        if ($tax['taxItems'][$type]['taxable'] == 'N')
            continue;   // tax does not apply to this item, no amount to reduce
        $inclusiveRates += $tax['rate'];
    }

    // now compute the first pass at the net price
    $reduction = round($amount - ($amount / (1 + ($inclusiveRates/100))), 2);
    $netAmount = round($amount - $reduction, 2);
    /*
     * Alternate code to reduct the net amount to hold all the taxes
     *
    // now return to compute each item
    foreach ($taxRates as $tax) {
        if ($tax['taxType'] == 'E' || $tax['rate'] == 0)
            continue;   // no net amount to reduce
        if ($tax['taxItems'][$type]['taxable'] == 'N')
            continue;   // tax does not apply to this item, no amount to reduce

        $tax += round($amount * $tax['rate'] / 100, 2);
    }
    $offset = round($netAmount + $tax, 2) - $amount;
    if ($offset > 0)
        $netAmount = round($netAmount - $offset, 2);
     *
     * end the alternate code
     */
    return $netAmount;
}

function computeTotalTax(&$items, &$items2, $prices, &$orderValue, $currencyMultiplier) : array {
    $taxableAmounts = array();
    $taxes = array();
    $rates = array();
    $maxItem = array('netPrice' => null);
    $maxes = array('netPrice' => 0);
    $totalPrice = 0;
    $totalNetPrice = 0;
    $totalTax = 0;
    // compute the total of each line item taxes as computed by computeTax
    for ($index = 0; $index < count($items); $index++) {
        $item = $items[$index];
        $price = $prices[$index];
        $totalPrice += $price;
        $totalNetPrice += $item['basePriceMoney'];
        // compute the largest item to fudge the netPrice if needed
        if ($item['basePriceMoney'] > $maxes['netPrice']) {
            $maxItem['netPrice'] = $item;
            $maxItem['index'] = $index;
            $maxes['netPrice'] = $item['basePriceMoney'];
        }
        foreach ($item['taxes'] as $tax) {
            $taxField  = $tax['taxUid'];
            if (array_key_exists($taxField, $taxableAmounts)) {
                $taxableAmounts[$taxField] += $item['basePriceMoney'];
                $taxes[$taxField]['tax'] += $item['taxAmounts'][$taxField];
                if ($item['basePriceMoney'] > $maxes[$taxField]) {
                    $maxItem[$taxField] = $item;
                    $maxes[$taxField] = $item['basePriceMoney'];
                }
            } else {
                $taxableAmounts[$taxField] = $item['basePriceMoney'];
                $taxes[$taxField]['tax'] = $item['taxAmounts'][$taxField];
                $taxes[$taxField]['name'] = $tax['taxName'];
                $rates[$taxField] = $tax['percentage'];
                $maxItem[$taxField] = $item;
                $maxes[$taxField] = $item['basePriceMoney'];
            }
        }
    }

    // now recompute the total tax and fudge the largest item in the list
    foreach ($taxes as $taxField => $tax) {
        $totalTax = round($taxableAmounts[$taxField] *  $rates[$taxField] / 100.0);
        if ($totalTax != $tax['tax']) { // fudge largest item in the list so the decimal part adds up
            $item = $maxItem[$taxField];
            $item['taxAmounts'][$taxField] = round($item['taxAmounts'][$taxField] + $totalTax - $tax['tax'], 2);
        }
    }

    // now fudge the netPrice of the maxItem
    if (round($totalTax + $totalNetPrice, 2) != round($totalPrice, 2)) {
        $offset = $totalPrice - ($totalTax + $totalNetPrice);
        if (array_key_exists('basePriceMoney',   $items[$maxItem['index']]))
            $items[$maxItem['index']]['basePriceMoney'] = round($maxes['netPrice'] + $offset);
        if (array_key_exists('unit_cost',   $items[$maxItem['index']])) {
            $items[$maxItem['index']]['unit_cost'] = round($maxes['netPrice'] + $offset);
            if ($items2 != null && is_array($items2))
                $items2[$maxItem['index']]['unit_cost'] = round($maxes['netPrice'] + $offset);
        }
        $orderValue = round($orderValue + ($offset / $currencyMultiplier), 2);
    }
    return $taxes;
}
