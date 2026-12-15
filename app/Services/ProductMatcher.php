<?php

namespace App\Services;

/**
 * Reconoce productos de la carta dentro de un texto libre
 * ("2 ibérica sin tomate", "quiero 1 wrap pollo y una queen").
 * Ignora mayúsculas y acentos. Los productos pueden ser modelos o arrays
 * con las claves 'aliases' (separados por |).
 */
class ProductMatcher
{
    private const QTY = ['un' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5, 'seis' => 6];

    /** @var array<int, array{len:int, re:string, product:mixed}> */
    private array $patterns = [];

    public function __construct(iterable $products)
    {
        foreach ($products as $product) {
            foreach (explode('|', (string) $product['aliases']) as $alias) {
                $alias = trim($alias);
                if ($alias === '') {
                    continue;
                }
                $this->patterns[] = [
                    'len' => mb_strlen($alias),
                    're' => $this->aliasPattern($alias),
                    'product' => $product,
                ];
            }
        }
        // primero los alias más largos ("tarta jamon y queso" antes que "jamon y queso")
        usort($this->patterns, fn ($a, $b) => $b['len'] <=> $a['len']);
    }

    /**
     * @return array{hits: array<int, array{product:mixed, qty:int}>, rest: string}
     *         rest = texto que sobra (aclaraciones como "sin tomate")
     */
    public function scan(string $text): array
    {
        $hits = [];
        $work = $text;

        foreach ($this->patterns as $p) {
            $re = '/(?:\b(\d{1,2}|un|una|dos|tres|cuatro|cinco|seis)\s*(?:x|×)?\s*'
                .'(?:(?:ensaladas?|tartas?|wraps?|platos?)\s+)?(?:(?:de|del|la|el)\s+)?)?'
                .'\b('.$p['re'].')s?\b/iu'; // acepta plural: "aguas", "ibéricas"

            $work = preg_replace_callback($re, function ($m) use (&$hits, $p) {
                $q = $m[1] ?? '';
                $qty = $q === '' ? 1 : (ctype_digit($q) ? (int) $q : (self::QTY[mb_strtolower($q)] ?? 1));
                $hits[] = ['product' => $p['product'], 'qty' => max(1, $qty)];

                return str_repeat(' ', mb_strlen($m[0]));
            }, $work);
        }

        return ['hits' => $hits, 'rest' => $this->cleanRest($work)];
    }

    private function cleanRest(string $text): string
    {
        $text = preg_replace('/\b(ensaladas?|tartas?|wraps?|platos?|de|del|la|el|los|las|y|e|un|una|quiero|quisiera|necesito|hola|buenas|por favor|gracias|pedido|para)\b/iu', ' ', $text);
        $text = trim(preg_replace('/\s+/u', ' ', $text), " \t.,;:-+/");

        return preg_match('/\p{L}/u', $text) ? $text : '';
    }

    /** "jamon y queso" -> regex que acepta acentos: "jam[oó]n\s+y\s+qu[eé]so" */
    private function aliasPattern(string $alias): string
    {
        $map = [
            'a' => '[aáàä]', 'e' => '[eéèë]', 'i' => '[iíìï]',
            'o' => '[oóòö]', 'u' => '[uúùü]', 'n' => '[nñ]',
        ];
        $out = '';
        foreach (mb_str_split(mb_strtolower($alias)) as $ch) {
            $out .= $ch === ' ' ? '\s+' : ($map[$ch] ?? preg_quote($ch, '/'));
        }

        return $out;
    }
}
