<?php

declare(strict_types=1);

namespace Modules\Billing\Data;

use InvalidArgumentException;

final readonly class MoneyData
{
    public function __construct(
        public int $minorUnits,
        public string $currency,
    ) {
        if ($minorUnits < 0) {
            throw new InvalidArgumentException('Money minor units cannot be negative.');
        }
    }

    public static function zero(string $currency): self
    {
        return new self(0, strtoupper($currency));
    }

    public function add(self $other): self
    {
        if (strtoupper($this->currency) !== strtoupper($other->currency)) {
            throw new InvalidArgumentException('Cannot add MoneyData values with differing currencies.');
        }

        return new self($this->minorUnits + $other->minorUnits, strtoupper($this->currency));
    }

    /**
     * Exact integer half-up percentage calculation in basis points (10000 bps = 100%).
     */
    public function percentageBps(int $basisPoints): self
    {
        if ($basisPoints <= 0 || $this->minorUnits === 0) {
            return self::zero($this->currency);
        }

        $tax = intdiv(($this->minorUnits * $basisPoints) + 5000, 10000);

        return new self($tax, strtoupper($this->currency));
    }

    public static function fromMajorDecimalString(string $value): int
    {
        $clean = trim($value);
        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $clean, $matches) !== 1) {
            return 0;
        }

        $major = (int) $matches[1];
        $minorStr = str_pad($matches[2] ?? '00', 2, '0', STR_PAD_RIGHT);

        return ($major * 100) + (int) $minorStr;
    }

    public function toMajorDecimalString(): string
    {
        $major = intdiv($this->minorUnits, 100);
        $minor = $this->minorUnits % 100;

        return sprintf('%d.%02d', $major, $minor);
    }

    public function format(): string
    {
        $symbol = match (strtoupper($this->currency)) {
            'BDT' => '৳',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => strtoupper($this->currency).' ',
        };

        $major = intdiv($this->minorUnits, 100);
        $minor = $this->minorUnits % 100;

        return $symbol.number_format($major).'.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
    }
}
