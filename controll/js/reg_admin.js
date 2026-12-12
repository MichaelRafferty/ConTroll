// globals for the regadmin tabs
current = null;
next = null;
mem = null;
merge = null;
customText = null;
policy = null;
interests = null;
rules = null;
conroles = null;
configEditor = null;
checkConfigReload = true;
conid = null;
editPreviewClass = null;
memLabels = null;
memLabelsIdx = null;
memLabelsNext = null;
memLabelsNextIdx = null;
curRegListSearch = '';
// debug meaning
//  1 = console.logs
//  2 = show hidden table fields
//  4 = show hidden div
debug = 0;

var registrationtable = null;
var category = null;
var type = null;
var price = null;
var label = null;
var age = null;
var coupon = null;
var statusTable = null;
var typefilter = null;
var catfilter = null;
var agefilter = null;
var pricefilter = null;
var labelfilter = null;
var couponfilter = null;
var statusfilter = null;
var changeModal = null;
var receiptModal = null;
var recepitEmailAddress = null;
var find_result_table = null;
var testdiv = null;
var conid = 0;
var reglistDiv = null;
var currencyFmt = null;
var limitConid = null;

// changes items
var changeMemberships = [];
var changeList = [];
var denyRevoke = ['rolled-over', 'cancelled','refunded', 'transferred'];
var denyTransfer = ['rolled-over', 'cancelled','refunded', 'transferred'];
var allowRolloverCategories = ['standard','freebie','upgrade','yearahead'];
var currentIndex = null;
var currentRow = null;
var transferSearchDiv = null;
var changeRowdata = null;
var changeBodyDiv = null;
var transferFromNameDiv = null;
var transferFromRegistrationDiv = null
var transferNameSearchField = null;
var rolloverDiv = null;
var rolloverSelect = null;
var changeDirection = null;
var editRegDiv = null;
var editRegLabel = null;
var editMemSelect = null;
var editOrigMemlabel = null;
var editNewPrice = null;
var editOrigPrice = null;
var editNewNetPrice = null;
var editNewTotalTax = null;
var editOrigNetPrice = null;
var editOrigTotalTax = null;
var editNewRegPrice = null;
var editNewPaid = null;
var editOrigPaid = null;
var editNewCoupon = null;
var editOrigCoupon = null;
var editNewCouponDiscount = null;
var editOrigCouponDiscount = null;
var editStatusSelect = null;
var editOrigStatus = null;
var editSaveOverride = null;

// history items
var historyModal = null;
var historyTitle = null;
var historyDiv = null;
var historyRow = null;

// notes class
var notes = null;
var fileManager = null;



// initialization at DOM complete
window.onload = function initpage() {
    currencyFmt = new Intl.NumberFormat(config.locale, {
        style: 'currency',
        currency: config.currency,
    });
    conid = config.conid;
    id = document.getElementById('changeModal');
    if (id != null) {
        changeModal = new bootstrap.Modal(id, { focus: true, backdrop: 'static' });
        changeBodyDiv = document.getElementById("change-body-div");
        transferSearchDiv = document.getElementById("transfer-search-div");
        transferFromNameDiv = document.getElementById("transfer_from");
        transferFromRegistrationDiv = document.getElementById('transfer_registration');
        transferNameSearchField = document.getElementById('transfer_name_search');
        rolloverDiv = document.getElementById('rollover-div');
        rolloverSelect = document.getElementById('rollover_select');
        editRegDiv = document.getElementById("editReg-div");
        editRegLabel = document.getElementById("edit_registration_label");
        editMemSelect = document.getElementById("edit_memSelect");
        editOrigMemlabel = document.getElementById("edit_origMemLabel");
        editNewPrice = document.getElementById("edit_newPrice");
        editNewNetPrice = document.getElementById("edit_newNetPrice");
        editNewTotalTax = document.getElementById("edit_newTotalTax");
        editOrigPrice = document.getElementById("edit_origPrice");
        editOrigNetPrice = document.getElementById("edit_origNetPrice");
        editOrigTotalTax = document.getElementById("edit_origTotalTax");
        editNewRegPrice = document.getElementById("edit_newRegPrice");
        editNewPaid = document.getElementById("edit_newPaid");
        editOrigPaid = document.getElementById("edit_origPaid");
        editNewCoupon = document.getElementById("edit_newCoupon");
        editOrigCoupon = document.getElementById("edit_origCoupon");
        editNewCouponDiscount = document.getElementById("edit_newCouponDiscount");
        editOrigCouponDiscount = document.getElementById("edit_origCouponDiscount");
        editStatusSelect = document.getElementById("edit_statusSelect");
        editOrigStatus = document.getElementById("edit_origStatus");
        editSaveOverride = document.getElementById("edit_saveOverride");
    }

    id = document.getElementById('receipt');
    if (id != null) {
        receiptModal = new bootstrap.Modal(id, { focus: true, backdrop: 'static' });
        $('#receipt').on('hide.bs.modal', function () {
            recepitEmailAddress = null;
        });
    }

    notes = new Notes('', config.userid);

    id = document.getElementById('history');
    if (id != null) {
        historyModal = new bootstrap.Modal(id, { focus: true, backdrop: 'static' });
        historyTitle = document.getElementById('historyTitle');
        historyDiv = document.getElementById('history-div');
    }

    testdiv = document.getElementById('test');
    reglistDiv = document.getElementById('reglist-csv-div');

    // set up the restrict to search field for listen

    id = document.getElementById("regListSearch");
    if (id) {
        id.addEventListener('keyup', (e) => {
            if (e.code === 'Enter') getData('s');
        });
    }
    fileManager = new FileManager();

    // get listeners for price break time series key press
    for (let i = 0; i < 9; i++) {
        let cell = document.getElementById("EMLTS" + i + "_Price");
        if (cell)
            cell.addEventListener("keydown", enterPressedPrice);
        else
            console.log("Cell not found: EMLTS" + i + "_Price");
    }
}

