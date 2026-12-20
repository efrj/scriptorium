<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Version;
use App\Repository\BibleRepositoryInterface;
use HttpSoft\Message\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;

/**
 * Serves compact JSON payloads for the lazy-loaded version and book picker
 * modals, replacing ~100 KB of server-rendered HTML fragments with ~10 KB of
 * cacheable JSON rendered client-side by the generic modal picker in app.js.
 */
final class PickerController
{
    private const FULL_CANON_VERSION_CODES = ['BAM', 'PASTORAL', 'CAP'];

    public function __construct(
        private readonly BibleRepositoryInterface $bibleRepo,
    ) {}

    public function version(ServerRequestInterface $request): ResponseInterface
    {
        $groups = [
            ['key' => 'pt', 'title' => 'Português', 'badge' => 'bg-primary text-white'],
            ['key' => 'en', 'title' => 'English', 'badge' => 'bg-primary-subtle text-primary border border-primary-subtle'],
            ['key' => 'es', 'title' => 'Español', 'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            ['key' => 'other', 'title' => 'Outros Idiomas Globais', 'badge' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle'],
        ];

        $items = array_map(static function (Version $v): array {
            $lang = strtolower($v->language);
            $group = str_starts_with($lang, 'pt')
                ? 'pt'
                : (str_starts_with($lang, 'en') ? 'en' : (str_starts_with($lang, 'es') ? 'es' : 'other'));

            return [
                'id' => $v->id,
                'code' => $v->code,
                'name' => $v->name,
                'lang' => $lang,
                'langName' => $v->getLanguageName(),
                'group' => $group,
                'fullCanon' => in_array(strtoupper($v->code), self::FULL_CANON_VERSION_CODES, true),
            ];
        }, $this->bibleRepo->getVersions());

        return $this->jsonResponse([
            'groups' => $groups,
            'items' => $items,
        ]);
    }

    public function book(ServerRequestInterface $request): ResponseInterface
    {
        $versionId = (int) ($request->getQueryParams()['v'] ?? 0);
        $currentVersion = $this->bibleRepo->getVersionById($versionId);
        $lang = $currentVersion !== null ? $currentVersion->language : 'pt';

        $groups = [
            ['key' => 'at', 'title' => 'Antigo Testamento', 'badge' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            ['key' => 'nt', 'title' => 'Novo Testamento', 'badge' => 'bg-primary-subtle text-primary border border-primary-subtle'],
            ['key' => 'dc', 'title' => 'Deuterocanônicos (Bíblia Católica)', 'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
        ];

        $groupTitles = [
            'at' => 'Antigo Testamento',
            'nt' => 'Novo Testamento',
            'dc' => 'Deuterocanônicos (Bíblia Católica)',
        ];

        $items = array_map(static function (Book $b) use ($lang, $groupTitles): array {
            $group = $b->canonGroup() === 'ot' ? 'at' : $b->canonGroup();
            $dispName = $b->getDisplayName($lang);
            $dispAbbr = $b->getDisplayAbbreviation($lang);

            return [
                'id' => $b->id,
                'name' => $dispName,
                'abbr' => $dispAbbr,
                'chapters' => $b->chaptersCount,
                'group' => $group,
                'search' => mb_strtolower(
                    "{$dispName} {$b->name} {$b->namePt} {$dispAbbr} {$b->abbreviation} {$b->abbreviationPt} {$b->chaptersCount} caps capitulos {$groupTitles[$group]}",
                    'UTF-8',
                ),
            ];
        }, $this->bibleRepo->getBooks());

        return $this->jsonResponse([
            'groups' => $groups,
            'items' => $items,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function jsonResponse(array $payload): ResponseInterface
    {
        $response = new Response(Status::OK);
        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_UNICODE));

        return $response
            ->withHeader('Content-Type', 'application/json; charset=UTF-8')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }
}
