<?php
require_once "../lib/base.php";
require_once '../lib/sessionAuth.php';

// use common global Ajax return functions
global $returnAjaxErrors, $return500errors;
$returnAjaxErrors = true;
$return500errors = true;

$perm = 'reg_admin';
$response = array ('post' => $_POST, 'get' => $_GET, 'perm' => $perm);
$authToken = new authToken('script');
$response['tokenStatus'] = $authToken->checkToken();
if (!$authToken->isLoggedIn() || !$authToken->checkAuth($perm)) {
    $response['error'] = 'Authentication Failed';
    ajaxSuccess($response);
    exit();
}

$con = get_conf('con');
$conid=$con['id'];
$nextconid=$conid + 1;

//labeled_error_log("c/regadmin_updateCondata-_POST", $_POST);

$action=$_POST['ajax_request_action'];
$tablename=$_POST['tablename'];
try {
    $tabledata = json_decode($_POST['tabledata'], true, 512, JSON_THROW_ON_ERROR);
    // now resort the table data rows on sort id column:
    function cmp($a, $b) : int {
        if (array_key_exists('sort_order', $a) && array_key_exists('sort_order', $b)) {
            if ($a['sort_order'] == $b['sort_order'])
                return 0;
            return $a['sort_order'] < $b['sort_order'] ? -1 : 1;
        }
        return -1;
    }
    usort($tabledata, "cmp");
} catch (Exception $e) {
    $msg = 'Caught exception on json_decode: ' . $e->getMessage() . PHP_EOL . 'JSON error: ' . json_last_error_msg() . PHP_EOL;
    $response['error'] = $msg;
    error_log($msg);
    ajaxSuccess($response);
    exit();
}
//$data = $_POST['tabledata'];
$response['year'] = $action;

