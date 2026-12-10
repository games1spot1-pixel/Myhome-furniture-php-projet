<?php
// app/Env.php -- charge les secrets depuis .env (fichier local, ignore par git).
// Format .env : une variable par ligne, CLE=valeur (les # sont des commentaires).
// Les anciens fichiers config/mail.php et config/ai.php gardent la priorite
// s'ils contiennent de vraies valeurs (retrocompatibilite le temps de la bascule).
class Env
{
    private static $values = null;

    private static function load(): array
    {
        if (self::$values !== null) {
            return self::$values;
        }
        $values = [];
        $file = __DIR__ . '/../.env';
        if (file_exists($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
                    continue;
                }
                list($key, $value) = explode('=', $line, 2);
                $values[trim($key)] = trim($value);
            }
        }
        self::$values = $values;
        return $values;
    }

    public static function get(string $key, string $default = ''): string
    {
        $values = self::load();
        return $values[$key] ?? $default;
    }
}
