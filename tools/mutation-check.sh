#!/bin/bash
# Mutation check: break the code on purpose and confirm that the tests fail.
# Every mutation is reverted from a backup copy afterwards. (Not "git checkout":
# that would also throw away uncommitted work - a defect found on 2026-11-26.)
set -u
cd "$(dirname "$0")/.."
results=()

mutate() { # name, file, sed-expression, test-command
    local name="$1" file="$2" expr="$3" cmd="$4"
    local backup
    backup=$(mktemp)
    cp "$file" "$backup"
    sed -i "$expr" "$file"
    if cmp -s "$file" "$backup"; then results+=("NOT APPLIED  $name"); rm -f "$backup"; return; fi
    if eval "$cmd" >/dev/null 2>&1; then results+=("SURVIVED     $name"); else results+=("KILLED       $name"); fi
    cp "$backup" "$file"
    rm -f "$backup"
}

mutate "CSRF check always passes" public/app/lib/Csrf.php \
    's/return is_string(\$token)/return true || is_string($token)/' "npx playwright test -g T-19"
mutate "private area without login check" public/private/index.php \
    's/if (\$user === null) {/if (false) {/' "npx playwright test -g T-21"
mutate "rate limit never blocks" public/app/lib/RateLimiter.php \
    's/<= \$this->maxAttempts;/<= 1000000;/' "php tests/php/run.php && npx playwright test -g T-23"
mutate "reviewer can see messages" public/private/index.php \
    "s/\$isOwner = \$user\['role'\] === 'owner';/\$isOwner = true;/" "npx playwright test -g T-24"
mutate "output not escaped" public/app/lib/View.php \
    's/return htmlspecialchars((string) \$value.*/return (string) $value;/' "php tests/php/run.php"
mutate "missing Kazakh translation" public/app/lang/kk.php \
    "/'plans' => 'Жоспарлар',/d" "php tests/php/run.php"
mutate "language cookie not saved" public/app/bootstrap.php \
    's/setcookie(I18n::COOKIE/false \&\& setcookie(I18n::COOKIE/' "npx playwright test -g T-03"
mutate "honeypot ignored" public/contact.php \
    "s/trim((string) (\$_POST\['website'\] ?? '')) !== ''/false/" "npx playwright test -g T-20"

mutate "count before record (race, review R2)" public/app/lib/RateLimiter.php \
    's/<= \$this->maxAttempts;/< $this->maxAttempts;/' "php tests/php/run.php"
mutate "no username format check (review R1)" public/app/lib/Auth.php \
    "s/return preg_match(self::USERNAME_PATTERN, \$username) === 1;/return true;/" "php tests/php/run.php"
mutate "messages kept forever (review R4)" public/app/lib/MessageRepository.php \
    's/->execute(\[\$now - \$days \* 86400\]);/->execute([0]);/' "php tests/php/run.php"
mutate "no idle timeout (review R11)" public/app/lib/Auth.php \
    's/if (\$now - \$lastSeen > self::IDLE_TIMEOUT) {/if (false) {/' "php tests/php/run.php"

printf '%s\n' "${results[@]}"