switch ($tablename) {
    case 'conlist':
        switch ($action) {
            case 'next':
            case 'current':
                $data = $tabledata[0];
                $sql = <<<EOS
INSERT INTO conlist(id, name, label, startdate, enddate, create_date)
VALUES(?,?,?,?,?,NOW())
ON DUPLICATE KEY UPDATE name=?, label=?, startdate=?, enddate=?;
EOS;
                $num_rows = dbSafeInsert($sql, "issssssss", array(
                    $data['id'],
                    $data['name'],
                    $data['label'],
                    $data['startdate'],
                    $data['enddate'],
                    $data['name'],
                    $data['label'],
                    $data['startdate'],
                    $data['enddate']
                ));
                if ($num_rows > 0) {
                    $response['success'] =  "Convention " . $data['id'] . " updated.";
                } else {
                    $response['success'] = "Nothing to change";
                }
                break;
            default:
                $response['error'] = "Invalid Request";
        }
        break;

    case 'daterange':
        $data = $tabledata;
        $year = $action == 'current' ? $conid : $nextconid;
        $coninfo = get_con();
        $conendPlus1 = date('Y-m-d H:i:s', strtotime($coninfo['enddate'] . ' +1 day'));
        // find keys to delete (somehow)
        $delete_keys = '';
        $first = true;
        $sort_order = 10;
        foreach ($data as $index => $row) {
            if (array_key_exists('to_delete', $row) && $row['to_delete'] == 1 && array_key_exists('dateRangeKey', $row)) {
                if ($first) {
                    $delete_keys =  "'" . sql_safe($row['dateRangeKey']) . "'";
                    $first = false;
                } else {
                    $delete_keys .= ",'" . sql_safe($row['dateRangeKey']) . "'";
                }
            } else {
                $data[$index]['sortorder'] = $sort_order;
            }
        }
        //labeled_error_log("regadmin_updateConData-dateMatch/Keys to delete-delete_keys', $delete_keys);
        $deleted = 0;
        $inserted = 0;
        $updated = 0;
        if ($delete_keys != '') {
            $delSQL = 'DELETE FROM dateRanges WHERE conid = ? AND id IN (' . $delete_keys . ');';
            web_error_log("conid: $conid, delSQL = /$delSQL/");
            $deleted += dbSafeCmd($delSQL, 'i', array ($conid));
        }

        $addSQL = <<<EOS
INSERT INTO dateRanges(conid,nickName,startdate,enddate,sortorder)
VALUES (?, ?, ?,  ?, ?);
EOS;
        $addtypes = 'isssi';
        $updSQL = <<<EOS
UPDATE dateRanges
SET nickName = ?,startdate = ?,enddate = ?, sortorder = ?
WHERE id = ?
EOS;

        $updMDSQL = <<<EOS
UPDATE memListDates mld
JOIN memList m ON mld.memid = m.id
SET mld.startdate = ?, mld.enddate = ?
WHERE m.conid = ? and mld.nickName = ?;
EOS;

        $updtypes = 'sssii';

        foreach ($data as $row) {
            if (!array_key_exists('nickName', $row))
                $row['nickName'] = null;
            else if ($row['nickName'] != null) {
                $row['nickName'] = trim($row['nickName']);
                if ($row['nickName'] == '')
                    $row['nickName'] = null;
            }

            if (!array_key_exists('startdate', $row))
                $row['startdate'] = date_create()->format('Y-m-d H:i:s');
            else if ($row['startdate'] == null)
                $row['startdate'] = date_create()->format('Y-m-d H:i:s');

            if (!array_key_exists('enddate', $row))
                $row['enddate'] = $conendPlus1;
            else if ($row['enddate'] == null)
                $row['enddate'] = $conendPlus1;


            if (!is_numeric($row['id']) || $row['id'] < 0) {
                $paramarray = array ($row['conid'], $row['nickName'], $row['startdate'], $row['enddate'], $row['sortorder']);
                //labeled_error_log("regadmin_updateConData/add row: /$addSQL/, types '$addtypes-values", $paramarray);
                $newid = dbSafeInsert($addSQL, $addtypes, $paramarray);
                if ($newid)
                    $inserted++;
            } else {
                $paramarray = array ($row['nickName'], $row['startdate'], $row['enddate'], $row['sortorder'], $row['id']);
                //labeled_error_log("regadmin_updateCondata?update row: /$updSQL/, types = '$updtypes', values paramarray:", $paramarray);
                $updated += dbSafeCmd($updSQL, $updtypes, $paramarray);
            }
            // update matching date ranges in the memListDates items
            $mldUpdated = dbSafeCmd($updMDSQL, 'ssis', array($row['startdate'], $row['enddate'], $row['conid'], $row['nickName']));
        }
        $response['success'] = "date ranges updated: $inserted added, $updated changed, $deleted removed.";
        //error_log($response['success']);
        break;

    case "memlist":
        $data = $tabledata;
        // find keys to delete (somehow)
        $delete_keys = array();
        $delete_keys[$conid] = '';
        $delete_keys[$nextconid] = '';
        $delete_keys['all'] = [];
        $first = array();
        $first[$conid] = true;
        $first[$nextconid] = true;
        $sort_order = 10;
        $yearahead_sortorder = 1000010;
        $rollover_sortorder = 2000010;
        foreach ($data as $index => $row ) {
            //$cidfound[$row['conid']] = true;
            if (array_key_exists('to_delete', $row) && $row['to_delete'] == 1 && array_key_exists('memlistkey', $row)) {
                $cid = $row['conid'];
                $delete_keys['all'][] = sql_safe($row['memlistkey']);
                if (array_key_exists($cid, $first)) {
                    $delete_keys[$cid] .= ($first[$cid] ? "'" : ",'") . sql_safe($row['memlistkey']) . "'";
                    $first[$cid] = false;
                }
            } else {
                if (array_key_exists('sort_order', $row)) { // deal with table add rows not having sort order
                    $roworder = $row['sort_order'];
                } else {
                    $roworder = 10;
                }
                if (($roworder >= 0 && $roworder < 3000000) || ($roworder == -99999)) {
                    if ($row['memCategory'] == 'rollover') {
                        $data[$index]['sort_order'] = $rollover_sortorder;
                        $rollover_sortorder += 10;
                    } else if ($row['memCategory'] == 'yearahead') {
                        $data[$index]['sort_order'] = $yearahead_sortorder;
                        $yearahead_sortorder += 10;
                    } else {
                        $data[$index]['sort_order'] = $sort_order;
                        $sort_order += 10;
                    }
                }
            }
        }
        //labeled_error_log("regadmin_updateConData/Keys to delete-delete_keys', $delete_keys);
        $deleted = 0;
        $inserted = 0;
        $updated = 0;
        $deletedMLD = 0;
        $memidMap = [];
        if ($delete_keys[$conid] != '') {
            $delSQL = 'DELETE FROM memListDates WHERE memId IN (' . $delete_keys[$conid] . ');';
            $deletedMLD += dbCmd($delSQL);
            web_error_log("conid: $conid, delSQL = /$delSQL/");
            $delSQL = "DELETE FROM memList WHERE conid = ? AND id IN (" . $delete_keys[$conid] . ");";
            web_error_log("conid: $conid, delSQL = /$delSQL/");
            $deleted += dbSafeCmd($delSQL,  'i', array($conid));
        }
        if ($delete_keys[$nextconid] != '') {
            $delSQL = 'DELETE FROM memList WHERE conid = ? AND id IN (' . $delete_keys[$nextconid] . ');';
            web_error_log("conid: $nextconid, delSQL = /$delSQL/");
            $deleted += dbSafeCmd($delSQL, 'i', array($nextconid));
        }

        $addSQL = <<<EOS
INSERT INTO memList(conid,sort_order,memCategory,memType,memAge,label,notes,cartDesc,atcon,online,rptGrouping,badgeLabel)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);
EOS;
        $addtypes = 'iissssssssss';
        $updSQL = <<<EOS
