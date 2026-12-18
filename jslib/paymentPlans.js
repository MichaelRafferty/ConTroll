// common Payment Plana - routines for creating, managing and paying payment plans

var paymentPlans = null;

class PaymentPlans {
    // payment plan rules
    #paymentPlan = null;
    #matchingPlans = {};
    #hasTaxes = false;
    #taxAmt = 0;
    #reduction = 0;

    // account holder payment plan items
    #payorPlan = null;
    #payorPlanPayments = null
    #payPlanModal = null;
    #payPlanTitle = null;
    #payPlanBody = null;
    #payPlanSubmit = null;
    #planPaymentAmount = null;
    #planPaymentMinPayment = null;
    #planPaymentBalanceDue = null;
    #planPaymentPayorPlanId = null;
    #planPaymentPayorPlanName = null;

    // customize plan items
    #customizePlanModal = null;
    #customizePlanTitle = null;
    #customizePlanBody = null;
    #customizePlanSubmit = null;
    #computedPlan = null;
    #computedOrig = null;

// currency
    #locale = 'en-us';
    #currencyFmt = null;

    constructor() {
        this.#locale = config.locale;
        this.#currencyFmt = new Intl.NumberFormat(this.#locale, {
            style: 'currency',
            currency: config.currency,
        });

        this.#matchingPlans = {};
        let id = document.getElementById('customizePlanModal');
        if (id) {
            this.#customizePlanModal = new bootstrap.Modal(id, {focus: true, backdrop: 'static'});
            this.#customizePlanTitle = document.getElementById('customizePlanTitle');
            this.#customizePlanBody = document.getElementById('customizePlanBody');
            this.#customizePlanSubmit = document.getElementById('customizePlanSubmit');
        }
        id = document.getElementById('payPlanModal');
        if (id) {
            this.#payPlanModal = new bootstrap.Modal(id, {focus: true, backdrop: 'static'});
            this.#payPlanTitle = document.getElementById('payPlanTitle');
            this.#payPlanBody = document.getElementById('payPlanBody');
            this.#payPlanSubmit = document.getElementById('payPlanSubmit');
        }
    }

    // get functions
    getTaxAmt() {
        return this.#taxAmt;
    }

    getReduction() {
        return this.#reduction;
    }

    // plansEligible: for which plans is a current cart eligible
    plansEligible(purchased = null, space = null) {
        let nonPlanAmt;
        let planAmt;
        let notInPlanItems;
        // any plans in the system?
        let keys = Object.keys(paymentPlanList);
        if (keys.length == 0)
            return false;

        let matched = 0;
        this.#hasTaxes = false;
        this.#taxAmt = 0;
        this.#reduction = 0;

        if (purchased != null && purchased.length > 0) {
            // loop over purchased setting netAmount for the later calculation
            for (let mrow in purchased) {
                let mem = purchased[mrow];
                if (mem.status != 'unpaid') // can't add anything without a balance due to a plan, and plan is already covered in a different plan
                    continue;
                let taxType = mem.taxable == 'N' ? 'nontaxMem' : 'taxableMem';
                let amount = Number(mem.price) - Number(mem.paid);
                let reduction = 0;
                if (config.inclusiveTax == 1 && amount > 0) {
                    for (let trow in config.taxRates) {
                        let rate = config.taxRates[trow];
                        if (rate.taxType == 'E' || rate.rate == 0)
                            continue;
                        if (rate.taxItems[taxType].taxable == 'N')
                            continue;

                        let ded = (amount - (amount / (1 + (rate.rate/100))));

                        reduction += Math.round(ded * 100) / 100;
                    }
                }
                purchased[mrow].netAmount = Math.round((amount - reduction) * 100) / 100;
                this.#reduction += reduction;

                // now compute the tax for this item
                let tax = 0;
                for (let trow in config.taxRates) {
                    let rate = config.taxRates[trow];
                    if (rate.taxItems[taxType].taxable == 'Y') {
                        tax += Math.round(purchased[mrow].netAmount * rate.rate) / 100;
                    }
                }
                purchased[mrow].taxes = Math.round((tax) * 100) / 100;
                this.#taxAmt += purchased[mrow].taxes;
            }
            this.#taxAmt = Math.round((this.#taxAmt) * 100) / 100;
            this.#reduction = Math.round((this.#reduction) * 100) / 100;
            if (this.#taxAmt > 0)
                this.#hasTaxes = true;
        }

        for (let prow in keys) {
            let plan = paymentPlanList[keys[prow]];

            // compute the plan and the not plan amount for this plan
            planAmt = 0;
            nonPlanAmt = 0;
            notInPlanItems = '';

            if (purchased != null && purchased.length > 0) {
                for (let mrow in purchased) {
                    let mem = purchased[mrow];
                    if (mem.status != 'unpaid') // can't add anything without a balance due to a plan, and plan is already covered in a different plan
                        continue;

                    let eligible = false;
                    if (plan.catList != null && plan.catList.length > 0) {
                        if (plan.catListArray.indexOf(mem.memCategory.toString()) != -1)
                            eligible = true;
                    }

                    if (plan.memList != null && plan.memList.length > 0) {
                        if (plan.memListArray.indexOf(mem.memId.toString()) == -1)
                            eligible = true;
                    }

                    if (plan.excludeList != null && plan.excludeList.length > 0) {
                        if (plan.excludeListArray.indexOf(mem.memId.toString()) != -1)
                            eligible = false;
                    }

                    // ignore coupon discount, it's handled later in the calc
                    if (eligible) {
                        planAmt += mem.netAmount;
                    } else {
                        nonPlanAmt += mem.netAmount;
                        notInPlanItems += '<br/>' + mem.fullName + ', ' + mem.label + ', ' +
                            this.#currencyFmt.format((Number(mem.price) - (Number(mem.paid) + Number(mem.couponDiscount))).toFixed(2));
                    }
                }
            }

            if (space != null) {
                console.log("Not yet for space payments in plan");
            }

            if (typeof coupon != 'undefined' && coupon != null) {
                 let cartDiscount = 0;
                if (typeof portal !== 'undefined' && portal != null) {
                    let portalDiscount = coupon.portalComputeCouponDiscount();
                    cartDiscount = portalDiscount.discount;
                }
                planAmt -= cartDiscount;
            }

            planAmt = Math.round(planAmt * 100.0) / 100.0;
            nonPlanAmt = Math.round(nonPlanAmt * 100.0) / 100.0;

            // now handle the rules for this plan once we have all the amounts
            let downPayment = Math.round(Number(plan.downPercent) * planAmt) / 100.0;
            if (Number(plan.downAmt) > downPayment)
                downPayment = Number(plan.downAmt);
            // can they reduce the plan down payment by the amount due today for non plan amounts
            if (plan.downIncludeNonPlan == 'Y') {
                downPayment -= nonPlanAmt;
                if (downPayment < 0)
                    downPayment = 0;
            }

            if ((downPayment + Number(plan.minPayment)) >= planAmt) // not eligible for plan
                continue;

            let dueToday = nonPlanAmt + downPayment + this.#taxAmt;
            let balanceDue = planAmt - downPayment;

            // compute maximum number of payments allowd
            // first get the number of weeks between now and the pay by date
            let pbDate = new Date(plan.payByDate);
            let today = new Date();
            let diff = Math.floor((pbDate.getTime() - today.getTime()) / (1000 * 3600 * 24)); // milliseconds to days and no fractional days

            let numPayments = Math.floor(diff / 7);  // max one per week
            if (numPayments <= 0)
                continue;   // has to be time for at least one payment beyond down payment

            // limit to the max allowed for this plan.
            if (numPayments > Number(plan.numPaymentMax))
                numPayments = Number(plan.numPaymentMax);
            let maxPayments = numPayments; // at this point this is time to payoff limited
            // limit to min payment amount, but if allowed allow the last payment to be less
            let computedNumPayments = Math.floor(balanceDue / Number(plan.minPayment));
            if (computedNumPayments * Number(plan.minPayment) != balanceDue && plan.lastPaymentPartial == 'Y') {
                // allow one more partial payment
                computedNumPayments++;
            }

            if (computedNumPayments > maxPayments)
                computedNumPayments = maxPayments; // limit it to fitting in time frame if the payment size allows too many payments
            else
                maxPayments = computedNumPayments; // limit max to number of payments by amount limit

            numPayments = computedNumPayments; // set the payments to the amount divisor limited to max
            // has to be at least one payment
            if (maxPayments < 1)
                continue;

            // days between payments, range: 7-30
            let daysBetween = Math.floor(diff / numPayments);
            if (daysBetween > 30)
                daysBetween = 30;
            else if (daysBetween < 7)
                daysBetween = 7;

            let paymentAmt = Math.ceil(100 * balanceDue / numPayments) / 100;
            let finalPaymentAmt = paymentAmt;
            if (paymentAmt < Number(plan.minPayment)) {
                paymentAmt = Number(plan.minPayment);
                finalPaymentAmt = balanceDue - (numPayments - 1) * paymentAmt;
            }

            this.#matchingPlans[plan.id] = {
                id: plan.id, plan: plan,
                planAmt: planAmt, nonPlanAmt: nonPlanAmt, downPayment: downPayment, dueToday: dueToday, maxPayments: maxPayments, daysBetween: daysBetween,
                balanceDue: balanceDue, paymentAmt: paymentAmt, finalPaymentAmt: finalPaymentAmt, numPayments: numPayments, taxAmt: this.#taxAmt,
                notInPlanItems: notInPlanItems != '' ?  'Not in Plan:' + notInPlanItems : '',
            }
            matched++;
        }
        if (config.debug & 4) console.log(this.#matchingPlans);
        return matched > 0;
    }

    // getMatchingPlans - return the array of plans as a copy so it cannot modify the original ones due to javascript pass object by reference
    getMatchingPlans() {
        if (this.#matchingPlans != null)
            return make_copy(this.#matchingPlans);

        return null;
    }

    // isMatchingPlans - return true/false if there are any matching payment plans available for this 'cart'
    isMatchingPlans() {
        if (!this.#matchingPlans)
            return false;

        let keys = Object.keys(this.#matchingPlans);
        return keys.length > 0;
    }

    // getMatchingPlansHTML - return the HTML for the modal popup for choose plan
    getMatchingPlansHTML(from) {
        if (!this.#matchingPlans)
            return '';

        let keys = Object.keys(this.#matchingPlans);
        if (keys.length == 0)
            return '';

        let taxStr = this.#hasTaxes ? ' Including Taxes' : '';

        let html = '<div class="row mt-2"><div class="col-sm-12"><b>Payment Plans Available:</b></div>' + `
    <div class="row">
        <div class="col-sm-2"></div>
        <div class="col-sm-1" style='text-align: right;'><b>Non Plan Amount</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Plan Amount</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Minimum Down Payment</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Due Today` + taxStr + `</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Balance Due</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Maximum Number Payments</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Max Days Between Payments</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Minimum Payment Amount</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Final Payment Amount</b></div>
        <div class="col-sm-1"><b>Must Pay In Full By</b></div>
    </div>
`;

        for (let row in keys) {
            let match = this.#matchingPlans[keys[row]];
            let plan = match.plan;

            html += `
    <div class="row">
        <div class="col-sm-1  ms-0 me-0">
`;
            html += '<button class="btn btn-sm btn-primary pt-0 pb-0 ms-0 me-0" onclick="paymentPlans.selectPlan(' +
                keys[row] + ",'" + from + "'" + ');">' +
                'Select As Shown Plan<br/>' + plan.name + `</button>
        </div>
        <div class="col-sm-1 ms-0 me-0">
`;

            if (plan.modify == 'Y') {
                html += '<button class="btn btn-sm btn-primary pt-0 pb-0 ms-0 me-0" onclick="paymentPlans.customizePlan(' +
                    keys[row] + ",'" + from + "'" + ');">' +
                    'Customize Plan<br/>' + plan.name + '</button>';
            }
            html += `
        </div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.nonPlanAmt.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.planAmt.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.downPayment.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.dueToday.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.balanceDue.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + match.maxPayments + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + match.daysBetween + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.paymentAmt.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.finalPaymentAmt.toFixed(2)) + `</div>
        <div class="col-sm-1">` + plan.payByDate + `</div>
    </div>
    <div class="row` + (match.notInPlanItems != '' ? '' : ' mb-3') + `">
        <div class="col-sm-1"></div>
        <div class="col-sm-10">` + plan.description + `</div>
    </div>
`;
            if (match.notInPlanItems != '') {
                html += '<div class="row mb-4"><div class="col-sm-2"></div><div class="col-sm-10">' + match.notInPlanItems + '</div></div>';
            }
        }
        return html;
    }

    // select this plan - build data structures and create the plan
    selectPlan(planId, from) {
        clear_message();
        clear_message('customizePlanMessageDiv');

        let match = make_copy(this.#matchingPlans[planId]);
        let plan = match.plan;
        if (config.debug & 2) {
            console.log('planId: ' + planId + ', from: ' + from);
            console.log("this.#matchingPlans");
            console.log(this.#matchingPlans);
            console.log("match");
            console.log(match);
        }


        match.totalAmountDue = (match.nonPlanAmt + match.planAmt + match.taxAmt).toFixed(2) ;
        match.currentPayment = (match.nonPlanAmt + match.downPayment + match.taxAmt).toFixed(2);
        match.daysBetween = match.daysBetween;
        match.paymentAmt = match.paymentAmt.toFixed(2);
        match.finalPaymentAmt = match.finalPaymentAmt.toFixed(2); 
        match.balanceDue = match.balanceDue.toFixed(2) ;
        match.downPayment = match.downPayment.toFixed(2) ;
        match.dueToday = match.dueToday.toFixed(2);
        match.new = true;
        portal.makeOrder(match);
    }

    // customize plans items - fill in the modal and display it
    customizePlan(planId, from) {
        clear_message();
        clear_message('customizePlanMessageDiv');

        this.#computedPlan = make_copy(this.#matchingPlans[planId]);
        this.#computedOrig = make_copy(this.#matchingPlans[planId]);
        let match = this.#computedPlan;
        let plan = match.plan;
        if (config.debug & 2) {
            console.log('planId: ' + planId + ', from: ' + from);
            console.log("this.#matchingPlans");
            console.log(this.#matchingPlans);
            console.log("match");
            console.log(match);
        }

        if (this.#customizePlanModal == null) {
            switch (from) {
                case 'portal':
                    show_message("Plans not available right now", 'warn', 'payDueMessageDiv');
                    break;
            }
            return;
        }

        let html = '';

        // buld contents of page
        html += `
        <div class="row">
            <div class="col-sm-auto"><h3>Customize the "` + plan.name + `" payment plan </h3></div>
        </div>
        <div class="row">
            <div class="col-sm-1"></div>
            <div class="col-sm-10">` + plan.description + `</div>
        </div>
`;
        if (match.notInPlanItems != '') {
            html += '<div class="row mb-2"><div class="col-sm-2"></div><div class="col-sm-10">' + match.notInPlanItems + '</div></div>';
        }
        html += `
    <div class="row">
        <div class="col-sm-1" style='text-align: right;'><b>Non Plan Amount</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Plan Amount</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Down Payment</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Due Today</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Balance Due</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Number Payments</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Days Between</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Payment Amount</b></div>
        <div class="col-sm-1" style='text-align: right;'><b>Final Payment Amount</b></div>
        <div class="col-sm-2"><b>Must Pay In Full By</b></div>
    </div>
    <form id="customizePlanForm" class='form-floating' onsubmit='return false;'>
    <div class="row">
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.nonPlanAmt.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>` + this.#currencyFmt.format(match.planAmt.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>
            <input type="number" class='no-spinners' inputmode="numeric" id="downPayment" name="downPayment" style="width: 8em;" placeholder="down payment" ` +
            'min="' + match.downPayment.toFixed(2) + '" max="' + match.planAmt.toFixed(2) + '" value="' + match.downPayment.toFixed(2) +
            `" onchange="paymentPlans.recompute('p');"/>
        </div>
        <div class="col-sm-1" style='text-align: right;' id="dueToday">` + this.#currencyFmt.format(match.dueToday.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;' id="balanceDue">` + this.#currencyFmt.format(match.balanceDue.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;'>`;
        if (match.maxPayments > 1) {
            html += `<input type="number" class='no-spinners' inputmode="numeric" id="numPayments" name="numPayments" style="width: 3em;" placeholder="max pmts" ` +
                'min="1" max="' + match.maxPayments + '" value="' + match.numPayments + `" onchange="paymentPlans.recompute('n');"/>`;
        } else {
            html += match.maxPayments;
        }
        html += `</div>
        <div class="col-sm-1" style='text-align: right;'>
            <input type="number" class='no-spinners' inputmode="numeric" id="daysBetween" name="daysBetween" style="width: 3em;" placeholder="days" ` +
            'min="7" max="' + match.daysBetween + '" value="' + match.daysBetween + `" onchange="paymentPlans.recompute('d');"/>
        </div>
        <div class="col-sm-1" style='text-align: right;' id="paymentAmt">` + this.#currencyFmt.format(match.paymentAmt.toFixed(2)) + `</div>
        <div class="col-sm-1" style='text-align: right;' id="finalPaymentAmt">` + this.#currencyFmt.format(match.finalPaymentAmt.toFixed(2)) + `</div>
        <div class="col-sm-2">` + plan.payByDate + `</div>
    </div>
    <div class="row">
        <div class="col-sm-2"></div>
        <div class="col-sm-1" style='text-align: right;'>Min: ` + this.#currencyFmt.format(this.#computedOrig.downPayment.toFixed(2)) + `</div>
        <div class="col-sm-2"></div>
        <div class="col-sm-1" style='text-align: right;'>`;
        if (match.maxPayments > 1) {
            html += 'Max: ' + this.#computedOrig.maxPayments;
        }
        html += `</div>
        <div class="col-sm-1" style='text-align: right;'>7-30</div>
    </div>
    </form>
</div>
`;

        switch (from) {
            case 'portal':
                portal.closePaymentDueModal();
                break;
        }

        this.#computedPlan.totalAmountDue = (match.nonPlanAmt + match.planAmt).toFixed(2);
        this.#computedPlan.currentPayment = (match.nonPlanAmt + match.downPayment).toFixed(2);
        this.#computedPlan.numPayments = match.maxPayments;
        this.#computedPlan.daysBetween = match.daysBetween;
        this.#computedPlan.paymentAmt = match.paymentAmt.toFixed(2);
        this.#computedPlan.balanceDue = match.balanceDue.toFixed(2);
        this.#computedPlan.downPayment = match.downPayment.toFixed(2);

        this.#customizePlanBody.innerHTML = html;
        this.#customizePlanSubmit.innerHTML = 'Create Plan and pay amount due today of ' + this.#computedPlan.currentPayment;
        this.#customizePlanModal.show();
    }

    // recompute - onchange from customize payment plan modal popup - when one field changes, recompute what else changes on the screem and update the class variables
    recompute(field) {
        clear_message('customizePlanMessageDiv');

        let downPaymentField = document.getElementById("downPayment");
        let balanceDueField = document.getElementById("balanceDue");
        let dueTodayField = document.getElementById("dueToday");
        let numPaymentsField = document.getElementById("numPayments");
        let daysBetweenField = document.getElementById("daysBetween");
        let paymentAmtField = document.getElementById("paymentAmt");
        let finalPaymentField = document.getElementById("finalPaymentAmt");
        let plan = this.#computedOrig.plan;
        let paymentAmt = this.#computedPlan.paymentAmt;
        let finalPaymentAmt = this.#computedPlan.finalPaymentAmt;
        let balanceDue = this.#computedPlan.balanceDue;
        let maxPayments = this.#computedPlan.maxPayments;

        let down = downPaymentField.value;
        let numPayments = numPaymentsField.value;
        let days = daysBetweenField.value;
        let messageHTML = '';

        if (config.debug & 4) {
            console.log('field: ' + field + ', days: ' + days + ', numPayments: ' + numPayments + ', days: ' + days);
        }

        let pbDate = new Date(this.#computedOrig.plan.payByDate);
        let today = new Date();
        let diff = Math.floor((pbDate.getTime() - today.getTime()) / (1000 * 3600 * 24)); // milliseconds to days and no fractional days

        // now recompute based on what they changed, trying to old that value to what is possible
        switch (field) {
            case 'p': // down payment
                // validate range
                if (down < this.#computedOrig.downPayment) {
                    down = this.#computedOrig.downPayment;
                    messageHTML += "Adjusted down payment to not be lower than " +
                        this.#currencyFmt.format(Number(this.#computedOrig.downPayment).toFixed(2)) + "<br/>";
                }
                if (down > (this.#computedOrig.planAmt - plan.minPayment)) { // force at least one payment of the minimum payment amount
                    down = this.#computedOrig.planAmt - plan.minPayment;
                    messageHTML += "Down payment adjusted to allow for one payment greater than the plan minimum payment of " +
                        this.#currencyFmt.format(Number(plan.minPayment).toFixed(2)) + "<br/>";
                }
                // recompute balance due
                balanceDue = this.#computedPlan.planAmt - down;
                // recompute number of payments max
                let computedNumPayments = Math.floor(balanceDue / plan.minPayment);
                if (computedNumPayments * Number(plan.minPayment) != balanceDue && plan.lastPaymentPartial == 'Y') {
                    // allow one more partial payment
                    computedNumPayments++;
                }
                // if this is less payments than already set for this days between, lower the number of payments
                if (computedNumPayments < numPayments)
                    numPayments = computedNumPayments;
                // with new down payment, compute payment amount
                paymentAmt = Math.ceil(100 * balanceDue / numPayments) / 100;
                if (paymentAmt < plan.minPayment) {
                    paymentAmt = plan.minPayment;
                    numPayments = Math.floor(balanceDue / paymentAmt);
                    if (numPayments * Number(paymentAmt) != balanceDue && plan.lastPaymentPartial == 'Y') {
                        // allow one more partial payment
                        numPayments++;
                    }
                }
                finalPaymentAmt = balanceDue - (numPayments - 1) * paymentAmt;
                break;
            case 'n': // number of payments
                // range check
                if (numPayments < 1) {
                    numPayments = 1;
                    messageHTML += "Number of payments must be at least one<br/>";

                }
                if (numPayments > this.#computedOrig.maxPayments) {
                    numPayments = this.#computedOrig.maxPayments;
                    messageHTML += "Number of payments adjusted to not exceed plan maximum of " + this.#computedOrig.maxPayments + "<br/>";
                }

                // new payment amount
                paymentAmt = Math.ceil(100 * balanceDue / numPayments) / 100;

                // new days between payments
                if ((numPayments * days) > diff)
                    days = Math.floor(diff / numPayments);
                if (days > 30)
                    days = 30;
                if (days < 7)
                    days = 7;

                if (paymentAmt < plan.minPayment)
                    paymentAmt = plqn.minPayment;
                finalPaymentAmt = balanceDue - (numPayments - 1) * paymentAmt;
                break;
            case 'd': // days between
                // validate range
                if (days > 30) {
                    messageHTML += "Adjusted days between to plan maximum<br/>";
                    days = 30;
                }
                if (days < 7) {
                    days = 7;
                    messageHTML += "The shortest interval between payments is one week<br/>";
                }
                // compute number of payments to make this work, limiting to max in range from passed in maxPayments
                let newNumPayments = Math.ceil(diff / days);
                if (newNumPayments < numPayments) {
                    numPayments = newNumPayments;
                    messageHTML += "The days between payments exceeds the pay by date, adjusting the number of payments</br>";
                }
                if (numPayments > this.#computedOrig.maxPayments) {
                    numPayments = this.#computedOrig.maxPayments;
                }
                // given the number of payments, compute the payment amount
                paymentAmt = Math.ceil(100 * balanceDue / numPayments) / 100;
                if (paymentAmt < plan.minPayment) {
                    // too many payments
                    paymentAmt = plqn.minPayment;
                    numPayments = Math.floor(balanceDue / paymentAmt);
                    if (numPayments * Number(paymentAmt) != balanceDue && plan.lastPaymentPartial == 'Y') {
                        // allow one more partial payment
                        numPayments++;
                    }
                }
                finalPaymentAmt = balanceDue - (numPayments - 1) * paymentAmt;
                break;
        }

        // update the plan
        this.#computedPlan.balanceDue = Number(balanceDue).toFixed(2);
        this.#computedPlan.downPayment = Number(down).toFixed(2);
        this.#computedPlan.numPayments = numPayments;
        this.#computedPlan.daysBetween = days;
        this.#computedPlan.paymentAmt = paymentAmt;
        this.#computedPlan.finalPaymentAmt = finalPaymentAmt;

        // update the screen
        downPaymentField.value = Number(down).toFixed(2);
        balanceDueField.innerHTML = this.#currencyFmt.format(Number(balanceDue).toFixed(2));
        dueTodayField.innerHTML = this.#currencyFmt.format(Number(dueToday).toFixed(2));
        numPaymentsField.value = numPayments;
        daysBetweenField.value = days;
        paymentAmtField.innerHTML = this.#currencyFmt.format(Number(paymentAmt).toFixed(2));
        finalPaymentField.innerHTML = this.#currencyFmt.format(Number(finalPaymentAmt).toFixed(2));

        this.#computedPlan.currentPayment = Number(this.#computedOrig.nonPlanAmt) + Number(down);
        dueTodayField.innerHTML = this.#currencyFmt.format(this.#computedPlan.currentPayment.toFixed(2));
        this.#customizePlanSubmit.innerHTML = 'Create Plan and pay amount due today of ' +
            this.#currencyFmt.format(this.#computedPlan.currentPayment.toFixed(2));
        if (messageHTML != '')
            show_message(messageHTML, 'warn', 'customizePlanMessageDiv');
    }

    // makePlan - create the plan and bring up the payment screen to pay for it
    makePlan(calledFrom) {
        if (this.#computedPlan == null) {
            if (config.debug) console.log("makeplan(" + calledFrom + ") called, with no computed plan???");
            return; // no plan to pay, why are we here?
        }
        this.#customizePlanModal.hide();
        let plan = make_copy(this.#computedPlan);
        plan.new = true;
        portal.makeOrder(plan);
    }

    // payPlan - make a payment against a plan
    payPlan(payorPlanId, minAmt, balanceDue) {
        if (config.debug) console.log("trying to pay plan " + payorPlanId);
        let payorPlan = payorPlans[payorPlanId];
        let payments = payorPlan['payments'];
        let numPmts = 0;
        let plan = paymentPlanList[payorPlan.planId];
        if (config.debug) {
            console.log("payorPlan");
            console.log(payorPlan);
            if (payments) {
                console.log("payments");
                console.log(payments);
            } else
                console.log('no payments');
        }

        minAmt = Number(minAmt);
        balanceDue = Number(balanceDue);

        this.#planPaymentAmount = minAmt;
        this.#planPaymentMinPayment = minAmt;
        this.#planPaymentBalanceDue = balanceDue;
        this.#planPaymentPayorPlanId = payorPlanId;
        this.#planPaymentPayorPlanName = plan.name;

        let html = `
    <div class="row mt-3">
        <div class="col-sm-auto"><h3>Make a payment against the ` + plan.name + ` payment plan </h3></div>
    </div>
    <div class="row">
        <div class="col-sm-2" style='text-align: right;'>Balance Due:</div>
        <div class="col-sm-1 ms-2" style='text-align: right;'>` + this.#currencyFmt.format(balanceDue.toFixed(2)) + `</div>
    </div>
    <div class="row">
        <div class="col-sm-2" style='text-align: right;'>Payment Amount:</div>
        <div class="col-sm-1 ms-2" style='text-align: right;'>
            <input type="number" class='no-spinners' inputmode="numeric" id="newPaymentAmt" name="newPaymentAmt" style="width: 8em;" placeholder="amount" ` +
            'min="' + minAmt.toFixed(2) + '" max="' + balanceDue.toFixed(2) + '" value="' + minAmt.toFixed(2) +
            `" onchange="paymentPlans.updatePaymentAmt();"/>
    </div>
`;

        this.#payPlanBody.innerHTML = html;
        this.#payPlanSubmit.innerHTML = 'Make Plan Payment of ' + this.#currencyFmt.format(minAmt.toFixed(2));
        this.#payPlanModal.show();
    }


    // update the amount to pay and submit button
    updatePaymentAmt() {
        let id = document.getElementById("newPaymentAmt");
        let paymentAmt = Number(id.value);
        let retVal = true;

        clear_message('payPlanMessageDiv');

        if (paymentAmt < this.#planPaymentMinPayment) {
            show_message("Payment less than minimum allowed, set to " + this.#currencyFmt.format(this.#planPaymentMinPayment.toFixed(2)),
                'warn', 'payPlanMessageDiv');
            paymentAmt = this.#planPaymentMinPayment.toFixed(2);
            retVal = false;
        } else if (paymentAmt > this.#planPaymentBalanceDue) {
            show_message("Payment greater than balance due, set to " + this.#currencyFmt.format(this.#planPaymentBalanceDue.toFixed(2)),
                'warn', 'payPlanMessageDiv');
            paymentAmt = this.#planPaymentBalanceDue.toFixed(2);
            retVal = false;
        }

        this.#planPaymentAmount = Number(paymentAmt).toFixed(2);
        id.value = this.#planPaymentAmount;
        this.#payPlanSubmit.innerHTML = 'Make Plan Payment of ' + paymentAmt;
        document.getElementById('paymentPlans')
        return retVal;
    }

    // makePlanPayment - make the plan payment
    makePlanPayment(from) {
        if (this.updatePaymentAmt() == false)
            return;

        this.#payPlanModal.hide();
        switch (from) {
            case 'portal':
                let existingPlan = make_copy(payorPlans[this.#planPaymentPayorPlanId]);
                portal.makePlanPayment(existingPlan, this.#planPaymentPayorPlanName, this.#planPaymentAmount,
                    this.#planPaymentAmount > this.#planPaymentMinPayment, this.#planPaymentAmount >= this.#planPaymentBalanceDue);
                break;
            default:
                console.log('make plan payment: invalid from of ' + from);
                break;
        }
    }
}
