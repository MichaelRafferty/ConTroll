/*
 *  exhibitor portals - invoice processing
 */

class VendorInvoice {
    // Items related to building and paying the vendor invoice
    #vendorInvoice = null;
    #vendorPayment = null;
    #regionYearId = null;
    #membershipCostDiv = null;
    #regionName = '';
    #includedMemberships = 0;
    #additionalMemberships = 0;
    #additionalCost = [];
    #totalSpacePrice = 0;
    #currentPrefix = null;
    #currentType = null;
    #currentOrdinal = null;
    #formValid = false;
    #validateMessage = '';
    #token = null;
    #paymentForDiv = null;
    #orderData = null;
    #payPostData = null;
    #currentPaymentIntentId = null;
    #totalAmountDue = null;
    #paymentDiv = null;
    #noChargeBtn = null;

    constructor() {
        let id = document.getElementById('vendor_invoice');
        if (id != null) {
            this.#vendorInvoice = new bootstrap.Modal(id, {focus: true, backdrop: 'static'});
        }
        id = document.getElementById('vendor_payment');
        if (id != null) {
            this.#vendorPayment = new bootstrap.Modal(id, {focus: true, backdrop: 'static'});
            id.addEventListener('hidden.bs.modal', function (event) {
                orderCancel(false);
            });
        }
        this.#membershipCostDiv = document.getElementById("membershipCost");
        this.#paymentForDiv = document.getElementById("paymentForDiv");
        this.#paymentDiv = document.getElementById("paymentDiv");
        this.#noChargeBtn = document.getElementById("zeropay-button");
    }

