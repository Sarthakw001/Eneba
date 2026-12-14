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

    private function titleBlock(string $title): string
    {
        // Remove the "(PC) Steam Key GLOBAL" part: the cover only shows the game name.
        $name = ProductTitle::baseName($title);
        $lines = $this->wrap($name, 13, 4);
        $size = \count($lines) >= 3 ? 30 : 36;
        $out = '';
        // The card shows a platform strip over the bottom of the picture, so the text ends above it.
        $y = 338 - (\count($lines) - 1) * ($size + 2);
        foreach ($lines as $line) {
            $out .= \sprintf('<text x="18" y="%d" font-family="Metropolis, Arial, Helvetica, sans-serif" font-size="%d" font-weight="900" fill="#fff">%s</text>', $y, $size, htmlspecialchars($line, \ENT_XML1));
            $y += $size + 2;
        }

        return $out;
    }

    private function giftCardFace(string $title, string $platformName): string
    {
        $amount = '';
        if (preg_match('/(\d+)\s*(EUR|USD|GBP|PLN)/i', $title, $m)) {
            $amount = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'PLN' => 'zł'][strtoupper($m[2])].$m[1];
        } elseif (preg_match('/(\d+)\s*(Months?|Days?)/i', $title, $m)) {
            $amount = $m[1].' '.strtoupper(substr($m[2], 0, 1)).strtolower(substr($m[2], 1));
        } elseif (preg_match('/([\d,]+)\s*([A-Za-z-]*(Points|Coins|Robux|V-Bucks|VP))/i', $title, $m)) {
            $amount = $m[1];
        }
        $brand = htmlspecialchars($platformName, \ENT_XML1);
        $amount = htmlspecialchars($amount, \ENT_XML1);

        return <<<SVG
  <rect x="34" y="120" width="232" height="146" rx="14" fill="#fff" fill-opacity="0.16" stroke="#fff" stroke-opacity="0.5" stroke-width="2"/>
  <text x="54" y="160" font-family="Metropolis, Arial, Helvetica, sans-serif" font-size="20" font-weight="800" fill="#fff">{$brand}</text>
  <text x="54" y="238" font-family="Metropolis, Arial, Helvetica, sans-serif" font-size="54" font-weight="900" fill="#fff">{$amount}</text>
  <text x="34" y="318" font-family="Metropolis, Arial, Helvetica, sans-serif" font-size="16" font-weight="800" letter-spacing="2" fill="#fff" fill-opacity="0.8">DIGITAL CODE</text>
SVG;
    }

    /** @return list<string> */
    private function wrap(string $text, int $width, int $maxLines): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/', $text) ?: [] as $word) {
            if ('' !== $line && mb_strlen($line.' '.$word) > $width) {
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
