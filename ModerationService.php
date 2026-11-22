<?php
/**
 * ModerationService - Hybrid AI & Rule-Based Content Moderation Engine
 * 
 * Part of COMP1841 Web Programming Coursework (MovieReview System)
 * Provides 3-tier content triage (Approved / Pending / Rejected) combining:
 * 1. Fast deterministic regex and keyword blocklist (Stage 1)
 * 2. Context-aware AI Moderation with Gemini API (Stage 2A)
 * 3. Graceful offline NLP & heuristic sentiment analyzer (Stage 2B)
 */
class ModerationService {
    const STATUS_APPROVED = 'Approved';
    const STATUS_PENDING  = 'Pending';
    const STATUS_REJECTED = 'Rejected';

    const THRESHOLD_APPROVED = 0.35; // Below this toxicity score: Auto-Approved
    const THRESHOLD_REJECTED = 0.70; // Above or equal: Auto-Rejected

    /**
     * Primary entry point to moderate any user-submitted text.
     * 
     * @param string $content The review or comment content
     * @param string $title Optional title (for reviews)
     * @return array [
     *     'status' => 'Approved' | 'Pending' | 'Rejected',
     *     'score'  => float (0.0 to 1.0),
     *     'reason' => string (in English),
     *     'engine' => 'fast-regex' | 'gemini-ai' | 'local-heuristics'
     * ]
     */
    public static function moderate($content, $title = '') {
        $fullText = trim($title . ' ' . $content);
        if ($fullText === '') {
            return array(
                'status' => self::STATUS_REJECTED,
                'score'  => 1.0,
                'reason' => 'Content cannot be empty.',
                'engine' => 'fast-regex'
            );
        }

        // =====================================================================
        // STAGE 1: Fast Rule-Based Regex & Blocklist Filter (0.001s)
        // =====================================================================
        $ruleResult = self::checkFastRules($fullText);
        if ($ruleResult !== null) {
            return $ruleResult;
        }

        // =====================================================================
        // STAGE 2: Contextual Analysis (AI API or Local Offline Heuristics)
        // =====================================================================
        $apiKey = self::resolveGeminiKey();
        if (!empty($apiKey)) {
            $aiResult = self::analyzeWithGemini($fullText, $apiKey);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        // If no API key or remote call failed/timed out, seamlessly fall back to local heuristics
        return self::analyzeLocalHeuristics($fullText);
    }

    /**
     * Stage 1: Deterministic pattern matching for severe profanity, spam, and malicious links.
     */
    private static function checkFastRules($text) {
        $lower = mb_strtolower($text, 'UTF-8');

        // 1. Malicious / Spam links, promotional, and gambling advertising patterns
        $spamPatterns = array(
            '/\bhttps?:\/\/[^\s]+/i',
            '/\bwww\.[^\s]+/i',
            '/\b(t\.me|telegram|zalo\.me)\/[a-zA-Z0-9_\-\.]+/i',
            '/\b(kubet|thabet|nohu|shbet|jun88|fb88|w88|fun88|casino|bet365|crypto\s+giveaway)\b/i',
            '/\b[a-z0-9_\.\-]+@(gmail|yahoo|hotmail)\.com\b/i'
        );
        foreach ($spamPatterns as $pattern) {
            if (preg_match($pattern, $lower)) {
                return array(
                    'status' => self::STATUS_REJECTED,
                    'score'  => 0.95,
                    'reason' => 'Spam link or promotional advertising pattern detected.',
                    'engine' => 'fast-regex'
                );
            }
        }

        // 2. Severe profanity & vulgar obscenities (English & Vietnamese)
        $extremeProfanity = array(
            '/\b(fuck|fucking|motherfucker|cunt|nigger|nigga|bitch|whore|slut|asshole|bastard|dickhead|faggot)\b/i',
            '/\b(f\*ck|f\.u\.c\.k|b\*tch|c\*nt|a\*\*hole)\b/i',
            '/\b(địt|đụ|lồn|cặc|buồi|đéo|dcm|đcm|vcl|vcll|vl|đm|dkm|đkm)\b/iu',
            '/\b(d\*m|d\.m|d-m)\b/i'
        );
        foreach ($extremeProfanity as $pattern) {
            if (preg_match($pattern, $lower)) {
                return array(
                    'status' => self::STATUS_REJECTED,
                    'score'  => 0.90,
                    'reason' => 'Explicit profanity or offensive vulgar language detected.',
                    'engine' => 'fast-regex'
                );
            }
        }

        // 3. Obvious spam: excessive repeated characters (e.g. aaaaaaa, ???????, !!!!!!!)
        if (preg_match('/(.)\1{9,}/u', $text)) {
            return array(
                'status' => self::STATUS_REJECTED,
                'score'  => 0.85,
                'reason' => 'Excessive character repetition spam detected.',
                'engine' => 'fast-regex'
            );
        }

        return null; // Passed fast rules cleanly
    }

    /**
     * Stage 2A: Query Google Gemini API for contextual toxicity scoring.
     */
    private static function analyzeWithGemini($text, $apiKey) {
        if (!function_exists('curl_init')) {
            return null;
        }

        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode($apiKey);

        $prompt = "You are a content moderation engine for a film/movie review website (COMP1841 coursework).\n"
            . "Evaluate the user text below for toxicity, personal insults, harassment, and hate speech.\n"
            . "CRITICAL CONTEXT RULE: Words describing film genres, violence, gore, horror, or villain actions in movies (e.g. 'gruesome murder scene', 'bloody', 'violence', 'death', 'kill', 'killer', 'monster') MUST NOT be flagged as toxic if they describe the movie itself.\n"
            . "Flag as toxic only when attacking real people, other viewers, actors, or directors with hostility, slurs, or ad-hominem insults.\n"
            . "Text to evaluate:\n\"\"\"" . mb_substr($text, 0, 1000) . "\"\"\"\n\n"
            . "Return strictly a JSON object with this exact schema:\n"
            . "{\n"
            . "  \"toxicity_score\": <float from 0.0 to 1.0>,\n"
            . "  \"status\": <\"Approved\" if toxicity < 0.35, \"Rejected\" if toxicity >= 0.70, \"Pending\" if between 0.35 and 0.69>,\n"
            . "  \"reason\": <brief one-sentence explanation in English>\n"
            . "}";

        $payload = json_encode(array(
            'contents' => array(
                array('parts' => array(array('text' => $prompt)))
            ),
            'generationConfig' => array(
                'response_mime_type' => 'application/json',
                'temperature' => 0.1
            )
        ));

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
        curl_setopt($ch, CURLOPT_TIMEOUT, 3); // Fast 3-second timeout
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && !empty($response)) {
            $data = json_decode($response, true);
            $rawJson = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $parsed = json_decode($rawJson, true);
            if (is_array($parsed) && isset($parsed['toxicity_score'])) {
                $score = max(0.0, min(1.0, (float)$parsed['toxicity_score']));
                $status = self::STATUS_APPROVED;
                if ($score >= self::THRESHOLD_REJECTED) {
                    $status = self::STATUS_REJECTED;
                } elseif ($score >= self::THRESHOLD_APPROVED) {
                    $status = self::STATUS_PENDING;
                }
                return array(
                    'status' => $status,
                    'score'  => $score,
                    'reason' => !empty($parsed['reason']) ? trim($parsed['reason']) : 'Evaluated via Gemini AI moderation.',
                    'engine' => 'gemini-ai'
                );
            }
        }

        return null; // Fallback to local heuristic
    }

