<?php

namespace App\Models;

use App\Services\Builder\Build;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A build that a visitor saved as a public post. */
class SavedBuild extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['parts' => 'array'];

    /** Saves the build; the same build with the same title is saved once. */
    public static function publish(Build $build, string $title, ?string $comment): self
    {
        $ids = $build->ids();

        return self::firstOrCreate(['fingerprint' => sha1(json_encode([mb_strtolower($title), $ids]))], [
            'title' => $title,
            'comment' => $comment,
            'parts' => collect($ids)->map(fn (int $id, string $slot) => ['id' => $id, 'name' => $build->title($slot)])->all(),
        ]);
    }

    /** Ids of the parts by slot, as in the address of the builder. */
    public function ids(): array
    {
        return array_map(fn (array $part) => $part['id'], $this->parts);
    }

    public function url(): string
    {
        return route('builds.show', $this->slug());
    }

    /** The id finds the post, the title after it is for people and search engines. */
    public function slug(): string
    {
        return rtrim($this->id.'-'.Str::slug($this->title), '-');
    }
}
