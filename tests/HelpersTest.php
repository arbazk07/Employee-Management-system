<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function assertTrue(bool $cond, string $message): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function assertSameValue($expected, $actual, string $message): void {
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n");
        exit(1);
    }
}

// 1. HTML escaping
assertSameValue('&lt;script&gt;&quot;x&quot;&lt;/script&gt;', e('<script>"x"</script>'), 'e() escapes HTML tags and quotes');
assertSameValue('', e(null), 'e(null) returns empty string');

// 2. CSRF token lifecycle
$token = csrfToken();
assertTrue(strlen($token) === 64 && ctype_xdigit($token), 'csrfToken() produces 64-char hex token');
assertSameValue($token, csrfToken(), 'csrfToken() is stable within a session');
assertTrue(verifyCsrfToken($token), 'verifyCsrfToken() accepts valid token');
assertTrue(!verifyCsrfToken('invalid-token'), 'verifyCsrfToken() rejects wrong token');
assertTrue(!verifyCsrfToken(null), 'verifyCsrfToken() rejects null');
assertTrue(strpos(csrfField(), $token) !== false, 'csrfField() embeds active token');

// 3. Password verification (bcrypt hash + legacy fallback)
$hashed = password_hash('s3cret-pass!', PASSWORD_DEFAULT);
assertTrue(verifyPassword('s3cret-pass!', $hashed), 'verifyPassword() accepts valid bcrypt hash');
assertTrue(!verifyPassword('wrong-pass', $hashed), 'verifyPassword() rejects invalid password against hash');
assertTrue(!passwordNeedsMigration($hashed), 'Fresh bcrypt hash does not need migration');

assertTrue(verifyPassword('1234', '1234'), 'verifyPassword() supports legacy plaintext seed rows');
assertTrue(!verifyPassword('1235', '1234'), 'verifyPassword() rejects wrong plaintext password');
assertTrue(passwordNeedsMigration('1234'), 'Legacy plaintext password is flagged for migration');
assertTrue(!verifyPassword('', ''), 'verifyPassword() rejects empty stored password');

// 4. Initials & avatarClass
assertSameValue('AK', initials('Arbaz Khan'), 'initials() extracts two initials');
assertSameValue('A', initials('  Arbaz  '), 'initials() handles single name with whitespace');
assertSameValue('AK', initials('Arbaz   Khan   Jr'), 'initials() collapses multiple spaces');
assertSameValue('?', initials('   '), 'initials() handles empty/whitespace string');
assertSameValue('av-blue', avatarClass(0), 'avatarClass(0)');
assertSameValue('av-green', avatarClass(-1), 'avatarClass handles negative IDs safely');

echo "All Employee Management System helper tests passed!\n";
