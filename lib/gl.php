<?php
// gl - anything to do with the PHP side of the general ledger so it can be used by multiple modules
// getGL - get the GL config
function getGL() : array {
    $gl = null;
    $glNums = [];
    $glLabels = [];

    $glQ = <<<EOS
SELECT *
FROM gl
WHERE active = 'Y'
ORDER BY sortOrder;
EOS;
    $glR = dbQuery($glQ);
    if ($glR !== false) {
        $gl = array ();
        while ($glrow = $glR->fetch_assoc()) {
            $gl[] = $glrow;
            $glNums[] = $glrow['glNum'];
            $glLabels[$glrow['glNum']] = $glrow['glLabel'];
        }
        $glR->free();
        if (count($gl) == 0) {
            $gl = null;
        }
    }

    // now build select lists
    $glEditorList = [];
    $glEditorList[''] = '';
    $glNumSelect = '<option value=""></option>' . PHP_EOL;
    foreach ($glLabels as $glNum => $glLabel) {
        $glNumSelect .= '<option value="' . $glNum . '">' . $glNum . ': ' . $glLabel . '</option>';
        $glEditorList[$glNum] = "$glNum: $glLabel";
    }
    return (array($gl, $glNums, $glLabels, $glNumSelect, $glEditorList));
}

// build gl select list