UPDATE memList
SET sort_order = ?,memCategory = ?,memType = ?,memAge = ?,label = ?,notes = ?, cartDesc = ?, atcon = ?,online = ?, rptGrouping = ?, badgeLabel = ?
WHERE id = ?
EOS;
        $updtypes = 'issssssssssi';

        foreach ($data as $row) {
            if (!array_key_exists('notes', $row))
                $row['notes'] = null;
            if (!array_key_exists('cartDesc', $row))
                $row['cartDesc'] = null;
            else if ($row['cartDesc'] != null) {
                $row['cartDesc'] = trim($row['cartDesc']);
                if ($row['cartDesc'] == '')
                    $row['cartDesc'] = null;
            }
            if (!array_key_exists('catBadgeLabel', $row))
                $row['catBadgeLabel'] = '';
            if (!array_key_exists('badgeLabel', $row))
                $row['badgeLabel'] = '';
            if (IFNULL($row['catBadgeLabel'],'') == IFNULL($row['badgeLabel'],''))
                $row['badgeLabel'] = '';
            if (array_key_exists('glNum', $row))
                $glNum = $row['glNum'];
            else
                $glNum = null;
            if ($glNum == '')
                $glNum = null;

            if (array_key_exists('rptGrouping', $row))
                $rptGrouping = $row['rptGrouping'];
            else
                $rptGrouping = null;

            if (strlen($row['shortname']) > 64) // truncate it if it gets to here as too long, the .js should catch it first.
                $row['shortname'] = substr($row['shortname'], 0, 64);
            if (!is_numeric($row['id']) || $row['id'] < 0) {
                $paramarray= array($row['conid'],$row['sort_order'],$row['memCategory'],
                    $row['memType'],$row['memAge'],$row['shortname'],$row['notes'],$row['cartDesc'],$row['atcon'],$row['online'],
                    $rptGrouping,IFNULL($row['badgeLabel'],''));
                //labeled_error_log("regadmin_updateConData/add row: /$addSQL/, types '$addtypes-values", $paramarray);
                $newid = dbSafeInsert($addSQL, $addtypes, $paramarray);
                if ($newid) {
                    $inserted++;
                    $memidMap[$row['id']] = $newid;
                }
            } else {
                $paramarray = array($row['sort_order'],$row['memCategory'],
                    $row['memType'],$row['memAge'],$row['shortname'],$row['notes'],$row['cartDesc'],$row['atcon'],$row['online'],
                    $rptGrouping,IFNULL($row['badgeLabel'],''),$row['id']);
                //labeled_error_log("regadmin_updateCondata?update row: /$updSQL/, types = '$updtypes', values paramarray:", $paramarray);
                $updated += dbSafeCmd($updSQL, $updtypes, $paramarray);
            }
        }
        $response['success'] = "memList updated: $inserted added, $updated changed, $deleted removed.";

        if (array_key_exists('memListDates', $_POST)) {
            $message = '';
            // process updates to memListDatss items
            $insMLD = <<<EOS
INSERT INTO memListDates(memId, glNum, price, startdate, enddate, nickName)
VALUES(?, ?, ?, ?, ?, ?);
EOS;
            $insDT = 'isdsss';
            $updMLD = <<<EOS
UPDATE memListDates SET glNum=?, price=?, startdate=?, enddate=?, nickName=?
WHERE memId=? AND id=?;
EOS;
            $updDT = 'sdsssii';
            $delMLD = <<<EOS
DELETE FROM memListDates WHERE memId=? AND id=?;
EOS;
            $delDT = 'ii';

            $inserted = 0;
            $updated = 0;

            try {
                $memListDates = json_decode($_POST['memListDates'], true, 512, JSON_THROW_ON_ERROR);
            }
            catch (Exception $e) {
                $msg = 'Caught exception on json_decode: ' . $e->getMessage() . PHP_EOL . 'JSON error: ' . json_last_error_msg() . PHP_EOL;
                $response['error'] = $msg;
                error_log($msg);
                ajaxSuccess($response);
                exit();
            }
            foreach ($memListDates as $memId => $dates) {
                // if its deleted, don't try to delete the rows, it was handled above already.
                if (in_array($memId, $delete_keys['all'])) {
                    continue;
                }

                foreach ($dates AS $row) {
                    if (array_key_exists('to_delete', $row) && $row['to_delete'] == '1') {
                        $paramarray = array($memId, $row['id']);
                        $deletedMLD += dbSafeCmd($delMLD, $delDT, $paramarray);
                    } else {
                        // validate the dates
                        $valid = true;
                        $startDate = $row['startdate'];
                        $endDate = $row['enddate'];
                        if (!isValidDBDate($startDate)) {
                            $valid = false;
                            $message .= "Invalid start date of '$startDate' for id $memId<br/>";
                        }

                        if (!isValidDBDate($endDate)) {
                            $valid = false;
                            $message .= "Invalid end date of '$endDate' for id $memId<br/>";
                        }
                        if (!$valid) {
                            continue;
                        }
                        if (!array_key_exists('id', $row) || $row['id'] == '' || $row['id'] == 'new' || $row['id'] < 0) {
                            if ($memId < 0)
                                $memId = $memidMap[$memId];
                            $glNum = $row['glNum'];
                            if ($glNum == '')
                                $glNum = null;

                            $paramarray = array($memId, $glNum, $row['price'], $row['startdate'], $row['enddate'], $row['nickName']);
                            $inskey = dbSafeInsert($insMLD, $insDT, $paramarray);
                            if ($inskey)
                                $inserted++;
                        } else {
                            $glNum = $row['glNum'];
                            if ($glNum == '')
                                $glNum = null;
                            $paramarray = array($glNum, $row['price'], $row['startdate'], $row['enddate'], $row['nickName'], $memId, $row['id']);
                            $updated += dbSafeCmd($updMLD, $updDT, $paramarray);
                        }
                    }
                }
            }
            if ($message != '') {
                $response['error'] = "$message<br/>memListDates updated (Price Breaks): inserted: $inserted, updated: $updated, deleted: $deletedMLD";

            } else {
                $response['success'] .= "$message<br/>memListDates updated (Price Breaks): inserted: $inserted, updated: $updated, deleted: $deletedMLD";
            }
        }
        break;

    default:
        $response['error'] = 'Invalid table';
}

ajaxSuccess($response);
