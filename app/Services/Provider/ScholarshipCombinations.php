<?php

namespace App\Services\Provider;

use App\Models\Scholar;
use App\Models\Scholarship;
use Illuminate\Support\Str;

/**
 * Which scholarships one person may HOLD at the same time (owner, 2026-12-03): strict by default.
 *
 * A person already holds a scholarship when they have a scholar row of it that is Active or Inactive
 * (Scholar::CURRENT); a Terminated row holds nothing. The same person is found by their account
 * (user_id), their e-mail (the row's or the account's) or their DNSC student number.
 *
 * Two different scholarships A and B may be held together ONLY when:
 *   1. neither one's official rules ban the other's kind (FORBIDS), and
 *   2. at least one of them EXPLICITLY allows the other's kind (ALLOWS).
 * Silence is not permission: a scholarship whose sources say nothing allows no combination by itself.
 *
 * Read from the official sources in docs/sources/ on 2026-12-03:
 *   - BPMSP (JMC Sec. 3.7) is the only one that explicitly allows another grant: it bans national
 *     government-funded scholarships, but "grants from private HEIs, LGUs, LUCs, private organizations"
 *     are excluded from that ban. So BPMSP + a private scholarship that does not ban it (CLFI) is allowed.
 *   - TDP (Sec. 4.9), TES (Sec. 7.A.5), CMSP (Sec. 5.6), CoScho (call): no other national government-funded
 *     scholarship. Their only explicit exemptions (Free Higher Education, one-time grants such as AICS or
 *     SMART) are not BAKR scholarships.
 *   - GrabScholar ("no other scholarship or educational assistance") and LANDBANK ILP ("not receiving any other
 *     financial assistance, grant or scholarship"): no other scholarship of any kind.
 *   - DNSC (4 categories), DOST-SEI, CLFI, BFAR FSP: the sources say nothing either way.
 * Add a permission here only with its official source (cite the section), like every scholarship rule.
 */
final class ScholarshipCombinations
{
    /** Every kind, for "bans any other scholarship". */
    public const ANY = ['school', 'national_government', 'private'];

    /** The kind of each scholarship, by slug. A new slug falls back to its sector (internal / government / private). */
    public const KINDS = [
        'dnsc-academic' => 'school', 'dnsc-gia-a' => 'school', 'dnsc-gia-b' => 'school', 'dnsc-sa-c' => 'school',
        'ched-tdp' => 'national_government', 'ched-tes' => 'national_government', 'ched-cmsp' => 'national_government',
        'bpmsp' => 'national_government', 'coscho' => 'national_government', 'dost-sei' => 'national_government',
        'landbank-ilp' => 'national_government', 'bfar-fsp' => 'national_government',
        'grabscholar' => 'private', 'cebuana-clfi' => 'private',
    ];

    /** Kinds a scholarship's official rules say its scholars must NOT also hold. */
    public const FORBIDS = [
        'ched-tdp' => ['national_government'],     // Revised TDP Guidelines 2026, Sec. 4.9
        'ched-tes' => ['national_government'],     // Revised TES Guidelines 2026, Sec. 7.A.5
        'ched-cmsp' => ['national_government'],    // CMO No. 13, s. 2025, Sec. 5.6
        'bpmsp' => ['national_government'],        // BPMSP JMC, Sec. 3.7 and 8.14
        'coscho' => ['national_government'],       // CHED CoScho call AY 2026-2027
        'grabscholar' => self::ANY,                // GrabScholar SY 2026-2030 qualifications
        'landbank-ilp' => self::ANY,               // DNSC Scholarship Office call for the ILP, 2026
    ];

    /** Kinds a scholarship's official rules EXPLICITLY allow its scholars to also hold. */
    public const ALLOWS = [
        'bpmsp' => ['private'],                    // BPMSP JMC, Sec. 3.7: private HEIs, LGUs, LUCs, private organizations excluded from the ban
    ];

    /** Words for a kind in messages. */
    private const KIND_WORDS = [
        'school' => 'a DNSC scholarship',
        'national_government' => 'another national government scholarship',
        'private' => 'a private scholarship',
    ];

