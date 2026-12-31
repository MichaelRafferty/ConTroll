// Main Vendor javascript, also requires base.js, vendor_profile.js,

var change_password = null;
var changePasswordTitleDiv = null;
var purchase_label = 'card-button';
var switchPortalbtn = null;
var newPasskeyBtn = null;
var exhibitorProfile = null;
var si_password = null;
var currencyFmt = null;
var vendorInvoice = null;
var profile = null;
var ccType = null;
var currentPaymentIntentId = null;
var currentElementsId = null;
var currentOrder = null;
var currentCurrency = 'usd';
var currencyMultiplier = 100;

// initial setup
window.onload = function () {
    if (typeof config === 'undefined') // check if we are not called in a proper environment
        return;

    currentCurrency = config.ccCurrency;
    currencyMultiplier = config.currencyMultiplier;
    currencyFmt = new Intl.NumberFormat(config.locale, {
        style: 'currency',
        currency: config.currency,
    });

    id = document.getElementById('changePassword');
    if (id != null) {
        change_password = new bootstrap.Modal(id, { focus: true, backdrop: 'static' });
    }

    newPasskeyBtn = document.getElementById('newPasskeyBtn');

    switchPortalbtn = document.getElementById('switchPortalbtn');
    if (switchPortalbtn != null) {
        switchPortalbtn.innerHTML = 'Switch to ' + (config.portalName == 'Artist' ? 'Vendor' : 'Artist') + ' Portal';
        if ((config.portalName == 'Artist' && config.vendorsite == '') || (config.portalName == 'Vendor' && config.artistsite == ''))
            switchPortalbtn.hidden = true;
    }

    if (document.getElementById('profile')) {
        exhibitorProfile = new ExhibitorProfile(config.debug);
        exhibitorProfile.setPortalType(config.portalType);
        exhibitorRequestOnLoad();
        auctionItemRegistrationOnLoad()
        exhibitorReceiptOnLoad();
        if (typeof exhibitor_info !== 'undefined') {
            if (exhibitor_info.DaysSinceLastVerified > 180) {
                exhibitorProfile.profileModalOpen('review');
            } else if (config.portalType == 'artist' && (exhibitor_info.artistName == null || exhibitor_info.artistName == '')) {
                exhibitorProfile.profileModalOpen('review');
                exhibitorProfile.setArtistWarnBG('#fff3cd');
            } else if (config.portalType == 'vendor' && (exhibitor_info.salesTaxId == null || exhibitor_info.salesTaxId == '')) {
                exhibitorProfile.profileModalOpen('review');
                exhibitorProfile.setVendorWarnBG('#fff3cd')
            }
        }

        // login
        pwEyeToggle('si_password');
        // change password
        pwEyeToggle('oldPw');
        // signup
        pwEyeToggle('pw1');
        pwEyeToggle('pw2');
        pwEyeToggle('cpw1');
        pwEyeToggle('cpw2');
    }
    pwEyeToggle('newPw');
    pwEyeToggle('newPw2');

    if (config.msg)
        show_message(config.msg, 'success');
}

// execute the change password request
function changePassword() {
    var pw = document.getElementById('newPw').value;
    if (pw.length < 8) {
        show_message("New is too short.  It must be at least 8 characters.", 'warn', 'cp_result_message');
        return;
    }
    if (document.getElementById('newPw2').value != pw) {
        show_message("New passwords do not match", 'warn', 'cp_result_message');
        return;
    }
    clear_message('cp_result_message');
    var param = $('#changepw').serialize();
    if (typeof pwtype === 'undefined') {
        param += '&pwType=' + config.loginType;
    } else {
        param += '&pwType=' + pwtype;
    }
    console.log(param);
    let message_block = pwtype == 'a' ? 'result_message' : 'cp_result_message';
    $.ajax({
        url: 'scripts/changePassword.php',
        data: param,
        method: 'POST',
        success: function(data, textstatus, jqXHR) {
            if(data.status == 'error') {
                show_message(data.message, 'error', message_block);
            } else {
                if (config.debug & 1)
                    console.log(data);
                if (pwtype != 'a')
                    location.reload();
                else {
                    let msg = data.status;
                    let url =
                    msg += '<br/><span style="background-color: white; color: black;">Click <a href="' +
                        location.protocol + '//' + location.host + '">here</a> to login using your new password.&nbsp;</span>';
                    show_message(msg, 'success', message_block);
                }
            }
        }
    });
}

