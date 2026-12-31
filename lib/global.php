<?php
//  global.php
// functions useful everywhere in the reg system

// this is the configuration file array, and should only be referenced in this file.
global $configData;
// load the configuration file
function loadConfFile(): bool {
    global $configData;

    if ($configData != null)  // already loaded
        return false;

    // localize the path, try going up a couple of directories
    $path = __DIR__ . '/../config';
    if (!is_dir($path)) {
        $path = __DIR__ . '/../../config';
        if (!is_dir($path)) {
            $path = __DIR__ . '/../../../config';
        }
    }
    if (!is_dir($path)) {
        error_log("Unable to find the configuration directory");
        exit(1);
    }

    $confFile = $path . '/reg_conf.ini';
    $adminFile = $path . '/reg_admin.ini';
    $secretFile = $path . '/reg_secret.ini';

    // our config files are only two level

    // first the web admins editable config file $confFile...
    if (!is_readable($confFile)) {
        echo "Unable to read the main configuration file, cannot continue, seek help\n";
        exit(1);
    }

    $configData = parse_ini_file($confFile, true);
    if ($configData === false) {
        echo "There is a non correctable error in the main configuration file, cannot continue, seek help\n";
        exit(1);
    }


    // now overwrite that any lines found in ini
    if (!is_readable($adminFile)) {
        echo "Unable to read the administrative configuration file, cannot continue, seek help\n";
        exit(1);
    }

    $db_conf = parse_ini_file($adminFile, true);
    if ($db_conf === false) {
        echo "There is a non correctable error in the administrative configuration file, cannot continue, seek help\n";
        exit(1);
    }

    // merge in the data, overwriting existing individual items
    foreach ($db_conf as $section => $values) {
        if (is_array($values)) {
            foreach ($values as $key => $value) {
                $configData[$section][$key] = $value;
            }
        } else {
            $configData[$section] = $values;
        }
    }

    // now override the sections found in the secret file
    if (!is_readable($secretFile)) {
        echo "Unable to read the internal system configuration file, cannot continue, seek help\n";
        exit(1);
    }


    $db_conf = parse_ini_file($secretFile, true);
    if ($db_conf === false) {
        echo "There is a non correctable error in the internal system configuration file, cannot continue, seek help\n";
        exit(1);
    }

    // override every section, replacing the entire section
    foreach ($db_conf as $section => $values) {
        $configData[$section] = $values;
    }

    return true;
}

// for those that need the full config for passing to javascript
// sections cc, client, debug, email, google, local, log, mysql are skipped for security
// reasons as they hold keys and other protected data
const replaceConfigTokensSkip = ['global', 'cc', 'client', 'debug', 'email', 'google', 'local', 'log', 'mysql', 'usps', 'api'];

    function getFullConfig() : array {
    global $configData;
    $fullConfigData = [];
    foreach ($configData as $section => $values) {
        if (in_array($section, replaceConfigTokensSkip))
            continue;
        $fullConfigData[$section] = $values;
    }
    return $fullConfigData;
}

// older depreciated function to get an entire conf section, but it doesn't handle global overrides,
// should be reserved only for things without overrides, and perhaps phased out entirely
function get_conf($name) {
    global $configData;
    if (array_key_exists($name, $configData))
        return $configData[$name];
    return null;
}

// get a specific value from the config file section, using [global] for defaults if not set
function getConfValue($section, $key, $default = '') : null|string {
    global $configData;

    if (array_key_exists($section, $configData)) {
        if (array_key_exists($key, $configData[$section])) {
            return $configData[$section][$key];
        }
    }

    if (!in_array($section, replaceConfigTokensSkip)) {
        if (array_key_exists('global', $configData)) {
            if (array_key_exists($key, $configData['global'])) {
                return $configData['global'][$key];
            }
        }
    }

    return $default;
}

