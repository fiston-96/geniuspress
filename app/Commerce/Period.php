<?php

namespace App\Commerce;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Période d'un rapport ou d'un journal : raccourci (« mois », « annee »…) ou dates choisies. */
final class Period
{
    public const PRESETS = ['jour', 'semaine', 'mois', 'mois-dernier', 'trimestre', 'annee', 'dates'];

    private function __construct(public readonly string $preset, public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function labels(): array
    {
        return [
            'jour' => __('Aujourd’hui'), 'semaine' => __('7 derniers jours'), 'mois' => __('Ce mois'), 'mois-dernier' => __('Mois dernier'),
            'trimestre' => __('Ce trimestre'), 'annee' => __('Cette année'), 'dates' => __('Dates choisies'),
        ];
    }

    public static function fromRequest(Request $request, string $default = 'mois'): self
    {
        $preset = $request->query('periode');
        $from = self::date($request->query('du'));
        $to = self::date($request->query('au'));
        if ($preset === 'dates' && ($from || $to)) {
            $to ??= CarbonImmutable::today();
            $from ??= $to->startOfMonth();

            return $from->gt($to) ? self::dates($to, $from) : self::dates($from, $to);
        }

        return self::preset(in_array($preset, self::PRESETS, true) && $preset !== 'dates' ? $preset : $default);
    }

    public static function dates(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self('dates', $from->startOfDay(), $to->endOfDay());
    }

    public static function preset(string $preset): self
    {
        $today = CarbonImmutable::today();
        [$from, $to] = match ($preset) {
            'jour' => [$today, $today],
            'semaine' => [$today->subDays(6), $today],
            'mois-dernier' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'trimestre' => [$today->startOfQuarter(), $today],
            'annee' => [$today->startOfYear(), $today],
            default => [$today->startOfMonth(), $today],
        };

        return new self($preset, $from->startOfDay(), $to->endOfDay());
    }

    /** Période précédente de même durée, pour comparer. */
    public function previous(): self
    {
        $days = $this->days();

        return self::dates($this->from->subDays($days), $this->from->subDay());
    }

    public function days(): int
    {
        return (int) $this->from->startOfDay()->diffInDays($this->to->startOfDay()) + 1;
    }

    public function between(): array
    {
        return [$this->from, $this->to];
    }

    public function label(): string
    {
        return $this->from->isSameDay($this->to) ? $this->from->format('d/m/Y') : $this->from->format('d/m/Y').' – '.$this->to->format('d/m/Y');
    }

    /** Paramètres d'adresse qui redonnent la même période. */
    public function query(): array
    {
        return $this->preset === 'dates' ? ['periode' => 'dates', 'du' => $this->from->toDateString(), 'au' => $this->to->toDateString()] : ['periode' => $this->preset];
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) $m[1] < 2000) {
            return null;
        }

        return CarbonImmutable::parse($value);
    }
}
