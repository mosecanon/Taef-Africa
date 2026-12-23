<?php
$file = 'G:\\ample\\htdocs\\executive_summit\\src\\Controllers\\ApiController.php';
$content = file_get_contents($file);

$old = <<<'OLD'
        $errors = [];
        if (mb_strlen($nomineeName) < 2) $errors[] = 'Please provide the nominee\'s full name.';
        if (mb_strlen($nomineeOrg) < 2) $errors[] = 'Please provide the nominee\'s organisation.';
        if (!in_array($nomineeCountry, $cfg['countries'], true)) $errors[] = 'Please select the nominee\'s country.';
        if ($nomineeEmail !== '' && !Security::isValidEmail($nomineeEmail)) $errors[] = 'The nominee email provided is not valid.';
        if ($nomineeLink !== '' && !Security::isValidHttpUrl($nomineeLink)) $errors[] = 'The nominee link provided is not a valid URL.';
        if (mb_strlen($reason) < 100) $errors[] = 'Please tell us, in at least 100 characters, why this leader deserves recognition.';
        if (mb_strlen($nominatorName) < 2) $errors[] = 'Please provide your name.';
        if (!Security::isValidEmail($nominatorEmail)) $errors[] = 'Please provide a valid email address.';
        if ($nominatorCountry !== '' && !in_array($nominatorCountry, $cfg['countries'], true) && $nominatorCountry !== 'Diaspora / Other') $errors[] = 'Please select your country or Diaspora / Other.';
        if (!$consent) $errors[] = 'Please confirm your nomination is accurate to the best of your knowledge.';
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 422);
        }
OLD;

$new = <<<'NEW'
        $errors = [];
        $fieldErrors = [];
        if (mb_strlen($nomineeName) < 2) { $errors[] = 'Please provide the nominee\'s full name.'; $fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }
        if (mb_strlen($nomineeOrg) < 2) { $errors[] = 'Please provide the nominee\'s organisation.'; $fieldErrors['nominee_org'] = 'Please provide the nominee\'s organisation.'; }
        if (!in_array($nomineeCountry, $cfg['countries'], true)) { $errors[] = 'Please select the nominee\'s country.'; $fieldErrors['nominee_country'] = 'Please select the nominee\'s country.'; }
        if ($nomineeEmail !== '' && !Security::isValidEmail($nomineeEmail)) { $errors[] = 'The nominee email provided is not valid.'; $fieldErrors['nominee_email'] = 'The nominee email provided is not valid.'; }
        if ($nomineeLink !== '' && !Security::isValidLenientUrl($nomineeLink)) { $errors[] = 'The nominee link provided is not a valid URL (e.g. example.com or https://example.com).'; $fieldErrors['nominee_link'] = 'The nominee link provided is not a valid URL (e.g. example.com or https://example.com).'; }
        if (mb_strlen($reason) < 1) { $errors[] = 'Please tell us why this leader deserves recognition.'; $fieldErrors['reason'] = 'Please tell us why this leader deserves recognition.'; }
        if (mb_strlen($nominatorName) < 2) { $errors[] = 'Please provide your name.'; $fieldErrors['nominator_name'] = 'Please provide your name.'; }
        if (!Security::isValidEmail($nominatorEmail)) { $errors[] = 'Please provide a valid email address.'; $fieldErrors['nominator_email'] = 'Please provide a valid email address.'; }
        if ($nominatorCountry !== '' && !in_array($nominatorCountry, $cfg['countries'], true) && $nominatorCountry !== 'Diaspora / Other') { $errors[] = 'Please select your country or Diaspora / Other.'; $fieldErrors['nominator_country'] = 'Please select your country or Diaspora / Other.'; }
        if (!$consent) { $errors[] = 'Please confirm your nomination is accurate to the best of your knowledge.'; $fieldErrors['consent'] = 'Please confirm your nomination is accurate to the best of your knowledge.'; }
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors, 'field_errors' => $fieldErrors], 422);
        }
NEW;

if (strpos($content, $old) === false) {
    echo "ERROR: Could not find old block\n";
    exit(1);
}

$content = str_replace($old, $new, $content);
file_put_contents($file, $content);
echo "SUCCESS: Award nomination validation updated\n";