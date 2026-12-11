<?php
    // Handles Add rep requests from reps.js (always replies in JSON, never a web page)
    // Later: Remove rep and Bonus points will live here too

    // Hide error details from visitors; log them instead (security checklist #8)
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);

    require_once __DIR__."/db.php";
    require_once __DIR__."/current-shop.php";
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Tell the browser the reply is JSON
    header("Content-Type: application/json");

    // Only accept POST (checklist #1)
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(array("ok" => false, "error" => "POST only"));
        exit;
    }

    // Trimmed text; anything that isn't plain text (missing, or an array) becomes ""
    function textOf($value) {
        return is_string($value) ? trim($value) : "";
    }

    // Read what reps.js sent, like {"action": "add", "name": "Ben Green", "email": "ben@example.com"}
    $input = json_decode(file_get_contents("php://input"), true);
    if (!is_array($input)) {
        $input = array();
    }
    $action = textOf($input["action"] ?? null);
    $reply = array("ok" => true);

    try {
        $db->begin_transaction();

        if ($action === "add") {
            // 1. Check the name and email (checklist #3 and #4)
            $name  = textOf($input["name"] ?? null);
            $email = textOf($input["email"] ?? null);
            if ($name === "" || mb_strlen($name) > 255) {
                throw new Exception("Enter the rep's name");
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new Exception("Enter a valid email");
            }

            // 2. Find their user account by email, or create one (same as Approve)
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user !== null) {
                // Already has an account (reps for another shop), so reuse it
                $userId = $user['id'];
            } else {
                // New person: account with no password yet (invite flow)
                $stmt = $db->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, 'not-set-yet', 'rep')");
                $stmt->bind_param('ss', $name, $email);
                $stmt->execute();
                $userId = $db->insert_id;
            }

            // 3. Stop if they're already on this shop's team
            $stmt = $db->prepare("SELECT id FROM reps WHERE user_id = ? AND shop_id = ?");
            $stmt->bind_param('ii', $userId, $shopId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() !== null) {
                throw new Exception("This person is already on your team");
            }

            // 4. Codes: first name + last initial, like BENG10 (same rule as Approve)
            $nameParts = explode(" ", $name);
            $first = $nameParts[0];
            $lastInitial = "";
            if (count($nameParts) > 1) {
                $lastInitial = substr(end($nameParts), 0, 1);
            }
            $codeBase = strtoupper(preg_replace("/[^A-Za-z]/", "", $first.$lastInitial));
            if ($codeBase === "") {
                throw new Exception("The name needs letters to make the rep's codes");
            }
            $prCode = $codeBase."10";
            $discountCode = $codeBase."30";
            $referralCode = $codeBase."REF";

            // 5. Stop with a clear message if another rep already has these codes
            $stmt = $db->prepare("SELECT id FROM reps WHERE pr_code = ? OR discount_code = ? OR referral_code = ?");
            $stmt->bind_param('sss', $prCode, $discountCode, $referralCode);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc() !== null) {
                throw new Exception("Another rep already has the code ".$prCode);
            }

            // 6. Create the rep for this shop, starting as invited (checklist #6)
            $stmt = $db->prepare("INSERT INTO reps (user_id, shop_id, pr_code, discount_code, referral_code, status)
                VALUES (?, ?, ?, ?, ?, 'invited')");
            $stmt->bind_param('iisss', $userId, $shopId, $prCode, $discountCode, $referralCode);
            $stmt->execute();

            // Send back the new id and codes, so the page matches the database
            $reply["repId"] = $db->insert_id;
            $reply["prCode"] = $prCode;
            $reply["discountCode"] = $discountCode;
        } else {
            throw new Exception("Unknown action");
        }

        $db->commit();
        echo json_encode($reply);
    } catch (mysqli_sql_exception $e) {
        // Database problem: undo everything, log the details, send a plain message
        $db->rollback();
        error_log("rep-actions.php: ".$e->getMessage());
        http_response_code(400);
        echo json_encode(array("ok" => false, "error" => "Something went wrong. The rep wasn't added."));
    } catch (Exception $e) {
        // One of our own checks failed: undo everything, send its message
        $db->rollback();
        http_response_code(400);
        echo json_encode(array("ok" => false, "error" => $e->getMessage()));
    }