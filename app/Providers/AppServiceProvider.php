<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\AuthorshipClaim;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\User;
use App\Models\Work;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Nomes curtos gravados em comments.commentable_type (os mesmos da importação).
        Relation::enforceMorphMap([
            'work' => Work::class,
            'chapter' => Chapter::class,
            'user' => User::class,
            'comment' => Comment::class,
            'authorship_claim' => AuthorshipClaim::class,
        ]);

        // Permissões usadas nas rotas do painel (middleware can:staff / can:admin).
        Gate::define('staff', fn (User $user) => $user->isStaff());
        Gate::define('admin', fn (User $user) => $user->hasRole(Role::Admin));

        // Em desenvolvimento, acusa consultas N+1 e atributos inexistentes.
        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
