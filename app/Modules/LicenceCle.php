<?php
 declare(strict_types=1); namespace App\Modules; final class LicenceCle { public const PEM = ''; public static function distribuee(): bool { return trim(self::PEM) !== ''; } } 