<?php
declare(strict_types=1);

/** Server-side validation. Error texts come from the language files. */
final class Validator
{
    public const NAME_MIN = 2;
    public const NAME_MAX = 80;
    public const EMAIL_MAX = 254;
    public const MESSAGE_MIN = 10;
    public const MESSAGE_MAX = 2000;

    /**
     * Normalise contact form input.
     *
     * @param array<string, mixed> $input
     * @return array{name:string, email:string, message:string}
     */
    public static function cleanContact(array $input): array
    {
        $clean = static function (mixed $value, bool $multiline): string {
            $value = is_string($value) ? $value : '';
            $value = str_replace(["\r\n", "\r"], "\n", $value);
            // Remove control characters (keep newlines and tabs in the message).
            $pattern = $multiline ? '/[^\P{C}\n\t]/u' : '/\p{C}/u';
            $value = preg_replace($pattern, '', $value) ?? '';
            return trim($value);
        };
        return [
            'name' => $clean($input['name'] ?? '', false),
            'email' => $clean($input['email'] ?? '', false),
            'message' => $clean($input['message'] ?? '', true),
        ];
    }

    /**
     * @param array{name:string, email:string, message:string} $data
     * @return array<string, string> field => translated error
     */
    public static function contact(array $data, I18n $i18n): array
    {
        $errors = [];
        $nameLength = mb_strlen($data['name']);
        if ($nameLength === 0) {
            $errors['name'] = $i18n->t('contact.errors.name_required');
        } elseif ($nameLength < self::NAME_MIN || $nameLength > self::NAME_MAX) {
            $errors['name'] = $i18n->t('contact.errors.name_length', ['min' => self::NAME_MIN, 'max' => self::NAME_MAX]);
        }

        if ($data['email'] === '') {
            $errors['email'] = $i18n->t('contact.errors.email_required');
        } elseif (mb_strlen($data['email']) > self::EMAIL_MAX
            || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = $i18n->t('contact.errors.email_invalid');
        }

        $messageLength = mb_strlen($data['message']);
        if ($messageLength === 0) {
            $errors['message'] = $i18n->t('contact.errors.message_required');
        } elseif ($messageLength < self::MESSAGE_MIN || $messageLength > self::MESSAGE_MAX) {
            $errors['message'] = $i18n->t('contact.errors.message_length', ['min' => self::MESSAGE_MIN, 'max' => self::MESSAGE_MAX]);
        }
        return $errors;
    }
}
