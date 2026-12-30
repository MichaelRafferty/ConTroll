// message functions to write messages to the results div
function clear_message(div='result_message') {
    show_message('', '', div);
}

// show_message:
// apply colors to the message div and place the text in the div, first clearing any existing class colors
// type:
//  error: (white on red) bg-danger
//  warn: (black on yellow-orange) bg-warning
//  success: (white on green) bg-success
function show_message(message, type = 'success', div='result_message') {
    if (div == null)
        div = 'result_message';

    var message_div = document.getElementById(div);

    if (!message_div) {
        if (message !== undefined && message != '')
            console.log(type + ': ' + message);
        return;
    }

    if (message_div.classList.contains('bg-danger')) {
        message_div.classList.remove('bg-danger');
    }
    if (message_div.classList.contains('bg-success')) {
        message_div.classList.remove('bg-success');
    }
    if (message_div.classList.contains('bg-warning')) {
        message_div.classList.remove('bg-warning');
    }
    if (message_div.classList.contains('text-white')) {
        message_div.classList.remove('text-white');
    }
    if (message === undefined || message === '') {
        message_div.innerHTML = '';
        return;
    }
    if (type === 'error') {
        message_div.classList.add('bg-danger','text-white');
    }
    if (type === 'success') {
        message_div.classList.add('bg-success','text-white');
    }
    if (type === 'warn') {
        message_div.classList.add('bg-warning');
    }
    message_div.innerHTML = message;
    console.log(message);

    if (type === 'warn' || type === 'error') {
        setTimeout(function() {
            message_div.scrollIntoView({block: 'nearest', inline: 'start'})
        }, 100);
    }
}

function showAjaxError(jqXHR, textStatus, errorThrown, divElement = null) {
    var message;
    if (jqXHR && jqXHR.responseText) {
        message = jqXHR.responseText;
    } else {
        message = 'An error occurred on the server.';
    }
    if (textStatus != '' && textStatus != 'error')
        message += '<BR/>' + textStatus;
    message += '<BR/>Error Thrown: ' + errorThrown;
    show_message(message, 'error', divElement);
}

// validate RFC-5311/2 addresses regexp pattern from https://regex101.com/r/3uvtNl/1, found by searching validate RFC-5311/2  addresses
// first determine if we can use a regexp for this

