<?php

namespace App\Http\Controllers;

use App\Models\CeoProfile;
use App\Models\Insight;
use App\Models\Project;
use App\Models\Property;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use App\Support\ContentUrl;
use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class ContentController extends Controller
{
    private const COLLECTIONS = [
        'properties' => Property::class,
        'projects' => Project::class,
        'services' => Service::class,
        'insights' => Insight::class,
        'team' => TeamMember::class,
    ];

    public function all(): JsonResponse
    {
        $content = [];
        foreach ([...array_keys(self::COLLECTIONS), 'ceo', 'settings'] as $collection) {
            $content[$collection] = $this->collection($collection);
        }

        return response()->json($content);
    }

    public function index(string $collection): JsonResponse
    {
        return response()->json($this->collection($collection));
    }

    public function show(string $collection, string $slug): JsonResponse
    {
        $record = $this->query($collection)->where('slug', $slug)->firstOrFail();

        return response()->json($this->record($record));
    }

    private function collection(string $collection): array
    {
        return match ($collection) {
            'settings' => $this->settings(),
            'ceo' => $this->ceo(),
            default => $this->query($collection)->get()->map($this->record(...))->all(),
        };
    }

    private function settings(): array
    {
        $settings = SiteSetting::where('key', 'website')->firstOrFail()->content;
        $settings = Arr::only($settings, [
            'company', 'whatsapp', 'intro', 'vision', 'mission', 'coreValuesIntro', 'coreValues',
            'approach', 'companyHistory', 'teamIntro', 'workingHours', 'footerTagline', 'facebookFallback', 'images', 'hero',
        ]);
        $company = Arr::only($settings['company'], ['name', 'short', 'licence', 'email', 'website', 'address', 'phone', 'instagram', 'facebook']);
        foreach (['instagram', 'facebook'] as $key) {
            $company[$key] = ContentUrl::web($company[$key] ?? null);
        }
        $settings['company'] = $company;
        $settings['facebookFallback'] = ContentUrl::web($settings['facebookFallback'] ?? null);
        $settings['images'] = array_map(ContentUrl::image(...), $settings['images']);

        return $settings;
    }

    private function ceo(): array
    {
        $ceo = CeoProfile::where('key', 'founder')->firstOrFail();

        return [
            ...$ceo->only(['name', 'title', 'message', 'teaser']),
            'photo' => ContentUrl::image($ceo->photo),
            'gallery' => $this->gallery($ceo->gallery),
        ];
    }

    private function gallery(array $items): array
    {
        return array_values(array_filter($items, fn (array $item) => ContentUrl::image($item['path'] ?? null) !== null));
    }

    private function query(string $collection): Builder
    {
        $model = self::COLLECTIONS[$collection];
        $query = $model::where($collection === 'team' ? 'visible' : 'published', true)
            ->orderBy('position')->orderBy('id');
        if ($collection === 'properties') {
            $query->with(['project' => fn ($project) => $project->where('published', true)]);
        }

        return $query;
    }

    private function record(Model $record): array
    {
        $gallery = ($record instanceof Property || $record instanceof Project) ? $this->gallery($record->images) : [];

        return match (true) {
            $record instanceof Property => [
                'id' => $record->slug,
                ...$record->only(['ref', 'name', 'location', 'category', 'status', 'description', 'featured']),
                'projectId' => $record->project?->slug,
                'pricePKR' => $record->price_pkr,
                'isSample' => $record->is_sample,
                'specs' => array_map(fn (array $spec) => [$spec['label'], $spec['value']], $record->specs),
                'images' => array_column($gallery, 'path'),
                'imageCaptions' => array_column($gallery, 'caption', 'path'),
                'videos' => array_values(array_filter(array_map(ContentUrl::video(...), array_column($record->videos, 'url')))),
            ],
            $record instanceof Project => [
                'id' => $record->slug,
                ...$record->only(['name', 'location', 'tag', 'short', 'description', 'details']),
                'image' => ContentUrl::image($record->image),
                'images' => array_column($gallery, 'path'),
                'imageCaptions' => array_column($gallery, 'caption', 'path'),
            ],
            $record instanceof Service => [$record->title, $record->description, ContentUrl::image($record->image)],
            $record instanceof Insight => [
                ...$record->only(['slug', 'title', 'category', 'text']),
                'image' => ContentUrl::image($record->image),
                'gallery' => $this->gallery($record->gallery ?? []),
            ],
            $record instanceof TeamMember => [...$record->only(['slug', 'name', 'role', 'caption']), 'photo' => ContentUrl::image($record->photo)],
        };
    }
}
