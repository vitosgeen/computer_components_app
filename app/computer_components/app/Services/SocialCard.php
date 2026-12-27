<?php

namespace App\Services;

use App\Services\Builder\PartsCatalog;
use GdImage;

/** The picture that social networks show with a link: the build drawn as a motherboard, as in the builder (builder.css). */
class SocialCard
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    // everything is drawn larger and then reduced: GD has no smooth edges of its own
    private const SCALE = 2;

    private const ROWS = [['board'], ['cpu', 'memory'], ['cooler'], ['storage'], ['gpu'], ['psu', 'case']];

    // theme.css, the light theme
    private const ACCENT = 0x0463F7;

    private const SOFT = 0xEDF3FF;

    private const LINE = 0xCDD9E8;

    private const INK = 0x0B1730;

    private const MUTED = 0x4A5A72;

    private const WHITE = 0xFFFFFF;

    // what the font has; other letters and emoji would be empty boxes
    private const UNKNOWN = '/[^\p{Latin}\p{Cyrillic}\p{Greek}\p{Nd}\p{P}\p{Sc}\p{Zs}+=<>|~°®™×]+/u';

    private GdImage $image;

    /**
     * @param  array<string, string>  $parts  names by slot; without them the slots have only their own names
     * @return string PNG
     */
    public function png(string $title, array $parts = []): string
    {
        $this->image = imagecreatetruecolor(self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE);
        $this->box(0, 0, self::WIDTH, self::HEIGHT, self::ACCENT, 0);

        $this->mark(56, 52, 52);
        $this->text('BuildYourPC', 124, 89, 30, self::WHITE);
        $this->title(trim((string) preg_replace(self::UNKNOWN, '', $title)) ?: 'PC build');
        $this->text('ssfe.pro', 56, 578, 26, self::WHITE);
        $this->board($parts);

        $small = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagecopyresampled($small, $this->image, 0, 0, 0, 0, self::WIDTH, self::HEIGHT, self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE);
        ob_start();
        imagepng($small, null, 9);

        return ob_get_clean();
    }

    /** The largest size at which the title takes its place. */
    private function title(string $title): void
    {
        foreach ([60, 52, 44, 38] as $size) {
            $lines = $this->lines($title, $size, 420);
            if (count($lines) * $size * 1.18 <= 340 && max(array_map(fn (string $line) => $this->width($line, $size), $lines)) <= 420) {
                break;
            }
        }
        $lines = array_slice($lines, 0, 7);
        $y = 315 - count($lines) * $size * 1.18 / 2 + $size;
        foreach ($lines as $line) {
            $this->text($this->cut($line, $size, 420), 56, $y, $size, self::WHITE);
            $y += $size * 1.18;
        }
    }

    private function board(array $parts): void
    {
        [$left, $top, $width, $height, $padding, $gap] = [520, 40, 640, 550, 22, 12];
        $this->box($left, $top, $width, $height, self::WHITE, 18);
        $rows = array_values(array_filter(array_map(
            fn (array $row) => $parts ? array_values(array_intersect($row, array_keys($parts))) : $row, self::ROWS)));
        if ($rows === []) {
            return;
        }
        // the row of the processor is higher, as its slot is square
        $shares = array_map(fn (array $row) => count($row) > 1 ? 1.4 : 1, $rows);
        $free = $height - 2 * $padding - $gap * (count($rows) - 1);
        $y = $top + $padding;
        foreach ($rows as $i => $row) {
            $high = $free * $shares[$i] / array_sum($shares);
            $wide = ($width - 2 * $padding - $gap * (count($row) - 1)) / count($row);
            foreach ($row as $place => $slot) {
                $this->slot($slot, $parts[$slot] ?? null, $left + $padding + $place * ($wide + $gap), $y, $wide, $high);
            }
            $y += $high + $gap;
        }
    }

    private function slot(string $slot, ?string $part, float $x, float $y, float $width, float $height): void
    {
        $this->box($x, $y, $width, $height, self::LINE, 10);
        $this->box($x + 1.5, $y + 1.5, $width - 3, $height - 3, self::SOFT, 9);
        if ($slot === 'memory') { // two modules at the edge
            foreach ([14, 24] as $edge) {
                $this->box($x + $width - $edge, $y + 1.5, 4, $height - 3, self::LINE, 0);
            }
        } elseif ($slot === 'gpu') { // a long card in its slot
            $this->box($x + 8, $y + $height - 5, $width - 16, 5, self::LINE, 0);
        }
        $room = $width - ($slot === 'memory' ? 48 : 32);
        $name = PartsCatalog::NAMES[$slot];
        if ($part === null) {
            $this->text($name, $x + 16, $y + $height / 2 + 9, 25, self::INK);

            return;
        }
        $part = trim((string) preg_replace(self::UNKNOWN, '', $part));
        $all = $this->lines($part, 23, $room);
        $lines = array_slice($all, 0, $height > 88 ? 2 : 1);
        if (count($all) > count($lines)) {
            $last = array_key_last($lines);
            $lines[$last] = implode(' ', array_slice($all, $last)); // cut() leaves what goes in
        }
        $block = 18 + count($lines) * 28;
        $line = $y + ($height - $block) / 2 + 14;
        $this->text($name, $x + 16, $line, 16, self::MUTED, 'Medium');
        foreach ($lines as $text) {
            $line += 27;
            $this->text($this->cut($text, 23, $room), $x + 16, $line, 23, self::INK);
        }
    }

    /** The mark of the site: a processor with its pins, as in nav.blade.php. */
    private function mark(float $x, float $y, float $size): void
    {
        $unit = $size / 36;
        foreach ([11, 15.7, 20.3, 25] as $pin) {
            foreach ([[$pin - 1.2, 1, 2.4, 34], [1, $pin - 1.2, 34, 2.4]] as [$left, $top, $width, $height]) {
                $this->box($x + $left * $unit, $y + $top * $unit, $width * $unit, $height * $unit, self::WHITE, 1.2 * $unit);
            }
        }
        $this->box($x + 4.8 * $unit, $y + 4.8 * $unit, 26.4 * $unit, 26.4 * $unit, self::WHITE, 4.2 * $unit);
        $this->box($x + 7.2 * $unit, $y + 7.2 * $unit, 21.6 * $unit, 21.6 * $unit, self::ACCENT, 1.8 * $unit);
    }

    private function box(float $x, float $y, float $width, float $height, int $colour, float $radius): void
    {
        [$left, $top, $right, $bottom, $radius] = array_map(fn (float $length) => (int) round($length * self::SCALE), [$x, $y, $x + $width, $y + $height, $radius]);
        [$right, $bottom] = [$right - 1, $bottom - 1];
        if ($radius === 0) {
            imagefilledrectangle($this->image, $left, $top, $right, $bottom, $colour);

            return;
        }
        imagefilledrectangle($this->image, $left + $radius, $top, $right - $radius, $bottom, $colour);
        imagefilledrectangle($this->image, $left, $top + $radius, $right, $bottom - $radius, $colour);
        foreach ([$left + $radius, $right - $radius] as $centre) {
            foreach ([$top + $radius, $bottom - $radius] as $middle) {
                imagefilledellipse($this->image, $centre, $middle, 2 * $radius, 2 * $radius, $colour);
            }
        }
    }

    /** $y is the line on which the letters stand. */
    private function text(string $text, float $x, float $y, float $size, int $colour, string $weight = 'Bold'): void
    {
        imagettftext($this->image, $this->points($size) * self::SCALE, 0, (int) round($x * self::SCALE), (int) round($y * self::SCALE), $colour, $this->font($weight), $text);
    }

    /** @return list<string> */
    private function lines(string $text, float $size, float $width): array
    {
        $lines = [''];
        foreach (preg_split('/\s+/u', $text) as $word) {
            $longer = ltrim(end($lines).' '.$word);
            if (end($lines) === '' || $this->width($longer, $size) <= $width) {
                $lines[array_key_last($lines)] = $longer;
            } else {
                $lines[] = $word;
            }
        }

        return $lines;
    }

    private function cut(string $text, float $size, float $width): string
    {
        if ($this->width($text, $size) <= $width) {
            return $text;
        }
        do {
            $text = mb_substr($text, 0, -1);
        } while ($text !== '' && $this->width($text.'…', $size) > $width);

        return rtrim($text).'…';
    }

    private function width(string $text, float $size): float
    {
        $box = imagettfbbox($this->points($size) * self::SCALE, 0, $this->font('Bold'), $text);

        return ($box[2] - $box[0]) / self::SCALE;
    }

    /** GD counts in points, 96 pixels to the inch. */
    private function points(float $pixels): float
    {
        return $pixels * 0.75;
    }

    private function font(string $weight): string
    {
        return resource_path("fonts/Inter-$weight.otf");
    }
}