// filters for RegistrationList
// click functions to toggle a single row in a filter
function catclicked(e, cell) {
    let filtercell = cell.getRow().getCell("memCategory");
    let value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("category", "in", catfilter);
        catfilter = catfilter.filter(arrayItem => arrayItem !== value);
        if (catfilter.length > 0) {
            registrationtable.addFilter("category", "in", catfilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (catfilter.length > 0) {
            registrationtable.removeFilter("category", "in", catfilter);
        }
        catfilter.push(value);
        registrationtable.addFilter("category", "in", catfilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

function typeclicked(e, cell) {
    let filtercell = cell.getRow().getCell("memType");
    let value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("type", "in", typefilter);
        typefilter = typefilter.filter(arrayItem => arrayItem !== value);
        if (typefilter.length > 0) {
            registrationtable.addFilter("type", "in", typefilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (typefilter.length > 0) {
            registrationtable.removeFilter("type", "in", typefilter);
        }
        typefilter.push(value);
        registrationtable.addFilter("type", "in", typefilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

function ageclicked(e, cell) {
    let filtercell = cell.getRow().getCell("memAge");
    let value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("age", "in", agefilter);
        agefilter = agefilter.filter(arrayItem => arrayItem !== value);
        if (agefilter.length > 0) {
            registrationtable.addFilter("age", "in", agefilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (agefilter.length > 0) {
            registrationtable.removeFilter("age", "in", agefilter);
        }
        agefilter.push(value);
        registrationtable.addFilter("age", "in", agefilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

function priceclicked(e, cell) {
    let filtercell = cell.getRow().getCell("price");
    let value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("price", "in", pricefilter);
        pricefilter = pricefilter.filter(arrayItem => arrayItem !== value);
        if (pricefilter.length > 0) {
            registrationtable.addFilter("price", "in", pricefilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (pricefilter.length > 0) {
            registrationtable.removeFilter("price", "in", pricefilter);
        }
        pricefilter.push(value);
        registrationtable.addFilter("price", "in", pricefilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

function labelclicked(e, cell) {
    let filtercell = cell.getRow().getCell("label");
    let value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("label", "in", labelfilter);
        labelfilter = labelfilter.filter(arrayItem => arrayItem !== value);
        if (labelfilter.length > 0) {
            registrationtable.addFilter("label", "in", labelfilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (labelfilter.length > 0) {
            registrationtable.removeFilter("label", "in", labelfilter);
        }
        labelfilter.push(value);
        registrationtable.addFilter("label", "in", labelfilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

function couponclicked(e, cell) {
    let filtercell = cell.getRow().getCell("name");
    value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("name", "in", couponfilter);
        couponfilter = couponfilter.filter(arrayItem => arrayItem !== value);
        if (couponfilter.length > 0) {
            registrationtable.addFilter("name", "in", couponfilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (couponfilter.length > 0) {
            registrationtable.removeFilter("name", "in", couponfilter);
        }
        couponfilter.push(value);
        registrationtable.addFilter("name", "in", couponfilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

function statusclicked(e, cell) {
    let filtercell = cell.getRow().getCell("name");
    value = filtercell.getValue();
    if (filtercell.getElement().classList.contains('selectedBGColor')) {
        registrationtable.removeFilter("status", "in", statusfilter);
        statusfilter = statusfilter.filter(arrayItem => arrayItem !== value);
        if (statusfilter.length > 0) {
            registrationtable.addFilter("status", "in", statusfilter);
        }
        filtercell.getElement().classList.remove('selectedBGColor');
    } else {
        if (statusfilter.length > 0) {
            registrationtable.removeFilter("status", "in", statusfilter);
        }
        statusfilter.push(value);
        registrationtable.addFilter("status", "in", statusfilter);
        filtercell.getElement().classList.add('selectedBGColor');
    }
}

// clear all filter items from the clicked filter section
function clearfilter() {
    if (typefilter.length > 0) {
        registrationtable.removeFilter("type", "in", typefilter);
        typefilter = [];
        let rows = type.getRows();
        for (let row of rows) {
            row.getCell("memType").getElement().classList.remove('selectedBGColor');
        }
    }
    if (catfilter.length > 0) {
        registrationtable.removeFilter("category", "in", catfilter);
        catfilter = [];
        let rows = category.getRows();
        for (let row of rows) {
            row.getCell("memCategory").getElement().classList.remove('selectedBGColor');
        }
    }
    if (agefilter.length > 0) {
        registrationtable.removeFilter("age", "in", agefilter);
        agefilter = [];
        let rows = age.getRows();
        for (let row of rows) {
            row.getCell("memAge").getElement().classList.remove('selectedBGColor');
        }
    }
    if (pricefilter.length > 0) {
        registrationtable.removeFilter("price", "in", pricefilter);
        pricefilter = [];
        let rows = price.getRows();
        for (let row of rows) {
            row.getCell("price").getElement().classList.remove('selectedBGColor');
        }
    }
    if (labelfilter.length > 0) {
        registrationtable.removeFilter("label", "in", labelfilter);
        labelfilter = [];
        let rows = label.getRows();
        for (let row of rows) {
            row.getCell("label").getElement().classList.remove('selectedBGColor');
        }
    }
    if (couponfilter.length > 0) {
        registrationtable.removeFilter("name", "in", couponfilter);
        couponfilter = [];
        let rows = coupon.getRows();
        for (let row of rows) {
            row.getCell("name").getElement().classList.remove('selectedBGColor');
        }
    }
    if (statusfilter.length > 0) {
        registrationtable.removeFilter("name", "in", statusfilter);
        statusfilter = [];
        let rows = statusTable.getRows();
        for (let row of rows) {
            row.getCell("name").getElement().classList.remove('selectedBGColor');
        }
    }
    registrationtable.clearFilter(true);
}

// draw all of the filter tables with the progress bar as statistics with counts
function draw_stats(data) {
    if (category !== null) {
        category.off("cellClick");
        category.destroy();
        category = null;
    }
    if (type !== null) {
        type.off("cellClick");
        type.destroy();
        type = null;
    }

    if (age !== null) {
        age.off("cellClick");
        age.destroy();
        age = null;
    }

    if (price !== null) {
        price.off("cellClick");
        price.destroy();
        price = null;
    }

    if (label !== null) {
        label.off("cellClick");
        label.destroy();
        label = null;
    }

    if (coupon !== null) {
        coupon.off("cellClick");
        coupon.destroy();
        coupon = null;
    }

    if (statusTable !== null) {
        statusTable.off("cellClick");
        statusTable.destroy();
        statusTable = null;
    }

    document.getElementById('regListFilters').hidden = curRegListSearch != '';
    if (curRegListSearch == '') {
        category = new Tabulator('#category-table', {
            data: data.categories,
            layout: "fitDataTable",
            columns: [
                {
                    title: "Category", columns: [
                        {field: "memCategory"},
                        {field: "percent", formatter: "progress", width: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        category.on("cellClick", catclicked)
        catfilter = [];

        type = new Tabulator('#type-table', {
            data: data.types,
            layout: "fitDataTable",
            columns: [
                {
                    title: "Type", columns: [
                        {field: "memType"},
                        {field: "percent", formatter: "progress", width: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        type.on("cellClick", typeclicked);
        typefilter = [];

        age = new Tabulator('#age-table', {
            data: data.ages,
            layout: "fitDataTable",
            columns: [
                {
                    title: "Age", columns: [
                        {field: "memAge", hozAlign: "right"},
                        {field: "percent", formatter: "progress", width: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        age.on("cellClick", ageclicked);
        agefilter = [];

        price = new Tabulator('#price-table', {
            data: data.prices,
            layout: "fitDataTable",
            columns: [
                {
                    title: "price", columns: [
                        {field: "price", hozAlign: "right"},
                        {field: "percent", formatter: "progress", width: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        price.on("cellClick", priceclicked);
        pricefilter = [];

        label = new Tabulator('#label-table', {
            data: data.labels,
            layout: "fitDataTable",
            columns: [
                {
                    title: "Label", columns: [
                        {field: "label", maxWidth: 400,},
                        {field: "percent", formatter: "progress", width: 100, maxWidth: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        label.on("cellClick", labelclicked);
        labelfilter = [];

        coupon = new Tabulator('#coupon-table', {
            data: data.coupons,
            layout: "fitDataTable",
            columns: [
                {
                    title: "Coupon", columns: [
                        {field: "name"},
                        {field: "percent", formatter: "progress", width: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        coupon.on("cellClick", couponclicked);
        couponfilter = [];

        statusTable = new Tabulator('#status-table', {
            data: data.statuses,
            layout: "fitDataTable",
            columns: [
                {
                    title: "status", columns: [
                        {field: "name"},
                        {field: "percent", formatter: "progress", width: 100, headerSort: false,},
                        {field: "occurs", hozAlign: "right"},
                    ]
                },
            ],
        });
        statusTable.on("cellClick", statusclicked);
        statusfilter = [];
    }
}

// display actions as buttons in a cell for this membership
function actionbuttons(cell, formatterParams, onRendered) {
    let data = cell.getData();
    let perid = data.perid;
    let paid = data.paid;
    let ncount = data.ncount;
    let hcount = data.hcount;
    let npid = data.newperson_id;
    let mgr = data.manager;
    let mgrType = data.managedByType;
    let complete_trans = data.complete_trans;
    let index = cell.getRow().getIndex();

    let btns = "";
    if (limitConid >= (conid - config.rolloverYears) && limitConid < (conid + 1) && perid > 0) {
        btns += '<button class="btn btn-secondary me-1" style = "--bs-btn-padding-y: .0rem; --bs-btn-padding-x: .3rem; --bs-btn-font-size: .75rem;",' +
            ' onclick="changeReg(' + index + ')">C</button>';
    }

    // receipt button
    if (complete_trans > 0)
        btns += '<button class="btn btn-primary me-1" style = "--bs-btn-padding-y: .0rem; --bs-btn-padding-x: .3rem; --bs-btn-font-size: .75rem;",' +
            ' onclick="receipt(' + index + ')">R</button>';

    // history button
    if (hcount > 0)
        btns += '<button class="btn btn-primary me-1" style = "--bs-btn-padding-y: .0rem; --bs-btn-padding-x: .3rem; --bs-btn-font-size: .75rem;",' +
            ' onclick="history(' + index + ')">H</button>';

    // notes button
    if (ncount != null && ncount > 0)
        btns += '<button class="btn btn-primary me-1" style = "--bs-btn-padding-y: .0rem; --bs-btn-padding-x: .3rem; --bs-btn-font-size: .75rem;",' +
            ' onclick="showRegNotes(' + index + ', true)">N</button>';

    // edit person button
    if (perid != null && perid > 0)
        btns += '<button class="btn btn-primary me-1" style = "--bs-btn-padding-y: .0rem; --bs-btn-padding-x: .3rem; --bs-btn-font-size: .75rem;",' +
            ' onclick="editPerson(' + perid + ')">P</button>';
    else if (npid != null && npid > 0) {
        let nmgrNpid = 0;
        if (mgr != null && mgr > 0 && mgrType == 'n') {
            nmgrNpid = mgr;
        }

        btns += '<button class="btn btn-primary" style = "--bs-btn-padding-y: .0rem; --bs-btn-padding-x: .3rem; --bs-btn-font-size: .75rem;",' +
            ' onclick="matchPerson(' + npid + ',' + nmgrNpid + ')">M</button>';
    }

return btns;
}

//// Receipt Start
// display receipt: use the modal to show the receipt
function displayReceipt(data) {
    document.getElementById('receipt-div').innerHTML = data.receipt_html;
    document.getElementById('receipt-tables').innerHTML = data.receipt_tables;
    document.getElementById('receipt-text').innerHTML = data.receipt;
    recepitEmailAddress = data.payor_email;
    document.getElementById('emailReceipt').innerHTML = "Email Receipt to " + data.payor_name + ' at ' + recepitEmailAddress;
    document.getElementById('receiptTitle').innerHTML = "Registration Receipt for " + data.payor_name;
    receiptModal.show();
}

function receipt_email(addrchoice) {
    let email = recepitEmailAddress;
    let success='';
    if (addrchoice == 'reg') {
        email = document.getElementById('regadminemail').innerHTML;
        success = 'Receipt sent to Regadmin at ' + email;
    }

    if (recepitEmailAddress == null)
        return;

    if (success == '')
        success = document.getElementById('emailReceipt').innerHTML.replace("Email Receipt to", "Receipt sent to");

    clear_message();
    clearError();
    let data = {
        email: email,
        okmsg: success,
        text: document.getElementById('receipt-text').innerHTML,
        html: document.getElementById('receipt-tables').innerHTML,
        subject: document.getElementById('receiptTitle').innerHTML,
        success: success,
    };
    $.ajax({
        method: "POST",
        url: "scripts/emailReceipt.php",
        data: data,
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error', 'receiptMessageDiv');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined) {
                show_message(data.success, 'success', 'receiptMessageDiv');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn', 'receiptMessageDiv');
            }
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in emailReceipt: " + textStatus, jqXHR);
        }
    });
}
// receipt - display a receipt for the transaction for this registration
function receipt(index) {
    let row = registrationtable.getRow(index);
    let transid = row.getCell("complete_trans").getValue();
    if (transid == null || transid == '') {
        transid = row.getCell("create_trans").getValue();
    }
    clear_message();
    clearError();
    $.ajax({
        method: "POST",
        url: "scripts/getReceipt.php",
        data: { transid },
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined) {
                show_message(data.success, 'success');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn');
            }
            displayReceipt(data);
            if (data.success !== undefined)
                show_message(data.success, 'success');
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in getReceipt: " + textStatus, jqXHR);
        }
    });
}

/// History Start
// display history: use the modal to show the history for this reg id
function history(index) {
    historyRow = registrationtable.getRow(index).getData();

    clear_message();
    clearError();
    $.ajax({
        method: "POST",
        url: "scripts/regadmin_getRegHistory.php",
        data: { regid: historyRow.badgeId },
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined) {
                show_message(data.success, 'success');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn');
            }
            displayHistory(data);
            if (data.success !== undefined)
                show_message(data.success, 'success');
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in getReceipt: " + textStatus, jqXHR);
        }
    });
}

function displayHistory(data) {
    let  title = "Registration Change History for " + historyRow.create_trans + ':' + historyRow.badgeId;
    historyTitle.innerHTML = title
    title += "<br/>Person:  " + historyRow.fullName + ' (' + historyRow.perid + "), Email: " + historyRow.email_addr +
        "<br/>Membership: " + historyRow.label;
    // build the history display
    let html = '<div class="row"><div class="col-sm-12"><h1 class="h3">' + title + '</h1></div></div>';
    // format the heading line
    html += "<div class='row'>\n" +
        "<div class='col-sm-2'>Change Date</div>\n" +
        "<div class='col-sm-1'>memId</div>\n" +
        "<div class='col-sm-1'>Price</div>\n" +
        "<div class='col-sm-1'>CpnDsc</div>\n" +
        "<div class='col-sm-1'>Paid</div>\n" +
        "<div class='col-sm-1'>Complete</div>\n" +
        "<div class='col-sm-1'>Update By</div>\n" +
        "<div class='col-sm-1'>Coupon</div>\n" +
        "<div class='col-sm-1'>Plan Id</div>\n" +
        "<div class='col-sm-1'>Status</div>\n" +
        "</div>\n";
    // format the current line
    let current = data.history[0];
    let color = '';
    let rowColor = false;
    let prior = data.history[0];
    for (let i = 0; i < data.history.length; i++) {
        let current = data.history[i];
        let curColor = rowColor ? "#FFFFFF" : "#F0F0F0 ";
        rowColor = !rowColor;
        html += "<div class='row' style='background-color: " + curColor + ";'>\n";

        // change date
        html += "<div class='col-sm-2'>" + current.change_date + "</div>\n";
        // memId
        color = prior.memId != current.memId ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.memId + "</div>\n";
        // price
        color = prior.price != current.price ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.price + "</div>\n";
        // couponDiscount
        color = prior.couponDiscount != current.couponDiscount ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.couponDiscount + "</div>\n";
        // paid
        color = prior.paid != current.paid ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.paid + "</div>\n";
        // complete_trans
        color = prior.complete_trans != current.complete_trans ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.complete_trans + "</div>\n";
        // updatedBy
        color = prior.updatedBy != current.updatedBy ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.updatedBy + "</div>\n";
        // coupon
        color = prior.coupon != current.coupon ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.coupon + "</div>\n";
        // planId
        color = prior.planId != current.planId ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.planId + "</div>\n";
        // status
        color = prior.status != current.status ? ' historyChangedBGColor' : '';
        html += "<div class='col-sm-1" + color + "'>" + current.status + "</div>\n";

        html += "</div>\n";
        prior = current;
    }
    historyDiv.innerHTML = html;
    historyModal.show();
}

//// notes start
// notes - display the notes for this registration - ajax call to fetch the notes
function showRegNotes(rid, readOnly) {
    if (rid == null || rid == '') {
        show_message("No registration id for this row, seek assistance", "error");
        return;
    }
    notes.getDisplayRegNotes(rid, readOnly);
}

// change - display all reg records for a perid based on this row and offer changes, also used to refresh the modal popup after changes
function changeReg(index, clear = true) {
    if (clear)
        clear_message('changeMessageDiv');

    currentIndex = index;
    let row = registrationtable.getRow(index);
    changeRowdata = row.getData();
    let perid = changeRowdata.perid;

    if (perid == null || perid == '' || perid <= 0)
        return;

    // get all the regs for this perid for this con to decide what changes to make
    let data = {
        perid: perid,
        limitConid: limitConid,
        action: 'regregs',
    };
    clear_message();
    clearError();
    let script = 'scripts/regadmin_getRegs.php';
    $.ajax({
        method: "POST",
        url: script,
        data: data,
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined) {
                show_message(data.success, 'success');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn');
                return;
            }
            changeRegsData(data, changeRowdata);
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in rolloverBadge: " + textStatus, jqXHR);
        }
    });
}

// return from the ajax call to fetch the regs for this perid, display the list of registrations
function changeRegsData(data, rowdata) {
    let html = '';

    //console.log(data);
    //console.log(rowdata);

    // now have retrieved the memberships for this perid (person) and the rowdata is the actual row involved, display all the memberships with checkboxes
    // and options

    changeMemberships = [];
    // find rowdata in changeMemberships and move that row to the front
    for (let i = 0; i < data.memberships.length; i++) {
        let membership = data.memberships[i];
        if (membership.id == rowdata.badgeId) {
            changeMemberships.push(membership);
            break;
        }
    }
    // now add the rest
    for (let i = 0; i < data.memberships.length; i++) {
        let membership = data.memberships[i];
        if (membership.id != rowdata.badgeId) {
            changeMemberships.push(membership);
        }
    }


    let enableEdit = limitConid >= (conid - 1) && limitConid < (conid + 1);
    let disableConidLimit = limitConid < conid;
    let disableChanges = disableConidLimit ? ' disabled' : '';

    let numTransferEligible = ((rowdata.pcount  == null || rowdata.pcount == 0) && rowdata.category != 'freebie' &&
        rowdata.type != 'donation' && rowdata.type != 'wsfs') ? 1 : 0;
    let numRolloverEligible = (rowdata.status == 'paid' && (rowdata.pcount  == null || rowdata.pcount == 0) &&
        rowdata.type != 'donation' && rowdata.category != 'freebie') ? 1 : 0;
    let numDonateEligible = ((rowdata.status == 'paid' || rowdata.status == 'unpaid') && rowdata.paid > 0 &&
        rowdata.price > 0 && (rowdata.pcount  == null || rowdata.pcount == 0) &&
        rowdata.type != 'donation' && rowdata.type != 'wsfs') ? 1 :0;
    let numRefundEligible = (rowdata.status == 'paid' && (rowdata.pcount  == null || rowdata.pcount == 0)
        && rowdata.price > 0) ? 1 :0;
    changeMemberships[0].transferEligible = numTransferEligible > 0;
    changeMemberships[0].rolloverEligible = numRolloverEligible > 0;
    changeMemberships[0].donateEligible = numDonateEligible > 0;
    changeMemberships[0].refundEligible = numRefundEligible > 0;

    html += `
    <div class="row mt-4 mb-2">
        <div class="col-sm-12"><b>Registrations for ` + rowdata.fullName + ' (' + rowdata.email_addr + '), id: ' + rowdata.perid + `</b></div>
    </div>
      <div class="row">
        <div class="col-sm-12">
            <button class="btn btn-sm btn-light" onclick="changeSelectAll(1);">Select All</button>
            <button class="btn btn-sm btn-light" onclick="changeSelectAll(0);">Clear All</button>
        </div>      
    </div>
    <div class="row">
        <div class="col-sm-2" style="text-align: right;">Selected</div>
        <div class="col-sm-1" style="text-align: right;">Reg ID</div>
        <div class="col-sm-1" style="text-align: right;">Trans ID</div>
        <div class="col-sm-1" style="text-align: right;">Mem ID</div>
        <div class="col-sm-2">Label</div>
        <div class="col-sm-1" style="text-align: right;">Price</div>
        <div class="col-sm-1" style="text-align: right;">Paid</div>
        <div class="col-sm-1" style="text-align: right;">Disc.</div>
        <div class="col-sm-1">Status</div>
        <div class="col-sm-1">Upd By</div>
    </div>    
    <div class="row">
        <div class="col-sm-2 text-primary" style="text-align: right;">
            <button class="btn btn-sm btn-secondary" onclick="showRegNotes(\` + rowdata.badgeId + \`, false);">Add Note</button>
            <button class="btn btn-sm btn-secondary me-5" onclick="changeEdit(` + rowdata.badgeId + ');"' + disableChanges + `>Edit</button>    
            <input type="checkbox" id="m-` + rowdata.badgeId + `" value="Y" checked>
        </div>
        <div class="col-sm-1 text-primary" style="text-align: right;">
            <label for="m-` + rowdata.badgeId + '">' + rowdata.badgeId + `</label></div>
        <div class="col-sm-1 text-primary" style="text-align: right;">` + rowdata.create_trans + `</div>
        <div class="col-sm-1 text-primary" style="text-align: right;">` + rowdata.memId + `</div>
        <div class="col-sm-2 text-primary">` + rowdata.label + `</div>
        <div class="col-sm-1 text-primary" style="text-align: right;">` + rowdata.price + `</div>
        <div class="col-sm-1 text-primary" style="text-align: right;">` + rowdata.paid + `</div>
        <div class="col-sm-1 text-primary" style="text-align: right;">` + rowdata.couponDiscount + `</div>
        <div class="col-sm-1 text-primary">` + rowdata.status + `</div>
         <div class="col-sm-1 text-primary">` + rowdata.updatedBy + `</div>
    </div>
`;

    for (let i = 1; i < changeMemberships.length; i++) {
        let membership = changeMemberships[i];
        //if (membership.id == rowdata.badgeId)
        //    continue;

        if ((membership.pcount == null || membership.pcount == 0) && rowdata.type != 'donation' && rowdata.type != 'wsfs' &&
            rowdata.category != 'freebie') {
            numTransferEligible++;
            changeMemberships[i].transferEligible = true;
        } else {
            changeMemberships[i].transferEligible = false;
        }
        if (membership.status == 'paid' && (membership.pcount == null || membership.pcount == 0) && membership.type != 'donation' &&
            rowdata.category != 'freebie') {
            numRolloverEligible++;
            changeMemberships[i].rolloverEligible = true;
        } else {
            changeMemberships[i].rolloverEligible = false;
        }
        if ((membership.status == 'paid' || membership.status == 'unpaid') && membership.price > 0 && membership.paid > 0 &&
            (membership.pcount == null || membership.pcount == 0) && membership.type != 'donation' && membership.type != 'wsfs') {
            numDonateEligible++;
            changeMemberships[i].donateEligible = true;
        } else {
            changeMemberships[i].donateEligible = false;
        }
        if (membership.status == 'paid' && (membership.pcount == null || membership.pcount == 0) && membership.price > 0) {
            numRefundEligible++;
            changeMemberships[i].refundEligible = true;
        } else {
            changeMemberships[i].refundEligible = false;
        }

        html += `
    <div class="row mt-1">
        <div class="col-sm-2" style="text-align: right;">
            <button class="btn btn-sm btn-secondary" onclick="addNote(\` + membership.id + \`);">Add Note</button>
            <button class="btn btn-sm btn-secondary me-5" onclick="changeEdit(` + membership.id + ');"' + disableChanges + `>Edit</button>
            <input type="checkbox" id="m-` + membership.id + `" value="Y">
        </div>
        <div class="col-sm-1" style="text-align: right;">
            <label for="m-` + membership.id + '">' + membership.id + `</label></div>
        <div class="col-sm-1" style="text-align: right;">` + membership.create_trans + `</div>
        <div class="col-sm-1" style="text-align: right;">` + membership.memId + `</div>
        <div class="col-sm-2">` + membership.label + `</div>
        <div class="col-sm-1" style="text-align: right;">` + membership.price + `</div>
        <div class="col-sm-1" style="text-align: right;">` + membership.paid + `</div>
        <div class="col-sm-1" style="text-align: right;">` + membership.couponDiscount + `</div>
        <div class="col-sm-1">` + membership.status + `</div>
        <div class="col-sm-1">` + membership.updatedBy + `</div>
    </div>
`;
    }
    let disableTransfer = (disableConidLimit || numTransferEligible == 0) ? ' disabled' : '';
    let disableRollover = (disableConidLimit || numRolloverEligible == 0) ? ' disabled' : '';
    let disableDonate = (disableConidLimit || numDonateEligible == 0) ? ' disabled' : '';
    let disableRefund = (disableConidLimit || numRefundEligible == 0) ? ' disabled' : '';
    html += `
    <div class="row mt-2 mb-2">
        <div class="col-sm-12" style="text-align: center;">
            <button class="btn btn-sm btn-primary" onclick="changeRevoke(0);"` + disableChanges + `>Revoke Selected</button>
            <button class="btn btn-sm btn-warning me-4" onclick="changeRevoke(1);"` + disableChanges + `>Restore Selected</button>
            <button class="btn btn-sm btn-primary me-4" onclick="changeTransfer();"` + disableTransfer + `>Transfer Selected</button>
`;
    if (config.oneoff == 0) {
        html += '<button class="btn btn-sm btn-primary me-4" onclick="changeRollover();"' + disableRollover + ">Rollover Selected</button>\n";
    }
    html += '<button class="btn btn-sm btn-primary" onclick="changeDonate();"' + disableDonate + '>Donate Selected</button>\n';

    if (config.finance == 1) {
        html += '<button class="btn btn-sm btn-primary" onclick="changeRefund();"' + disableRefund + '>Refund Selected</button>\n';
    }
    html += `
        </div>
    </div>
`;
    changeBodyDiv.innerHTML = html;
    document.getElementById("editNote").value = '';
    changeModal.show();
}

// select All/Clear all - set/clear all of the check boxes in the reg selection list for this perid
function changeSelectAll(direction) {
    for (let i = 0; i < changeMemberships.length; i++) {
        let membership = changeMemberships[i];
        let id = document.getElementById('m-' + membership.id);
        if (id)
            id.checked = direction == 1;
    }
}

//// Revoke Start
// process the revoke/restore requests, validate the selections and if allowed call the AJAX call to process the request
function changeRevoke(direction) {
    // hide transfer block
    clear_message();
    clear_message('changeMessageDiv');
    transferSearchDiv.hidden = true;
    rolloverDiv.hidden = true;
    editRegDiv.hidden = true;
    changeDirection = direction;
    // check which ones need to be ignored
    let message = '';
    changeList = [];
    for (let i = 0; i < changeMemberships.length; i++) {
        let changeItem = changeMemberships[i];
        let checked = document.getElementById('m-' + changeItem.id).checked;
        if (!checked)
            continue;

        if (direction == 0 && denyRevoke.indexOf(changeItem.status) != -1)  {
            message += "Cannot change " + changeItem.id + " as status " + changeItem.status + " cannot be revoked<br/>";
            continue;
        }
        if (direction == 1 && changeItem.status != 'cancelled')  {
            message += "Cannot change " + changeItem.id + " as status " + changeItem.status + " is not cancelled<br/>";
            continue;
        }
        changeList.push(changeItem.id);
    }

    if (changeList.length == 0) {
        message += "Nothing to change";
        show_message(message, 'warn', 'changeMessageDiv');
        return;
    }

    if (message != '') {
        show_message(message, 'error', 'changeMessageDiv');
        return;
    }

    clear_message('changeMessageDiv');
    clear_message();
    clearError();
    let data = {
        cancelList: changeList,
        direction: direction,
        action: 'cancel',
        source: config.source,
    }
    let script= 'scripts/regadmin_cancelReg.php';

    $.ajax({
        method: "POST",
        url: script,
        data: data,
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error', 'changeMessageDiv');
                return;
            }
            checkRefresh(data);
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn', 'changeMessageDiv');
                return;
            }
            changeModal.hide();
            getData('r');
            if (data.success !== undefined) {
                show_message(data.success, 'success');
            }
            if (data.message)
                show_message(data.message, 'success');
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in cancelReg: " + textStatus, jqXHR);
        }
    });
}
//// Revoke End

//// Transfer Start
// process the transfer/return requests, validate the selections and if allowed show the part of the modal to request to whom to transfer
function changeTransfer() {
    clear_message();
    clear_message('changeMessageDiv');
    rolloverDiv.hidden = true;
    editRegDiv.hidden = true;

    // check which ones need to be ignored
    let message = '';
    changeList = [];
    let registrationList = '';
    for (let i = 0; i < changeMemberships.length; i++) {
        let changeItem = changeMemberships[i];
        let checked = document.getElementById('m-' + changeItem.id).checked;
        if (!checked)
            continue;

        if (denyTransfer.indexOf(changeItem.status) != -1)  {
            message += "Cannot transfer " + changeItem.id + " as status " + changeItem.status + " cannot be transferred<br/>";
            continue;
        }
        if (changeItem.pcount > 0) {
            message += "Cannot transfer " + changeItem.id + " as it has been printed.<br/>";
            continue;
        }
        if (!changeItem.transferEligible) {
            message += "Cannot transfer " + changeItem.id + " as that type/category of membership cannot be transferred.<br/>";
            continue;
        }

        changeList.push(changeItem.id);
        registrationList += changeItem.id + ':' + changeItem.label + '  ';
    }

    if (message != '') {
        show_message(message, 'error', 'changeMessageDiv');
        return;
    }
    if (changeList.length == 0) {
        message += "Nothing to change";
        show_message(message, 'warn', 'changeMessageDiv');
        return;
    }

    transferFromNameDiv.innerHTML = changeRowdata.perid + ': ' + changeRowdata.fullName;
    transferFromRegistrationDiv.innerHTML =  registrationList;
    transferNameSearchField.value = '';

    transferNameSearchField.value = '';
    if (find_result_table != null) {
        find_result_table.destroy();
        find_result_table = null;
    }

    transferSearchDiv.hidden = false;
}

// changeTransferFind - search for matching names - call ajax routine to return matching names
function changeTransferFind() {
    if (find_result_table != null) {
        find_result_table.destroy();
        find_result_table = null;
    }

    clear_message('changeMessageDiv');
    let name_search = transferNameSearchField.value.toLowerCase().trim();
    if (name_search == null || name_search == '')  {
        show_message("No search criteria specified", "warn", 'changeMessageDiv');
        return;
    }

    // search for matching names
    $("button[name='transferSearch']").attr("disabled", true);
    clear_message('changeMessageDiv');
    clear_message();
    clearError();

    $.ajax({
        method: "POST",
        url: "scripts/regadmin_transferFindRecord.php",
        data: { name_search: name_search, },
        success: function (data, textstatus, jqxhr) {
            $("button[name='transferSearch']").attr("disabled", false);
            if (data.error !== undefined) {
                show_message(data.error, 'error', 'changeMessageDiv');
                return;
            }
            checkRefresh(data);
            if (data.message !== undefined) {
                show_message(data.message, 'success', 'changeMessageDiv');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn','changeMessageDiv');
            }
            changeTransferFound(data);
        },
        error: function (jqXHR, textStatus, errorThrown) {
            $("button[name='transferSearch']").attr("disabled", false);
            showError("ERROR in transferFindRecord: " + textStatus, jqXHR);
        }
    });
}

// show the full perinfo record as a hover in the table
function build_record_hover(e, cell, onRendered) {
    let data = cell.getData();
    //console.log(data);
    let hover_text = 'Person id: ' + data.perid + '<br/>' +
        (data.first_name + ' ' + data.middle_name + ' ' + data.last_name).trim() + '<br/>' +
        data.address_1 + '<br/>';
    if (data.address_2 != '') {
        hover_text += data.address_2 + '<br/>';
    }
    hover_text += data.city + ', ' + data.state + ' ' + data.postal_code + '<br/>';
    if (data.country != '' && data.country != 'USA') {
        hover_text += data.country + '<br/>';
    }
    hover_text += 'Badge Name: ' + badgeNameDefault(data.badge_name, data.badgeNameL2, data.first_name, data.last_name) + '<br/>' +
        'Email: ' + data.email_addr + '<br/>' + 'Phone: ' + data.phone + '<br/>' +
        'Active:' + data.active + ' Contact?:' + data.contact_ok + ' Share?:' + data.share_reg_ok + '<br/>';

    return hover_text;
}

// tabulator formatter for the transfer column for the find results, displays the "transfer" to transfer the membership
// color based on number of reg records this person already has for this con
function addTransferIcon(cell, formatterParams, onRendered) { //plain text value
    let tid;
    let html = '';
    let banned = cell.getData().banned == 'Y';
    let regcnt = cell.getData().regcnt;
    let color = 'btn-success';
    let from = cell.getRow().getData().from;
    let to = cell.getRow().getData().perid;

    if (banned) {
        color = 'btn-danger';
    } else if (regcnt > 0) {
        color = 'btn-warning';
    }
    return '<button type="button" class="btn btn-sm ' + color + '" pt-0 pb-0" style="--bs-btn-font-size: 75%;" onclick="transferReg(' + to + ',' + banned + ')">Transfer</button>';
}

// changeTransferFound - display a list of potential transfer recipients
function changeTransferFound(data) {
    let perinfo = data.perinfo;
    let name_search = data.name_search;
    if (perinfo.length > 0) {
        find_result_table = new Tabulator('#transfer_search_results', {
            maxHeight: "600px",
            data: perinfo,
            layout: "fitDataTable",
            initialSort: [
                {column: "fullName", dir: "asc"},
            ],
            columns: [
                {title: "Transfer", width: 90, headerFilter: false, headerSort: false, formatter: addTransferIcon, formatterParams: {t: "result"},},
                {title: "ID", field: "perid", width: 120, hozAlign: "right", headerHozAlign: "right" },
                {field: "index", visible: false,},
                {field: "regcnt", visible: false,},
                {title: "Name", field: "fullName", width: 200, headerFilter: true, headerWordWrap: true, tooltip: build_record_hover,},
                {field: "last_name", visible: false,},
                {field: "first_name", visible: false,},
                {field: "middle_name", visible: false,},
                {field: "suffix", visible: false,},
                {title: "Badge Name", field: "badgename", width: 200, headerFilter: true, headerWordWrap: true, tooltip: true, formatter: 'html', },
                {title: "Zip", field: "postal_code", headerFilter: true, headerWordWrap: true, tooltip: true, maxWidth: 100, width: 100},
                {title: "Email Address", field: "email_addr", width: 200, headerFilter: true, headerWordWrap: true, tooltip: true,},
                {title: "Current Registrations", field: "regs", headerFilter: true, headerWordWrap: true, tooltip: true,},
                {field: "index", visible: false,},
            ],
        });
    }
}

// execute the transfer request from the search list button of to whom to transfer
function transferReg(to, banned) {
    if (banned == 'Y') {
        if (prompt("Transfer to banned user?") == false)
            return;
    }

    clear_message('changeMessageDiv');
    clear_message();
    clearError();
    let script = 'scripts/regadmin_transferReg.php';
    let data = {
        action: 'transfer',
        from: changeRowdata.perid,
        to: to,
        transferList: changeList,
        source: config.source,
    }
    $.ajax({
        url: script,
        data: data,
        method: 'POST',
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in transferReg: " + textStatus, jqXHR);
            return false;
        },
        success: function (data, textStatus, jqXHR) {
            //console.log(data);
            if (data.error) {
                show_message(data.error, 'error', 'changeMessageDiv');
            } else if (data.warning) {
                changeModal.hide();
                checkRefresh(data);
                show_message(data.warning, 'warn');
            } else {
                checkRefresh(data);
                transferSearchDiv.hidden = true;
                transferNameSearchField.value = '';
                transferFromNameDiv.innerHTML = '';
                transferFromRegistrationDiv.innerHTML = '';
                if (find_result_table != null) {
                    find_result_table.destroy();
                    find_result_table = null;
                }
                changeModal.hide();
                getData('r');
                if (data.message)
                    show_message(data.message, 'success');
            }
        }
    });
}
//// Transfer end

//// Rollover Start
// process the rollover requests, validate the selections and if allowed call the AJAX call to process the request
function changeRollover() {
    // hide transfer block
    clear_message();
    clear_message('changeMessageDiv');
    transferSearchDiv.hidden = true;
    editRegDiv.hidden = true;
    // check which ones need to be ignored
    let message = '';
    changeList = [];
    let ageList = {all: 1};
    let memCat = null;
    let memAge = null;

    for (let i = 0; i < changeMemberships.length; i++) {
        let changeItem = changeMemberships[i];
        let checked = document.getElementById('m-' + changeItem.id).checked;
        if (!checked)
            continue;

        // check statuses, only allow paid / upraded
        if (changeItem.status != 'paid' && changeItem.status != 'upgraded') {
            message += "Cannot change " + changeItem.id + " as status " + changeItem.status + " cannot be rolled over, it must be paid.<br/>";
            continue;
        }

        // now check the category

        memCat = memLabelsIdx[changeItem.memId + '-' + changeItem.mldId].memCategory;
        memAge = memLabelsIdx[changeItem.memId + '-' + changeItem.mldId].memAge;

        if (allowRolloverCategories.indexOf(memCat) == -1) {
            message += "Cannot change " + changeItem.id + " as category " + memCat + " is not allowed to be rolled over<br/>";
            continue;
        }

        if (changeItem.pcount > 0) {
            message += "Cannot rollover " + changeItem.id + " as it has been printed.<br/>";
            continue;
        }
        if (!changeItem.rolloverEligible) {
            message += "Cannot rollover " + changeItem.id + " as that type/category of membership cannot be rolled over.<br/>";
            continue;
        }


        changeList.push(changeItem.id);
        if (ageList[memAge])
            ageList[memAge]++;
        else
            ageList[memAge] = 1;
    }

    if (message != '') {
        show_message(message, 'error', 'changeMessageDiv');
        return;
    }

    if (changeList.length == 0) {
        message += "Nothing to change";
        show_message(message, 'warn', 'changeMessageDiv');
        return;
    }

    clear_message('changeMessageDiv');

    // now get the memList entry for this rollover
    memListSelect = [];
    for (let i = 0; i < memLabelsNext.length; i++) {
        let memItem = memLabelsNext[i];
        if (ageList[memItem.memAge]) {
            if (memItem.memCategory == memCat) {
                memListSelect.push(memItem);
            }
        }
    }

    // build the select list
    let optionList =  "    <option value='auto'>Auto: Auto Select New Registration for this row</option>\n";

    for (let i = 0; i < memListSelect.length; i++) {
        optionList += '   <option value="' + memListSelect[i].id + '-' + memListSelect[i].mdId + '">' +
            memListSelect[i].id + ':' + memListSelect[i].memAge + '-' +
            memListSelect[i].memType + '-' + memListSelect[i].memCategory + ' ' +
            currencyFmt.format(Number(memListSelect[i].price).toFixed(2)) + ' ' + memListSelect[i].shortname +
            ' (' + memListSelect[i].startdate + ")</option>\n";
    }
    optionList += "    <option value=''>Do Not Create New Registration for this row</option>\n</select>\n";
    let html = ''
    for (let i = 0; i < changeList.length; i++) {
        let item = changeList[i];
        html += `
    <div class="row mt-2">
        <div class="col-sm-1" style="text-align:right">` + item + `</div>
        <div class="col-sm-3" style="text-align:right"><input type="checkbox" value="Y" id="c-` + i + '"/>' +
            '<label for="c-' + item + `">&nbsp;Override Already Printed Check</label>
        </div>
        <div class="col-sm-8">
            <select id="rolloverMemId-` + i + '" name="rolloverMemId-"' + i + ">\n" +
            optionList + `
       </div>
    </div>
`;
    }
    rolloverSelect.innerHTML = html;
    rolloverDiv.hidden = false;
}

function changeRolloverExecute() {
    // check that at least one of the reg entries is not "do not create new"
    let newIds = {};
    let numIds = 0;
    for (let i = 0; i < changeList.length; i++) {
        let newId = document.getElementById('rolloverMemId-' + i).value;
        let override = document.getElementById('c-' + i).checked;
        newIds[changeList[i]] = { newid: newId, override: override ? 'Y' : 'N' };
        if (newId != '')
            numIds++;
    }

    if (numIds == 0) {
        show_message('At least one membership needs to have a non "Do Not Create" selection', 'error', 'changeMessageDiv');
        return;
    }

    let data = {
        rolloverList: newIds,
        action: 'rollover',
        source: config.source,
    }
    let script= 'scripts/regadmin_rolloverReg.php';

    clear_message('changeMessageDiv');
    clear_message();
    clearError();
    $.ajax({
        method: "POST",
        url: script,
        data: data,
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error', 'changeMessageDiv');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined) {
                show_message(data.success, 'success', 'changeMessageDiv');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn', 'changeMessageDiv');
                return;
            }
            rolloverSelect.innerHTML = '';
            rolloverDiv.hidden = true;
            changeModal.hide();
            getData('r');
            if (data.message)
                show_message(data.message, 'success');
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in rolloverReg: " + textStatus, jqXHR);
        }
    });
}
//// Rollover End

//// Donate Start
// process the rollover requests, validate the selections and if allowed call the AJAX call to process the request
function changeDonate() {
    // hide transfer block
    clear_message();
    clear_message('changeMessageDiv');
    transferSearchDiv.hidden = true;
    editRegDiv.hidden = true;
    // check which ones need to be ignored
    let message = '';
    changeList = [];

    for (let i = 0; i < changeMemberships.length; i++) {
        let changeItem = changeMemberships[i];
        let checked = document.getElementById('m-' + changeItem.id).checked;
        if (!checked)
            continue;

        if (changeItem.pcount > 0) {
            message += "Cannot donate " + changeItem.id + " as it has been printed.<br/>";
            continue;
        }
        if (!changeItem.donateEligible) {
            message += "Cannot donate " + changeItem.id + " as that type/category of membership cannot be donated.<br/>";
            continue;
        }

        changeList.push(changeItem.id);
    }

    if (message != '') {
        show_message(message, 'error', 'changeMessageDiv');
        return;
    }

    if (changeList.length == 0) {
        message += "Nothing to change";
        show_message(message, 'warn', 'changeMessageDiv');
        return;
    }

    clear_message('changeMessageDiv');
    clear_message();
    clearError();

    let data = {
        donateList: changeList,
        action: 'donate',
        source: config.source,
    }
    let script= 'scripts/regadmin_donateReg.php';

    $.ajax({
        method: "POST",
        url: script,
        data: data,
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error', 'changeMessageDiv');
                return;
            }
            checkRefresh(data);
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn', 'changeMessageDiv');
                return;
            }
            changeModal.hide();
            getData('r');
            if (data.success !== undefined) {
                show_message(data.success, 'success');
            }
            if (data.message)
                show_message(data.message, 'success');
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in cancelReg: " + textStatus, jqXHR);
        }
    });
}

//// Donate End

//// Refund start
// changeRefund - validate / start the refund process
function changeRefund() {
    clear_message();
    clear_message('changeMessageDiv');
    transferSearchDiv.hidden = true;
    editRegDiv.hidden = true;
    // check which ones need to be ignored
    let message = '';
    changeList = [];
    for (let i = 0; i < changeMemberships.length; i++) {
        let changeItem = changeMemberships[i];
        let checked = document.getElementById('m-' + changeItem.id).checked;
        if (!checked)
            continue;

        if (changeItem.pcount > 0) {
            message += "Cannot refund " + changeItem.id + " as it has been printed.<br/>";
            continue;
        }
        if (!changeItem.refundEligible) {
            message += "Cannot refund " + changeItem.id + " as that type/category of membership cannot be transferred.<br/>";
            continue;
        }

        changeList.push(changeItem.id);
    }

    if (changeList.length == 0) {
        message += "Nothing to refund";
        show_message(message, 'warn', 'changeMessageDiv');
        return;
    }

    if (message != '') {
        show_message(message, 'error', 'changeMessageDiv');
        return;
    }

    show_message("Not Yet", 'warn', 'changeMessageDiv');
}
//// Refund End

//// Edit Start
// changeEdit - edit a single registration record within limits
function changeEdit(badgeId) {
    let ageList = {all: 1};

    transferSearchDiv.hidden = true;
    rolloverDiv.hidden = true;
    editRegDiv.hidden = false;

    currentIndex = badgeId;
    currentRow = registrationtable.getRow(badgeId).getData();
    let curMemId = currentRow.memId.split('/');
    let curMdId = null;
    if (curMemId.length > 1)
        curMdId = curMemId[1];
    curMemId = curMemId[0];
    ageList[memLabelsIdx[curMemId + '-' + curMdId].memAge] = 1;

    // build the select list, first the ones for this mem Age and All
    let memOptionList = '<select id="newMemId" onchange="changeEditRegChange();">' + "\n";
    for (let i = 0; i < memLabels.length; i++) {
        let memItem = memLabels[i];
        // lock bundles out, they are not able to be expanded here
        if (memItem.label.substring(0, 8) == 'Bundle: ')
            continue;
        if (ageList[memItem.memAge]) {
            memOptionList += '   <option value="' + memItem.id + '-' + memItem.mdId +  '"' +
                ((curMemId == memItem.id && curMdId == memItem.mdId) ? ' selected' : '') + '>' +
            memItem.id + ':' + memItem.memAge + '-' + memItem.memType + '-' + memItem.memCategory + ' ' +
                currencyFmt.format(Number(memItem.price).toFixed(2)) + ' ' + memItem.shortname +
                ' (' + memItem.startdate + ")</option>\n";
        }
    }
    // now the rest of them
    for (let i = 0; i < memLabels.length; i++) {
        let memItem = memLabels[i];
        // lock bundles out, they are not able to be expanded here
        if (memItem.label.substring(0, 8) == 'Bundle: ')
            continue;
        if (!ageList[memItem.memAge]) {
            memOptionList += '   <option value="' + memItem.id + '"' + (currentRow.memId == memItem.id ? ' selected' : '') +'>' +
            memItem.id + ':' + memItem.memAge + '-' + memItem.memType + '-' + memItem.memCategory + ' ' +
                currencyFmt.format(Number(memItem.price).toFixed(2)) + ' ' + memItem.shortname + "</option>\n";
        }
    }
    memOptionList += "</select>\n";

    let statuses = ['unpaid','plan','paid','cancelled','donated','refunded','transferred','upgraded','rolled-over'];
    let statusSelect = "<select id='newStatus'>\n";
    for (let i = 0; i < statuses.length; i++) {
        statusSelect += '<option value="' + statuses[i] + '"' + (currentRow.status == statuses[i] ? ' selected' : '') +
            ">" + statuses[i] + "</option>\n";
    }
    statusSelect += "</select>\n";

    // now fill in the current data
    editRegLabel.innerHTML = currentRow.badgeId + ': ' + currentRow.label;
    editMemSelect.innerHTML = memOptionList;
    editOrigMemlabel.innerHTML = currentRow.label;
    editNewPrice.value = currentRow.price == null ? '' : currentRow.price;
    editOrigPrice.innerHTML = currentRow.price == null ? '' : currentRow.price;
    editNewRegPrice.innerHTML = '';
    if (editNewPaid)
        editNewPaid.value = currentRow.paid == null ? '' : currentRow.paid;
    if (editOrigPaid)
        editOrigPaid.innerHTML = currentRow.paid == null ? '' : currentRow.paid;
    if (editNewNetPrice)
        editNewNetPrice.value = currentRow.netPrice == null ? '' : currentRow.netPrice;
    if (editOrigNetPrice)
        editOrigNetPrice.innerHTML = currentRow.netPrice == null ? '' : currentRow.netPrice;
    if (editNewTotalTax)
        editNewTotalTax.value = currentRow.totalTax == null ? '' : currentRow.totalTax;
    if (editOrigTotalTax)
        editOrigTotalTax.innerHTML = currentRow.totalTax == null ? '' : currentRow.totalTax;
    editNewCoupon.value = currentRow.coupon == null ? '' : currentRow.coupon;
    editOrigCoupon.innerHTML = currentRow.coupon == null ? '' : currentRow.coupon;
    editNewCouponDiscount.value = currentRow.couponDiscount == null ? '' : currentRow.couponDiscount;
    editOrigCouponDiscount.innerHTML = currentRow.couponDiscount == null ? '' : currentRow.couponDiscount;
    if (editStatusSelect)
        editStatusSelect.innerHTML = statusSelect;
    if (editOrigStatus)
        editOrigStatus.innerHTML = currentRow.status;
}

// changeEditRegChange - populate change fields on reg item change
function changeEditRegChange() {
    let regItemId = document.getElementById("newMemId").value;
    if (regItemId != '') {
        let regidparts = regItemId.split('-');
        let newMemItem = memLabelsIdx[regidparts[0] + '-' + regidparts[1]];
        if (newMemItem)
            editNewRegPrice.innerHTML = newMemItem.price;
    }
}

// changeEditSave - validate the changes and save them
function changeEditSave(override) {
    let newMemId = document.getElementById("newMemId").value.split('-');
    let newPrice = editNewPrice.value;
    let newPaid = null;
    let newNetPrice = null;
    let newTotalTax = null;
    let newCoupon = editNewCoupon.value;
    let newDiscount = editNewCouponDiscount.value;
    if (newDiscount == '')
        newDiscount = 0.00;
    let newStatusSelect = document.getElementById("newStatus");
    let newStatus = null;
    if (newStatusSelect)
        newStatus = document.getElementById('newStatus').value;
    let editNote = document.getElementById('editNote').value;

    if (editNewPaid)
        newPaid = editNewPaid.value;

    if (editNewNetPrice)
        newNetPrice = editNewNetPrice.value;
    if (editNewTotalTax)
        newTotalTax = editNewTotalTax.value;

    if (newMemId == '')
        newMemId = currentRow.memId.split('/');

    newMdId = null;
    if (newMemId.length > 1)
        newMdId = newMemId[1];
    newMemId = newMemId[0];

    editSaveOverride.hidden = true;
    if (override > 0) {
        clear_message('changeMessageDiv');
    } else {
        // now some simple validations
        let warnings = '';
        let numWarnings = 0;
        let balanceDue = 0;
        if (config.finance == 1 && newStatus == 'paid') {
            balanceDue = +Number(Number(newPrice) - (Number(newPaid) + Number(newDiscount))).toFixed(2);
            if (newPrice != +Number(Number(newPaid) + Number(newDiscount)).toFixed(2)) {
                warnings += 'Price of ' + newPrice + ' does not equal the sum of Paid + Coupon Discount of ' +
                    (Number(newPaid) + Number(newDiscount)) + '<br/>';
                numWarnings++;
            }
        }

        if (newPrice != Number(memLabelsIdx[newMemId + '-' + newMdId].price)) {
            warnings += 'Price of ' + newPrice + ' does not equal the registration item price of ' + memLabelsIdx[newMemId + '-' + newMdId].price + '<br/>';
            numWarnings++;
        }

        if (Number(newDiscount) > 0 && newCoupon == '') {
            warnings += 'Coupon Discount of ' + Number(newDiscount) + 'is > 0, yet the coupon is blank<br/>';
            numWarnings++;
        }

        if (config.finance == 1) {
            if (balanceDue > 0 && (newStatus == 'paid' || newStatus == 'upgraded')) {
                warnings += 'There is a balance Due of ' + balanceDue + " and the record is paid/uograded, it needs to be 'unpaid'." +
                    " If you continue it will be set to unpaid.<br/>";
                numWarnings++;
            }

            if (balanceDue < 0) {
                warnings += 'There is a refund of ' + Number(-balanceDue) + ' due to your changes<br/>';
                numWarnings++;
            }
        }

        if (numWarnings > 0) {
            editSaveOverride.hidden = false;
            show_message("Please confirm you wish to save anyway due to these warnings:<br/>&nbsp;<br/>" + warnings,
                'warn', 'changeMessageDiv');
            return;
        }
    }
    clear_message();
    clearError();
    // ok, a clean validition or an overide, do the save
    let data = {
        action: 'edit',
        old: currentRow,
        id: currentRow.badgeId,
        new: {
            memId: newMemId,
            mdId: newMdId,
            price: newPrice,
            paid: newPaid,
            netPrice: newNetPrice,
            totalTax: newTotalTax,
            coupon: newCoupon,
            couponDiscount: newDiscount,
            status: newStatus,
        },
        note: editNote,
        source: config.source,
    };
    // update current row memId to memId, mdId
    let curMemId = currentRow.memId.split('/');
    let curMdId = null;
    if (curMemId.length > 1)
        curMdId = curMemId[1];
    curMemId = curMemId[0];
    data.old.memId = curMemId;
    data.old.mldId = curMdId;
    let script = 'scripts/regadmin_editReg.php';
    $.ajax({
        method: "POST",
        url: script,
        data: data,
        success: function (data, textstatus, jqxhr) {
            if (data.error !== undefined) {
                show_message(data.error, 'error', 'changeMessageDiv');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined) {
                show_message(data.success, 'success', 'changeMessageDiv');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn', 'changeMessageDiv');
                return;
            }
            changeEditClose();
            getData('r');
            if (data.message)
                show_message(data.message, 'success');
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in rolloverReg: " + textStatus, jqXHR);
        }
    });
    return;
}
// changeEditClose - clean up the form and close it, used for discard and after Save
function changeEditClose() {
    editRegLabel.innerHTML = '';
    editMemSelect.innerHTML = '';
    editOrigMemlabel.innerHTML = '';
    editNewPrice.value = '';
    editOrigPrice.innerHTML = '';
    editNewRegPrice.innerHTML = '';
    if (editNewPaid)
        editNewPaid.value = '';
    if (editNewNetPrice)
        editNewNetPrice.value = '';
    if (editNewTotalTax)
        editNewTotalTax.value = '';
    if (editOrigPaid)
        editOrigPaid.innerHTML = '';
    if (editOrigNetPrice)
        editOrigNetPrice.innerHTML = '';
    if (editOrigTotalTax)
        editOrigTotalTax.innerHTML = '';
    editNewCoupon.value = '';
    editOrigCoupon.innerHTML = '';
    editNewCouponDiscount.value = '';
    editOrigCouponDiscount.innerHTML = '';
    if (editStatusSelect)
        editStatusSelect.innerHTML = '';
    if (editOrigStatus)
        editOrigStatus.innerHTML = '';
    currentRow = null;
    currentItem = null;

    editRegDiv.hidden = true;
    changeModal.hide();
}
//// Edit End
// draws the registration List table of registrations found
function draw_registrations(data) {
    if (registrationtable !== null) {
        registrationtable.destroy();
        registrationtable = null;
    }
    document.getElementById('tabPaginationDiv').innerHTML = '';
    document.getElementById('tabPaginationDiv').hidden = data.badges.length <= 25;
    let columns = [
        { title: "Action", formatter: actionbuttons, hozAlign:"left", headerSort: false, minWidth: 100, },
        { title: "TID", field: "display_trans", hozAlign: "right",
            headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter,  },
        { title: "PID", field: "perid", width: 80, hozAlign: "right", formatter: this.idStatus,
            headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter,  },
        { title: "NPID", field: "newperson_id", width: 75, hozAlign: "right",
            headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter,  },
        { title: "Mgr", field: "manager", width: 80, hozAlign: "right",
            headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter,  },
        { field: "managedByType", visible: false,},
        { title: "Full Name", field: "fullName", width: 200, headerSort: true, formatter: "textarea",
            headerFilter: "textarea", headerFilterFunc: fullNameHeaderFilter, },
        { title: "Badge Name", field: "badgename", width: 200, headerSort: true, headerFilter: "textarea", formatter: 'html', },
        { title: "Email", field: "email_addr", headerSort: true, headerFilter: true },
        { title: "Membership Type", field: "label", width: 200, headerSort: true, headerFilter: "textarea", formatter: "textarea" },
        { title: "#pr", field: "pcount", minWidth: 50, hozAlign: "right",
            headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter,  },
        { title: "mId", field: "memId", hozAlign: "right",
            headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter,  },
        { title: "Price", field: "price", hozAlign: "right",
            formatter: localeMoney, headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter, },
        { title: "Net<br/>Price", field: "price", hozAlign: "right", headerWordWrap: true,
            formatter: localeMoney, headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter, visible: config.finance == 1 },
        { title: "Disc", field: "couponDiscount", hozAlign: "right",
            formatter: localeMoney, headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter, },
        { title: "Paid", field: "paid", hozAlign: "right",
            formatter: localeMoney, headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter, },
        { title: "Total<br/>Tax", field: "totalTax", hozAlign: "right", headerWordWrap: true,
            formatter: localeMoney, headerSort: true, headerFilter: true, headerFilterFunc:numberHeaderFilter, visible: config.finance == 1 },
        { title: "Coupon", field: "name", headerSort: true, headerFilter: true, },
        { title: "Status", field: "status", headerSort: true, headerFilter: true, },
        { title: "Created", field: "create_date", headerSort: true, headerFilter: true,
            headerFilterFunc: dateStringHeaderFilter, headerFilterFuncParams: {field: ''}, },
        { title: "Changed", field: "change_date", headerSort: true, headerFilter: true,
            headerFilterFunc: dateStringHeaderFilter, headerFilterFuncParams: {field: 'startdate'}, },
        { field: "category", visible: false },
        { field: "age", visible: false },
        { field: "type", visible: false },
        { field: "badgeId", visible: false },
        { field: "conid", visible: false },
        { field: "perid", visible: false },
        { field: "create_trans", visible: false },
        { field: "complete_trans", visible: false },
        { field: "ncount", visible: false,},
        { field: "hcount", visible: false,},
        { field: "memCategory", visible: false,},
        { field: "memType", visible: false,},
        { field: 'first_name', visible: false,},
        { field: 'middle_name', visible: false,},
        { field: 'last_name', visible: false,},
        { field: 'create_user', visible: false,},
        { field: 'deceased', visible: false,},
        { field: 'banned', visible: false,},
        { field: 'updatedBy', visible: false,},
    ];
    registrationtable = new Tabulator('#registration-table', {
        data: data.badges,
        layout: "fitDataTable",
        index: "badgeId",
        pagination: data.badges.length > 25,
        paginationSize: 25,
        paginationElement: document.getElementById('tabPaginationDiv'),
        paginationSizeSelector: [10, 25, 50, 100, 250, true], //enable page size select element with these options
        columns: columns,
        initialSort: [
            {column: "display_trans", dir: "desc" },
            {column: "change_date", dir: "desc" },
        ],
    });
    reglistDiv.hidden = false;
}

// tabulator formatter for the id field
function idStatus(cell, formatterParams, onRendered) {
    let deceased = cell.getRow().getData().deceased;
    let banned = cell.getRow().getData().banned;
    let value = cell.getValue();
    let row = cell.getRow();
    let element = row.getElement();
    if (banned == 'Y') {
        element.style.backgroundColor = '#FFC0C0'
    } else if (deceased == 'Y') {
        element.style.backgroundColor = '#FCFCC0';
    } else {
        element.style.backgroundColor = '';
    }
    return value;
}

// save off the data file
function reglistDownload(format) {
    if (registrationtable == null)
        return;

    let filename = 'registrations';
    let tabledata = JSON.stringify(registrationtable.getData("active"));
    let excludeList = ['hcount','ncount'];
    downloadFilePost(format, filename, tabledata, excludeList);
}

// called from data load - draws the filter stats block and the registrations block
function draw(data, textStatus, jqXHR) {
    limitConid = Number(data.limitConid);
    if (!data.hasOwnProperty('memLabels')) {
        show_message("Error in query", 'error');
        return;
    }
    memLabels = data.memLabels;
    memLabelsNext = data.memLabelsNext;
    memLabelsIdx = {};
    memLabelsNextIdx = {};
    for (i = 0; i < memLabels.length; i++) {
        memLabelsIdx[memLabels[i].id + '-' + memLabels[i].mdId] = memLabels[i];
    }
    for (i = 0; i < memLabelsNext.length; i++) {
        memLabelsNextIdx[memLabelsNext[i].id + '-' + memLabelsNext[i].mdId] = memLabelsNext[i];
    }
    draw_stats(data);
    draw_registrations(data);
}

// ajax call to retrieve the starting set of data for the filters and the registration list
function getData(style) {
    // full list has no search parameter, others can
    if (style == 'f')
        curRegListSearch = '';
    else
        curRegListSearch = document.getElementById('regListSearch').value.trim();

    // search list requires a search list
    if (style == 's') {
        if (curRegListSearch.length == 0) {
            document.getElementById('regListSearch').style.backgroundColor = "#FFC107";
            return;
        }
    }

    document.getElementById('regListSearch').style.backgroundColor = "";
    clear_message();
    clearError();
    limitConid = document.getElementById('limitConid').value;
    let postData = {
        style: style,
        action: 'badges',
        search: curRegListSearch,
        limitConid: limitConid,
    };
    if (style == 'c' || style == 'e') {
        // pass object to a window.open via a post with json data
       downloadRegList(style == 'c' ? 'csv' : 'xlsx', "scripts/regadmin_getBadges.php", postData);
       return;
    }

    $.ajax({
        url: "scripts/regadmin_getBadges.php",
        method: "POST",
        data: postData,
        success: function (data, textStatus, jqXHR) {
            if (data.error !== undefined) {
                show_message(data.error, 'error');
                return;
            }
            checkRefresh(data);
            if (data.success !== undefined  && style != 'r') {
                show_message(data.success, 'success');
            }
            if (data.warn !== undefined) {
                show_message(data.warn, 'warn');
                return;
            }
            draw(data);
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in getBadges: " + textStatus, jqXHR);
            return false;
        }
    })
}

// do a download of the list only
function downloadRegList(format, url, postdata) {
    // create the form
    let postjson = JSON.stringify(postdata);
    let form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    // append it to the body
    document.body.appendChild(form);
    // what type of download
    let field = document.createElement('input');
    field.type = 'text';
    field.name = 'format';
    field.value = format;
    form.appendChild(field);
    field = document.createElement('input');
    field.type = 'text';
    field.name = 'postjson';
    field.value = postjson;
    form.appendChild(field);
    field = document.createElement('input');
    field.type = 'text';
    field.name = 'action';
    field.value = 'download';
    form.appendChild(field);

    // now open the window
    form.submit();
    document.body.removeChild(form);
}

function sendCancel() {
    let tid = prompt("Would you like to send a test email?\nIf so please enter the transaction you want to send the test for.\n");
    let action = "none";

    if (tid == null) {
        if (confirm("You are about to send email to a lot of people.  Are you sure?")) {
            action = 'full';
        } else { return false; }
    } else {
        action = 'test';
    }

    $.ajax({
        url: 'scripts/sendCancelEmail.php',
        data: { 'action': action, 'tid': tid },
        method: "POST",
        success: function (data, textStatus, jqXHR) {
            checkRefresh(data);
            if (data.error) {
                $('#test').empty().append(JSON.stringify(data));
                alert(data.error);
            } else {
                $('#test').empty().append(JSON.stringify(data));
            }
        }
    });
}


function sendEmail(type) {
    emailBulkSend = new EmailBulkSend('result_message', 'scripts/sendBatch.php');

    let email = prompt("Would you like to send a test " + type + " email?\nIf so please enter the address to send the test to in the box below and click ok.\n" +
        "If you don't provide a test address, you will be sending emails to a lot of people.\nYou will be give a chance to review the number of emails to be sent before they are sent out.\n" +
        "Clicking cancel will cancel the sending of these emails.\n");
    let action = "none";

    if (email == null)
        return false;

    if (email == '') {
        action = 'full';
    } else {
        action = 'test';
    }

    let data = { 'action': action, 'email': email, 'type': type };
    emailBulkSend.getEmailAndList('scripts/sendEmail.php', data );
}

function settab(tabname) {
    clear_message();
    // close all of them
    if (current != null)
        current.close();
    if (mem != null)
        mem.close();
    if (next != null)
        next.close();
    if (merge != null)
        merge.close();
    if (customText != null)
        customText.close();
    if (policy != null)
        policy.close();
    if (interests != null)
        interests.close();
    if (conroles != null)
        conroles.close();
    if (rules != null)
        rules.close();
    if (configEditor && checkConfigReload) {
        if (configEditor.close()) {
            checkConfigReload = true;
            configEditor = null;
        } else {
            checkConfigReload = false;
        }
    }
    if (tabname != 'registrationlist-pane') {
        reglistDiv.hidden = true;
        if (registrationtable) {
            registrationtable.destroy();
            registrationtable = null;
        }
        // now destroy the filters
        if (category !== null) {
            category.off("cellClick");
            category.destroy();
            category = null;
        }
        if (type !== null) {
            type.off("cellClick");
            type.destroy();
            type = null;
        }

        if (age !== null) {
            age.off("cellClick");
            age.destroy();
            age = null;
        }

        if (price !== null) {
            price.off("cellClick");
            price.destroy();
            price = null;
        }

        if (label !== null) {
            label.off("cellClick");
            label.destroy();
            label = null;
        }

        if (coupon !== null) {
            coupon.off("cellClick");
            coupon.destroy();
            coupon = null;
        }

        if (statusTable !== null) {
            statusTable.off("cellClick");
            statusTable.destroy();
            statusTable = null;
        }

        document.getElementById('regListFilters').hidden = true;
        document.getElementById('limitConid').value = conid;
    }

    // now open the relevant one, and create the class if needed
    switch (tabname) {
        case 'registrationlist-pane':
            document.getElementById('limitConid').value = conid;
            //getData();
            break;
        case 'consetup-pane':
            if (current == null)
                current = new consetup('current');
            current.open();
            break;
        case 'nextconsetup-pane':
            if (next == null)
                next = new consetup('next');
            next.open();
            break;
        case 'memconfig-pane':
            if (mem == null)
                mem = new memsetup();
            mem.open();
            break;
        case 'merge-pane':
            if (merge == null)
                merge = new mergesetup();
            merge.open();
            break;
        case 'customtext-pane':
            if (customText == null)
                customText = new customTextSetup();
            customText.open();
            break;
        case 'policy-pane':
            if (policy == null)
                policy = new policySetup(debug);
            policy.open();
            break;
        case 'interests-pane':
            if (interests == null)
                interests = new interestsSetup();
            interests.open();
            break;
        case 'conroles-pane':
            if (conroles == null)
                conroles = new ConRolesSetup();
            conroles.open();
            break;
        case 'rules-pane':
            if (rules == null)
                rules = new rulesSetup();
            rules.open();
            break;
        case 'configEdit-pane':
            if (configEditor == null) {
                loadConfigEditor();
            }
            checkConfigReload = true;
            break;
        case 'fileManager-pane':
            fileManager.open();
            break;
    }
}

// configuration editor
function loadConfigEditor() {
    script = 'scripts/configEditLoadData.php';
    postData = {
        load_type: 'conf',
        perm: 'reg_staff'
    }
    clearError();
    clear_message();
    $.ajax({
        url: script,
        method: 'POST',
        data: postData,
        success: function (data, textStatus, jhXHR) {
            if (data.error) {
                show_message(data.error, 'error');
                return;
            }
            checkRefresh(data);
            if (data.warn) {
                show_message(data.error, 'warn');
                return;
            }
            openConfigEditor(data);
        },
        error: function (jqXHR, textStatus, errorThrown) {
            showError("ERROR in getMenu: " + textStatus, jqXHR);
        },
    });
}

function openConfigEditor(data) {
    if (data.success) {
        show_message(data.success, 'success');
    }
    configEditor = new ConfigEditor(data);
}

function cellChanged(cell) {
    dirty = true;
    setCellChanged(cell);
}

function deleteicon(cell, formattParams, onRendered) {
    let value = cell.getValue();
    let noDelete = false;
    if (formattParams.hasOwnProperty('table') && formattParams.table == 'ageList') {
        let ageType = cell.getRow().getCell('ageType').getValue();
        if (ageType == 'all')
            noDelete = true;
    }
    if (value == 0 && !noDelete)
        return "&#x1F5D1;";

    return value;
}

// reg note items
function addNote(regId) {
    showRegNotes(regId, false);
}

// action e (edit person)
function editPerson(perid) {
    window.open('people.php?perid=' + perid, '_blank');
}

function matchPerson(npid, nmgr) {
    let url = 'people.php?newperid=' + npid;
    if (nmgr > 0) {
        url += '&newmgr=' + nmgr;
    }
    window.open(url, '_blank');
}

function localeMoney(cell, formatParams, onRendered) {
    let value = cell.getValue();
    if (value == '')
        return value;

    return currencyFmt.format(Number(value).toFixed(2));
}

// replaceConfigTokens - replace configuration tokens of the form #section.element# in a text string with values from the allowed
// sections of the parsed configuration file
const replaceOldNames = {CONID: 'id', CONNAME: 'conname', CONLABEL: 'label', POLICYLINK: 'policy', POLICYTEXT: 'policytext' };
const replacePattern = /#[^#]+#/g;     // config tokens are #item.section#, but if the dot is missing, 'reg' will be assumed

function replaceConfigTokens(string)  {
    // get the matches if any
    let matches = [...string.matchAll(replacePattern)].map(m => m[0]);
    if (matches.length == 0)
        return string;

    for (let match of matches) {
        // loop over all variables found and replace them
        let token = match.substring(1, match.length -1);  // string the #'s off each end
        if (token.includes('.')) {
            [section, element] = token.split('.');  // split into parts
        } else {
            if (replaceOldNames.hasOwnProperty(token))
                token = replaceOldNames[token];
            element = token;  // default to reg. if the section is missing
            section = 'con';
        }

        let replaceValue = fullConfig[section][element];
        if (replaceValue === undefined)
            continue; // item is missing, both in the section and in global, leave token in the string and move on

        string = string.replace(match, replaceValue);
    }

    return string;
}
