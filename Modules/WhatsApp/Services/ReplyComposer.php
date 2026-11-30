<?php

namespace Modules\WhatsApp\Services;

use Carbon\Carbon;

/**
 * Arma el texto que recibe el cliente. Las cifras provienen exclusivamente de
 * PriceQuoteService; aquí solo se formatean.
 */
class ReplyComposer
{
    public function quote(array $options, array $currency, string $locationName, bool $partial = false, array $terms = []): string
    {
        $lines = [];

        if ($partial) {
            $lines[] = __('whatsapp::lang.bot_partial', ['terms' => implode(' ', $terms)]);
            $lines[] = '';
        } elseif (count($options) > 1) {
            $lines[] = __('whatsapp::lang.bot_several');
            $lines[] = '';
        }

        $numbered = count($options) > 1;
        foreach (array_values($options) as $i => $option) {
            $lines[] = ($numbered ? ($i + 1).'. ' : '').'*'.$this->clean($option['label']).'*';
            if (empty($option['prices'])) {
                $lines[] = '   '.__('whatsapp::lang.bot_no_public_price');
            }
            foreach ($option['prices'] as $price) {
                $line = '   • '.$this->clean($price['label']).': '.$this->money($price['amount'], $currency);
                if (! empty($price['conditions'])) {
                    $line .= ' ('.$this->clean($price['conditions']).')';
                }
                $lines[] = $line;

                if (! empty($price['discount'])) {
                    $lines[] = '     '.$this->discountLine($price['discount'], $currency);
                }
            }
        }

        $lines[] = '';
        $lines[] = __('whatsapp::lang.bot_footer', ['location' => $this->clean($locationName)]);
        if ($numbered) {
            $lines[] = __('whatsapp::lang.bot_pick_number');
        }
        $lines[] = __('whatsapp::lang.bot_handoff_hint');

        return implode("\n", $lines);
    }

    public function money(float $amount, array $currency): string
    {
        $number = number_format($amount, 2, $currency['decimal'] ?: '.', $currency['thousand'] ?? ',');
        $symbol = trim((string) ($currency['symbol'] ?? ''));
        if ($symbol === '') {
            return $number;
        }

        return ($currency['placement'] ?? 'before') === 'after' ? $number.' '.$symbol : $symbol.' '.$number;
    }

    private function discountLine(array $discount, array $currency): string
    {
        $until = $discount['ends_at'] ? Carbon::parse($discount['ends_at'])->format('d/m/Y') : null;
        $value = $discount['type'] === 'percentage'
            ? rtrim(rtrim(number_format($discount['value'], 2, '.', ''), '0'), '.').'%'
            : $this->money($discount['value'], $currency);

        $text = __('whatsapp::lang.bot_discount', ['value' => $value]);
        if ($discount['final'] !== null) {
            $text .= ': '.$this->money($discount['final'], $currency);
        }
        if ($until) {
            $text .= ' '.__('whatsapp::lang.bot_until', ['date' => $until]);
        }

        return $text;
    }

    /** Evita que nombres del catálogo alteren el formato de WhatsApp. */
    private function clean(string $value): string
    {
        return trim(str_replace(['*', '_', '~', '`'], '', strip_tags($value)));
    }
}