    /**
     * Stage 2B: Local Contextual NLP & Sentiment Heuristics (100% PHP Offline Engine).
     * 
     * Runs instantly in ~0.001s, ensuring zero dependencies on external internet access.
     */
    public static function analyzeLocalHeuristics($text) {
        $lower = mb_strtolower($text, 'UTF-8');
        $score = 0.05; // Base clean baseline
        $reasons = array();

        // 1. Contextual Ad-Hominem Attacks (Targeting humans/audiences instead of film)
        $adHominemPatterns = array(
            '/\b(you\s+(are\s+)?(an?\s+)?(idiot|moron|retard|clown|trash|dumbass|stupid|loser|piece of shit|scum))\b/i' => 0.85,
            '/\b(anyone|anybody|people)\s+who\s+(likes?|loves?|enjoys?)\s+this(\s+(movie|film|show))?\s+(is|are)\s+(an?\s+)?(idiot|stupid|moron|brainless|retard|blind)\b/i' => 0.85,
            '/\b(is|are)\s+(an?\s+)?(idiot|moron|dumbass|retard|brainless)\b/i' => 0.80,
            '/\b(director|actor|writer|actress)\s+.*?\b(kill\s+yourself|die|should\s+be\s+fired|has\s+no\s+brain|talentless\s+hack)\b/i' => 0.85,
            '/\b(taste\s+in\s+(cinema|movies?|films?)\s+is\s+(pure\s+)?(garbage|trash|shit))\b/i' => 0.80,
            '/\b(with\s+no\s+brain|has\s+no\s+brain|zero\s+braincells?|smooth\s+brain)\b/i' => 0.80,
            '/\b(go\s+(die|fuck\s+yourself|to\s+hell))\b/i' => 0.90,
            '/\b(shut\s+the\s+fuck\s+up|stfu|gtfo)\b/i' => 0.85,
            '/\b(you have no brain|brainless moron|dumb as a rock)\b/i' => 0.80,
            // Vietnamese ad-hominem patterns
            '/\b(mày|thằng|con|đứa|bọn|lũ)\s+.*?\b(ngu|chó|bã đậu|thiểu năng|dốt|điên|rác rưởi|mất não|óc chó|súc vật)\b/iu' => 0.80,
            '/\b(ai|người nào|đứa nào)\s+(khen|thích|coi)\s+.*?\b(ngu|mù|thiểu năng|bã đậu|óc chó)\b/iu' => 0.85,
            '/\b(gu xem phim|gu như)\s+.*?\b(rác|thối|cứt)\b/iu' => 0.72
        );

        foreach ($adHominemPatterns as $pattern => $weight) {
            if (preg_match($pattern, $lower)) {
                $score = max($score, $weight);
                $reasons[] = 'Personal attack or hostility directed at viewers or creators';
                break;
            }
        }

        // 2. Movie Criticism Exemption (Negative keywords that are purely artistic/genre critiques)
        // If words like 'kill', 'murder', 'blood', 'gore', 'violence' appear WITH movie tokens, DECREASE toxicity
        $movieContextTokens = array(
            'movie', 'film', 'cinema', 'scene', 'plot', 'story', 'script', 'acting', 'performance', 
            'actor', 'actress', 'director', 'character', 'ending', 'twist', 'dialogue', 'cinematography', 'soundtrack',
            'phim', 'cảnh', 'kịch bản', 'diễn xuất', 'diễn viên', 'nhân vật'
        );
        $filmGenreGoreTokens = array(
            'kill', 'killing', 'killer', 'murder', 'murderer', 'blood', 'bloody', 'gore', 'gory', 
            'violence', 'violent', 'brutal', 'brutality', 'horror', 'scary', 'terrifying', 'death', 'dead', 'corpse',
            'giết người', 'máu me', 'kinh dị', 'tàn bạo', 'chém giết', 'bạo lực'
        );

        $hasMovieToken = false;
        foreach ($movieContextTokens as $mToken) {
            if (mb_strpos($lower, $mToken) !== false) {
                $hasMovieToken = true;
                break;
            }
        }

        $hasGoreToken = false;
        foreach ($filmGenreGoreTokens as $gToken) {
            if (mb_strpos($lower, $gToken) !== false) {
                $hasGoreToken = true;
                break;
            }
        }

        // Legitimate horror / thriller critique
        if ($hasMovieToken && $hasGoreToken && $score < 0.70) {
            $score = min($score, 0.15); // Suppress false-positives!
            $reasons[] = 'Artistic or genre-specific description of film elements';
        }

        // 3. Sarcasm & Borderline Grey-Zone Phrases (Pending review)
        $borderlinePatterns = array(
            '/\b(wooden\s+acting|cringe\s+acting|acting\s+is\s+atrocious|unwatchable\s+garbage|complete\s+trash)\b/i' => 0.55,
            '/\b(overrated\s+garbage|waste\s+of\s+time|waste\s+of\s+money|dumpster\s+fire|bribed\s+critics|bought\s+the\s+awards)\b/i' => 0.52,
            '/\b(nepotism\s+hire|money\s+laundering|pure\s+garbage|awful\s+performance)\b/i' => 0.48,
            '/\b(worst\s+movie\s+ever|total\s+disaster|flop\s+of\s+the\s+year)\b/i' => 0.42,
            // Vietnamese borderline patterns
            '/\b(mặt đơ|tượng sáp|bỏ tiền mua giải|rửa tiền|phèn chúa|dở ẹc|diễn như đấm vào mắt)\b/iu' => 0.52,
            '/\b(phí tiền|phí thời gian|nát bét|dở tệ)\b/iu' => 0.38
        );

        foreach ($borderlinePatterns as $pattern => $weight) {
            if (preg_match($pattern, $lower)) {
                $score = max($score, $weight);
                if (empty($reasons)) {
                    $reasons[] = 'Harsh criticism, sarcasm, or borderline content held for review';
                }
                break;
            }
        }

        // 4. Excessive SHOUTING (Caps Lock aggression ratio)
        $lettersOnly = preg_replace('/[^A-Za-zÀ-ỹ]/u', '', $text);
        if (mb_strlen($lettersOnly) > 15) {
            $capsCount = preg_match_all('/[A-ZÀ-Ỹ]/u', $lettersOnly);
            $capsRatio = $capsCount / mb_strlen($lettersOnly);
            if ($capsRatio > 0.75 && $score < self::THRESHOLD_REJECTED) {
                $score = max($score, 0.45);
                $reasons[] = 'High ratio of uppercase text indicating aggressive shouting';
            }
        }

        // Determine 3-tier status
        $status = self::STATUS_APPROVED;
        $reasonText = 'Constructive and civil film commentary.';

        if ($score >= self::THRESHOLD_REJECTED) {
            $status = self::STATUS_REJECTED;
            $reasonText = !empty($reasons) ? implode('; ', $reasons) : 'Hostile, abusive, or hateful language detected.';
        } elseif ($score >= self::THRESHOLD_APPROVED) {
            $status = self::STATUS_PENDING;
            $reasonText = !empty($reasons) ? implode('; ', $reasons) : 'Sensitive or ambiguous tone requiring administrator review.';
        }

        return array(
            'status' => $status,
            'score'  => round($score, 2),
            'reason' => $reasonText,
            'engine' => 'local-heuristics'
        );
    }

    /**
     * Resolve Gemini API Key from environment or optional local config.
     */
    private static function resolveGeminiKey() {
        if (!empty($_ENV['GEMINI_API_KEY'])) {
            return trim($_ENV['GEMINI_API_KEY']);
        }
        $envKey = getenv('GEMINI_API_KEY');
        if (!empty($envKey)) {
            return trim($envKey);
        }
        if (defined('GEMINI_API_KEY') && constant('GEMINI_API_KEY') !== '') {
            return constant('GEMINI_API_KEY');
        }
        // Local optional config file if exists
        $configFile = __DIR__ . '/../config/gemini.php';
        if (file_exists($configFile)) {
            $cfg = include $configFile;
            if (is_array($cfg) && !empty($cfg['api_key'])) {
                return trim($cfg['api_key']);
            }
        }
        return null;
    }
}