// non Windows implementation of guidv4
function guidv4($data = null) {
    // Generate 16 bytes (128 bits) of random data or use the data passed into the function.
    $data = $data ?? random_bytes(16);
    assert(strlen($data) == 16);

    // Set version to 0100
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    // Set bits 6-7 to 10
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

    // Output the 36 character UUID.
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// draw the small ConTroll bug (and in the future the apglv3 bug)
function drawBug($cols): void {
    $textCols = $cols - 1;
    echo <<<EOS
        <div class="col-sm-$textCols">
            <p>
            Powered by ConTroll™. Copyright 2015-2026, Michael Rafferty.</br>
            <img src="/lib/apglv3-bug.png" alt="GNU Affero General Public License logo"> ConTroll™ is freely available for use under the GNU Affero General 
            Public License, Version 3.
            See the <a href="https://github.com/MichaelRafferty/ConTroll/blob/master/README.md" target="_blank">ConTroll™ ReadMe file</a>.
            </p>
        </div>
        <div class="col col-sm-1">
            <img src="/lib/ConTroll-bug.png" alt="ConTroll Logo as a small 'bug'">
        </div>
EOS;
}

// session functions to allow for prefixes
// get value from session
function getSessionVar($name) {
    global $appSessionPrefix;
    $sesName = ($appSessionPrefix != null ? $appSessionPrefix : '') . $name;
    if (isset($_SESSION[$sesName])) {
        return $_SESSION[$sesName];
    }
    return null;
}

// set value in session
function setSessionVar($name, $value) : void {
    global $appSessionPrefix;

    $sesName = ($appSessionPrefix != null ? $appSessionPrefix : '') . $name;
    $_SESSION[$sesName] = $value;
}

// does session variable exist
function isSessionVar($name) : bool {
    global $appSessionPrefix;

    $sesName = ($appSessionPrefix != null ? $appSessionPrefix : '') . $name;
    return isset($_SESSION[$sesName]);
}
// unset session variable
function unsetSessionVar($name) : void {
    global $appSessionPrefix;
    $sesName = ($appSessionPrefix != null ? $appSessionPrefix : '') . $name;
    unset($_SESSION[$sesName]);
}
// clear the session for re-use on logout
function clearSession($prefix = '') : void {
    global $appSessionPrefix;
    $checkPrefix = ($appSessionPrefix != null ? $appSessionPrefix : '') . $prefix;
    $len = strlen($checkPrefix);
    foreach ($_SESSION as $key => $value) {
        if (mb_substr($key, 0, $len) == $checkPrefix)
            unset($_SESSION[$key]);
    }
}

// get all with the prefix, for response and vardump sort of uses
function getAllSessionVars($prefix = '') : array {
    global $appSessionPrefix;
    $checkPrefix = ($appSessionPrefix != null ? $appSessionPrefix : '') . $prefix;
    $len = strlen($checkPrefix);
    $vars = [];
    foreach ($_SESSION as $key => $value) {
        if (mb_substr($key, 0, $len) == $checkPrefix)
            $vars[$key] = $value;
    }
    return $vars;
}

// php equivalent of SQL IFNULL()
function ifnull($value, $default) {
    if (is_null($value))
        return $default;

    return $value;
}

// is a memList item a primary membership type
function isPrimary($mtype, $conid, $use = 'all') : bool {
    if ($conid != $mtype['conid']) // must be a current year membership to be primary, no year aheads for next year
        return false;

    $memType = $mtype['memType'];
    if (!($memType == 'full' || $memType == 'oneday' || $memType == 'virtual'))
        return false;   // must be one of these main types to even be considered a primary

    if ($use == 'all')
        return true;    // the basic case, it's a primary if it's one of these types

    if ($use == 'coupon') {
        if ($mtype['price'] == 0 || $memType != 'full')
            return false; // free memberships and oneday/virtual are not eligible for coupons
    }

    if ($use == 'print') {
        if ($mtype['memCategory'] == 'virtual')
            return false; // virtual cannot be printed
    }

    // we got this far, all the 'falses; are called out, so it must be true
    return true;
}

//// functions for custom text usage
global $customTexT, $keyPrefix, $customTextFilter, $loadedPrefixes;
$loadedPrefixes = [];
$keyPrefix = '';

// loadCustomText - load all the relevant custom text for this page
    function loadCustomText($app, $page, $filter, $addmode = false) : void {
        global $customTexT, $keyPrefix, $customTextFilter, $loadedPrefixes;

        $usePrefix = $app . '/' . $page . '/';
        if (array_key_exists($usePrefix, $loadedPrefixes))
            return; // already loaded;

        if (!$addmode) {
            $keyPrefix = $usePrefix;
            $customTexT = [];
            $customTextFilter = $filter;
        }
        // in case add mode is the only one called
        if ($customTextFilter == null) {
            $customTextFilter = $filter;
        }
        $txtQ = <<<EOS
SELECT *
FROM controllTxtItems
WHERE appName = ? AND appPage = ?;
EOS;
        $txtR = dbSafeQuery($txtQ, 'ss',array($app, $page));
        if ($txtR === false)
            return;
        while ($txtL = $txtR->fetch_assoc()) {
            $key = $txtL['appName'] . '/' . $txtL['appPage'] . '/' . $txtL['appSection'] . '/' . $txtL['txtItem'];
            $customTexT[$key] = $txtL['contents'];
        }
        $loadedPrefixes[$usePrefix] = $txtR->num_rows;
        $txtR->free();
    }

// output CustomText - output in a <div container-fluid> a custom text field if it exists and is non empty
    function outputCustomText($key, $overridePrefix = null) : void {
        global $customTexT, $keyPrefix, $customTextFilter;

        if ($customTextFilter == 'none')
            return;

        if ($customTexT == null) {
            return; // custom text not loaded.
        }

        if ($overridePrefix) {
            $usePrefix = $overridePrefix;
        } else {
            $usePrefix = $keyPrefix;
        }

        if (array_key_exists($usePrefix . $key, $customTexT)) {
            $contents = $customTexT[$usePrefix . $key];
            $show = true;
            $prefixStr = 'Controll-Default: ';
            if (str_starts_with($contents, $prefixStr))
                $show = false;
            $prefixStr = '<p>Controll-Default: ';
            if (str_starts_with($contents, $prefixStr))
                $show = false;
            if ($contents != null && $contents != '') {
                if ($customTextFilter == 'nodefault' || $customTextFilter == 'production') {
                    if (!$show)
                        return;
                }

                echo '<div class="container-fluid p-0 m-0">' . PHP_EOL;
                if ($customTextFilter == 'all') {
                    echo '<span class="text-muted" style="background-color: #E0FFE0;"><b>Start Custom: ' . $usePrefix . $key . '</b></span>' .
                        ($show ? '<br/>' : '') . PHP_EOL;
                }

                if ($show)
                    echo replaceConfigTokens($contents) . PHP_EOL;

                if ($customTextFilter == 'all') {
                    echo '<br/><span class="text-muted" style="background-color: #E0FFE0;"><b>End Custom: ' . $usePrefix . $key . '</b></span>' . PHP_EOL;
                }
                echo '</div>' . PHP_EOL;
            }
        }
    }

    function returnCustomText($key, $overridePrefix = null, $forDisplay = true) : string {
        global $customTexT, $keyPrefix, $customTextFilter;

        if ($customTextFilter == 'none')
            return '';

        if ($customTexT == null) {
            return ''; // custom text not loaded.
        }

        if ($overridePrefix) {
            $usePrefix = $overridePrefix;
        } else {
            $usePrefix = $keyPrefix;
        }

        if (array_key_exists($usePrefix . $key, $customTexT)) {
            $show = true;
            $return = '';
            $contents = $customTexT[$usePrefix . $key];
            $prefixStr = 'Controll-Default: ';
            if (str_starts_with($contents, $prefixStr))
                $show = false;
            $prefixStr = '<p>Controll-Default: ';
            if (str_starts_with($contents, $prefixStr))
                $show = false;

            if ($contents != null && trim($contents) != '') {
                if ($customTextFilter == '' || $customTextFilter == 'nodefault' || $customTextFilter == 'production') {
                   if (!$show)
                        return '';
                }

                if ($forDisplay) {
                    $return = '<div class="container-fluid p-0 m-0">' . PHP_EOL;
                    if ($customTextFilter == 'all') {
                        $return .= '<span class="text-muted" style="background-color: #E0FFE0;"><b>Start Custom: ' . $usePrefix . $key . '</b></span>' .
                            ($show ? '<br/>' : '') . PHP_EOL;
                    }
                }

                if ($show)
                    $return .= replaceConfigTokens($contents) . PHP_EOL;

                if ($forDisplay && $customTextFilter == 'all') {
                    $return .= '<br/><span class="text-muted" style="background-color: #E0FFE0;"><b>End Custom: ' . $usePrefix . $key . '</b></span>' .
                    PHP_EOL;
                }
                if ($forDisplay)
                    $return .= '</div>' . PHP_EOL;

                return $return;
            }
        }
        return '';
    }

// replace in strings, items from the config file you can replace in strings
// used by interests and policies, available for emails as well
    function replaceVariables($string) : string {
        $con = get_conf('con');
        $replaceSource = ['#CONID#', '#CONNAME#', '#CONLABEL#', '#POLICYLINK#', '#POLICYTEXT#'];
        $replaceValue = [ $con['id'], $con['conname'], $con['label'], $con['policy'], $con['policytext'] ];

        return replaceConfigTokens(str_replace($replaceSource, $replaceValue, $string));
    }

// replaceConfigTokens - replace configuration tokens of the form #section.element# in a text string with values from the parsed configuration file
// NOTE: the sections cc, client, debug, email, google, local, log, mysql are skipped for security reasons as they hold keys and other protected data
    function replaceConfigTokens($string) : string {
        $pattern = '/#[^#]+#/';     // config tokens are #item.section#, but if the dot is missing, 'con' will be assumed
        // get the matches if any
        $count = preg_match_all($pattern, $string, $matches);
        if ($count == 0 || count($matches) == 0)
            return $string;     // nothing was returned by the pattern check, just deal with the string as is
        $matches = $matches[0]; // it returns an array of pattern parts and then matches
        if (count($matches) == 0)
            return $string;     // not strings found

        foreach ($matches as $match) {                          // loop over all variables found and replace them
            $token = mb_substr($match, 1, strlen($match) - 2);  // string the #'s off each end
            if (str_contains($token, '.')) {
                [$section, $element] = explode('.', $token);        // split into parts
            } else {
                $element = $token;  // default to con. if the section is missing
                $section = 'con';
            }

            if (in_array($section, replaceConfigTokensSkip)) // skip over restricted tokens
                continue;

            $replaceValue = getConfValue($section, $element, null);
            if ($replaceValue == null)
                continue; // item is missing, both in the section and in global, leave token in the string and move on

            $string = str_replace($match, $replaceValue, $string);
        }

        return $string;
    }

// rempve L-R override from strings like cut/pasted phone numbers from contact forms
function removeLROveride($string) {
    if ($string == null || $string == '')
        return $string;

    return preg_replace('/'. mb_chr(0x202d). '/', '', $string);
}

// as per: https://en.wikipedia.org/wiki/North_American_Numbering_Plan
$callingCodes = null;
// phoneNumberNormalize: take a struct with email, phone, country and return the normalized phone number or empty string if unable.
function phoneNumberNormalize($buyer) : string {
    global $NANPcountries, $callingCodes;
    if (!array_key_exists('phone', $buyer))
        return '';
    $phone = $buyer['phone'];
    if ($phone == '')
        return '';

    if (!array_key_exists('country', $buyer))
        return '';

    $country = $buyer['country'];
    if ($country == '')
        return '';

    // ok we have a country and a phone number
    //  buyer_phone_number: string
    //
    //  The buyer's phone number. Must follow the following format:
    //
    //  A leading + symbol (followed by a country code)
    //  The phone number can contain spaces and the special characters ( , ) , - , and .. Alphabetical characters aren't allowed.
    //  The phone number must contain between 9 and 16 digits.

    if ($callingCodes == null) {
        $fh = fopen(__DIR__ . '/../lib/callingCodes.csv', 'r');
        if ($fh === false)
            return '';

        $callingCodes = [];
        while (($data = fgetcsv($fh, 1000, ',', '"', "\\")) != false) {
            $callingCodes[$data[0]] = $data[1];
        }
        fclose($fh);
    }
    if (!array_key_exists($country, $callingCodes))
        return '';

    $code = $callingCodes[$country];

    $phone = preg_replace('/[^0-9]/', '', $phone);
    $len = strlen($phone);
    if ($len > 16) // too long, will be adding a + later.
        return '';

    // for NANP
    if ($code == 1) {
        // 10 +1 followed by 10 digits
        // if it starts with 1, strip the leading one, no area code starts with 1.
        if ($len == 11 && substr($phone, 0, 1) == '1')
            return '+' . $phone;

        if ($len != 10) // not a NANP xxx-xxx-xxxx number (minus the - cleaned above in preg_replace)
            return '';

        return '+1' . $phone;
    }

    if (!str_starts_with($phone, $code)) {
        $phone = $code . $phone;
    }
    $phone = '+' . $phone;
    $len = strlen($phone);
    if ($len < 10 || $len > 17) // the + doesn't count, only the digits
        return ''; // illegal length

    // rest of the world, presume the number has the country code on it already
    return $phone;
}

// return a eyeslash toggle style password field
function eyepwField($id, $name, $width = 40, $placeholder = '', $tabIndex = -1) {
    $html = <<<EOS
<input class='form-control-sm' type='password' id='$id' name='$name' size="$width" autocomplete="off" required 
    tabindex="$tabIndex" placeholder="$placeholder"/>
<i class='bi bi-eye-slash' id='toggle_$id' style="margin-left: -30px;"></i>
EOS;
    return $html;
}

// badgeNameDefault: build a default badge name if its empty
function badgeNameDefault($badge_name, $badgeNameL2, $first_name, $last_name) {
    $default_name = '';
    if ($badge_name === null || $badge_name == '') {
        $default_name = '<i>' . trim("$first_name $last_name") . '</i>';
        if ($badgeNameL2  !== null && trim($badgeNameL2) !== '') {
            $default_name .= '<br/>' . trim($badgeNameL2);
        }
        return $default_name;
    }

    if ($badgeNameL2  === null || $badgeNameL2 === '') {
        return $badge_name;
    }

    $default_name = trim("$badge_name<br/>$badgeNameL2");
    return $default_name;
}

// get acceptable locales

    class HttpAcceptLanguageHeaderLocaleDetector
    {
        const HTTP_ACCEPT_LANGUAGE_HEADER_KEY = 'HTTP_ACCEPT_LANGUAGE';

        public static function detect() {
            $httpAcceptLanguageHeader = static::getHttpAcceptLanguageHeader();
            if ($httpAcceptLanguageHeader == null) {
                return [];
            }
            $locales = static::getWeightedLocales($httpAcceptLanguageHeader);
            $sortedLocales = static::sortLocalesByWeight($locales);
            return array_map(function ($weightedLocale) {
                return $weightedLocale['locale'];
            }, $sortedLocales);
        }

        private static function getHttpAcceptLanguageHeader() {
            if (isset($_SERVER[static::HTTP_ACCEPT_LANGUAGE_HEADER_KEY])) {
                return trim($_SERVER['HTTP_ACCEPT_LANGUAGE']);
            } else {
                return null;
            }
        }

        private static function getWeightedLocales($httpAcceptLanguageHeader) {
            if (strlen($httpAcceptLanguageHeader) == 0) {
                return [];
            }
            $weightedLocales = [];
            // We break up the string 'en-CA,ar-EG;q=0.5' along the commas,
            // and iterate over the resulting array of individual locales. Once
            // we're done, $weightedLocales should look like
            // [['locale' => 'en-CA', 'q' => 1.0], ['locale' => 'ar-EG', 'q' => 0.5]]
            foreach (explode(',', $httpAcceptLanguageHeader) as $locale) {
                // separate the locale key ("ar-EG") from its weight ("q=0.5")
                $localeParts = explode(';', $locale);
                $weightedLocale = ['locale' => $localeParts[0]];
                if (count($localeParts) == 2) {
                    // explicit weight e.g. 'q=0.5'
                    $weightParts = explode('=', $localeParts[1]);
                    // grab the '0.5' bit and parse it to a float
                    $weightedLocale['q'] = floatval($weightParts[1]);
                } else {
                    // no weight given in string, ie. implicit weight of 'q=1.0'
                    $weightedLocale['q'] = 1.0;
                }
                $weightedLocales[] = $weightedLocale;
            }
            return $weightedLocales;
        }

        /**
         * Sort by high to low `q` value
         */
        private static function sortLocalesByWeight($locales) {
            usort($locales, function ($a, $b) {
                // usort will cast float values that we return here into integers,
                // which can mess up our sorting. So instead of subtracting the `q`,
                // values and returning the difference, we compare the `q` values and
                // explicitly return integer values.
                if ($a['q'] == $b['q']) {
                    return 0;
                }
                if ($a['q'] > $b['q']) {
                    return -1;
                }
                return 1;
            });
            return $locales;
        }
    }

function getLocale() {
    $locales = HttpAcceptLanguageHeaderLocaleDetector::detect();
    // for now just return first one, later, use a list of locales we support to return the first valid one.
    if (is_array($locales) && count($locales) > 0) {
        $locale = $locales[0];
    } else {
        $locale = 'en-US'; // default to en-US
    }
    return $locale;
}

// load country code file from the library and default to the country in the config
function loadCountryOptions($defaultCode = null) {
    $optionList = '';
    if ($defaultCode === null)
        $defaultCode = strtoupper(getConfValue('con', 'defaultCountry', 'USA'));

    $fh = fopen(__DIR__ . '/../lib/countryCodes.csv', 'r');
    while (($data = fgetcsv($fh, 1000, ',', '"', "\\")) != false) {
        $selected = $data[1] == $defaultCode ? ' selected' : '';
        $optionList .= "<option value='" . $data[1] . "'" . $selected . ">" . $data[0] . "</option>\n";
    }
    fclose($fh);
    return $optionList;
}

// load conversion to 2 letter ISO
function loadCountryConvert() {
    $ISO3 = [];
    $fh = fopen(__DIR__ . '/../lib/countryCodes.csv', 'r');
    while (($data = fgetcsv($fh, 1000, ',', '"', "\\")) != false) {
        $ISO3[$data[1]] = $data[2];
    }
    fclose($fh);
    return $ISO3;
}

// isValidDate(datestr): is a string a valid date
function isValidDBDate($datestr) {
    if ($datestr === null || trim($datestr) == '')
        return false;

   $ts = date_create($datestr);
   return $ts !== false;
}
