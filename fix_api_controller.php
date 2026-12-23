<?php
$file = 'G:\\ample\\htdocs\\executive_summit\\src\\Controllers\\ApiController.php';
$content = file_get_contents($file);

/* ---- Award nomination validation block ---- */
$oldAward = <<<'OLD'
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

$newAward = <<<'NEW'
        $errors = [];
        $fieldErrors = [];
        if (mb_strlen($nomineeName) < 2) { $errors[] = 'Please provide the nominee\'s full name.'; $fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }
        if (mb_strlen($nomineeOrg) < 2) { $errors[] = 'Please provide the nominee\'s organisation.'; $fieldErrors['nominee_org'] = 'Please provide the nominee\'s organisation.'; }
        if (!in_array($nomineeCountry, $cfg['countries'], true)) { $errors[] = 'Please select the nominee\'s country.'; $fieldErrors['nominee_country'] = 'Please provide the nominee\'s country.'; }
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

/* ---- Speaker nomination validation block ---- */
$oldSpeaker = <<<'OLD'
        $errors = [];
        if (mb_strlen($nominatorName) < 2) $errors[] = 'Please provide your full name.';
        if (mb_strlen($nominatorOrg) < 2) $errors[] = 'Please provide your organisation.';
        if (mb_strlen($nominatorTitle) < 2) $errors[] = 'Please provide your professional title.';
        if (!Security::isValidEmail($nominatorEmail)) $errors[] = 'Please provide a valid email address.';
        if (mb_strlen($nominatorPhone) < 7) $errors[] = 'Please provide your phone number including country code.';
        if (mb_strlen($nomineeName) < 2) $errors[] = 'Please provide the nominee\'s full name.';
        if (mb_strlen($nomineeTitle) < 2) $errors[] = 'Please provide the nominee\'s professional title.';
        if (mb_strlen($nomineeOrg) < 2) $errors[] = 'Please provide the nominee\'s organisation.';
        if (!in_array($nomineeCountry, $countries, true)) $errors[] = 'Please select the nominee\'s country.';
        if (!Security::isValidEmail($nomineeEmail)) $errors[] = 'Please provide a valid nominee email address.';
        $bioWords = $bio === '' ? 0 : count(preg_split('/\s+/u', trim($bio)) ?: []);
        if ($bioWords < 20) $errors[] = 'Please provide a biography of at least 20 words.';
        if ($bioWords > 150) $errors[] = 'Biography exceeds 150 words (' . $bioWords . ' words). Please shorten it.';
        if (!in_array($track, SpeakerNominations::tracks(), true)) $errors[] = 'Please select the most relevant thematic track.';
        if (!in_array($format, SpeakerNominations::formats(), true)) $errors[] = 'Please select a preferred speaking format.';
        if (mb_strlen($topic) < 5) $errors[] = 'Please provide the proposed topic.';
        if (mb_strlen($contribution) < 100) $errors[] = 'Please explain the proposed contribution in at least 100 characters.';
        if ($linkedin !== '' && !Security::isValidHttpUrl($linkedin)) $errors[] = 'The LinkedIn URL provided is not valid.';
        if (mb_strlen($diversity) < 50) $errors[] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 50 characters).';
        if (!$confirmAccuracy || !$confirmNoGuarantee || !$confirmInformed) $errors[] = 'Please confirm all three declaration statements.';
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 422);
        }
OLD;

