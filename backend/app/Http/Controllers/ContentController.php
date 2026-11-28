<?php

namespace App\Http\Controllers;

use App\Models\CeoProfile;
use App\Models\Insight;
use App\Models\Project;
use App\Models\Property;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\TeamMember;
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
            'settings' => SiteSetting::where('key', 'website')->firstOrFail()->content,
            'ceo' => CeoProfile::where('key', 'founder')->firstOrFail()->only(['name', 'title', 'photo', 'message', 'gallery', 'teaser']),
            default => $this->query($collection)->get()->map($this->record(...))->all(),
        };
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
        return match (true) {
            $record instanceof Property => [
                'id' => $record->slug,
                ...$record->only(['ref', 'name', 'location', 'category', 'status', 'description', 'featured']),
                'projectId' => $record->project?->slug,
                'pricePKR' => $record->price_pkr,
                'isSample' => $record->is_sample,
                'specs' => array_map(fn (array $spec) => [$spec['label'], $spec['value']], $record->specs),
                'images' => array_column($record->images, 'path'),
                'imageCaptions' => array_column($record->images, 'caption', 'path'),
                'videos' => array_column($record->videos, 'url'),
            ],
            $record instanceof Project => [
                'id' => $record->slug,
                ...$record->only(['name', 'location', 'tag', 'short', 'description', 'details', 'image']),
                'images' => array_column($record->images, 'path'),
                'imageCaptions' => array_column($record->images, 'caption', 'path'),
            ],
            $record instanceof Service => [$record->title, $record->description, $record->image],
            $record instanceof Insight => $record->only(['slug', 'title', 'category', 'image', 'text']),
            $record instanceof TeamMember => $record->only(['slug', 'name', 'role', 'photo', 'caption']),
        };
    }
}
