<?php
$file = 'G:\\ample\\htdocs\\executive_summit\\src\\Controllers\\ApiController.php';
$content = file_get_contents($file);

/* ---- Award nomination validation block ---- */
$oldAwardStart = strpos($content, 'mb_strlen($nomineeName) < 2) $errors[] = ');
if ($oldAwardStart === false) {
    echo "ERROR: Award start not found\n";
    exit(1);
}
// Find the beginning of the block (the $errors = []; line)
$blockStart = strrpos(substr($content, 0, $oldAwardStart), '$errors = [];');
if ($blockStart === false) {
    echo "ERROR: Block start not found\n";
    exit(1);
}
// Find the end of the block
$oldAwardEnd = strpos($content, '$perEmail = Security::rateLimit', $blockStart);
if ($oldAwardEnd === false) {
    echo "ERROR: Award end not found\n";
    exit(1);
}

$oldAward = substr($content, $blockStart, $oldAwardEnd - $blockStart);

$newAward = "        \$errors = [];\n        \$fieldErrors = [];\n        if (mb_strlen(\$nomineeName) < 2) { \$errors[] = 'Please provide the nominee\'s full name.'; \$fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }\n        if (mb_strlen(\$nomineeOrg) < 2) { \$errors[] = 'Please provide the nominee\'s organisation.'; \$fieldErrors['nominee_org'] = 'Please provide the nominee\'s organisation.'; }\n        if (!in_array(\$nomineeCountry, \$cfg['countries'], true)) { \$errors[] = 'Please select the nominee\'s country.'; \$fieldErrors['nominee_country'] = 'Please select the nominee\'s country.'; }\n        if (\$nomineeEmail !== '' && !Security::isValidEmail(\$nomineeEmail)) { \$errors[] = 'The nominee email provided is not valid.'; \$fieldErrors['nominee_email'] = 'The nominee email provided is not valid.'; }\n        if (\$nomineeLink !== '' && !Security::isValidLenientUrl(\$nomineeLink)) { \$errors[] = 'The nominee link provided is not a valid URL (e.g. example.com or https://example.com).'; \$fieldErrors['nominee_link'] = 'The nominee link provided is not a valid URL (e.g. example.com or https://example.com).'; }\n        if (mb_strlen(\$reason) < 1) { \$errors[] = 'Please tell us why this leader deserves recognition.'; \$fieldErrors['reason'] = 'Please tell us why this leader deserves recognition.'; }\n        if (mb_strlen(\$nominatorName) < 2) { \$errors[] = 'Please provide your name.'; \$fieldErrors['nominator_name'] = 'Please provide your name.'; }\n        if (!Security::isValidEmail(\$nominatorEmail)) { \$errors[] = 'Please provide a valid email address.'; \$fieldErrors['nominator_email'] = 'Please provide a valid email address.'; }\n        if (\$nominatorCountry !== '' && !in_array(\$nominatorCountry, \$cfg['countries'], true) && \$nominatorCountry !== 'Diaspora / Other') { \$errors[] = 'Please select your country or Diaspora / Other.'; \$fieldErrors['nominator_country'] = 'Please select your country or Diaspora / Other.'; }\n        if (!\$consent) { \$errors[] = 'Please confirm your nomination is accurate to the best of your knowledge.'; \$fieldErrors['consent'] = 'Please confirm your nomination is accurate to the best of your knowledge.'; }\n        if (\$errors) {\n            \$this->jsonResponse(['success' => false, 'message' => implode(' ', \$errors), 'errors' => \$errors, 'field_errors' => \$fieldErrors], 422);\n        }";

$content = substr_replace($content, $newAward, $blockStart, $oldAwardEnd - $blockStart);

/* ---- Speaker nomination validation block ---- */
$oldSpeakerStart = strpos($content, 'mb_strlen($nominatorName) < 2) $errors[] = ');
if ($oldSpeakerStart === false) {
    echo "ERROR: Speaker start not found\n";
    exit(1);
}
$speakerBlockStart = strrpos(substr($content, 0, $oldSpeakerStart), '$errors = [];');
if ($speakerBlockStart === false) {
    echo "ERROR: Speaker block start not found\n";
    exit(1);
}
$oldSpeakerEnd = strpos($content, '$emailHash = Security::emailHash', $speakerBlockStart);
if ($oldSpeakerEnd === false) {
    echo "ERROR: Speaker end not found\n";
    exit(1);
}

$oldSpeaker = substr($content, $speakerBlockStart, $oldSpeakerEnd - $speakerBlockStart);