$newSpeaker = <<<'NEW'
        $errors = [];
        $fieldErrors = [];
        if (mb_strlen($nominatorName) < 2) { $errors[] = 'Please provide your full name.'; $fieldErrors['nominator_name'] = 'Please provide your full name.'; }
        if (mb_strlen($nominatorOrg) < 2) { $errors[] = 'Please provide your organisation.'; $fieldErrors['nominator_org'] = 'Please provide your organisation.'; }
        if (mb_strlen($nominatorTitle) < 2) { $errors[] = 'Please provide your professional title.'; $fieldErrors['nominator_title'] = 'Please provide your professional title.'; }
        if (!Security::isValidEmail($nominatorEmail)) { $errors[] = 'Please provide a valid email address.'; $fieldErrors['nominator_email'] = 'Please provide a valid email address.'; }
        if (mb_strlen($nominatorPhone) < 7) { $errors[] = 'Please provide your phone number including country code.'; $fieldErrors['nominator_phone'] = 'Please provide your phone number including country code.'; }
        if (mb_strlen($nomineeName) < 2) { $errors[] = 'Please provide the nominee\'s full name.'; $fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }
        if (mb_strlen($nomineeTitle) < 2) { $errors[] = 'Please provide the nominee\'s professional title.'; $fieldErrors['nominee_title'] = 'Please provide the nominee\'s professional title.'; }
        if (mb_strlen($nomineeOrg) < 2) { $errors[] = 'Please provide the nominee\'s organisation.'; $fieldErrors['nominee_org'] = 'Please provide the nominee\'s organisation.'; }
        if (!in_array($nomineeCountry, $countries, true)) { $errors[] = 'Please select the nominee\'s country.'; $fieldErrors['nominee_country'] = 'Please select the nominee\'s country.'; }
        if (!Security::isValidEmail($nomineeEmail)) { $errors[] = 'Please provide a valid nominee email address.'; $fieldErrors['nominee_email'] = 'Please provide a valid nominee email address.'; }
        $bioWords = $bio === '' ? 0 : count(preg_split('/\s+/u', trim($bio)) ?: []);
        if ($bioWords < 20) { $errors[] = 'Please provide a biography of at least 20 words.'; $fieldErrors['bio'] = 'Please provide a biography of at least 20 words.'; }
        if ($bioWords > 150) { $errors[] = 'Biography exceeds 150 words (' . $bioWords . ' words). Please shorten it.'; $fieldErrors['bio'] = 'Biography exceeds 150 words (' . $bioWords . ' words). Please shorten it.'; }
        if (!in_array($track, SpeakerNominations::tracks(), true)) { $errors[] = 'Please select the most relevant thematic track.'; $fieldErrors['track'] = 'Please select the most relevant thematic track.'; }
        if (!in_array($format, SpeakerNominations::formats(), true)) { $errors[] = 'Please select a preferred speaking format.'; $fieldErrors['session_format'] = 'Please select a preferred speaking format.'; }
        if (mb_strlen($topic) < 5) { $errors[] = 'Please provide the proposed topic.'; $fieldErrors['topic'] = 'Please provide the proposed topic.'; }
        if (mb_strlen($contribution) < 1) { $errors[] = 'Please explain the proposed contribution.'; $fieldErrors['contribution'] = 'Please explain the proposed contribution.'; }
        if ($linkedin !== '' && !Security::isValidLenientUrl($linkedin)) { $errors[] = 'The LinkedIn URL provided is not valid (e.g. example.com or https://example.com).'; $fieldErrors['linkedin_url'] = 'The LinkedIn URL provided is not valid (e.g. example.com or https://example.com).'; }
        if (mb_strlen($diversity) < 50) { $errors[] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 50 characters).'; $fieldErrors['diversity_text'] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 50 characters).'; }
        if (!$confirmAccuracy || !$confirmNoGuarantee || !$confirmInformed) { $errors[] = 'Please confirm all three declaration statements.'; $fieldErrors['confirm_accuracy'] = 'Please confirm all three declaration statements.'; $fieldErrors['confirm_no_guarantee'] = 'Please confirm all three declaration statements.'; $fieldErrors['confirm_nominee_informed'] = 'Please confirm all three declaration statements.'; }
        if ($errors) {
            $this->jsonResponse(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors, 'field_errors' => $fieldErrors], 422);
        }
NEW;

if (strpos($content, $oldAward) !== false) {
    $content = str_replace($oldAward, $newAward, $content);
    echo "Award validation block replaced\n";
} else {
    echo "ERROR: Award block not found\n";
    exit(1);
}

if (strpos($content, $oldSpeaker) !== false) {
    $content = str_replace($oldSpeaker, $newSpeaker, $content);
    echo "Speaker validation block replaced\n";
} else {
    echo "ERROR: Speaker block not found\n";
    exit(1);
}

file_put_contents($file, $content);
echo "SUCCESS: Both validation blocks updated\n";
