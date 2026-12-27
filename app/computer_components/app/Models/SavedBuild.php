<?php

namespace App\Models;

use App\Services\Builder\Build;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A build that a visitor saved: a public post, or a private one if the visitor has signed in. */
class SavedBuild extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['parts' => 'array', 'is_private' => 'boolean'];

    /**
     * Saves the build; the same build with the same title is saved once, by each owner.
     *
     * @param  array{title: string, comment: ?string, is_private: bool}  $text
     */
    public static function publish(Build $build, array $text, ?User $owner): self
    {
        $key = ['fingerprint' => self::fingerprint($text['title'], $build->ids(), $owner?->id)];
        $values = $text + ['parts' => self::partsOf($build)];

        // saving again may be meant to hide the build; without an owner nobody may change it
        return $owner ? self::updateOrCreate($key, $values + ['user_id' => $owner->id]) : self::firstOrCreate($key, ['is_private' => false] + $values);
    }

    /**
     * Changes the text and, if a build is given, the parts. False if the owner has another build just like that.
     *
     * @param  array{title: string, comment: ?string, is_private: bool}  $text
     */
    public function change(array $text, ?Build $build = null): bool
    {
        $fingerprint = self::fingerprint($text['title'], $build ? $build->ids() : $this->ids(), $this->user_id);
        if (self::where('fingerprint', $fingerprint)->whereKeyNot($this->id)->exists()) {
            return false;
        }

        return $this->update($text + ['fingerprint' => $fingerprint] + ($build ? ['parts' => self::partsOf($build)] : []));
    }

    private static function fingerprint(string $title, array $ids, ?int $owner): string
    {
        return sha1(json_encode([mb_strtolower($title), $ids, ...($owner ? [$owner] : [])]));
    }

    /** @return array<string, array{id: int, name: string}> */
    private static function partsOf(Build $build): array
    {
        return collect($build->ids())->map(fn (int $id, string $slot) => ['id' => $id, 'name' => $build->title($slot)])->all();
    }

    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where('is_private', false);
    }

    public function isOf(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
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
