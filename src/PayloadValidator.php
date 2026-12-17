<?php

/**
 * Validator payload bridge WhatsApp -> Discord.
 *
 * Contoh request:
 *   { "command": "hunt", "sender": "62812...", "args": ["daora"] }
 */

declare(strict_types=1);

final class PayloadValidator
{
    /** @var array<string, string> */
    private const WAJIB = [
        'command' => 'string',
        'sender'  => 'string',
    ];

    /** @var list<string> */
    private array $errors = [];

    /** @param mixed $payload hasil json_decode */
    public function validate($payload): bool
    {
        $this->errors = [];

        if (!is_array($payload)) {
            $this->errors[] = 'Payload harus berupa objek JSON.';

            return false;
        }

        foreach (self::WAJIB as $field => $tipe) {
            if (!array_key_exists($field, $payload)) {
                $this->errors[] = "Field '{$field}' wajib ada.";

                continue;
            }
            if ($tipe === 'string' && (!is_string($payload[$field]) || trim($payload[$field]) === '')) {
                $this->errors[] = "Field '{$field}' harus string tidak kosong.";
            }
        }

        if (isset($payload['args']) && !is_array($payload['args'])) {
            $this->errors[] = "Field 'args' harus array bila diisi.";
        }

        if (isset($payload['command']) && is_string($payload['command']) && strlen($payload['command']) > 40) {
            $this->errors[] = "Field 'command' maksimal 40 karakter.";
        }

        return $this->errors === [];
    }

    /** @return list<string> */
    public function errors(): array
    {
        return $this->errors;
    }
}

if (PHP_SAPI === 'cli' && basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $contoh = [
        ['command' => 'hunt', 'sender' => '62812', 'args' => ['daora']],
        ['command' => '', 'sender' => '62812'],
        ['sender' => '62812'],
    ];

    foreach ($contoh as $i => $payload) {
        $validator = new PayloadValidator();
        $ok = $validator->validate($payload);
        echo "Contoh #{$i}: " . ($ok ? 'VALID' : 'INVALID -> ' . implode(' ', $validator->errors())) . PHP_EOL;
    }
}
