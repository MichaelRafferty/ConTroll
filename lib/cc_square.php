<?php
//  cc_square.php - library of modules to add the square php payment API to onlinereg
// uses config variables:
// [cc]
// type=square - selects that reg is to use square for credit cards
// appid=[APPID] - appliction ID from the square developer portal, be it sandbox or production
// token=[TOKEN] - auth token from the square developer portal
// location=[LOCATION] - location id from the square developer portal
// does not currently use any other config sections for credit card other than [cc]

require_once("global.php");

// draw_cc_html - exposed function to draw the credit card HTML window
//      $postal_code = postal code to default for form, optional
//

function draw_cc_html($postal_code = "--", $type='all') : string {
    $sdk = getConfValue('cc', 'webpaysdk', 'https://web.squarecdn.com/v1/square.js');
    $appid = getConfValue('cc', 'appid');
    $location = getConfValue('cc', 'location', '');
    $postalCode = '';
    if ($postal_code != '--') {
        $postalCode = "'postalCode': '$postal_code',\n";
    }

    $html = '';
    if ($type != 'body') {
        $html .= <<<EOS
<script src="$sdk"></script>
<!-- Configure the Web Payments SDK and Card payment method -->
 <script type="text/javascript">
      ;
      var payments = null;
      var paySubmitButton = null;
      var paySubmitButtonPayPriorText = '';
      var squarePayments = null;
      var squareCard = null;
      
      const currencyFmtCC = new Intl.NumberFormat(config.locale, {
          style: 'currency',
          currency: config.currency,
      });
          
      async function startCCPay(amount = 0) {
          const appId = '$appid';
          const locationId = '$location';
          
          if (squareCard) {
              resetCCPay(null);
          }
          squarePayments = Square.payments(appId, locationId);
          squareCard = await squarePayments.card({
              $postalCode        
              "style": {
                  ".input-container": {
                      "borderColor": "blue",
                      "borderWidth": "2px",
                      "borderRadius": "12px",
                  },
                  "input": {
                      "color": "blue",
                      "fontSize": '24px',
                  },
                  "@media screen and (max-width: 600px)": {
                      "input": {
                          "fontSize": "24px",
                      }
                  }
              }
          });
          paySubmitButton = document.getElementById("card-button");
          if (paySubmitButton)
              paySubmitButton.removeAttribute("hidden");
          await squareCard.attach('#card-container');
          if (amount > 0) {
              paySubmitButton.textContent = "Pay " + currencyFmtCC.format(Number(amount / currencyMultiplier).toFixed(2));
          } else {
              paySubmitButton.textContent = "Purchase";
          }

          async function eventHandler(event) {
              event.preventDefault();
              
              const submitBtn =  document.getElementById("card-button");
              paySubmitButtonPayPriorText = submitBtn.textContent;
              submitBtn.disabled = true;
              submitBtn.textContent = 'Processing...';         

              try {
                  const result = await squareCard.tokenize();
                  if (result.status === 'OK') {
                      //console.log(`Payment token is ' + result.token);
                      makePurchase(result.token, "card-button");
                  } else {
                      submitBtn.textContent = paySubmitButtonPayPriorText;
                      submitBtn.disabled = false;
                  }
              } catch (e) {
                  console.error(e);
                  submitBtn.textContent = paySubmitButtonPayPriorText;
                  submitBtn.disabled = false;
              }
          };
          
          paySubmitButton.addEventListener('click', eventHandler);
          if (amount > 0) {
              paySubmitButton.textContent = "Pay " + currencyFmtCC.format(Number(amount / currencyMultiplier).toFixed(2));
          } else {
              paySubmitButton.textContent = "Purchase";
          }
          paySubmitButton.disabled = false;
    }
    
    function resetCCPay(div) {
          if (squareCard) {
              squareCard.detach('#card-container')
              squareCard.destroy();
          }
        
          squareCard = null;
          squarePayments = null;
          return;
      }
      
      function ccRestoreBtnTxt() {
          if (paySubmitButtonPayPriorText != '')
              paySubmitButton.textContent = paySubmitButtonPayPriorText;
      }
EOS;
    }
    if ($type == 'js') {
        $html .= <<<EOS
    
    function startCC(amount = 0) {
        if (!window.Square) {
            throw new Error('Square.js failed to load properly');
        }    
          
      startCCPay(amount);
      } 
            
EOS;
    }
    if ($type == 'all') {
        $html .= <<<EOS
      
      document.addEventListener('DOMContentLoaded', async function () {
         if (!window.Square) {
            throw new Error('Square.js failed to load properly');
          }    
          
          startCCPay(999999);
      });
EOS;
    }
    if ($type == 'all' || $type == 'js' || $type == 'portal' || $type == 'vendor' || $type == 'onlinereg') {
        $html .= "</script>\n";
    }

    if ($type != 'js') {
        $html .= <<<EOS
<form id="payment-form">
    <div class="container-fluid overflow-hidden" id="card-container"></div>
    <div class="mt-1 p-1" id="ccPayMessageDiv"></div>
</form>
EOS;
        }

    if ($type == 'portal' || $type == 'vendor' || $type == 'onlinereg') {
        $html .= <<<EOS
<div class="row">
    <div class="col-12">
        <button class="btn btn-primary btn-sm mt-2" type="button" id="card-button">Pay</button>
    </div>
</div>


EOS;
    }
    return $html;
};

use Square\Environments;
use Square\SquareClient;
use Square\Orders\Requests\UpdateOrderRequest;
use Square\Orders\Requests\PayOrderRequest;
use Square\Exceptions\SquareApiException;
use Square\Payments\Requests\CreatePaymentRequest;
use Square\Types\Currency;
use Square\Types\Money;
use Square\Types\CreateOrderRequest;
use Square\Types\Order;
use Square\Types\OrderSource;
use Square\Types\OrderServiceCharge;
use Square\Types\OrderLineItem;
use Square\Types\OrderLineItemItemType;
use Square\Types\OrderLineItemDiscount;
use Square\Types\OrderLineItemDiscountScope;
use Square\Types\OrderLineItemDiscountType;

function cc_getCurrency() : string {
    $cur = strtoupper(getConfValue('con', 'currency', 'USD'));
    $curT = Currency::from($cur);
    if ($curT) {
        $currency = $curT->value;
    } else {
        ajaxSuccess(array ('status' => 'error', 'data' => "Error: Currency $cur not yet supported in Square, seek assistance."));
        exit();
    }
    return $currency;
}

//  from the stripe docs, useful for others, too.
global $unitCurrencies;
$unitCurrencies = array('bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf');

// stripe doesn't multiply all currencies to unit hundreths (2dp currencies), some are zero decimal currencies
function get_currencyMultiplier($currency) {
    global $unitCurrencies;
    if (in_array(strtolower($currency), $unitCurrencies)) {
        return 1.0;
    }
    return 100.0;
}

