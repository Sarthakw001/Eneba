<?php

namespace App\Service\Media;

use App\Service\Catalog\ProductTitle;

/**
 * Draws simple SVG cover art and banner art.
 *
 * We do not copy real game box art (it is copyrighted), so every product gets
 * a generated cover: colors and shapes come from a hash of its slug, so the
 * same product always gets the same picture.
 */
final class CoverArt
{
    /** Pairs of gradient colors that look good on Eneba's purple background. */
    private const PALETTES = [
        ['#ff4f6d', '#7b1fa2'], ['#00c6ff', '#0072ff'], ['#f7971e', '#ffd200'], ['#11998e', '#38ef7d'],
        ['#fc466b', '#3f5efb'], ['#c94b4b', '#4b134f'], ['#ee0979', '#ff6a00'], ['#1d976c', '#093028'],
        ['#8e2de2', '#4a00e0'], ['#f953c6', '#b91d73'], ['#16222a', '#3a6073'], ['#ff512f', '#dd2476'],
        ['#00b09b', '#96c93d'], ['#4568dc', '#b06ab3'], ['#e65c00', '#f9d423'], ['#232526', '#414345'],
    ];

    /**
     * Raise this number whenever the drawing changes. It is added to the picture URLs
     * (see MediaUrl), so browsers do not keep showing old covers from their cache.
     */
    public const VERSION = '3';

    private int $seed = 1;

    public function cover(string $slug, string $title, string $typeLabel, string $platformName): string
    {
        $this->seed = crc32($slug) ?: 1;
        [$c1, $c2] = self::PALETTES[$this->rand(0, \count(self::PALETTES) - 1)];
        $isCard = str_contains(strtolower($typeLabel), 'gift') || str_contains(strtolower($typeLabel), 'points') || str_contains(strtolower($typeLabel), 'subscription');

        $shapes = '';
        for ($i = 0; $i < 7; ++$i) {
            $x = $this->rand(-40, 300);
            $y = $this->rand(-40, 320);
            $r = $this->rand(30, 140);
            $o = $this->rand(8, 22) / 100;
            $shapes .= $this->rand(0, 2) > 0
                ? \sprintf('<circle cx="%d" cy="%d" r="%d" fill="#fff" fill-opacity="%.2f"/>', $x, $y, $r, $o)
                : \sprintf('<rect x="%d" y="%d" width="%d" height="%d" transform="rotate(%d %d %d)" fill="#000" fill-opacity="%.2f"/>', $x, $y, $r * 1.4, $r, $this->rand(-35, 35), $x, $y, $o);
        }

        $body = $isCard ? $this->giftCardFace($title, $platformName) : $this->titleBlock($title);
        $label = htmlspecialchars(strtoupper($typeLabel), \ENT_XML1);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 400" width="300" height="400">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$c1}"/><stop offset="1" stop-color="{$c2}"/></linearGradient>
    <linearGradient id="fade" x1="0" y1="0" x2="0" y2="1"><stop offset="0.45" stop-color="#000" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity="0.65"/></linearGradient>
  </defs>
  <rect width="300" height="400" fill="url(#bg)"/>
  {$shapes}
  <rect width="300" height="400" fill="url(#fade)"/>
  <text x="282" y="32" text-anchor="end" font-family="Metropolis, Arial, Helvetica, sans-serif" font-size="12" font-weight="800" letter-spacing="2" fill="#fff" fill-opacity="0.85">{$label}</text>
  {$body}
</svg>
SVG;
    }

