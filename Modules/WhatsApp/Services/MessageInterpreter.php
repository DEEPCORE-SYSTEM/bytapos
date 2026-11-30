<?php

namespace Modules\WhatsApp\Services;

use Illuminate\Support\Str;
use Modules\WhatsApp\Entities\WhatsAppConnection;

/**
 * Interpreta el texto del cliente. Nunca produce precios: solo decide la
 * intención, los términos de búsqueda y la referencia a opciones anteriores.
 *
 * Resultado: ['intent' => greeting|thanks|handoff|select|search|unclear,
 *             'terms' => list<string>, 'options' => list<int> (índices 0-based),
 *             'source' => rules|ai]
 */
class MessageInterpreter
{
    private const HANDOFF = ['asesor', 'asesora', 'vendedor', 'vendedora', 'humano', 'persona', 'operador', 'operadora', 'agente', 'agent', 'atencion personal'];

    private const GREETING = ['hola', 'buenas', 'buenos', 'dias', 'tardes', 'noches', 'buen', 'dia', 'saludos', 'hi', 'hello', 'que', 'tal'];

    private const THANKS = ['gracias', 'ok', 'okey', 'listo', 'perfecto', 'genial', 'vale', 'muchas', 'mil', 'entendido', 'bien'];

    private const ORDINALS = [
        'primero' => 1, 'primera' => 1, 'primer' => 1, 'segundo' => 2, 'segunda' => 2, 'tercero' => 3, 'tercera' => 3,
        'tercer' => 3, 'cuarto' => 4, 'cuarta' => 4, 'quinto' => 5, 'quinta' => 5, 'sexto' => 6, 'sexta' => 6,
        'ultimo' => -1, 'ultima' => -1,
    ];

    private const STOP = [
        'precio', 'precios', 'cuanto', 'cuesta', 'cuestan', 'vale', 'valen', 'sale', 'salen', 'costo', 'cotizar', 'cotizacion',
        'tienen', 'tiene', 'tienes', 'hay', 'venden', 'vendes', 'quiero', 'quisiera', 'busco', 'necesito', 'me', 'puede', 'pueden',
        'podria', 'dar', 'dame', 'decir', 'saber', 'info', 'informacion', 'por', 'favor', 'porfa', 'pf', 'el', 'la', 'los', 'las',
        'un', 'una', 'unos', 'unas', 'de', 'del', 'al', 'a', 'en', 'y', 'o', 'con', 'para', 'que', 'es', 'esta', 'este', 'esa', 'ese',
        'su', 'sus', 'mi', 'lo', 'le', 'se', 'si', 'hola', 'buenas', 'buenos', 'dias', 'tardes', 'noches', 'gracias', 'disculpe',
        'disculpa', 'oye', 'cual', 'cuales', 'opcion', 'opciones', 'modelo', 'modelos', 'producto', 'productos', 'and', 'the',
    ];

    public function __construct(private readonly AiIntentClient $ai) {}

    /** @param list<string> $previousLabels etiquetas de las opciones mostradas antes */
    public function interpret(WhatsAppConnection $connection, string $text, array $previousLabels = []): array
    {
        if ($connection->ai_interpretation) {
            $aiResult = $this->ai->interpret((int) $connection->business_id, $text, $previousLabels);
            if ($aiResult !== null) {
                return $this->validated($aiResult, count($previousLabels)) + ['source' => 'ai'];
            }
        }

        return $this->rules($text, $previousLabels) + ['source' => 'rules'];
    }

    public function rules(string $text, array $previousLabels = []): array
    {
        $normalized = $this->normalize($text);
        $words = $normalized === '' ? [] : explode(' ', $normalized);

        if (empty($words)) {
            return $this->result('unclear');
        }

        foreach (self::HANDOFF as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/', $normalized)) {
                return $this->result('handoff');
            }
        }

        if (empty(array_diff($words, self::GREETING))) {
            return $this->result('greeting');
        }
        if (empty(array_diff($words, self::THANKS))) {
            return $this->result('thanks');
        }

        $count = count($previousLabels);
        if ($count > 0) {
            $selected = $this->ordinalSelection($normalized, $words, $count);
            if ($selected !== null) {
                return $this->result('select', [], [$selected]);
            }
        }

        $terms = array_values(array_filter($words, fn ($w) => ! in_array($w, self::STOP, true) && mb_strlen($w) >= 2));
        if (empty($terms)) {
            return $this->result('unclear');
        }

        // Referencia por atributos a opciones anteriores ("y el rojo?").
        if ($count > 0) {
            $matches = [];
            foreach (array_values($previousLabels) as $index => $label) {
                $labelNorm = ' '.$this->normalize($label).' ';
                $all = true;
                foreach ($terms as $term) {
                    if (! str_contains($labelNorm, ' '.$term.' ') && ! str_contains($labelNorm, $term)) {
                        $all = false;
                        break;
                    }
                }
                if ($all) {
                    $matches[] = $index;
                }
            }
            if (! empty($matches) && count($matches) < $count) {
                return $this->result('select', $terms, $matches);
            }
        }

        return $this->result('search', $terms);
    }

    public function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii(mb_substr($text, 0, 500)));
        $text = preg_replace('/[^a-z0-9\.\-\/# ]+/', ' ', $text) ?? '';
        // Conserva "42.5", "1/2" o "AB-123"; elimina la puntuación suelta.
        $text = preg_replace('/(?<![0-9a-z])[\.\-\/]|[\.\-\/](?![0-9a-z])/', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/', ' ', $text) ?? '');
    }

    private function ordinalSelection(string $normalized, array $words, int $count): ?int
    {
        // "2", "#2", "la 2", "opcion 2", "el numero 2", "nro 2"
        if (preg_match('/^(?:(?:la|el|lo|quiero|dame|me interesa)\s+)?(?:(?:opcion|numero|nro|n)\s*)?#?\s*([0-9]{1,2})$/', $normalized, $m)) {
            $n = (int) $m[1];

            return $n >= 1 && $n <= $count ? $n - 1 : null;
        }

        if (count($words) <= 4) {
            foreach ($words as $word) {
                if (isset(self::ORDINALS[$word])) {
                    $n = self::ORDINALS[$word];

                    return $n === -1 ? $count - 1 : ($n <= $count ? $n - 1 : null);
                }
            }
        }

        return null;
    }

    private function validated(array $ai, int $optionCount): array
    {
        $intent = in_array($ai['intent'] ?? null, ['greeting', 'thanks', 'handoff', 'select', 'search', 'unclear'], true) ? $ai['intent'] : 'unclear';
        $terms = [];
        foreach (array_slice((array) ($ai['terms'] ?? []), 0, 6) as $term) {
            foreach (explode(' ', $this->normalize(is_scalar($term) ? (string) $term : '')) as $word) {
                if (mb_strlen($word) >= 2 && ! in_array($word, self::STOP, true)) {
                    $terms[] = $word;
                }
            }
        }
        $terms = array_values(array_unique($terms));
        $options = array_values(array_unique(array_filter(
            array_map('intval', (array) ($ai['options'] ?? [])),
            fn ($i) => $i >= 1 && $i <= $optionCount
        )));
        $options = array_map(fn ($i) => $i - 1, $options);

        if ($intent === 'select' && empty($options)) {
            $intent = empty($terms) ? 'unclear' : 'search';
        }
        if ($intent === 'search' && empty($terms)) {
            $intent = 'unclear';
        }

        return $this->result($intent, $terms, $options);
    }

    private function result(string $intent, array $terms = [], array $options = []): array
    {
        return ['intent' => $intent, 'terms' => array_values($terms), 'options' => array_values($options)];
    }
}
