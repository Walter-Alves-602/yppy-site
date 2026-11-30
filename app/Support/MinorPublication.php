<?php

namespace App\Support;

use App\Enums\ReviewStatus;
use App\Models\AuthorApplication;
use App\Models\User;
use App\Models\Work;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Autor menor de idade (decisão da CEO): sem o documento de autorização dos pais,
 * a obra aprovada só vai ao ar no aniversário de 18 anos do autor.
 *
 * A publicação é automática: a aprovação grava published_at nessa data e o site
 * só mostra o que tem published_at no passado (nada precisa rodar no dia).
 */
final class MinorPublication
{
    /**
     * Data em que a obra pode ir ao ar por causa de autores menores sem autorização,
     * ou null se nada impede a publicação agora.
     */
    public static function releaseDate(Work $work): ?CarbonImmutable
    {
        $userIds = DB::table('creators')
            ->whereIn('id', DB::table('creator_work')->where('work_id', $work->id)->select('creator_id'))
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->push($work->created_by)
            ->filter()
            ->unique();

        $dates = User::whereIn('id', $userIds)->whereNotNull('birth_date')->get()
            ->filter(fn (User $u) => $u->isMinor() && ! self::guardianAuthorized($u))
            ->map(fn (User $u) => CarbonImmutable::parse($u->getAttributes()['birth_date'])->addYears(18)->startOfDay());

        return $dates->isEmpty() ? null : $dates->max();
    }

    public static function guardianAuthorized(User $user): bool
    {
        return AuthorApplication::where('user_id', $user->id)
            ->where('status', ReviewStatus::Approved)
            ->whereNotNull('guardian_authorized_at')
            ->exists();
    }
}