    public function banner(string $key, string $word): string
    {
        $this->seed = crc32($key) ?: 1;
        [$c1, $c2] = self::PALETTES[$this->rand(0, \count(self::PALETTES) - 1)];
        $shapes = '';
        for ($i = 0; $i < 12; ++$i) {
            $x = $this->rand(300, 1250);
            $y = $this->rand(-80, 480);
            $r = $this->rand(40, 220);
            $shapes .= \sprintf('<circle cx="%d" cy="%d" r="%d" fill="#fff" fill-opacity="%.2f"/>', $x, $y, $r, $this->rand(5, 18) / 100);
        }
        $poly = '';
        for ($i = 0; $i < 5; ++$i) {
            $x = $this->rand(500, 1150);
            $y = $this->rand(40, 380);
            $s = $this->rand(40, 120);
            $poly .= \sprintf('<polygon points="%d,%d %d,%d %d,%d" fill="#000" fill-opacity="%.2f"/>', $x, $y - $s, $x + $s, $y + $s, $x - $s, $y + $s, $this->rand(8, 20) / 100);
        }
        $word = htmlspecialchars(strtoupper($word), \ENT_XML1);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 420" width="1200" height="420" preserveAspectRatio="xMidYMid slice">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$c2}"/><stop offset="1" stop-color="{$c1}"/></linearGradient>
    <linearGradient id="shade" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#1f0a4d" stop-opacity="0.85"/><stop offset="0.55" stop-color="#1f0a4d" stop-opacity="0"/></linearGradient>
  </defs>
  <rect width="1200" height="420" fill="url(#bg)"/>
  {$shapes}{$poly}
  <text x="1170" y="400" text-anchor="end" font-family="Metropolis, Arial, Helvetica, sans-serif" font-size="150" font-weight="900" fill="#fff" fill-opacity="0.12">{$word}</text>
  <rect width="1200" height="420" fill="url(#shade)"/>
</svg>
SVG;
    }

    private const FONT = 'Metropolis, Arial, Helvetica, sans-serif';

    private function titleBlock(string $title): string
    {
        // Remove the "(PC) Steam Key GLOBAL" part: the cover only shows the game name.
        $name = ProductTitle::baseName($title);
        $lines = $this->wrap($name, 13, 4);

        // One font size for all lines, small enough that the longest line fits the cover.
        $size = \count($lines) >= 3 ? 30 : 36;
        foreach ($lines as $line) {
            $size = min($size, self::fitSize($line, 264, $size, 22));
        }

        $out = '';
        // The card shows a platform strip over the bottom of the picture, so the text ends above it.
        $y = 338 - (\count($lines) - 1) * ($size + 2);
        foreach ($lines as $line) {
            $out .= $this->text(18, $y, $line, $size, 264, 900);
            $y += $size + 2;
        }

        return $out;
    }

    /**
     * Gift cards, points and subscriptions: a card with the brand and the value, e.g.
     * "PlayStation Network" / "12 Months", or "Steam" / "€20" / "GIFT CARD".
     * Every line gets a font size that fits inside the card, so nothing runs out of it.
     */
    private function giftCardFace(string $title, string $platformName): string
    {
        [$value, $unit] = self::valueAndUnit($title);
        // Without a unit line the value sits a bit lower, in the middle of the card.
        $valueY = '' === $unit ? 232 : 222;

        // Card: x 34..266. Text area inside it: x 54..246 (192 wide).
        return '<rect x="34" y="112" width="232" height="160" rx="14" fill="#fff" fill-opacity="0.16" stroke="#fff" stroke-opacity="0.5" stroke-width="2"/>'
            // Same brand size on every card; only very long names get smaller.
            .$this->text(54, 150, $platformName, self::fitSize($platformName, 192, 18, 12), 192, 800)
            .$this->text(54, $valueY, $value, self::fitSize($value, 192, 48, 24), 192, 900)
            .$this->text(54, 252, $unit, self::fitSize($unit, 192, 16, 11, 2), 192, 800, 2, 0.85)
            .$this->text(34, 318, 'DIGITAL CODE', 16, 232, 800, 2, 0.8);
    }

    /**
     * Splits a product title into a short value and its unit for the card face.
     * "Steam Wallet Gift Card 20 EUR" -> ["€20", "GIFT CARD"], "... 12 Months" -> ["12 Months", ""],
     * "Fortnite 2800 V-Bucks" -> ["2,800", "V-BUCKS"].
     *
     * @return array{0: string, 1: string}
     */
    public static function valueAndUnit(string $title): array
    {
        if (preg_match('/(\d+)\s*(EUR|USD|GBP|PLN)\b/i', $title, $m)) {
            $symbol = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'PLN' => 'zł '][strtoupper($m[2])];

            return [$symbol.$m[1], 'GIFT CARD'];
        }
        if (preg_match('/(\d+)\s*(Months?|Days?)\b/i', $title, $m)) {
            // One line, e.g. "12 Months", in a smaller font that fits the card.
            return [$m[1].' '.ucfirst(strtolower($m[2])), ''];
        }
        if (preg_match('/([\d,]+)\s*((?:FC\s+)?Points|Coins|Robux|V-Bucks|VP)\b/i', $title, $m)) {
            return [number_format((int) str_replace(',', '', $m[1])), strtoupper($m[2])];
        }

