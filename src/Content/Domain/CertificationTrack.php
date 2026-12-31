<?php

declare(strict_types=1);

namespace App\Content\Domain;

use App\Content\Domain\Exception\InvalidBlueprint;

/** A certification exam (e.g. GH-200). The id is the lower-cased exam code, shared with Billing's `track_id`. */
final class CertificationTrack
{
    private string $id;
    private string $code;
    private string $name;

    /** @var list<string> documentation source slugs (Ingestion) the questions of this track may cite */
    private array $sourceSlugs;

    /** @param list<string> $sourceSlugs */
    public function __construct(string $code, string $name, array $sourceSlugs)
    {
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $code)) {
            throw new InvalidBlueprint(sprintf('Invalid exam code "%s".', $code));
        }
        if ('' === trim($name) || [] === $sourceSlugs) {
            throw new InvalidBlueprint('A track needs a name and at least one documentation source.');
        }

        $this->id = strtolower($code);
        $this->code = strtoupper($code);
        $this->name = $name;
        $this->sourceSlugs = array_values(array_unique($sourceSlugs));
    }

    /** @param list<string> $sourceSlugs */
    public function update(string $name, array $sourceSlugs): void
    {
        $fresh = new self($this->code, $name, $sourceSlugs);
        $this->name = $fresh->name;
        $this->sourceSlugs = $fresh->sourceSlugs;
    }

    public static function idFor(string $code): string
    {
        return strtolower($code);
    }

    public function id(): string
    {
        return $this->id;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function name(): string
    {
        return $this->name;
    }

    /** @return list<string> */
    public function sourceSlugs(): array
    {
        return $this->sourceSlugs;
    }
}