// build the order, pass it to square and get the order id
function cc_buildOrder($results, $useLogWrite = false, $locationId = null) : array {
    $con = get_conf('con');
    $squareDebug = getConfValue('debug', 'square', 0);
    $id = null;

    $client = new SquareClient(
        token: getConfValue('cc', 'token'),
        options: [
            'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                Environments::Production->value : Environments::Sandbox->value,
    ]);
    $currency = cc_getCurrency();
    $currencyMultiplier = get_currencyMultiplier($currency);

    $loginPerid = getSessionVar('user_perid');
    $loginNewPerid = null;
    if ($loginPerid == null) {
        $userType = getSessionVar('idType');
        if ($userType == 'p')
            $loginPerid = getSessionVar('id');
        else
            $loginNewPerid = getSessionVar('id');
    }

    // square order api steps
    // 1. build order record and price it
    //  a. build order top level container
    //      i. add discounts
    //      ii. add taxes
    //  b. add line items
    //      i. assign which tax line items to ignore
    //      ii. adjust net price for each line if the tax is inclusive
    //      iii. assign which discount line items to ignore
    //      iv. skip over already complete items and not add them to the square order
    //  c. create order
    //  add order id to return items

    $source = 'onlinereg';
    if (array_key_exists('source', $results)) {
        $source = $results['source'];
    }
    $cleanUpRegs = $source == 'onlinereg';
    if (array_key_exists('custid', $results)) {
        $custid = $results['custid'];
    } else if (array_key_exists('badges', $results) && is_array($results['badges']) && count($results['badges']) > 0) {
        $badge = $results['badges'][0];
        if (array_key_exists('perid', $badge)) {
            $custid = 'p-' . $badge['perid'];
        } else if (array_key_exists('newperid', $badge)) {
            $custid = 'n-' . $badge['newperid'];
        } else {
            $custid = 'r-' . $results['badges'][0]['badge'];
        }
    } else if (array_key_exists('exhibits', $results) && array_key_exists('vendorId', $results)) {
        $custid = 'e-' . $results['vendorId'];
        $source = $results['exhibits'];
        // failures in the exhibitor payments need to delete the regs they were going to product
        $cleanUpRegs = true;
    } else {
        $custid = 't-' . $results['transid'];
    }

    if ($locationId == null) {
        $locationId = getConfValue('cc', 'location', null);
    }

    $orderLineitems = [];
    $orderDiscounts = [];
    $lineid = 0;
    $orderValue = 0;
    $preTaxAmt = 0;
    $notInPlan = 0;
    $downPmt = 0;
    $planName = '';
    $planId = '';
    $nonPlanAmt = 0;
    $balanceDue = 0;
    $itemsBuilt = false;
    // taxList is an array by tax field id of taxfield, rate and label, it includes the default value from the config file if the db table is empty
    $hasTax = hasTaxRates();
    $needTaxes = false;

    // item rules:
    //  if a plan payment
    //      just one order item, the plan payment itself
    //  if art work //TODO-add online credit card via terminal to artpos
    //      add each art item in the checkout as a single line item
    //  else (memberships + spaces):
    //      each membership is a line item
    //      each space is a line item
    //      if a new plan is being set up, get the items from the plan that are paid, and those to defer,
    //      and built tax lines for the taxes without saying it's tax, and not marking it deferred.

    if (array_key_exists('planPayment', $results))
        $planPayment = $results['planPayment'];
    else
        $planPayment = 0;

    if (array_key_exists('artSales', $results))
        $artSales = $results['artSales'];
    else
        $artSales = 0;

    // new plan is indicated by 'newplan' == 1 in the passed array
    if (array_key_exists('newplan', $results) && $results['newplan'] == 1) {
        if (array_key_exists('planRec', $results) && array_key_exists('plan', $results['planRec']) &&
            array_key_exists('name', $results['planRec']['plan'])) {
            $planName = $results['planRec']['plan']['name'];
            $planId = 'TBA';
            $downPmt = $results['planRec']['downPayment'];
            $nonPlanAmt = $results['planRec']['nonPlanAmt'];
            $balanceDue = $results['planRec']['balanceDue'];
        }
    }

    // plan payment, build the one order line id
    if ($planPayment == 1) {
        if (array_key_exists('existingPlan', $results) && array_key_exists('name', $results['existingPlan'])) {
            $ep = $results['existingPlan'];
            $planName = $ep['name'];
            $planId = $ep['id'];
            if ($ep['perid']) {
                $id = 'p' . $ep['perid'];
            } else if ($ep['newperid']) {
                $id = 'n' . $ep['newperid'];
            }
        } else {
            if ($cleanUpRegs)
                cleanRegs($results['badges'], $results['transid']);
            ajaxSuccess(array ('status' => 'error', 'data' => 'Error: Plan payment missing plan information, get assistance.'));
            exit();
        }

        $notesData = cc_planNotes($ep, $results['transid']);
        $item = new OrderLineItem ([
            'itemType' => OrderLineItemItemType::Item->value,
            'uid' => 'planPayment',
            'name' => mb_substr('Plan Payment: ' .  $planName, 0, 128),
            'quantity' => 1,
            'note' => $notesData['note'],
            'metadata' => $notesData['metadata'],
            'basePriceMoney' => new Money([
                'amount' => round($results['total'] * $currencyMultiplier),
                'currency' => $currency,
            ]),
        ]);
        $orderLineitems[] = $item;
        $orderValue = $results['total'];
        $preTaxAmt = $results['total'];
        $itemsBuilt = true;
    }

    // Art Sales
    if ($artSales == 1) {
        $needTaxes = $hasTax;
        if (array_key_exists('art', $results) && is_array($results['art']) && count($results['art']) > 0) {
            foreach ($results['art'] as $art) {
                if (!array_key_exists('paid', $art)) {
                    $art['paid'] = 0;
                }
                $artId = $art['id'];
                $artistName = $art['artistName'];
                $artistNumber = $art['exhibitorNumber'];
                $itemKey = $art['item_key'];
                $title = $art['title'];
                $type = $art['type'];
                $priceType = $art['priceType'];
                $quantity = $art['purQuantity'];
                $amount = $art['amount'];
                if ($hasTax)
                    $netAmount = taxInclusiveAdjust('artSales', $amount);
                else
                    $netAmount = $amount;
                $notesData = cc_artSalesNotes($art, $results['payorId'], $results['transid']);

                $item = new OrderLineItem([
                    'itemType' => OrderLineItemItemType::Item->value,
                    'uid' => 'art-' . ($lineid + 1),
                    'name' => mb_substr($artistName, 0, 50) . ' / ' . mb_substr($title, 0, 70),
                    'quantity' => $quantity,
                    'note' => $notesData['note'],
                    'metadata' => $notesData['metadata'],
                    'basePriceMoney' => new Money([
                        'amount' => round($netAmount * $currencyMultiplier / $quantity),
                        'currency' => $currency,
                    ]),
                ]);
                if ($hasTax) {
                    // create the Line Item tax record, art sales are taxable
                    $item->setAppliedTaxes(buildSquareAppliedTaxArray('artSales', $lineid));
                }
                $orderLineitems[] = $item;
                $orderValue += $netAmount;
                $preTaxAmt += $amount;
                $lineid++;
            }
        } else {
            if ($cleanUpRegs)
                cleanRegs($results['badges'], $results['transid']);
            ajaxSuccess(array ('status' => 'error', 'data' => 'Error: Art Data not passed, get assistance.'));
            exit();
        }

        $itemsBuilt = true;
    }

    // if not built, it's spaces + memberships
    $couponDiscount = false;
    $managerDiscount = false;
    if (!$itemsBuilt) {
        // create the coupon or discount amount, if it exists
        if (array_key_exists('discount', $results) && $results['discount'] > 0) {
            if (array_key_exists('coupon', $results) && $results['coupon'] != null) {
                $coupon = $results['coupon'];
                $couponName = 'Coupon: ' . $coupon['code'] . ' (' . $coupon['name'] . '), Coupon Discount: ' . $coupon['discount'];
                $couponDiscount = true;
            } else {
                $coupon = null;
                $couponName = 'Discount Applied';
                $managerDiscount = true;
            }

            $item = new OrderLineItemDiscount ([
                'uid' => 'discount',
                'name' => mb_substr($couponName, 0, 128),
                'type' => OrderLineItemDiscountType::FixedAmount->value,
                'amountMoney' => new Money([
                    'amount' => round($results['discount'] * $currencyMultiplier),
                    'currency' => $currency,
                ]),
                'scope' => OrderLineItemDiscountScope::Order->value,
            ]);
            $orderDiscounts[] = $item;
            //$orderValue -= $results['discount'];
        }

        $totalDiscountable = 0;
        if (array_key_exists('badges', $results) && is_array($results['badges']) && count($results['badges']) > 0) {
            $rowno = 0;
            foreach ($results['badges'] as $ord => $badge) {
                if (!array_key_exists('paid', $badge)) {
                    $badge['paid'] = 0;
                }
                if (array_key_exists('fullName', $badge))
                    $fullname = $badge['fullName'];
                else
                    $fullname = trim(trim($badge['fname'] . ' ' . $badge['mname']) . ' ' . $badge['lname']);
                if (array_key_exists('perid', $badge) && $badge['perid'] != null) {
                    $id = 'p' . $badge['perid'];
                } else {
                    if (array_key_exists('newperid', $badge))
                        $id = 'n' . $badge['newperid'];
                    else
                        $id = 'TBA';
                }

                // deal with mixed case usages and perid/newperid
                if (array_key_exists('regid', $badge)) {
                    $regid = $badge['regid'];
                } else if (array_key_exists('regId', $badge)) {
                    $regid = $badge['regId'];
                } else {
                    $regid = 'tbd';
                }

                if (array_key_exists('perid', $badge) && $badge['perid'] != null) {
                    $perid = $badge['perid'];
                } else if (array_key_exists('newperid', $badge) && $badge['newperid'] != null) {
                    $perid = $badge['newperid'];
                } else {
                    $perid = 'tbd';
                }

                $notesData = cc_regNotes($badge, $planName, $results['transid'], $results['custid'], $regid, $rowno);
                if (array_key_exists('balDue', $badge) && $badge['paid'] > 0) {
                    $doInclusive = false;
                    $amount = $badge['balDue'];
                } else if ($badge['paid'] > 0) {
                    $doInclusive = false;
                    $amount = $badge['price'] - $badge['paid'];
                } else {
                    $doInclusive = true;
                    $amount = $badge['price'];
                }

                if (array_key_exists('complete_trans', $badge) && $badge['complete_trans'] > 0 && $amount == 0)
                    continue; // skip paid complete items in order for sending to square

                if ($hasTax) {
                    if (array_key_exists('taxable', $badge) && $badge['taxable'] == 'Y') {
                        $badgeTaxable = 'taxableMem';
                    } else {
                        $badgeTaxable = 'nontaxMem';
                    }
                    if ($doInclusive)
                        $netAmount = taxInclusiveAdjust($badgeTaxable, $amount);
                    else
                        $netAmount = $amount;
                } else
                    $netAmount = $amount;
                $results['badges'][$ord]['netAmount'] = $netAmount;


                $addMbr = str_contains(strtolower($badge['shortname']), 'membership') == false &&
                    ($badge['memType'] == 'full' || $badge['memType'] == 'oneday');
                $itemName = $badge['fname'] . ': ' . $badge['shortname'] . ' ' . ($badge['ageshortname'] != 'All' ? $badge['ageshortname'] : '') .
                    ($addMbr ? ' Mbr ' : ' ') . 'for ' . $fullname;
                $item = new OrderLineItem ([
                    'itemType' => OrderLineItemItemType::Item->value,
                    'uid' => 'badge' . ($lineid + 1),
                    'name' => mb_substr($itemName, 0, 128),
                    'quantity' => 1,
                    'note' => $notesData['note'],
                    'metadata' => $notesData['metadata'],
                    'basePriceMoney' => new Money([
                        'amount' => round($netAmount * $currencyMultiplier),
                        'currency' => $currency,
                    ]),
                ]);

                // apply taxes to badge memberships based on the taxable override flags for taxable vs. non taxable
                if ($hasTax && array_key_exists('newplan', $results) && $results['newplan'] != 1) {
                    // create the Line Item tax record, if there is a tax rate, and the membership is taxable
                    $taxArray = buildSquareAppliedTaxArray($badgeTaxable, $lineid);
                    if ($needTaxes == false)
                        $needTaxes = count($taxArray) > 0;
                    $item->setAppliedTaxes($taxArray);
                }

                if (array_key_exists('newplan', $results) && $results['newplan'] == 1) {
                    if ($badge['inPlan']) {
                        $item->setAppliedDiscounts(array (new Square\Types\OrderLineItemAppliedDiscount([
                            'uid' => 'planDeferment-' . $lineid,
                            'discountUid' => 'planDeferment',
                        ])));
                    }
                }

                if ($couponDiscount &&
                    (!array_key_exists('status', $badge) || $badge['status'] == 'unpaid' || $badge['status'] == 'plan')) {
                    $cat = $badge['memCategory'];
                    if (in_array($cat, array ('standard', 'supplement', 'upgrade', 'add-on', 'virtual'))) {
                        $item->setAppliedDiscounts(array (new Square\Types\OrderLineItemAppliedDiscount([
                            'uid' => 'couponDiscount-' . $lineid,
                            'discountUid' => 'discount',
                        ])));
                    }
                }
                if ($managerDiscount &&
                    (!array_key_exists('status', $badge) || $badge['status'] == 'unpaid' || $badge['status'] == 'plan')) {
                    $item->setAppliedDiscounts(array (new Square\Types\OrderLineItemAppliedDiscount([
                        'uid' => 'managerDiscount-' . $lineid,
                        'discountUid' => 'discount',
                    ])));
                }
                $orderLineitems[] = $item;
                $orderValue += $netAmount;
                $preTaxAmt += $amount;
                $lineid++;
                $rowno++;

                if ($hasTax && array_key_exists('newplan', $results) && $results['newplan'] == 1) {
                    $taxArray = buildCCAppliedTaxArray($badgeTaxable);
                    // build the tax line items as actual items for this item, as a separate line item without a deferment
                    // the / 100 on the amount is to convert from percentage to decimal
                    foreach ($taxArray as $taxline) {
                        $lineTaxAmt = round($netAmount * $taxline['percentage'] / 100, 2);
                        $notesData = cc_regTaxNotes($badge, $taxline, $results['transid'], $regid, $rowno);
                        $item = new OrderLineItem ([
                            'itemType' => OrderLineItemItemType::Item->value,
                            'uid' => 'badge' . ($lineid + 1) . '-' . $taxline['taxUid'],
                            'name' => mb_substr($itemName, 0, 64) . $taxline['taxName'],
                            'quantity' => 1,
                            'note' => $notesData['note'],
                            'metadata' => $notesData['metadata'],
                            'basePriceMoney' => new Money([
                                'amount' => round($lineTaxAmt * $currencyMultiplier),
                                'currency' => $currency,
                            ]),
                        ]);
                        $orderLineitems[] = $item;
                        $orderValue += $lineTaxAmt;
                        $preTaxAmt += $lineTaxAmt;
                        $lineid++;
                        $rowno++;
                    }
                }
            }
        }

        if (array_key_exists('spaces', $results)) {
            foreach ($results['spaces'] as $spaceId => $space) {
                $itemName = $space['description'] . ' of ' . $space['name'] . ' in ' . $space['regionName'] .
                    ' for ';
                if ($results['exhibits'] == 'artist') {
                    if ($space['artistName'] != '')
                        $itemName .= $space['artistName'];
                    else
                        $itemName .= $space['exhibitorName'];
                    $spaceType = 'artSpace';
                } else {
                    $itemName .= $space['exhibitorName'];
                    $spaceType = 'exhibitSpace';
                }
                $incCount = 0;
                $addCount = 0;
                foreach ($results['badges'] as $ord => $badge) {
                    if ($badge['memId'] == $space['includedMemId'])
                        $incCount++;
                    if ($badge['memId'] == $space['additionalMemId'])
                        $addCount++;
                }
                $notesData = cc_spaceNotes($space, $results['transid'], $incCount, $addCount);

                $amount = $space['approved_price'];
                if ($hasTax)
                    $netAmount = taxInclusiveAdjust($spaceType, $amount);
                else
                    $netAmount = $amount;
                $results['badges'][$ord]['netAmount'] = $netAmount;

                $item = new OrderLineItem([
                    'itemType' => OrderLineItemItemType::Item->value,
                    'uid' => 'space-' . $spaceId,
                    'name' => mb_substr($itemName, 0, 128),
                    'quantity' => 1,
                    'note' => $notesData['note'],
                    'metadata' => $notesData['metadata'],
                    'basePriceMoney' => new Money([
                        'amount' => round($netAmount * $currencyMultiplier),
                        'currency' => $currency,
                    ]),
                ]);

                // apply taxes to spaces based on the space taxable flag
                if ($hasTax /*&& array_key_exists('newplan', $results) && $results['newplan'] != 1*/) {
                    // create the Line Item tax record, if there is a tax rate, and the membership is taxable
                    // need to determine the type of space
                    $taxArray = buildSquareAppliedTaxArray($spaceType, $lineid);
                    if ($needTaxes == false)
                        $needTaxes = count($taxArray) > 0;
                    $item->setAppliedTaxes($taxArray);
                }

                $orderLineitems[] = $item;
                $orderValue += $netAmount;
                $preTaxAmt += $amount;
                $lineid++;
            }
        }

        if (array_key_exists('mailInFee', $results)) {
            foreach ($results['mailInFee'] as $fee) {
                // because it expects an array, the array of an empty element needs to be skipped
                if ((!array_key_exists('amount', $fee)) || $fee['amount'] <= 0)
                    continue;
                $itemName = 'Mail-in Fee for ' . $fee['name'];
                $itemPrice = $fee['amount'];
                $notesData = cc_mailFeeNotes($fee, $results['transid']);
                if ($hasTax)
                    $netAmount = taxInclusiveAdjust('artShipping', $itemPrice);
                else
                    $netAmount = $itemPrice;

                $item = new OrderLineItem([
                    'itemType' => OrderLineItemItemType::Item->value,
                    'uid' => 'region-' . str_replace(' ', '-', $fee['name']),
                    'name' => mb_substr($itemName, 0, 128),
                    'quantity' => 1,
                    'note' => $notesData['note'],
                    'metadata' => $notesData['metadata'],
                    'basePriceMoney' => new Money([
                        'amount' => round($netAmount * $currencyMultiplier),
                        'currency' => $currency,
                    ]),
                ]);

                // apply taxes to mail in fees based on the artShipping flag
                if ($hasTax) {
                    // create the Line Item tax record, if there is a tax rate, and the membership is taxable
                    // need to determine the type of space
                    $taxArray = buildSquareAppliedTaxArray('artShipping', $lineid);
                    if ($needTaxes == false)
                        $needTaxes = count($taxArray) > 0;
                    $item->setAppliedTaxes($taxArray);
                }

                $orderLineitems[] = $item;
                $orderValue += $netAmount;
                $preTaxAmt += $itemPrice;
                $lineid++;
            }
        }

        // if a plan, set a discount called deferred payment for plan to the amount not in this payment
        if (array_key_exists('newplan', $results) && $results['newplan'] == 1) {
            // deferment is total of the items - total of the payment
            $deferment = $orderValue - $results['total'];
            $notesData = cc_newPlanNotes($planName, 'TBA', $nonPlanAmt, $downPmt, $balanceDue, $loginPerid, $loginNewPerid, $results['transid']);
            // this is the down payment on a payment plan
            $item = new OrderLineItemDiscount ([
                'uid' => 'planDeferment',
                'name' => mb_substr("Payment Deferral Amount: " . $notesData['note'], 0, 128),
                'metadata' => $notesData['metadata'],
                'type' => OrderLineItemDiscountType::FixedAmount->value,
                'amountMoney' => new Money([
                    'amount' => round($deferment * $currencyMultiplier),
                    'currency' => $currency,
                ]),
                'scope' => OrderLineItemDiscountScope::LineItem->value,
            ]);
            $orderDiscounts[] = $item;
        }
    }

    $order = new Order([
        'locationId' => $locationId,
        'referenceId' => $con['id'] . '-' . $results['transid'],
        'source' => new OrderSource([
            'name' => $con['conname'] . '-' . $source
        ]),
        'customerId' => $con['id'] . '-' . $custid,
        'lineItems' => $orderLineitems,
        'discounts' => $orderDiscounts,
    ]);

    if ($needTaxes) {
        $order->setTaxes(buildSquareOrderTaxArray());
    }

    // build the order request from it's parts
    $body = new CreateOrderRequest([
        'idempotencyKey' => guidv4(),
        'order' => $order,
    ]);

    // pass order to square and get order id

    try {
        if ($squareDebug & 14) sqcc_logObject('cc_square/Orders API order create-body', $body, $useLogWrite);
        $apiResponse = $client->orders->create($body);
        $order = $apiResponse->getOrder();
        $phpOrder = json_decode(json_encode($order), true);
        if ($squareDebug & 14) sqcc_logObject('cc_square/Orders API order response', $phpOrder, $useLogWrite, false);
    }
    catch (SquareApiException $e) {
        if ($cleanUpRegs)
            cleanRegs($results['badges'], $results['transid']);
        sqcc_logException($source, $e, 'Order API create order Exception', 'Order create failed', $useLogWrite);
    }
    catch (Exception $e) {
        if ($cleanUpRegs)
            cleanRegs($results['badges'], $results['transid']);
        sqcc_logException($source, $e, 'Order API error while calling Square', 'Error connecting to Square', $useLogWrite);
    }
    
    // now actually compute the discounts
    if ($couponDiscount) {
        $items = $phpOrder['line_items'];
        foreach ($items as $item) {
            if (array_key_exists('applied_discounts', $item)) {
                for ($discountNo = 0; $discountNo < count($item['applied_discounts']); $discountNo++) {
                    $discount = $item['applied_discounts'][$discountNo];
                    if (str_starts_with($discount['uid'], 'couponDiscount')) {
                        if (array_key_exists('applied_amount', $discount))
                            $thisItemDiscount = $discount['applied_amount'];
                        else
                            $thisItemDiscount = $discount['applied_money']['amount'];
                        // now find the reg entry to match this item
                        $rowno = $item['metadata']['rowno'];
                        $results['badges'][$rowno]['couponDiscount'] = round($thisItemDiscount / $currencyMultiplier, 2);
                        $results['badges'][$rowno]['coupon'] = $coupon['id'];
                    }
                }
            }
        }
    }
    
    if ($managerDiscount) {
        $items = $phpOrder['line_items'];
        foreach ($items as $item) {
            if (array_key_exists('applied_discounts', $item)) {
                for ($discountNo = 0; $discountNo < count($item['applied_discounts']); $discountNo++) {
                    $discount = $item['applied_discounts'][$discountNo];
                    if (str_starts_with($discount['uid'], 'managerDiscount')) {
                        if (array_key_exists('applied_amount', $discount))
                            $thisItemDiscount = $discount['applied_amount'];
                        else
                            $thisItemDiscount = $discount['applied_money']['amount'];
                        // now find the reg entry to match this item
                        $rowno = $item['metadata']['rowno'];
                        if (!array_key_exists('paid', $results['badges'][$rowno]))
                            $results['badges'][$rowno]['paid'] = 0;
                        if (!array_key_exists('couponDiscount', $results['badges'][$rowno]))
                            $results['badges'][$rowno]['couponDiscount'] = 0;
                        $results['badges'][$rowno]['couponDiscount'] += round($thisItemDiscount / $currencyMultiplier, 2);
                    }
                }
            }
        }        
    }
    
    $rtn = array();
    $rtn['results'] = $results;
     // need to pass back order id, total_amount, tax_amount,
    $rtn['order'] = $order;
    $rtn['items'] = $phpOrder['line_items'];
    $rtn['preTaxAmt'] = $preTaxAmt;
    $rtn['netAmount'] = $orderValue;
    $rtn['discountAmt'] = round($order->getTotalDiscountMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['taxAmt'] = round($order->getTotalTaxMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['taxAmount'] = $rtn['taxAmt'];
    // build the return array of taxes applied to the order
    $rtnTaxes = [];
    if ($needTaxes) {
        $taxAmounts = $order->getTaxes();
        foreach ($taxAmounts as $tax) {
            $uid = $tax->getUid();
            $app = $tax->getAppliedMoney();
            $amt = $app->getAmount();
            $rtnTaxes[$uid] = round($amt / $currencyMultiplier, 2);
        }
    }
    $rtn['taxes'] = $rtnTaxes;
    $rtn['totalAmt'] = round($order->getTotalMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['totalAmountDue'] = $rtn['totalAmt'];
    // load into the main rtn the items pay order needs directly
    $rtn['orderId'] = $order->getId();
    $rtn['version'] = $order->getVersion();
    $rtn['ccType'] = 'square';
    $rtn['source'] = $source;
    $rtn['version'] = $order->getVersion();
    $rtn['customerId'] = $order->getCustomerId();
    $rtn['locationId'] = $order->getLocationId();
    $rtn['referenceId'] = $order->getReferenceId();
    $rtn['transid'] = $results['transid'];
    if (array_key_exists('exhibits', $results))
        $rtn['exhibits'] = $results['exhibits'];
    if (array_key_exists('nonce', $results))
        $rtn['exhibits'] = $results['nonce'];

    return $rtn;
}

// update the order for a new round amount, based on the change in selected payment type
function cc_roundOrder($orderId, $roundAmt, $useLogWrite = false, $locationId = null) : array {
    $source = 'cc_roundOrder';
    $squareDebug = getConfValue('debug', 'square', 0);
    $currency = cc_getCurrency();
    $currencyMultiplier = get_currencyMultiplier($currency);

    $fetchRtn = cc_fetchOrder($source, $orderId, $useLogWrite);
    $oldOrder = $fetchRtn['order'];
    $version = $oldOrder->getVersion();
    $locationId = $oldOrder->getLocationId();
    $order = null;
    $rtn = array ();

    if ($roundAmt == 0) {
        $order = new Order([
            'locationId' => $locationId,
            'version' => $version,
            'fields_to_clear' => ['service_charge']
        ]);
    } else if ($roundAmt > 0) {
        $order = new Order([
            'locationId' => $locationId,
            'version' => $version,
            'serviceCharges' => array(new OrderServiceCharge([
                'uid' => 'cashRound',
                'name' => 'Cash Rounding Adjustment',
                'amountMoney' => new Money([
                    'amount' => round($roundAmt * $currencyMultiplier),
                    'currency' => $currency,
                    ]),
                'calculationPhase' => 'TOTAL_PHASE',
                'taxable' => false,
                ])),
        ]);
    }

    if ($order) {
        // build the order request from it's parts
        $body = new UpdateOrderRequest([
            'idempotencyKey' => guidv4(),
            'orderId' => $orderId,
            'order' => $order,
        ]);

        $client = new SquareClient(
            token: getConfValue('cc', 'token'),
            options: [
                'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                    Environments::Production->value : Environments::Sandbox->value,
            ]);

        // pass order to square and get order id

        try {
            if ($squareDebug & 14) sqcc_logObject('cc_square/roundOrder API order update-body', $body, $useLogWrite);
            $apiResponse = $client->orders->update($body);
            $order = $apiResponse->getOrder();
            $phpOrder = json_decode(json_encode($order), true);
            if ($squareDebug & 14) sqcc_logObject('cc_square/roundOrder API order response', $phpOrder, $useLogWrite, false);
        }
        catch (SquareApiException $e) {
            sqcc_logException($source, $e, 'Order API create order Exception', 'Order create failed', $useLogWrite);
        }
        catch (Exception $e) {
            sqcc_logException($source, $e, 'Order API error while calling Square', 'Error connecting to Square', $useLogWrite);
        }

        // TODO need to determine what other items we need returned in rtn

        // need to pass back order id, total_amount
        $rtn['order'] = $order;
        $rtn['discountAmt'] = round($order->getTotalDiscountMoney()->getAmount() / $currencyMultiplier, 2);
        $rtn['taxAmt'] = round($order->getTotalTaxMoney()->getAmount() / $currencyMultiplier, 2);
        // build the return array of taxes applied to the order
        $rtnTaxes = [];
        if ($rtn['taxAmt'] > 0) {
            $taxAmounts = $order->getTaxes();
            foreach ($taxAmounts as $tax) {
                $uid = $tax->getUid();
                $app = $tax->getAppliedMoney();
                $amt = $app->getAmount();
                $rtnTaxes[$uid] = round($amt / $currencyMultiplier, 2);
            }
        }

        $rtn['taxes'] = $rtnTaxes;
        $rtn['totalAmt'] = round($order->getTotalMoney()->getAmount() / $currencyMultiplier, 2);
        $rtn['pretaxAmt'] = $rtn['totalAmt'] - ($rtn['discountAmt'] + $rtn['taxAmt']);
        // load into the main rtn the items pay order needs directly
        $rtn['orderId'] = $order->getId();
        $rtn['version'] = $order->getVersion();
        $rtn['ccType'] = 'square';
        $rtn['source'] = $source;
        $rtn['customerId'] = $order->getCustomerId();
        $rtn['locationId'] = $order->getLocationId();
        $rtn['referenceId'] = $order->getReferenceId();
        $rtn['orderChanged'] = 1;
    } else {
        $rtn['orderChanged'] = 0;
    }
    return $rtn;
}

// an order is no longer valid, cancel it, via an update to Cancelled status
function cc_cancelOrder($source, $orderId, $useLogWrite = false, $locationId = null) : array | null {
    // Try updating the state of the order to CANCELED
    if ($locationId == null)
        $locationId = getConfValue('cc', 'location', null);

    $squareDebug = getConfValue('debug', 'square', 0);

    $order = new Order([
        'locationId' => $locationId,
        'state' => 'CANCELED',
        'version' => 1,
    ]);

    $body = new Square\Orders\Requests\UpdateOrderRequest([
        'idempotencyKey' => guidv4(),
        'orderId' => $orderId,
        'order' => $order,
    ]);

    $client = new SquareClient(
        token: getConfValue('cc', 'token'),
        options: [
            'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                Environments::Production->value : Environments::Sandbox->value,
    ]);

    // pass update to cancel state to square
    $rtn = null;
    try {
          if ($squareDebug & 12) sqcc_logObject('cc_square/Orders API order update-body', $body, $useLogWrite);
          $apiResponse = $client->orders->update($body);
          $order = $apiResponse->getOrder();
          $phpOrder = json_decode(json_encode($order), true);
          if ($squareDebug & 12) sqcc_logObject('cc_square-Orders API order update response', $phpOrder, $useLogWrite, false);
          $rtn = array();
          $rtn['order'] = $order;
          $rtn['state'] = $order->getState();
          $rtn['version'] = $order->getVersion();
      }
      catch (SquareApiException $e) {
          sqcc_logException($source, $e, 'Order API update order Exception', 'Order cancel failed', $useLogWrite, false);
      }
      catch (Exception $e) {
          sqcc_logException($source, $e, 'Order API error while calling Square', 'Error connecting to Square', $useLogWrite, false);
      }

    return $rtn;
}
// fetch an order to get its details
function cc_fetchOrder($source, $orderId, $useLogWrite = false) : array {
    $squareDebug = getConfValue('debug', 'square', 0);
    $currency = cc_getCurrency();
    $currencyMultiplier = get_currencyMultiplier($currency);

    $body = new Square\Orders\Requests\GetOrdersRequest([
        'orderId' => $orderId,
    ]);

    $client = new SquareClient(
        token: getConfValue('cc','token', ''),
        options: [
            'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                Environments::Production->value : Environments::Sandbox->value,
    ]);

    // pass update to cancel state to square
    try {
        if ($squareDebug & 12) sqcc_logObject('cc_square/Orders API order create-', $body, $useLogWrite);
        $apiResponse = $client->orders->get($body);
        $order = $apiResponse->getOrder();
        $phpOrder = json_decode(json_encode($order), true);
        if ($squareDebug & 12) sqcc_logObject('cc_square-Orders API order response', $phpOrder, $useLogWrite, false);
    }
    catch (SquareApiException $e) {
        sqcc_logException($source, $e, 'Order API create order Exception', 'Order fetch failed', $useLogWrite);
    }
    catch (Exception $e) {
        sqcc_logException($source, $e, 'Order API error while calling Square', 'Error connecting to Square', $useLogWrite);
    }
    $rtn = array();
    $rtn['totalAmountDue'] = round($order->getTotalMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['taxAmount'] = round($order->getTotalTaxMoney()->getAmount() / $currencyMultiplier, 2);
    // build the return array of taxes applied to the order
    $taxAmounts = $order->getTaxes();
    $rtnTaxes = [];
    if (is_array($taxAmounts)) { // there have to be taxes to do this loop
        foreach ($taxAmounts as $tax) {
            $uid = $tax->getUid();
            $app = $tax->getAppliedMoney();
            $amt = $app->getAmount();
            $rtnTaxes[$uid] = round($amt / $currencyMultiplier, 2);
        }
    }
    $rtn['taxes'] = $rtnTaxes;
    $rtn['totalDiscountAmount'] = round($order->getTotalDiscountMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['netAmountDue'] = round($order->getNetAmountDueMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['netAmount'] = round($order->getNetAmounts()->getTotalMoney()->getAmount() / $currencyMultiplier, 2);
    $rtn['customerId'] = $order->getCustomerId();
    $rtn['order'] = $order;

    return $rtn;
}

// enter a payment against an exist order: build the payment, submit it to square and process the resulting payment
function cc_payOrder($ccParams, $buyer, $useLogWrite = false) {
    $con = get_conf('con');
    $currency = cc_getCurrency();
    $currencyMultiplier = get_currencyMultiplier($currency);
    $squareDebug = getConfValue('debug', 'square', 0);
    $client = null;

    $source = 'onlinereg';
    if (array_key_exists('source', $ccParams)) {
        $source = $ccParams['source'];
    }
    $cleanUpRegs = $source == 'onlinereg';

    // 1. create payment for order
    //  a. create payment object with order id and payment amount plus credit card nonce
    //  b. pass payment to payment processor
    // 2. parse return results to return the proper information
    // failure fall through

    $loginPerid = getSessionVar('user_perid');
    if ($loginPerid == null) {
        $userType = getSessionVar('idType');
        if ($userType == 'p')
            $loginPerid = getSessionVar('id');
        else
            $loginNewPerid = getSessionVar('id');
    }
    // sanitize the email address to avoid empty and refused
    if ($buyer['email'] == '/r' || $buyer['email'] == null)
        $buyer['email'] = '';
    if ($buyer['phone'] == '/r' || $buyer['phone'] == null)
        $buyer['phone'] = '';

    $sourceId = $ccParams['nonce'];
    if (array_key_exists('change', $ccParams)) {
        $change = $ccParams['change'];
    } else {
        $change = 0;
    }
    $buyerSuppliedMoney = $ccParams['total'] + $change;
    $paymentType = 'credit';
    $paymentIds = [];
    if (array_key_exists('newplan', $ccParams)) {
        $newPlan = $ccParams['newPlan'];
    } else {
        $newPlan = 0;
    }
    if (array_key_exists('planPayment', $ccParams)) {
        $planPayment = $ccParams['newplan'];
    } else {
        $planPayment = 0;
    }
    $autoComplete = $newPlan == 0 && $planPayment == 0;

    // first pay the rounding adjustment if the order type is cash and its a round down
    if ($sourceId == 'CASH' && array_key_exists('cashAmountRounded', $ccParams) && $ccParams['cashAmountRounded'] < 0) {
        $autoComplete = false;
        $pbodyArgs = array(
            'idempotencyKey' => guidv4(),
            'sourceId' => 'EXTERNAL',
            'amountMoney' => new Money([
                'amount' => round(-$ccParams['cashAmountRounded'] * $currencyMultiplier),
                'currency' => $currency,
            ]),
            'orderId' => $ccParams['orderId'],
            'autocomplete' => $autoComplete,
            'locationId' => $ccParams['locationId'],
            'referenceId' => $con['id'] . '-' . $ccParams['transid'] . '-cr-' . time(),
            'note' => "$source Cash Rounding Adjustment",
        );
        if ($buyer['email'] != '')
            $pbodyArgs['buyerEmailAddress'] = $buyer['email'];
        if ($buyer['phone'] != '') {
            $phone = phoneNumberNormalize($buyer);
            if ($phone != '')
                $pbodyArgs['buyerPhoneNumber'] = $phone;
        }
        $pbodyArgs['externalDetails'] = new Square\Types\ExternalPaymentDetails([
            'type' => 'OTHER',
            'source' => 'Cash Rounding',
        ]);
        $pbody = new CreatePaymentRequest($pbodyArgs);

        if ($client === null) {
            $client = new SquareClient(
                token: getConfValue('cc', 'token'),
                options: [
                    'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                        Environments::Production->value : Environments::Sandbox->value,
                ]);
        }

        try {
            if ($squareDebug & 14) sqcc_logObject('cc_square-Payments API create-pbody', $useLogWrite);
            $apiResponse = $client->payments->create($pbody);
            $payment = $apiResponse->getPayment();
            $phpPayment = json_decode(json_encode($payment), true);
            if ($squareDebug & 14) sqcc_logObject('cc_Square-Payments API Response', $phpPayment, $useLogWrite, false);
            $paymentIds[] = $payment->getId();
        }
        catch (SquareApiException $e) {
            web_error_log('Payment Square API Exception: ' . $e->getMessage());
            $ebody = json_decode($e->getBody(),true);
            $errors = $ebody['errors'];
            if ($errors) {
                if ($squareDebug) sqcc_logObject('cc_square/Payment returned non-success-errors', $errors, $useLogWrite);
                foreach ($errors as $error) {
                    $cat = $error['category'];
                    $code = $error['code'];
                    $detail = $error['detail'];
                    if ($useLogWrite) {
                        logWrite('Transid: ' . $ccParams['transid'] . " Cat: $cat: Code $code, Detail: $detail");
                    }
                    web_error_log('Transid: ' . $ccParams['transid'] . " Cat: $cat: Code $code, Detail: $detail");
                    $msg = $code;
                    if ($useLogWrite) {
                        logWrite('Square cash adjustment payment error for ' . $ccParams['transid'] . " of $msg");
                    }
                    web_error_log('Square cash adjustment payment error for ' . $ccParams['transid'] . " of $msg");
                    ajaxSuccess(array ('status' => 'error', 'data' => "Payment Error: $msg", 'restoreBtn' => 1,));
                    exit();
                }
            }
            ajaxSuccess(array ('status' => 'error', 'data' => 'Error: Error connecting to Square'));
            exit();
        }
        catch (Exception $e) {
            sqcc_logException($source, $e, 'Payment API error while calling Square', 'Error connecting to Square', $useLogWrite);
        }
    }

    // nonce = card id if card, CASH or EXTERNAL (check, other credit card clearer)
    $pbodyArgs = array(
        'idempotencyKey' => guidv4(),
        'sourceId' => $sourceId,
        'amountMoney' => new Money([
            'amount' => round($ccParams['total'] * $currencyMultiplier),
            'currency' => $currency,
            ]),
        'orderId' => $ccParams['orderId'],
        'autocomplete' => $autoComplete,
        'locationId' => $ccParams['locationId'],
        'referenceId' => $con['id'] . '-' . $ccParams['transid'] . '-' . time(),
        'note' => "$source payment from " . $ccParams['source'],
    );
    if ($buyer['email'] != '')
        $pbodyArgs['buyerEmailAddress'] = $buyer['email'];
    if ($buyer['phone'] != '') {
        $phone = phoneNumberNormalize($buyer);
        if ($phone != '')
            $pbodyArgs['buyerPhoneNumber'] = $phone;
    }

    if ($sourceId == 'CASH') {
        // add cash fields
        $pbodyArgs['cashDetails'] = new Square\Types\CashPaymentDetails([
            'buyerSuppliedMoney' => new Money([
                'amount' => round($buyerSuppliedMoney * $currencyMultiplier),
                'currency' => $currency,
                ]),
            'changeBackMoney' => new Money([
                'amount' => round($change * $currencyMultiplier),
                'currency' => $currency,
            ]),
        ]);
        $paymentType = 'cash';
    }

    if ($sourceId == 'EXTERNAL') {
        if (array_key_exists('desc', $ccParams) && $ccParams['desc'] != '') {
            $ccParamDesc = $ccParams['desc'];
        } else {
            $ccParamDesc = null;
        }
        $pbodyArgs['externalDetails'] = new Square\Types\ExternalPaymentDetails([
            'type' => $ccParams['externalType'],
            'source' => $ccParamDesc,
        ]);
        $paymentType = $ccParams['externalType'];
    }

    $pbody = new CreatePaymentRequest($pbodyArgs);

    if ($client === null) {
        $client = new SquareClient(
            token: getConfValue('cc', 'token'),
            options: [
                'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                    Environments::Production->value : Environments::Sandbox->value,
            ]);
    }

    try {
        if ($squareDebug & 14) sqcc_logObject('cc_square-Payments API create-pbody', $pbody, $useLogWrite);
        $apiResponse = $client->payments->create($pbody);
        $payment = $apiResponse->getPayment();
        $phpPayment = json_decode(json_encode($payment), true);
        if ($squareDebug & 14) sqcc_logObject('cc_Square-Payments API Response', $phpPayment, $useLogWrite, false);
        $paymentIds[] = $payment->getId();
    }
    catch (SquareApiException $e) {
        web_error_log('Payment Square API Exception: ' . $e->getMessage());
        $ebody = json_decode($e->getBody(),true);
        $errors = $ebody['errors'];
        if ($errors) {
            if ($squareDebug) sqcc_logObject('cc_square/Payment returned non-success-errors', $errors, $useLogWrite);
            foreach ($errors as $error) {
                $cat = $error['category'];
                $code = $error['code'];
                $detail = $error['detail'];
                if ($useLogWrite) {
                    logWrite('Transid: ' . $ccParams['transid'] . " Cat: $cat: Code $code, Detail: $detail");
                }
                web_error_log('Transid: ' . $ccParams['transid'] . " Cat: $cat: Code $code, Detail: $detail");

                switch ($code) {
                    case 'GENERIC_DECLINE':
                        $msg = 'Card Declined';
                        break;
                    case 'CVV_FAILURE':
                        $msg = 'Authorization error: Invalid CVV';
                        break;
                    case 'ADDRESS_VERIFICATION_FAILURE':
                        $msg = 'Address Verification Failure: Zip Code';
                        break;
                    case 'CARD_TOKEN_USED':
                        $msg = 'You have submitted this credit card more than once for this payment.<br/>' .
                            'Please press "Cancel" to cancel this payment and try the payment again.';
                        break;
                    case 'INVALID_EXPIRATION':
                        $msg = 'Authorization error: Invalid Expiration Date';
                        break;
                    default:
                        $msg = $code;
                }
                if ($useLogWrite) {
                    logWrite('Square payment error for ' . $ccParams['transid'] . " of $msg");
                }
                web_error_log('Square payment error for ' . $ccParams['transid'] . " of $msg");

                if ($cleanUpRegs)
                    cleanRegs($ccParams['badges'], $ccParams['transid']);
                ajaxSuccess(array ('status' => 'error', 'data' => "Payment Error: $msg", 'restoreBtn' => 1,));
                exit();
            }
        }
        if ($cleanUpRegs)
            cleanRegs($ccParams['badges'], $ccParams['transid']);
        ajaxSuccess(array ('status' => 'error', 'data' => 'Error: Error connecting to Square'));
        exit();
    }
    catch (Exception $e) {
        if ($cleanUpRegs)
            cleanRegs($ccParams['badges'], $ccParams['transid']);
        sqcc_logException($source, $e, 'Payment API error while calling Square', 'Error connecting to Square', $useLogWrite);
    }
    $id = $payment->getId();
    $status = $payment->getStatus();
    if ($sourceId == 'CARD') {
        $approved_amt = round(($payment->getApprovedMoney()->getAmount()) / $currencyMultiplier, 2);
        $last4 = $payment->getCardDetails()->getCard()->getLast4();
        $auth = $payment->getCardDetails()->getAuthResultCode();
    } else {
        $last4 = '';
        $auth = '';
        $approved_amt = $ccParams['total'];
    }
    $receipt_url = $payment->getReceiptUrl();
    $desc = 'Square: ' . $payment->getApplicationDetails()->getSquareProduct();
    if (array_key_exists('desc', $ccParams) && $ccParams['desc'] != '') {
        $desc .= '; ' . $ccParams['desc'];
    }
    $txtime = $payment->getCreatedAt();
    $receipt_number = $payment->getReceiptNumber();

    // set category based on if exhibits is a portal type
    if (array_key_exists('exhibits', $ccParams)) {
       $category =  $ccParams['exhibits'];
    } else if ($ccParams['source'] == 'artsales') {
        $category = 'artsales';
    } else {
        $category = 'reg';
    }

    // now if not newplan and autocomplete wasnt set, do a pay order call
    if ($newPlan == 0 && !$autoComplete) {
        $payRequest = new PayOrderRequest([
            'idempotencyKey' => guidv4(),
            'orderId' => $ccParams['orderId'],
            'paymentIds' => $paymentIds,
        ]);

        try {
            if ($squareDebug & 14) sqcc_logObject('cc_square-Payments API order payment request', $payRequest, $useLogWrite);
            $apiResponse = $client->orders->pay($payRequest);
            $payResponse = $apiResponse->getOrder();
            $phpPayResponse =  json_decode(json_encode($payResponse), true);
            if ($squareDebug & 14) sqcc_logObject('cc_Square-Payments API order payment Response', $phpPayResponse, $useLogWrite, false);
        }
        catch (SquareApiException $e) {
            web_error_log('Payment Square API Exception: ' . $e->getMessage());
            $ebody = json_decode($e->getBody(),true);
            $errors = $ebody['errors'];
            if ($errors) {
                if ($squareDebug) sqcc_logObject('cc_square/payrequest returned non-success-errors', $errors, $useLogWrite);
                foreach ($errors as $error) {
                    $cat = $error['category'];
                    $code = $error['code'];
                    $detail = $error['detail'];
                    if ($useLogWrite) {
                        logWrite('Transid: ' . $ccParams['transid'] . " Cat: $cat: Code $code, Detail: $detail");
                    }
                    web_error_log('Transid: ' . $ccParams['transid'] . " Cat: $cat: Code $code, Detail: $detail");
                    $msg = $code;
                    if ($useLogWrite) {
                        logWrite('Square pay request error for ' . $ccParams['transid'] . " of $msg");
                    }
                    web_error_log('Square pay request error for ' . $ccParams['transid'] . " of $msg");
                    ajaxSuccess(array ('status' => 'error', 'data' => "Payment Error: $msg", 'restoreBtn' => 1,));
                    exit();
                }
            }
            ajaxSuccess(array ('status' => 'error', 'data' => 'Error: Error connecting to Square'));
            exit();
        }
        catch (Exception $e) {
            sqcc_logException($source, $e, 'Payment API error while calling Square', 'Error connecting to Square', $useLogWrite);
        }
    }

    //

    $rtn = array();
    $rtn['txnfields'] = array('transid','type','category','description','source','pretax', 'netAmount', 'tax', 'amount',
        'txn_time', 'cc','nonce','cc_txn_id','cc_approval_code','receipt_url','status','receipt_id', 'ccPaymentId','cashier');
    $rtn['tnxtypes'] = array('i', 's', 's', 's', 's', 'd', 'd', 'd', 'd',
            's', 's', 's', 's', 's', 's', 's', 's', 's', 'i');
    $rtn['tnxdata'] = array($ccParams['transid'],$paymentType,$category,$desc,$source,$ccParams['preTaxAmt'],
        $ccParams['netAmount'], $ccParams['taxAmt'], $approved_amt,
        $txtime,$last4,$ccParams['nonce'],$id,$auth,$receipt_url,$status,$receipt_number, $id, $loginPerid);
    $rtn['url'] = $receipt_url;
    $rtn['rid'] = $receipt_number;
    $rtn['payment'] = $payment;
    $rtn['paymentType'] = $paymentType;
    $rtn['preTaxAmt'] = $ccParams['preTaxAmt'];
    $rtn['netAmount'] = $ccParams['netAmount'];
    $rtn['taxAmt'] = $ccParams['taxAmt'];
    $rtn['auth'] = $auth;
    $rtn['paymentId'] = $id;
    $rtn['last4'] = $last4;
    $rtn['txTime'] = $txtime;
    $rtn['status'] = $status;
    $rtn['transId'] = $ccParams['transid'];
    $rtn['category'] = $category;
    $rtn['description'] = $desc;
    $rtn['source'] = $source;
    $rtn['amount'] = $approved_amt;
    $rtn['nonce'] = $ccParams['nonce'];
    $rtn['change'] = $change;
    return $rtn;
}

// fetch an payment to get its details
function cc_getPayment($source, $paymentid, $useLogWrite = false) : array {
    $squareDebug = getConfValue('debug', 'square', 0);

    $body = new Square\Payments\Requests\GetPaymentsRequest([
        'paymentId' => $paymentid,
    ]);

    $client = new SquareClient(
        token: getConfValue('cc', 'token'),
        options: [
            'baseUrl' => getConfValue('cc', 'env', 'unknown') == 'production' ?
                Environments::Production->value : Environments::Sandbox->value,
    ]);

    // pass update to cancel state to square
    try {
        if ($squareDebug & 14) sqcc_logObject('cc_square/Payments API get payment-body', $body, $useLogWrite);
        $apiResponse = $client->payments->get($body);
        $payment = json_decode(json_encode($apiResponse->getPayment()), true);
        if ($squareDebug & 14) sqcc_logObject('Payments API get payment', $payment, $useLogWrite, false);
    }
    catch (SquareApiException $e) {
        sqcc_logException($source, $e, 'Payments API get payment Exception', 'get payment failed', $useLogWrite);
    }
    catch (Exception $e) {
        sqcc_logException($source, $e, 'Payments API error while calling Square', 'Error connecting to Square', $useLogWrite);
    }

    return $payment;
}

function sqcc_logObject($message, $objArray, $useLogWrite = false, $doJson = true) : void {
    if ($doJson) {
        $response = json_encode($objArray);
        $objArray = json_decode($response, true);
    }
    if ($useLogWrite) {
        labeled_logWrite($message, $objArray);
    } else {
        labeled_error_log($message, $objArray);
    }
}

function sqcc_logException($name, $e, $message, $ajaxMessage, $useLogWrite = false, $doExit = true) : void {
    error_log("$message:" . $e->getMessage());
    web_error_log("$message:" . $e->getMessage());
    $ebody = json_decode($e->getBody(), true);
    $errors = $ebody['errors'];
    if ($errors) {
        if ($useLogWrite) {
            logWrite("$message: returned non-success");
        }
        web_error_log("$message: returned non-success");
        foreach ($errors as $error) {
            $cat = $error['category'];
            $code = $error['code'];
            $detail = $error['detail'];
            if ($useLogWrite) {
                logWrite("Name: $name, Cat: $cat: Code $code, Detail: $detail");
            }
            web_error_log("Name: $name, Cat: $cat: Code $code, Detail: $detail");
        }
    }
    if ($doExit) {
        ajaxSuccess(array ('status' => 'error', 'data' => "Error: $ajaxMessage, see logs."));
        exit();
    }
}