// request a reset password link via email
function resetPassword() {
    var email = prompt('What is your login email?\nA password reset link will be sent to that email address.');
    if (email == null)
        return;

    if (email == '') {
        show_message("No email address was entered, a reset link has not been sent.", 'error');
        return;
    }

    if (!validateAddress(email)) {
        show_message("'" + email + "' is not a valid email address.", 'error');
        return;
    }

    $.ajax({
        method: 'POST',
        url: 'scripts/resetPassword.php',
        data: {'login' : email, 'type': config.portalType, 'name': config.portalName},
        success: function(data, textStatus, jqXhr) {
            if(data.error) {
                show_message(data.error, 'error');
            } else {
                if (config.debug & 1)
                    console.log(data);
                show_message(data.message, 'success');
            }
        }
    });
}

// open the change password modal changing the appropriate fields
function changePasswordOpen() {
    if (changePasswordTitleDiv == null)
        changePasswordTitleDiv = document.getElementById('changePasswordTitle');

    if (config.loginType == 'c')
        changePasswordTitleDiv.innerHTML = "Change " + config.portalName + " Portal Contact Password";
    else
        changePasswordTitleDiv.innerHTML = "Change " + config.portalName + " Portal Account Password";

    change_password.show();
}

// change to the other portal
function switchPortal() {
    window.location = "/switchPortal.php?site=" + encodeURIComponent(config.portalName == 'Artist' ? config.vendorsite : config.artistsite);
}

// request permission to apply for space in a region that requires 'permission' to apply
function requestPermission(id, tag) {
    var data = {
        'regionYearId': id,
        'type': config.portalType,
        'name': config.portalName,
        'tag' : tag
    }
    $.ajax({
        method: 'POST',
        url: 'scripts/requestPermission.php',
        data: data,
        success: function(data, textStatus, jqXhr) {
            if(data.error) {
                show_message(data.error, 'error');
            } else {
                if (config.debug & 1)
                    console.log(data);
                if (data.redraw == 0) {
                    // now redraw that section of the screen to show permission requested
                    document.getElementById(tag).innerHTML = data.block;
                    show_message(data.message, 'success');
                } else {
                    // refresh the page with the deferred message
                    window.location.href="/index.php?msg=" + encodeURI(data.message);
                }
            }
        }
    });
}

// passkey functions
// login with passkey - ask for a confirm and return either retry or go to portal
function loginWithPasskey() {
    if (this.loginWithPasskeyBtn)
        this.loginWithPasskeyBtn.disabled = true;

    passkeyRequest('scripts/passkeyActions.php', 'index.php', 'vendor', document.getElementById('loginPasskeyBtn'));
}

// newPasskey - request generate passkey on device and store same in database
function newPasskey() {
    if (newPasskeyBtn)
        newPasskeyBtn.disabled = true;

    var displayName = config.exhibitorName;

    if (displayName.length == 0) {
        displayName = config.artistName;
    }

    createPasskeyRegistration('scripts/passkeyActions.php', displayName.trim(), config.email, 'vendor');
    if (newPasskeyBtn)
        newPasskeyBtn.disabled = false;
    return;
}

// delete passkey - clicked the delete button
function deletePasskey(id) {
    deletePasskeyEntry('scripts/passkeyActions.php', id, config.email, 'vendor');
}

// open vendor invoice to be paid
function openInvoice(id) {
    if (vendorInvoice == null)
        vendorInvoice = new VendorInvoice();

    vendorInvoice.openInvoice(id);
}

// make the purchase
function makePurchase(token, label) {
    if (vendorInvoice == null)
        return;

    vendorInvoice.makePurchase(token, label);
}

function payActionComplete(paymentIntent, post, payParams) {
    vendorInvoice.payActionComplete(paymentIntent, post, payParams);
}

// need to show the request success when in vendor
