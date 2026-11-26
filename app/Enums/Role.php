<?php

namespace App\Enums;

/**
 * Perfis acumuláveis (uma pessoa pode ter vários). Sem perfil = leitor.
 */
enum Role: string
{
    /** Gestão do site e dos usuários; também pode aprovar conteúdo. */
    case Admin = 'admin';

    /** Decide o que é publicado: aprova obras, capítulos, edições e novos autores. */
    case Curator = 'curator';

    /** Equipe da editora: edita catálogo, produtores e páginas (sem aprovar). */
    case Editor = 'editor';

    /** Cadastra e edita as próprias obras e capítulos (sempre sujeitos à curadoria). */
    case Author = 'author';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Curator => 'Curador',
            self::Editor => 'Editor',
            self::Author => 'Autor',
        };
    }

    /** @return list<self> */
    public static function reviewers(): array
    {
        return [self::Admin, self::Curator];
    }
}