    // openInvoice: display the vendor invoice (and registration items)
    openInvoice(id) {
        clear_message();
        clear_message('inv_result_message');
        clear_message('pay_result_message');
        this.#regionName = '';
        this.#includedMemberships = 0;
        this.#additionalMemberships = 0;
        let html = '';
        let tabindex = 200;

        this.#regionYearId = id;
        if (config['debug'] & 1)
            console.log("regionYearId: " + this.#regionYearId);
        let region = exhibits_spaces[this.#regionYearId];
        let regionList = region_list[this.#regionYearId];
        if (config['debug'] & 1) {
            console.log("regionList");
            console.log(regionList);
            console.log("Region Spaces");
            console.log(region);
        }

        this.#regionName = regionList.name;
        let spacePriceName = '';
        this.#totalSpacePrice = 0;

        // fill in the variable items
        document.getElementById("vendor_invoice_title").innerHTML = "<strong>Pay " + this.#regionName + ' Invoice</strong>';

        // refresh the items spaces purchased area
        let ret = drawExhitorTopBlocks('You', exhibitor_spacelist, region, regionList, this.#regionYearId,
            'vendor_inv_approved_for', 'vendor_inv_included', 'vendor_inv_included_mbr');
        this.#includedMemberships = ret[0];
        this.#additionalMemberships = ret[1];
        spacePriceName = ret[2];
        this.#totalSpacePrice = ret[3];
        document.getElementById('vendor_inv_cost').innerHTML = currencyFmt.format(Number(this.#totalSpacePrice).toFixed(2));
        document.getElementById('vendorSpacePrice').value = this.#totalSpacePrice;
        document.getElementById('vendor_inv_region_id').value = this.#regionYearId;

        this.#membershipCostDiv.hidden = (this.#includedMemberships == 0 && this.#additionalMemberships == 0);
        this.#vendorInvoice.show();
        let agNone = document.getElementById('agreeNone');
        if (agNone != null) {
            setTimeout(() => {
                agNone.focus({focusVisible: true});
            }, 600);
        }
    }

    // update invoice for the Cost of Memberships and total Cost when an additional member is started
    updateCost(regionYearId, item) {
        let regionList = region_list[regionYearId];
        let price = Number(regionList.additionalMemPrice);
        let fname = document.getElementById('a_' + item + '_fname').value;
        let cost = 0;
        this.#additionalCost[item] = fname == '' ? 0 : Number(regionList.additionalMemPrice);
        for (var num in this.#additionalCost) {
            cost += this.#additionalCost[num];
        }
        if (config['debug'] & 1)
            console.log('Pre totalSpacePrice: ' + String(cost));
        document.getElementById('vendor_inv_mbr_cost').innerHTML = currencyFmt.format(Number(cost).toFixed(2));
        cost += Number(this.#totalSpacePrice);
        if (config['debug'] & 1)
            console.log('After adding totalSpacePrice: ' + String(cost));
        document.getElementById('vendor_inv_cost').innerHTML = currencyFmt.format(Number(cost).toFixed(2));
    }

    // submit the invoice for payment processing
    makePurchase(token, label) {
        // if square or test, nonce is a string, if strip, its an object
        let nonce = null;
        if (label == 'stripe-confirm')
            nonce = JSON.stringify(token);
        else if (token == 'test_ccnum')
            nonce = document.getElementById(token).value;
        else
            nonce = token;
        this.#token = nonce;
        this.processPay();
    }

    orderValidate() {
        this.#currentOrdinal = 0;
        this.#currentType = 'i';
        this.#formValid = true;
        this.payValidate();
    }

    incrPayValidate() {
        // skip over the current one, it passed
        this.#currentOrdinal++;
        this.payValidate();
    }

    payValidate() {
        clear_message('inv_result_message');
        clear_message('pay_result_message');
        this.#validateMessage = '';
        let numInclUsed = 0;
        let numAddlUsed = 0;
        if (this.#currentType == 'i') {
            while (this.#currentOrdinal < this.#includedMemberships) {
                this.#currentPrefix = 'i_' + this.#currentOrdinal + '_';
                profile = inclProfiles[this.#currentOrdinal];
                if (document.getElementById(this.#currentPrefix + 'fname').value.trim() != '' ||
                    document.getElementById(this.#currentPrefix + 'lname').value.trim() != '') {
                    let message = profile.validate(null, 'inv_result_message', incrPayValidate, payValidate, '', true);
                    if (message == 'stop') // usps is doing it's work, don't proceed
                        return;
                    if (message != '') {
                        this.#formValid = false;
                        this.#validateMessage += '<br/>&nbsp;<br/>For included member ' +  (this.#currentOrdinal + 1) + "<br/>" + message;
                    }
                    numInclUsed++;
                } else {
                    profile.clearNext();
                }
                this.#currentOrdinal++;
            }
            this.#currentType = 'a'
            this.#currentOrdinal = 0;
        }

        while (this.#currentOrdinal < this.#additionalMemberships) {
            this.#currentPrefix = 'a_' + this.#currentOrdinal + '_';
            profile = addlProfiles[this.#currentOrdinal];
            if (document.getElementById(this.#currentPrefix + 'fname').value.trim() != '' ||
                document.getElementById(this.#currentPrefix + 'lname').value.trim() != '') {
                let message = profile.validate(null, 'inv_message', incrPayValidate, payValidate, '', true);
                if (message == 'stop') // usps is doing it's work, don't proceed
                    return;

                if (message != '') {
                    this.#formValid = false;
                    this.#validateMessage += '<br/>&nbsp;<br/>For additional member ' +  (this.#currentOrdinal + 1) + "<br/>" + message;
                }
                numAddlUsed++;
            } else {
                profile.clearNext();
            }
            this.#currentOrdinal++;
        }

        if (!this.#formValid)
            this.#validateMessage += '<br/>&nbsp;';

        if (this.#includedMemberships > 0 && numAddlUsed > 0 && numInclUsed == 0) {
            this.#validateMessage += '<br>You must use all the included memberships before using any of the additional memberships.<br/>&nbsp;';
            this.#formValid = false;
        }

        if (document.getElementById('agent_self')) {
            // validate that an agent is selected
            let agents = document.getElementsByName('agent');
            let selAgent = document.querySelector('input[name="agent"]:checked');
            let agentValue = '';
            if (selAgent)
                agentValue = selAgent.value;
            if (agentValue == '') {
                this.#validateMessage += '<br/>You must chose an on-site agent.';
                this.#formValid = false;
                for (let index = 0; index < agents.length; index++) {
                    agents[index].classList.add('need');
                }
            } else {
                for (let index = 0; index < agents.length; index++)
                    agents[index].classList.remove('need');
            }

            let arRequest = document.getElementById('agent_request_text');
            if (agentValue == 'request') {
                let arText = arRequest.value;
                if (arText == '') {
                    this.#validateMessage += '<br/>You checked that you are making a special request for your agent, but the request field is blank.' +
                        ' Please fill in your agent request.';
                    this.#formValid = false;
                    arRequest.classList.add('need');
                } else {
                    arRequest.classList.remove('need');
                }
            } else {
                arRequest.classList.remove('need');
            }
        }

        if (!this.#formValid) {
            show_message('Please correct the items marked in red to process the payment.' + this.#validateMessage, 'error', 'inv_result_message')
            return;
        }

        this.buildOrder();
    }

    buildOrder() {
        let submitId = document.getElementById('total_with_tax_btn');
        submitId.disabled = true;
        let formData = $('#vendor_invoice_form').serialize()
        clear_message('inv_result_message');
        $.ajax({
            url: 'scripts/spaceOrder.php',
            method: 'POST',
            data: formData,
            success: function (data, textStatus, jqXhr) {
                if (config['debug'] & 1)
                    console.log(data);
                if (data['error']) {
                    show_message(data['error'], 'error', 'inv_result_message');
                    submitId.disabled = false;
                } else if (data['status'] == 'error') {
                    show_message(data['data'], 'error', 'inv_result_message');
                    submitId.disabled = false;
                } else if (data['status'] == 'success') {
                    vendorInvoice.getPaymentInfo(data);
                    return;
                } else {
                    show_message('There was an unexpected error, please email ' + config['vemail'] + ' to let us know.  Thank you.', 'error', 'inv_result_message');
                    submitId.disabled = false;
                }
            }
        });
    }

    getPaymentInfo(data) {
        if (config['debug'] & 1)
            console.log(data);
        let submitId = document.getElementById('total_with_tax_btn');
        submitId.disabled = false;
        if (data.rtn == null) {
            show_message('There was an unexpected error, please email ' + config['vemail'] + ' to let us know.  Thank you.', 'error', 'inv_result_message');
            return;
        }
        this.#vendorInvoice.hide();

        // title of payment modal
        let name = data.results.source == 'artist' ?
            ((data.results.vendor.artistName != null && data.results.vendor.artistName != '') ? data.results.vendor.artistName : data.results.vendor.exhibitorName) :
            data.results.vendor.exhibitorName;
        document.getElementById("vendor_payment_title").innerHTML = "<strong>Pay " + this.#regionName + ' Invoice for ' + name + '</strong>';

        // loop over the taxes computing the output lines
        if (config['debug'] & 1)
            console.log(config.taxRates);
        let taxHtml = '';
        for (let taxid in data.rtn.taxes) {
            let tax = data.rtn.taxes[taxid];
            let taxLabel = config.taxRates[taxid].label;
            let taxTypeof = typeof tax;
            if (!['string', 'number', 'bigint', 'undefined'].includes(taxTypeof))
                tax = tax.tax;

            taxHtml += taxLabel + ': ' + currencyFmt.format(Number(tax).toFixed(2)) + '<br/>\n';
        }

        let html = `
            <div class='row'>
                <div class='col-sm-12'>
                    <h4>Payment Details for ${name}</h4>
                </div>
            </div> 
            <div class="row">
                <div class="col-sm-12" id="vendor_pay_approved_for"></div>
            </div>
            <div class="row">
                <div class="col-sm-auto">
                    Total price for memberships:
                </div>
                <div class="col-sm-auto p-0">
                    <span id='vendor_pay_mbr_cost'></span>
                </div>
            </div>
            <div class='row'>
                <div class='col-sm-auto'>
                    &mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;
                </div>
            </div>
`;
        if (taxHtml != '') {
            html += `
            <div class='row'>
                <div class='col-sm-auto'>
                    Total Pre Tax Order: <span id='vendor_pay_cost'></span>
                </div>
            </div>
            <div class='row'>
                    <div class='col-sm-12' id="vendor_pay_tax_div">${taxHtml}</div> 
                </div>
            </div>
            <div class='row'>
                <div class='col-sm-auto'>
                    &mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;
                </div>
            </div>
            <div class='row'>
                <div class='col-sm-12'>
                    Total Amount Due with Tax: <span id='vendor_pay_total_due'></span>
                </div>
            </div>
`;
        } else {
            html += `
            <div class='row'>
                <div class='col-sm-auto'>
                    &mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;&mdash;
                </div>
            </div>
           <div class='row'>
                <div class='col-sm-12'>
                    Total Amount Due: <span id='vendor_pay_total_due'></span>
                </div>
            </div> 
`;
        }
        html += `
            <div class='row'>
                <div class='col-sm-12'><hr/></div> 
            </div>          
`;

        this.#paymentForDiv.innerHTML = html;
        let region = exhibits_spaces[this.#regionYearId];
        let regionList = region_list[this.#regionYearId];
        let totalSpacePrice = drawExhibitorApprovedSpaces('You', exhibitor_spacelist, region, regionList, 'vendor_pay_approved_for');
        let membershipCost = data.results.preTaxAmt - totalSpacePrice;
        document.getElementById('vendor_pay_mbr_cost').innerHTML = currencyFmt.format(Number(membershipCost).toFixed(2));
        let totalPreOrder = data.results.netAmount;
        let pretaxhtml = document.getElementById('vendor_pay_cost');
        if (pretaxhtml)
            pretaxhtml.innerHTML = currencyFmt.format(Number(totalPreOrder).toFixed(2));
        let totalWithTax = data.rtn.totalAmt;
        document.getElementById('vendor_pay_total_due').innerHTML = currencyFmt.format(Number(totalWithTax).toFixed(2));
        this.#orderData = data;
        this.#totalAmountDue = data.rtn.totalAmt;
        if (this.#totalAmountDue > 0) {
            if (data.rtn.ccType) {
                ccType = data.rtn.ccType;
            }

            if (ccType == 'stripe') {
                this.#currentPaymentIntentId = data.rtn.orderId;
            }

            let id = document.getElementById('card-button');
            if (id)
                id.disabled = false;
            this.#vendorPayment.show();
            if (this.#paymentDiv)
                this.#paymentDiv.hidden = false;
            if (this.#noChargeBtn)
                this.#noChargeBtn.hidden = true;
            startCCPay(totalWithTax * currencyMultiplier, 'vendor_pay_form');
        } else {
            if (this.#paymentDiv)
                this.#paymentDiv.hidden = true;
            if (this.#noChargeBtn)
                this.#noChargeBtn.hidden = false;
            this.#vendorPayment.show();
        }
    }

    processPay() {
        clear_message('inv_result_message');
        clear_message('pay_result_message');

        let data = this.#orderData;

        if (!this.#token)
            this.#token = 'test';

        if (this.#token == 'test_ccnum') {  // this is the test form
            this.#token = document.getElementById(this.#token).value;
        }

        let postData = URLparamsToArray($('#vendor_pay_form').serialize());
        postData['nonce'] = this.#token;
        postData['orderData'] = JSON.stringify(data);
        postData['portalType'] = config.portalType;
        postData['portalName'] = config.portalName;
        postData['action'] = 'spacePayment';
        let submitId = document.getElementById('card-button');
        submitId.disabled = true;
        clear_message('');
        clear_message('inv_result_message');
        clear_message('ccPayMessageDiv');

        let hideElement = this.#vendorPayment;
        this.#payPostData = postData;
        $.ajax({
            url: 'scripts/spacePayment.php',
            method: 'POST',
            data: postData,
            success: processPayComplete,
            error: function (jqXHR, textStatus, errorThrown) {
                if (submitId)
                    submitId.disabled = false;

                ccRestoreBtnTxt();

                showAjaxError(jqXHR, textStatus, errorThrown, 'eiMessageDiv');
                return false;
            },
        });
    }

// pay action complete - a callback from stripe to complete an authorization required transaction
    payActionComplete(paymentIntent, post, payParams) {
        //console.log("completed action");
        //console.log(paymentIntent);
        let id = document.getElementById("card-button");
        if (id)
            id.disabled = true;

        let data = this.#payPostData;
        data.action = 'paymentComplete';
        data.paymentIntent = paymentIntent;
        clear_message('');
        clear_message('inv_result_message');
        clear_message('ccPayMessageDiv');

        $.ajax({
            url: 'scripts/spacePayment.php',
            data: data,
            method: 'POST',
            success: processPayComplete,
            error: function (jqXHR, textStatus, errorThrown) {
                if (id)
                    id.disabled = false;
                ccRestoreBtnTxt();

                showAjaxError(jqXHR, textStatus, errorThrown, 'eiMessageDiv');
                return false;
            },
        });
    }

    processPayComplete(data) {
        if (config['debug'] & 1)
            console.log(data);
        if (data.status == 'next') {
            //console.log('need actions');
            let status = stripe_nextActions(data);
            return;
        }
        if (data['error']) {
            show_message(data['error'], 'error', 'pay_result_message');
            let submitId = document.getElementById('card-button');
            submitId.disabled = false;
            if (data.restoreBtn)
                ccRestoreBtnTxt();
        } else if (data['status'] == 'error') {
            show_message(data['data'], 'error', 'pay_result_message');
            let submitId = document.getElementById('card-button');
            submitId.disabled = false;
            if (data.restoreBtn)
                ccRestoreBtnTxt();
        } else if (data['status'] == 'success') {
            this.#orderData = null;
            this.#vendorPayment.hide();
            let message = (data['message'] + "<p>Welcome to " + config['label'] + " Exhibitor Space. You may contact " + config['vemail'] +
                " with any questions.  One of our coordinators will be in touch to help you get setup.</p>").replace(/\n/g, "<br/>");
            window.location.href = '/index.php?msg=' + encodeURIComponent(message);
            return;
        } else {
            this.#vendorPayment.hide();
            show_message('There was an unexpected error, please email ' + config['vemail'] + ' to let us know.  Thank you.', 'error');
            return;
        }
    }

    orderCancel(doHide = true) {
        let hideElement = this.#vendorPayment;
        clear_message('');
        clear_message('inv_result_message');
        clear_message('ccPayMessageDiv');

        if (this.#orderData == null) {
            if (doHide)
                hideElement.hide();
            return;
        }

        let _this = this;
        $.ajax({
            url: 'scripts/spacePayment.php',
            method: 'POST',
            data: { nonce: 'c', orderData: JSON.stringify(this.#orderData), },
            success: function (data, textStatus, jqXhr) {
                if (config['debug'] & 1)
                    console.log(data);
                if (data['error']) {
                    show_message(data['error'], 'error', 'pay_result_message');
                    let submitId = document.getElementById('card-button');
                    submitId.disabled = false;
                } else if (data['status'] == 'error') {
                    show_message(data['data'], 'error', 'pay_result_message');
                    let submitId = document.getElementById('card-button');
                    submitId.disabled = false;
                } else if (data['status'] == 'success') {
                    _this.#orderData = null;
                    if (doHide)
                        hideElement.hide();
                    resetCCPay(null);
                    show_message(data['message'], 'success');
                    return;
                } else {
                    show_message('There was an unexpected error, please email ' + config['vemail'] + ' to let us know.  Thank you.', 'error', 'inv_result_message');
                    let submitId = document.getElementById('card-button');
                    submitId.disabled = false;
                }
            }
        });
    }
    // update the paid status block to show the confirmed space
    updatePaidStatusBlock() {
        let blockname = region_list[this.#regionYearId].shortname + '_div';
        let blockdiv = document.getElementById(blockname);

        // get the list item for this
        let region_spaces = exhibits_spaces[this.#regionYearId];
        let spaceStatus = ''
        let exSpaceKeys = Object.keys(exhibitor_spacelist);
        for (let exSpaceIdx in exSpaceKeys) {
            if (region_spaces[exSpaceKeys[exSpaceIdx]]) { // space is in our region
                let region = region_spaces[exSpaceKeys[exSpaceIdx]];
                let space = exhibitor_spacelist[exSpaceKeys[exSpaceIdx]];
                if (space.item_purchased) {
                    let timePurchased = new Date(space.time_purchased)
                    spaceStatus += space.requested_description + " in " + this.#regionName + " for " +
                        currencyFmt.format(Number(space.requested_price).toFixed(2)) + " at " + timePurchased + "<br/>";
                }
            }
        }

        if (spaceStatus == '') {
            blockdiv.innerHTML = "<div class='col-sm-auto p-0'><button class='btn btn-primary' onclick = 'exhibitorRequest.openReq(this.#regionYearId, 0);' > Request " +
                this.#regionName + " Space</button></div>";
            return;
        }

        spaceStatus += "<button class='btn btn-primary m-1' onclick='exhibitorReceipt.showReceipt(" + this.#regionYearId + ");' > Show receipt for " +
            this.#regionName + " space</button>";
        if (region_list[this.#regionYearId].portalType == 'artist') {
            spaceStatus += "<button class='btn btn-primary m-1' onclick='auctionItemRegistration.open(" + this.#regionYearId + ");'>" +
                "Open Item Registration for " + config.conid + "</button>";
        }
        blockdiv.innerHTML = '<div class="col-sm-auto p-0">You have purchased:<br/>' + spaceStatus + "</div>";

    }
}

function updateCost(regionYearId, item) {
    if (vendorInvoice == null)
        return;

    vendorInvoice.updateCost(regionYearId, item);
}

function orderValidate() {
    if (vendorInvoice == null)
        return;

    vendorInvoice.orderValidate();
}

function payValidate() {
    if (vendorInvoice == null)
        return;

    vendorInvoice.payValidate();
}

function incrPayValidate() {
    if (vendorInvoice == null)
        return;

    vendorInvoice.incrPayValidate();
}

function orderCancel(doHide) {
    if (vendorInvoice == null)
        return;

    vendorInvoice.orderCancel(doHide);
}

function updatePaidStatusBlock() {
    if (vendorInvoice == null)
        return;

    vendorInvoice.updatePaidStatusBlock();
}

function processPayComplete(data, textStatus, jqXhr) {
    if (vendorInvoice == null)
        return;
    vendorInvoice.processPayComplete(data);
}

function ageChanged(prefix, field) {
    let type = prefix.substring(0, 1);
    let num = Number(prefix.substring(2, prefix.length - 1));
    let profile = null;
    if (type == 'i')
        profile = inclProfiles[num];
    else
        profile = addlProfiles[num];

    if (profile == null)
        return;

    age = document.getElementById(prefix + field).value;
    profile.setAge(age);
}

function buildOrder(doHide) {
    if (vendorInvoice == null)
        return;
    vendorInvoice.buildOrder(doHide);
}

function pay(doHide) {
    if (vendorInvoice == null)
        return;
    vendorInvoice.processPay();
}