    /** The scholarship's kind: school, national_government or private. */
    public static function kind(Scholarship $scholarship): string
    {
        return self::KINDS[$scholarship->slug] ?? match ($scholarship->sector) {
            'internal' => 'school',
            'private' => 'private',
            default => 'national_government',
        };
    }

    /** True when the two scholarships may be held by one person at the same time (never the same scholarship twice). */
    public static function canCombine(Scholarship $a, Scholarship $b): bool
    {
        if ($a->is($b)) {
            return false;
        }
        if (self::forbids($a, self::kind($b)) || self::forbids($b, self::kind($a))) {
            return false;
        }

        return self::allows($a, self::kind($b)) || self::allows($b, self::kind($a));
    }

    /**
     * The first scholarship this person already holds (Active / Inactive, another scholarship) that cannot be
     * combined with $target, or null. Nothing to match on (no account, e-mail or student number) = null.
     *
     * @param  list<string|null>  $emails  e-mails of the person (any case)
     * @param  int|null  $exceptScholarId  the scholar row being edited or reinstated (never its own conflict)
     */
    public static function conflict(Scholarship $target, ?int $userId, array $emails, ?string $studentNumber, ?int $exceptScholarId = null): ?Scholar
    {
        $emails = array_values(array_unique(array_filter(array_map(fn ($e) => Str::lower(trim((string) $e)), $emails))));
        $number = Str::lower(trim(preg_replace('/\s+/u', ' ', (string) $studentNumber)));
        if (! $userId && $emails === [] && $number === '') {
            return null;
        }

        return Scholar::query()->with(['scholarship', 'user'])
            ->where('scholarship_id', '!=', $target->id)
            ->whereIn('status', Scholar::CURRENT)
            ->when($exceptScholarId, fn ($q) => $q->whereKeyNot($exceptScholarId))
            ->where(function ($q) use ($userId, $emails, $number) {
                if ($userId) {
                    $q->orWhere('user_id', $userId);
                }
                foreach ($emails as $email) {
                    $q->orWhereRaw('LOWER(email) = ?', [$email])
                        ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$email]));
                }
                if ($number !== '') {
                    $q->orWhereRaw('LOWER(student_number) = ?', [$number]);
                }
            })
            ->orderBy('id')
            ->get()
            ->first(fn (Scholar $held) => $held->scholarship && ! self::canCombine($target, $held->scholarship));
    }

    /** conflict() for an existing scholar row: its own account, e-mails and student number (or a new one being saved). */
    public static function conflictForScholar(Scholar $scholar, ?string $studentNumber = null): ?Scholar
    {
        $scholar->loadMissing(['scholarship', 'user']);

        return self::conflict($scholar->scholarship, $scholar->user_id, [$scholar->email, $scholar->user?->email],
            $studentNumber ?? $scholar->student_number, $scholar->id);
    }

    /** The message for the provider: who, what they hold, and which official rule stops the combination. */
    public static function message(string $name, Scholarship $target, Scholar $held): string
    {
        $other = $held->scholarship;

        return "{$name} already holds {$other->shortName()}, which cannot be held together with {$target->shortName()}: ".self::reason($target, $other)
            .' If the student chooses yours, the other scholarship has to be terminated in BAKR first.';
    }

    /** Why the two cannot be combined, in one sentence. */
    public static function reason(Scholarship $target, Scholarship $other): string
    {
        foreach ([[$target, $other], [$other, $target]] as [$a, $b]) {
            if (self::forbids($a, self::kind($b))) {
                return $a->shortName().' does not allow '.(self::FORBIDS[$a->slug] === self::ANY ? 'any other scholarship' : self::KIND_WORDS[self::kind($b)]).'.';
            }
        }

        return 'the official rules of neither scholarship allow holding both.';
    }

    /** True when the scholarship's rules ban this kind. */
    private static function forbids(Scholarship $scholarship, string $kind): bool
    {
        return in_array($kind, self::FORBIDS[$scholarship->slug] ?? [], true);
    }

    /** True when the scholarship's rules explicitly allow this kind. */
    private static function allows(Scholarship $scholarship, string $kind): bool
    {
        return in_array($kind, self::ALLOWS[$scholarship->slug] ?? [], true);
    }
}