var validateAddressRegexpOK = true;
var validateEmailRegexp = null;
if (navigator.userAgent.includes('Safari') &&  !navigator.userAgent.includes('Chrome')) {
    var safariOSVersion = navigator.userAgent.replace(/.*Version\//, '');
    safariOSVersion = safariOSVersion.replace(/([0-9]+\.[0-9]+).*/, '$1');
    validateAddressRegexpOK = safariOSVersion >= 16.4;
    console.log('Safari ' + safariOSVersion + ' ' + validateAddressRegexpOK);
}
if (validateAddressRegexpOK)
    validateEmailRegexp =  new RegExp("^((?:[a-z0-9!#$%&'*+\\-\\/=?^_`{|}~]|(?<=^|\\.)\"|\"(?=$|\\.|@)|(?<=\".*)[ .](?=.*\")|(?<!\\.)\\.){1,64})(@)((?:[a-z0-9.\\-])*(?:[a-z0-9])\\.(?:[a-z0-9]){2,})$", 'i');

function validateAddress(addr) {
    if (addr == '/r')   // allow refused value
        return true;

   if (validateAddressRegexpOK)
       return validateEmailRegexp.test(String(addr).toLowerCase());

   // ok we can't do it by regexp, use a simpler algorithm
    let atSymbol = addr.indexOf("@");
    let dotSymbol = addr.lastIndexOf(".");
    let spaceSymbol = addr.indexOf(" ");
    let doubleDotSymbol = addr.indexOf("..");

    if ((atSymbol != -1) &&
        (atSymbol != 0) &&
        (dotSymbol != -1) &&
        (dotSymbol != 0) &&
        (dotSymbol > atSymbol + 1) &&
        (addr.length > dotSymbol + 1) &&
        (spaceSymbol == -1) &&
        (doubleDotSymbol == -1)) {
        return true;
    }

    return false;
}

// convert a form post string to an array
// convert url parameters to associative array
function URLparamsToArray(urlargs, doTrim = false) {
    const params = new URLSearchParams(urlargs);
    const result = {};
    for (const [key, value] of params) {
        if (doTrim)
            result[key] = value.trim();
        else
            result[key] = value;
    }
    return result;
}

// make_copy(associative array)
// javascript passes by reference, can't slice an associative array, so you need to do a horrible JSON kludge
function make_copy(arr) {
    if (arr === undefined || arr === null)
        return arr;

    return JSON.parse(JSON.stringify(arr));  // horrible way to make an independent copy of an associative array
}

// isPrimary(memConid, memType, memCategory,memPrice, usage)
//      return if the membership is a primary one
//      usage = 'all' generic
//              'coupon' - eligible as primary for a coupon
//              'print' - able to be printed
function isPrimary(memConid, memType, memCategory, memPrice, usage = 'all') {
    if (config.conid != memConid) // must be a current year membership to be primary, no year aheads for next year
        return false;

    memType = memType.toLowerCase();
    if (!(memType == 'full' || memType == 'oneday' || memType == 'virtual'))
        return false;   // must be one of these main types to even be considered a primary

    if (usage == 'all')
        return true;    // the basic case, it's a primary if it's one of these types

    if (usage == 'coupon') {
        var allowOneDay = 0;
        if (config.hasOwnProperty('onedaycoupons'))
            allowOneDay = config.onedaycoupons;

        if (allowOneDay == 1 && memType == 'oneday')
            return true;    // force allow of one day beyond full for coupon if set in config
        if (memPrice == 0 || memType != 'full')
            return false;   // free memberships and oneday/virtual are not eligible for coupons
    }

    if (usage == 'print') {
        if (memCategory == 'virtual' || memType == 'virtual')
            return false; // virtual cannot be printed
    }

    // we got this far, all the 'falses; are called out, so it must be true
    return true;
}

// return or build the fullname field for a person record (used by the add functions)
function getFullName(person, buildNew = false) {
    if (!buildNew) {
        if (person.hasOwnProperty('fullName')) // allow both spellings
            return person.fullName;

        if (person.hasOwnProperty('fullname'))
            return person.fullname;
    }

    // ok, not in the structure or buildNew was specified, build it from the parts
    let fullName = '';
    if (person.hasOwnProperty('first_name'))
        fullName = person.first_name;
    else if (person.hasOwnProperty('fname'))
        fullName = person.fname;

    if (person.hasOwnProperty('middle_name'))
        fullName += ' ' + person.middle_name;
    else if (person.hasOwnProperty('mname'))
        fullName += ' ' + person.mname;

    if (person.hasOwnProperty('last_name'))
        fullName += ' ' + person.last_name;
    else if (person.hasOwnProperty('lname'))
        fullName += ' ' + person.lname;

    if (person.hasOwnProperty('suffix'))
        fullName += ' ' + person.suffix;

    fullName = fullName.replace(/ +/g, ' ').trim();
    return fullName;
}

// try to open new window/tab with fallback to using same window
function openWindowWithFallback(uri, target = '_blank') {
    var status = window.open(uri, target);
    if (status)
        status.focus();

    setTimeout(function() {
        if (status)
            status.focus();
        else
            window.location.href = uri;

    }, 1000); // Adjust timeout as needed
}

// add password toggle listener
function pwEyeToggle(pwFieldId) {
    var pwField = document.getElementById(pwFieldId);
    var eyeField = document.getElementById('toggle_' + pwFieldId);

    if (eyeField == null || pwField == null)
        return; // both fields have to exits
    eyeField.addEventListener('click', function (e) {
        var type = pwField.getAttribute('type') === 'password' ? 'text' : 'password';
        pwField.setAttribute('type', type);
        eyeField.classList.toggle("bi-eye");
    });
}

// single source for default badge name
// badgeNameDefault: build a default badge name if its empty
function badgeNameDefault(badge_name, badgeNameL2, first_name, last_name) {
    let default_name = '';
    if (badge_name === undefined || badge_name === null || badge_name === '') {
        default_name = '<i>' + (first_name + ' ' + last_name).trim() + '</i>';
        if (badgeNameL2 !== undefined && badgeNameL2 !== null && badgeNameL2.trim() !== '') {
            default_name += '<br/>' + badgeNameL2.trim();
        }
        return default_name.replace(/ +/, ' ');
    }
    if (badgeNameL2 === undefined || badgeNameL2 === null || badgeNameL2.trim() === '') {
        return badge_name.trim();
    }
    default_name = (badge_name.trim() + '<br/>' + badgeNameL2).trim();
    return default_name;
}

// cconvert arbitary js date string to database date format (YYYY-MM-DD HH:MM:SS)
function toDBdate(datestr) {
    if (datestr == null || datestr == '')
        return '';

    jsDate = new Date(datestr);
    let newdate = String(jsDate.getFullYear()) + '-' +
        String(jsDate.getMonth() + 1).padStart(2, '0') + '-' +
        String(jsDate.getDate()).padStart(2, '0') + ' ' +
        String(jsDate.getHours()).padStart(2, '0') + ':' +
        String(jsDate.getMinutes()).padStart(2, '0') + ':' +
        String(jsDate.getSeconds()).padStart(2, '0');
    return newdate;
}

// check if a string is a valid date string
function isValidDate(datestr) {
    if (datestr == null || datestr == '')
        return true;

    jsDate = new Date(datestr);
    return !isNaN(jsDate.getTime());
}

window.onerror = (message, source, lineno, colno, error) => {
    if (lineno == 0 && colno == 0) {
        console.error('error: ' + message + ' from ' + source);
        return true;
    }
    logConTrollJSError({
        type: 'error',
        message: message,
        source: source,
        lineno: lineno,
        colno: colno,
        stack: error?.stack,
    });
    return true;
};

// Resource loading errors and cross-origin script errors
window.addEventListener('error', (event) => {
    if (event instanceof ErrorEvent) {
        // Handled by window.onerror above; skip duplicate
        return;
    }
    logConTrollJSError({
        type: 'resource',
        message: `Failed to load ${event.target.tagName}: ${event.target.src}`,
        stack: null,
    });
});

// Unhandled Promise rejections
window.addEventListener('unhandledrejection', (event) => {
    logConTrollJSError({
        type: 'unhandledRejection',
        message: typeof event.reason === 'string'
            ? event.reason
            : event.reason?.message || 'Unknown rejection',
        stack: event.reason?.stack,
    });
    event.preventDefault();
});

function logConTrollJSError(info) {
    console.error(info);
    $.ajax({
        url: "scripts/logError.php",
        data: info,
        method: "POST"
    })
}
