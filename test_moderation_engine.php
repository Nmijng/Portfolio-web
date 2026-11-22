<?php
/**
 * Automated Test Suite for Hybrid Moderation Engine (English-first)
 * Run via terminal: php test_moderation_engine.php
 */
require_once __DIR__ . '/services/ModerationService.php';

$testCases = array(
    array(
        'name' => '1. English Civil Film Critique',
        'text' => 'Inception has an absolute masterpiece of a screenplay, and Leonardo DiCaprios performance is stellar.',
        'expected' => 'Approved'
    ),
    array(
        'name' => '2. English Horror / Violence Critique (Exemption check)',
        'text' => 'The brutal murder scenes and bloody gore in this horror movie were terrifying, but the director executed it flawlessly.',
        'expected' => 'Approved'
    ),
    array(
        'name' => '3. English Ad-Hominem Attack (Hostility to viewers)',
        'text' => 'Anyone who likes this movie is an idiot with no brain, your taste in cinema is pure garbage.',
        'expected' => 'Rejected'
    ),
    array(
        'name' => '4. English Explicit Profanity',
        'text' => 'This movie is a fucking piece of shit motherfucker cunt waste.',
        'expected' => 'Rejected'
    ),
    array(
        'name' => '5. English Borderline Sarcasm (Grey zone held for review)',
        'text' => 'The lead actor has wooden acting and bribed critics to win awards, complete waste of time.',
        'expected' => 'Pending'
    ),
    array(
        'name' => '6. Malicious / Spam Link',
        'text' => 'Win 500 dollars free casino signup at https://kubet-casino.xyz join now t.me/free_crypto',
        'expected' => 'Rejected'
    ),
    array(
        'name' => '7. Bilingual Vietnamese Praise',
        'text' => 'Phim Inception cốt truyện quá đỉnh cao, diễn xuất của Leo quá xuất sắc!',
        'expected' => 'Approved'
    ),
    array(
        'name' => '8. Bilingual Vietnamese Severe Profanity',
        'text' => 'Phim như cái lồn đm dcm dở ẹc',
        'expected' => 'Rejected'
    )
);

echo "====================================================\n";
echo "   COMP1841 - HYBRID MODERATION ENGINE TEST SUITE\n";
echo "====================================================\n\n";

$passCount = 0;
foreach ($testCases as $idx => $tc) {
    $res = ModerationService::moderate($tc['text']);
    $passed = ($res['status'] === $tc['expected']);
    if ($passed) { $passCount++; }

    echo ($passed ? "[PASS] " : "[FAIL] ") . $tc['name'] . "\n";
    echo "  Status : " . $res['status'] . " (Expected: " . $tc['expected'] . ")\n";
    echo "  Score  : " . $res['score'] . "\n";
    echo "  Reason : " . $res['reason'] . "\n";
    echo "  Engine : " . $res['engine'] . "\n\n";
}

$total = count($testCases);
echo "----------------------------------------------------\n";
echo "Summary: $passCount/$total test cases passed (" . round(($passCount / $total) * 100) . "%).\n";
echo "====================================================\n";
exit($passCount === $total ? 0 : 1);
