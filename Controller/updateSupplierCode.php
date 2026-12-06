<?php

include "../Includes/includes.php";
include "../Includes/authcheck.php";

header('Content-Type: application/json');

$dbObj = new DBTransactions();

$SPID = filter_input(INPUT_POST, 'SPID', FILTER_VALIDATE_INT);
$supCode = isset($_POST['supCode']) ? trim($_POST['supCode']) : '';

$response = [
    "status" => 0,
    "message" => "Invalid request"
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    $response["message"] = "Invalid request method";

} elseif (!$SPID || $SPID <= 0) {

    $response["message"] = "Invalid SPID";

} else {

    // Empty supplier codes are allowed.
    // Use a prepared statement here if DBTransactions supports it.

    $supCode = addslashes($supCode);

    $sql = "UPDATE `suppliers`
            SET `sup_code` = '$supCode'
            WHERE `SPID` = '$SPID'";

    $result = $dbObj->executeTransaction($sql);

    if ($result) {

        $response = [
            "status" => 1,
            "message" => "Supplier code updated successfully"
        ];

    } else {

        $response = [
            "status" => 0,
            "message" => "Something went wrong. Please try again."
        ];
    }
}

echo json_encode($response);