$newSpeaker = "        \$errors = [];\n        \$fieldErrors = [];\n        if (mb_strlen(\$nominatorName) < 2) { \$errors[] = 'Please provide your full name.'; \$fieldErrors['nominator_name'] = 'Please provide your full name.'; }\n        if (mb_strlen(\$nominatorOrg) < 2) { \$errors[] = 'Please provide your organisation.'; \$fieldErrors['nominator_org'] = 'Please provide your organisation.'; }\n        if (mb_strlen(\$nominatorTitle) < 2) { \$errors[] = 'Please provide your professional title.'; \$fieldErrors['nominator_title'] = 'Please provide your professional title.'; }\n        if (!Security::isValidEmail(\$nominatorEmail)) { \$errors[] = 'Please provide a valid email address.'; \$fieldErrors['nominator_email'] = 'Please provide a valid email address.'; }\n        if (mb_strlen(\$nominatorPhone) < 7) { \$errors[] = 'Please provide your phone number including country code.'; \$fieldErrors['nominator_phone'] = 'Please provide your phone number including country code.'; }\n        if (mb_strlen(\$nomineeName) < 2) { \$errors[] = 'Please provide the nominee\'s full name.'; \$fieldErrors['nominee_name'] = 'Please provide the nominee\'s full name.'; }\n        if (mb_strlen(\$nomineeTitle) < 2) { \$errors[] = 'Please provide the nominee\'s professional title.'; \$fieldErrors['nominee_title'] = 'Please provide the nominee\'s professional title.'; }\n        if (mb_strlen(\$nomineeOrg) < 2) { \$errors[] = 'Please provide the nominee\'s organisation.'; \$fieldErrors['nominee_org'] = 'Please provide the nominee\u{2019}s organisation.'; }\n        if (!in_array(\$nomineeCountry, \$countries, true)) { \$errors[] = 'Please select the nominee\'s country.'; \$fieldErrors['nominee_country'] = 'Please select the nominee\'s country.'; }\n        if (!Security::isValidEmail(\$nomineeEmail)) { \$errors[] = 'Please provide a valid nominee email address.'; \$fieldErrors['nominee_email'] = 'Please provide a valid nominee email address.'; }\n        \$bioWords = \$bio === '' ? 0 : count(preg_split('/\s+/u', trim(\$bio)) ?: []);\n        if (\$bioWords < 20) { \$errors[] = 'Please provide a biography of at least 20 words.'; \$fieldErrors['bio'] = 'Please provide a biography of at least 20 words.'; }\n        if (\$bioWords > 150) { \$errors[] = 'Biography exceeds 150 words (' . \$bioWords . ' words). Please shorten it.'; \$fieldErrors['bio'] = 'Biography exceeds 150 words (' . \$bioWords . ' words). Please shorten it.'; }\n        if (!in_array(\$track, SpeakerNominations::tracks(), true)) { \$errors[] = 'Please select the most relevant thematic track.'; \$fieldErrors['track'] = 'Please select the most relevant thematic track.'; }\n        if (!in_array(\$format, SpeakerNominations::formats(), true)) { \$errors[] = 'Please select a preferred speaking format.'; \$fieldErrors['session_format'] = 'Please select a preferred speaking format.'; }\n        if (mb_strlen(\$topic) < 5) { \$errors[] = 'Please provide the proposed topic.'; \$fieldErrors['topic'] = 'Please provide the proposed topic.'; }\n        if (mb_strlen(\$contribution) < 1) { \$errors[] = 'Please explain the proposed contribution.'; \$fieldErrors['contribution'] = 'Please explain the proposed contribution.'; }\n        if (\$linkedin !== '' && !Security::isValidLenientUrl(\$linkedin)) { \$errors[] = 'The LinkedIn URL provided is not valid (e.g. example.com or https://example.com).'; \$fieldErrors['linkedin_url'] = 'The LinkedIn URL provided is not valid (e.g. example.com or https://example.com).'; }\n        if (mb_strlen(\$diversity) < 50) { \$errors[] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 50 characters).'; \$fieldErrors['diversity_text'] = 'Please explain how this nominee contributes to TAEF\'s diversity goals (at least 50 characters).'; }\n        if (!\$confirmAccuracy || !\$confirmNoGuarantee || !\$confirmInformed) { \$errors[] = 'Please confirm all three declaration statements.'; \$fieldErrors['confirm_accuracy'] = 'Please confirm all three declaration statements.'; \$fieldErrors['confirm_no_guarantee'] = 'Please confirm all three declaration statements.'; \$fieldErrors['confirm_nominee_informed'] = 'Please confirm all three declaration statements.'; }\n        if (\$errors) {\n            \$this->jsonResponse(['success' => false, 'message' => implode(' ', \$errors), 'errors' => \$errors, 'field_errors' => \$fieldErrors], 422);\n        }";

$content = substr_replace($content, $newSpeaker, $speakerBlockStart, $oldSpeakerEnd - $speakerBlockStart);

file_put_contents($file, $content);
echo "SUCCESS: Both validation blocks updated using byte positions\n";