        return ['', ''];
    }

    /**
     * Estimated width of a text in a bold sans-serif font, in SVG units.
     * The SVG is shown as an <img>, so the browser uses a system font (Arial/Helvetica);
     * per-letter widths are taken from those fonts, plus a small safety margin.
     */
    public static function estimateWidth(string $text, float $fontSize, float $letterSpacing = 0): float
    {
        $em = 0.0;
        $chars = mb_str_split($text);
        foreach ($chars as $char) {
            // Widths in "em" of Helvetica/Arial Bold, grouped.
            $em += match (true) {
                str_contains(" .,:;'!|iIjl", $char) => 0.28,
                str_contains('ftrJ-', $char) => 0.36,
                str_contains('MW', $char) => 0.9,
                str_contains('mw@%', $char) => 0.86,
                ctype_digit($char) || '€' === $char || '£' === $char || '$' === $char => 0.56,
                ctype_upper($char) => 0.72,
                default => 0.58,
            };
        }

        return ($em * $fontSize + $letterSpacing * max(0, \count($chars) - 1)) * 1.05;
    }

    /** Biggest font size from $max down to $min that fits $text into $maxWidth. */
    public static function fitSize(string $text, float $maxWidth, int $max, int $min, float $letterSpacing = 0): int
    {
        for ($size = $max; $size > $min; --$size) {
            if (self::estimateWidth($text, $size, $letterSpacing) <= $maxWidth) {
                return $size;
            }
        }

        return $min;
    }

    /**
     * One <text> line. If the text is still too wide at the smallest size, textLength
     * squeezes it into the space, so it can never run out of the card.
     */
    private function text(int $x, int $y, string $text, int $size, int $maxWidth, int $weight, float $letterSpacing = 0, float $opacity = 1.0): string
    {
        if ('' === $text) {
            return '';
        }
        $squeeze = self::estimateWidth($text, $size, $letterSpacing) > $maxWidth
            ? \sprintf(' textLength="%d" lengthAdjust="spacingAndGlyphs"', $maxWidth)
            : '';

        return \sprintf(
            '<text x="%d" y="%d" font-family="%s" font-size="%d" font-weight="%d"%s%s fill="#fff"%s>%s</text>',
            $x, $y, self::FONT, $size, $weight,
            $letterSpacing > 0 ? \sprintf(' letter-spacing="%s"', $letterSpacing) : '',
            $squeeze,
            $opacity < 1 ? \sprintf(' fill-opacity="%.2f"', $opacity) : '',
            htmlspecialchars($text, \ENT_XML1),
        );
    }

    /** @return list<string> */
    private function wrap(string $text, int $width, int $maxLines): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/', $text) ?: [] as $word) {
            $next = mb_strlen($line.' '.$word);
            // A short last word ("II", "VI") stays on the line instead of being left alone below.
            if ('' !== $line && $next > $width && !(mb_strlen($word) <= 3 && $next <= $width + 3)) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = '' === $line ? $word : $line.' '.$word;
            }
        }
        if ('' !== $line) {
            $lines[] = $line;
        }
        if (\count($lines) > $maxLines) {
            $lines = \array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = rtrim(mb_substr($lines[$maxLines - 1], 0, $width - 1)).'…';
        }

        return $lines;
    }

    /** Small deterministic random generator (so we do not touch PHP's global mt_rand state). */
    private function rand(int $min, int $max): int
    {
        $this->seed = ($this->seed * 1103515245 + 12345) & 0x7FFFFFFF;

        return $min + ($this->seed % ($max - $min + 1));
    }
}
